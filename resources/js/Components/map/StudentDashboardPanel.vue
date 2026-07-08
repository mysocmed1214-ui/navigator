<script setup>
import { computed, onBeforeUnmount, onUnmounted, onMounted, ref, watch } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import axios from 'axios'
import { useToast } from 'vue-toastification'
import { useMapRouting } from '../../composables/useMapRouting'
import { useGuestTracking } from '../../composables/useGuestTracking'

const props = defineProps({
  isOpen: Boolean,
  facilities: { type: Array, default: () => [] },
  embedded: Boolean,
  showHeader: { type: Boolean, default: true },
  onClose: Function,
})

const emit = defineEmits(['route-to'])
const page = usePage()
const toast = useToast()
const user = computed(() => page.props.auth?.user)
const dispatchStudentNotesUpdated = () => window.dispatchEvent(new CustomEvent('student-notes-updated'))
const OFFLINE_PACK_KEY = 'offline_pack_v1'
const OFFLINE_META_KEY = 'offline_meta_v1'
const OFFLINE_QUEUE_KEY = 'offline_queue_v1'
const OFFLINE_SCHEDULE_ROUTES_KEY = 'offline_schedule_routes_v1'
const OFFLINE_FAVORITE_ROUTES_KEY = 'offline_favorite_routes_v1'
const OFFLINE_ROUTE_CACHE_ORIGIN_KEY = 'offline_route_cache_origin_v1'
const LAST_ONLINE_POSITION_KEY = 'last_online_position_v1'
const OFFLINE_DOWNLOAD_ORIGIN_KEY = 'offline_download_origin_v1'
const EMPTY_OFFLINE_META = { lastUpdated: null, hasPack: false, downloads: [] }

const activeTab = ref('home')
const isLoading = ref(false)
const isDownloading = ref(false)
const isSyncingOffline = ref(false)
const isOnline = ref(typeof navigator !== 'undefined' ? navigator.onLine : true)
const downloadProgress = ref({ current: 0, total: 0, status: '' })

// PWA Install State
const deferredPrompt = ref(null)
const isInstalled = ref(false)

const handleBeforeInstallPrompt = (e) => {
  e.preventDefault()
  deferredPrompt.value = e
}

const handleAppInstalled = () => {
  isInstalled.value = true
  deferredPrompt.value = null
}

const installApp = async () => {
  if (!deferredPrompt.value) {
    if (/iphone|ipad|ipod/i.test(window.navigator.userAgent)) {
      toast.info('To install on iOS: Tap the Share button in Safari and choose "Add to Home Screen".', { timeout: 6000 })
    } else {
      toast.info('Application installation is handled by your browser. Please look for "Install" or "Add to Home Screen" in your browser menu.', { timeout: 6000 })
    }
    return
  }
  deferredPrompt.value.prompt()
  const { outcome } = await deferredPrompt.value.userChoice
  if (outcome === 'accepted') {
    deferredPrompt.value = null
  }
}

const summary = ref({ today: [], next_class: null, favorites: [], todos: [] })
const classes = ref([])
const events = ref([])
const notes = ref([])
const favorites = ref([])
const todos = ref([])

const profile = ref({
  name: '',
  email: '',
  id_number: '',
  course: '',
  year_level: '',
  preferred_theme: 'light',
  preferred_language: 'en',
  avatar: null,
})

const notifications = ref({
  class_reminders: true,
  route_alerts: true,
  campus_events: true,
  emergency_alerts: true,
  weather_alerts: false,
})

const classForm = ref({
  subject_name: '',
  subject_code: '',
  building: '',
  facility_id: null,
  room: '',
  day_of_week: 1,
  start_time: '08:00',
  end_time: '09:30',
})

// Searchable Building Select State
const buildingSearch = ref('')
const isBuildingSelectOpen = ref(false)
const filteredBuildings = computed(() => {
  if (!buildingSearch.value) return localFacilities.value
  return localFacilities.value.filter(f => 
    f.name.toLowerCase().includes(buildingSearch.value.toLowerCase())
  )
})

const selectBuilding = (facility) => {
  classForm.value.building = facility.name
  classForm.value.facility_id = facility.id
  buildingSearch.value = facility.name
  isBuildingSelectOpen.value = false
}

// Reminder Engine Tracker
let reminderIntervalId = null

const startReminderEngine = () => {
  if (reminderIntervalId) clearInterval(reminderIntervalId)

  // Run the checker immediately, then every 60 seconds
  evaluateUpcomingReminders()
  reminderIntervalId = setInterval(evaluateUpcomingReminders, 60000)
}

onUnmounted(() => {
  if (reminderIntervalId) clearInterval(reminderIntervalId)
})

const evaluateUpcomingReminders = async () => {
  if (!classes.value.length && !todos.value.length) return

  const now = new Date()
  const todayNum = now.getDay()
  const todayStr = now.toISOString().slice(0, 10) // e.g. "2026-04-13"
  
  const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']

  const handleReminder = async (id, title, type, typeLabel, timeStr, timeRemainingLabel, extra = {}) => {
    // Key includes today's date so it resets daily and doesn't carry over
    const key = `${type}_${id}_${typeLabel}_${todayStr}`
    
    // Re-read from localStorage each time to get the latest state
    const sentReminders = JSON.parse(localStorage.getItem('emailedReminders_') || '{}')
    if (sentReminders[key]) return // Already sent for this event + type + today

    try {
      await axios.post('/student/send-reminder', {
        type: typeLabel,
        title: title,
        time: timeStr,
        time_remaining: timeRemainingLabel,
        ...extra
      })
      
      toast.info(`Email Sent: Reminder for ${title} (${timeRemainingLabel})`, { timeout: 5000 })
      
      // ✅ Save immediately so the next tick won't re-send
      sentReminders[key] = now.toISOString()
      localStorage.setItem('emailedReminders_', JSON.stringify(sentReminders))

      // Clean up entries older than 7 days to prevent memory bloat
      const cleaned = {}
      Object.entries(sentReminders).forEach(([k, v]) => {
        if ((now.getTime() - new Date(v).getTime()) <= 7 * 24 * 60 * 60 * 1000) {
          cleaned[k] = v
        }
      })
      localStorage.setItem('emailedReminders_', JSON.stringify(cleaned))

    } catch (e) {
      console.error('Failed to send reminder email', e)
    }
  }

  // 1. Evaluate Classes
  if (notifications.value?.class_reminders) {
    classes.value.forEach(cls => {
      if (!cls.schedules) return
      
      cls.schedules.forEach(sched => {
        const classDay = Number(sched.day_of_week)
        const [hours, minutes] = sched.start_time.split(':').map(Number)
        
        let classDate = new Date(now)
        classDate.setHours(hours, minutes, 0, 0)

        if (classDay !== todayNum) {
          let daysToAdd = classDay - todayNum
          if (daysToAdd < 0) daysToAdd += 7
          classDate.setDate(classDate.getDate() + daysToAdd)
        } else if (now > classDate) {
          classDate.setDate(classDate.getDate() + 7)
        }

        const diffMinutes = (classDate.getTime() - now.getTime()) / 60000

        const classExtra = {
          subject_code: cls.subject_code || null,
          instructor: cls.instructor || null,
          building: cls.building || null,
          room: sched.room || cls.room || null,
          day: dayNames[classDay] || null,
          end_time: sched.end_time || null,
        }

        if (diffMinutes > 0 && diffMinutes <= 60) {
          handleReminder(sched.id, cls.subject_name, 'class', '1-Hour Class Reminder', sched.start_time, '< 1 hour', classExtra)
        } else if (diffMinutes > 60 && diffMinutes <= 1440) {
          handleReminder(sched.id, cls.subject_name, 'class', '24-Hour Class Reminder', sched.start_time, 'Tomorrow', classExtra)
        }
      })
    })
  }

  // 2. Evaluate Todos
  todos.value.forEach(todo => {
    if (!todo.due_at) return
    const dueDate = new Date(todo.due_at)
    if (isNaN(dueDate.getTime())) return

    const diffMinutes = (dueDate.getTime() - now.getTime()) / 60000

    const todoExtra = {
      description: todo.description || todo.content || null,
      priority: todo.priority || null,
    }
     
    if (diffMinutes > 0 && diffMinutes <= 60) {
      handleReminder(todo.id, todo.title, 'todo', '1-Hour Todo Reminder', new Date(todo.due_at).toLocaleTimeString(), '< 1 hour', todoExtra)
    } else if (diffMinutes > 60 && diffMinutes <= 1440) {
      handleReminder(todo.id, todo.title, 'todo', '24-Hour Todo Reminder', new Date(todo.due_at).toLocaleString(), 'Tomorrow', todoExtra)
    }
  })
}


const noteForm = ref({
  note_type: 'text',
  content: '',
  checklist_raw: '',
  facility_id: null,
})

const favoriteForm = ref({ facility_id: null, label: '' })
const todoForm = ref({ title: '', due_at: '' })
const passwordForm = ref({ current_password: '', new_password: '', new_password_confirmation: '' })
const offlineMeta = ref({ ...EMPTY_OFFLINE_META })
const offlinePack = ref(null)
const offlineQueue = ref([])
const cachedScheduleRoutes = ref({})

const dayLabels = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
const programs = [
  'Bachelor of Science in Information Technology',
  'Bachelor of Science in Information System',
  'Bachelor of Science in Civil Engineering',
  'Bachelor of Science in Biology',
  'Bachelor of Elementary Education',
]

const getFacilityName = (facilityId) => {
  const facility = localFacilities.value.find(f => f.id === Number(facilityId))
  return facility ? facility.name : `Facility #${facilityId}`
}

const readStorage = (key, fallback) => {
  try {
    const raw = localStorage.getItem(key)
    return raw ? JSON.parse(raw) : fallback
  } catch {
    return fallback
  }
}

const writeStorage = (key, value) => {
  localStorage.setItem(key, JSON.stringify(value))
}

const localFacilities = computed(() => {
  if (isOnline.value) {
    return props.facilities
  }

  return Array.isArray(offlinePack.value?.facilities) ? offlinePack.value.facilities : props.facilities
})

const queuedCreateCount = computed(() =>
  offlineQueue.value.filter((item) => item.method === 'post').length
)

const offlineLastUpdatedLabel = computed(() => {
  if (!offlineMeta.value.lastUpdated) {
    return 'Never'
  }

  const parsed = new Date(offlineMeta.value.lastUpdated)
  return Number.isNaN(parsed.getTime()) ? offlineMeta.value.lastUpdated : parsed.toLocaleString()
})

const hasOfflineDownload = (key) => offlineMeta.value.downloads?.includes(key)

const offlineFeatures = computed(() => ([
  { label: 'Map', status: offlineMeta.value.hasPack ? 'Ready offline' : 'Download required' },
  { label: 'Saved routes', status: hasOfflineDownload('schedule-routes') ? `Ready (${Object.keys(cachedScheduleRoutes.value).length} routes)` : 'Download required' },
  { label: 'Notes', status: offlineMeta.value.hasPack ? 'Ready offline' : 'Download required' },
  { label: 'Shuttle tracker', status: 'Requires internet' },
  { label: 'Live crowd level', status: 'Requires internet' },
]))

const normalizeStoredRoutePoints = (pathData) => {
  if (!Array.isArray(pathData)) {
    return []
  }

  return pathData
    .map((point) => {
      if (Array.isArray(point) && point.length >= 2) {
        return { lat: Number(point[1]), lng: Number(point[0]) }
      }

      if (point && typeof point === 'object') {
        const lat = Number(point.lat ?? point.latitude)
        const lng = Number(point.lng ?? point.longitude)

        if (Number.isFinite(lat) && Number.isFinite(lng)) {
          return { lat, lng }
        }
      }

      return null
    })
    .filter(Boolean)
}

const mergeOfflineDownloads = (sections) => {
  offlineMeta.value = {
    ...offlineMeta.value,
    lastUpdated: new Date().toISOString(),
    hasPack: true,
    downloads: Array.from(new Set([...(offlineMeta.value.downloads || []), ...sections])),
  }

  writeStorage(OFFLINE_META_KEY, offlineMeta.value)
}

const clearOfflineRoutes = () => {
  writeStorage(OFFLINE_SCHEDULE_ROUTES_KEY, {})
  writeStorage(OFFLINE_FAVORITE_ROUTES_KEY, {})
  
  offlineMeta.value.downloads = (offlineMeta.value.downloads || []).filter(d => d !== 'schedule-routes')
  writeStorage(OFFLINE_META_KEY, offlineMeta.value)
  
  toast.success('Offline schedule routes cleared.')
}

const precalculateScheduleRoutes = async (pack) => {
  const routing = useMapRouting()
  const tracking = useGuestTracking()
  
  // 1. Capture the EXACT "Download Origin"
  const entranceOrigin = { 
    lat: tracking.userLocation.value?.lat || 8.169727, 
    lng: tracking.userLocation.value?.lng || 126.001055 
  }

  // Save as BOTH the last online position and the FIXED download point
  localStorage.setItem(LAST_ONLINE_POSITION_KEY, JSON.stringify(entranceOrigin))
  localStorage.setItem(OFFLINE_DOWNLOAD_ORIGIN_KEY, JSON.stringify(entranceOrigin))
  
  const facilitiesRaw = pack.facilities || []
  const { today: todayClasses } = buildOfflineSummary(
    pack.student?.classes || [],
    pack.student?.favorites || [],
    pack.student?.todos || []
  )

  const scheduleRoutes = readStorage(OFFLINE_SCHEDULE_ROUTES_KEY, {})
  const totalSteps = (todayClasses.length * 2) + 5 // x2 for Direct + Sequential
  downloadProgress.value = { current: 0, total: totalSteps, status: 'Performing road-optimization...' }

  let step = 0

  // 3. MULTI-PATH OPTIMIZATION: Cache both Direct and Sequential paths
  for (let i = 0; i < todayClasses.length; i++) {
    const classItem = todayClasses[i]
    const facilityId = classItem.class.facility_id || facilitiesRaw.find(f => f.name === classItem.class.building)?.id
    if (!facilityId) continue
    
    const facility = facilitiesRaw.find(f => f.id === facilityId)
    if (!facility || !facility.marker) continue
    
    const dest = { lat: Number(facility.marker.latitude), lng: Number(facility.marker.longitude) }
    
    // A. DIRECT PATH: From Download Origin to Building
    try {
      step++
      downloadProgress.value.current = step
      const directPoints = await routing.getPublicRoute(entranceOrigin, dest, 'walking')
      if (directPoints?.length) {
        scheduleRoutes[`direct_${facilityId}`] = { points: directPoints, updatedAt: new Date().toISOString() }
        // Fallback for generic lookups
        if (!scheduleRoutes[facilityId]) scheduleRoutes[facilityId] = { points: directPoints, updatedAt: new Date().toISOString() }
      }
      await new Promise(r => setTimeout(r, 200))
    } catch (e) { console.warn('Direct optimization failed:', e) }

    // B. SEQUENTIAL PATH: From Previous Class Building to Current Building
    if (i > 0) {
      const prevClass = todayClasses[i-1]
      const prevFacilityId = prevClass.class.facility_id || facilitiesRaw.find(f => f.name === prevClass.class.building)?.id
      const prevFacility = facilitiesRaw.find(f => f.id === prevFacilityId)
      
      if (prevFacility?.marker) {
        try {
          step++
          downloadProgress.value.current = step
          const prevPos = { lat: Number(prevFacility.marker.latitude), lng: Number(prevFacility.marker.longitude) }
          const seqPoints = await routing.getPublicRoute(prevPos, dest, 'walking')
          if (seqPoints?.length) {
            scheduleRoutes[`from_${prevFacilityId}_to_${facilityId}`] = { points: seqPoints, updatedAt: new Date().toISOString() }
          }
          await new Promise(r => setTimeout(r, 200))
        } catch (e) { console.warn('Sequential optimization failed:', e) }
      }
    }
  }

  // 4. GENERAL FALLBACKS: Entrance to all major buildings
  const majorFacilities = facilitiesRaw.filter(f => f.category === 'Academic' || f.category === 'Office').slice(0, 10)
  for (let i = 0; i < majorFacilities.length; i++) {
    const facility = majorFacilities[i]
    if (scheduleRoutes[`direct_${facility.id}`]) continue 

    const dest = { lat: Number(facility.marker.latitude), lng: Number(facility.marker.longitude) }
    try {
      step++
      downloadProgress.value.current = step
      const points = await routing.getPublicRoute(entranceOrigin, dest, 'walking')
      if (points?.length) scheduleRoutes[`direct_${facility.id}`] = { points, updatedAt: new Date().toISOString() }
      await new Promise(r => setTimeout(r, 150))
    } catch (e) {}
  }

  writeStorage(OFFLINE_SCHEDULE_ROUTES_KEY, scheduleRoutes)
  downloadProgress.value.status = 'Ready'
}

const seedOfflineRouteCaches = (pack) => {
  const facilities = Array.isArray(pack?.facilities) ? pack.facilities : []
  const studentRoutes = Array.isArray(pack?.student?.routes) ? pack.student.routes : []
  const favorites = Array.isArray(pack?.student?.favorites) ? pack.student.favorites : []
  const classesList = Array.isArray(pack?.student?.classes) ? pack.student.classes : []
  const facilityByMarkerId = new Map(
    facilities
      .filter((facility) => facility?.marker?.id)
      .map((facility) => [Number(facility.marker.id), facility])
  )

  const scheduleRoutes = readStorage(OFFLINE_SCHEDULE_ROUTES_KEY, {})
  const favoriteRoutes = readStorage(OFFLINE_FAVORITE_ROUTES_KEY, {})
  let firstOrigin = null

  studentRoutes.forEach((route) => {
    const facility = facilityByMarkerId.get(Number(route.end_marker_id))
    const points = normalizeStoredRoutePoints(route.path_data)

    if (!facility?.id || !points.length) {
      return
    }

    const payload = {
      facilityId: facility.id,
      points,
      updatedAt: route.last_used_at || new Date().toISOString(),
    }

    const isFavoriteFacility = favorites.some((favorite) => Number(favorite.facility_id) === Number(facility.id))
    const isScheduledFacility = classesList.some((item) =>
      String(item.building || '').trim().toLowerCase() === String(facility.name || '').trim().toLowerCase()
    )

    if (isScheduledFacility && !scheduleRoutes[facility.id]) {
      scheduleRoutes[facility.id] = payload
    }

    if (isFavoriteFacility && !favoriteRoutes[facility.id]) {
      favoriteRoutes[facility.id] = payload
    }

    if (!firstOrigin && points[0]) {
      firstOrigin = {
        lat: points[0].lat,
        lng: points[0].lng,
        updatedAt: payload.updatedAt,
      }
    }
  })

  writeStorage(OFFLINE_SCHEDULE_ROUTES_KEY, scheduleRoutes)
  writeStorage(OFFLINE_FAVORITE_ROUTES_KEY, favoriteRoutes)

  if (firstOrigin) {
    writeStorage(OFFLINE_ROUTE_CACHE_ORIGIN_KEY, firstOrigin)
  }
}

const buildOfflineSummary = (sourceClasses, sourceFavorites, sourceTodos) => {
  const now = new Date()
  const currentDay = now.getDay()
  const currentMinutes = now.getHours() * 60 + now.getMinutes()
  const today = []
  let nextClass = null
  let nextClassMinutes = Infinity

  sourceClasses.forEach((item) => {
    ;(item.schedules || []).forEach((schedule, index) => {
      if (Number(schedule.day_of_week) !== currentDay) {
        return
      }

      const [hour = '0', minute = '0'] = String(schedule.start_time || '00:00').split(':')
      const startMinutes = Number(hour) * 60 + Number(minute)

      const entry = {
        id: schedule.id || `${item.id || item.subject_name}_${index}`,
        start_time: schedule.start_time,
        end_time: schedule.end_time,
        class: {
          subject_name: item.subject_name,
          building: item.building,
          room: item.room,
        },
      }

      today.push(entry)

      if (startMinutes >= currentMinutes && startMinutes < nextClassMinutes) {
        nextClassMinutes = startMinutes
        nextClass = entry
      }
    })
  })

  today.sort((a, b) => String(a.start_time).localeCompare(String(b.start_time)))

  return {
    today,
    next_class: nextClass,
    favorites: sourceFavorites.slice(0, 4),
    todos: sourceTodos.filter((item) => !item.is_done).slice(0, 5),
  }
}

const queueOfflineAction = ({ type, url, payload }) => {
  const queuedItem = {
    id: `queue_${Date.now()}_${Math.random().toString(36).slice(2, 8)}`,
    type,
    method: 'post',
    url,
    payload,
    created_at: new Date().toISOString(),
  }

  offlineQueue.value = [...offlineQueue.value, queuedItem]
  writeStorage(OFFLINE_QUEUE_KEY, offlineQueue.value)

  return queuedItem
}

const loadOfflineState = () => {
  offlinePack.value = readStorage(OFFLINE_PACK_KEY, null)
  offlineMeta.value = readStorage(OFFLINE_META_KEY, { ...EMPTY_OFFLINE_META })
  offlineQueue.value = readStorage(OFFLINE_QUEUE_KEY, [])

  const student = offlinePack.value?.student || {}
  classes.value = Array.isArray(student.classes) ? [...student.classes] : []
  events.value = Array.isArray(student.events) ? [...student.events] : []
  notes.value = Array.isArray(student.notes) ? [...student.notes] : []
  favorites.value = Array.isArray(student.favorites) ? [...student.favorites] : []
  todos.value = Array.isArray(student.todos) ? [...student.todos] : []

  offlineQueue.value.forEach((item) => {
    if (item.type === 'class' && item.method === 'post') {
      classes.value.unshift({
        id: item.id,
        subject_name: item.payload.subject_name,
        subject_code: item.payload.subject_code || '',
        building: item.payload.building || '',
        room: item.payload.room || '',
        schedules: item.payload.schedules || [],
        is_pending_offline: true,
      })
    }

    if (item.type === 'note' && item.method === 'post') {
      notes.value.unshift({
        id: item.id,
        content: item.payload.content,
        checklist: item.payload.checklist || [],
        note_type: item.payload.note_type,
        facility_id: item.payload.facility_id,
        marker_id: item.payload.marker_id,
        created_at: item.created_at,
        is_pending_offline: true,
      })
    }

    if (item.type === 'favorite' && item.method === 'post') {
      const facility = localFacilities.value.find((entry) => entry.id === item.payload.facility_id) || null
      favorites.value.unshift({
        id: item.id,
        facility_id: item.payload.facility_id,
        label: item.payload.label,
        facility,
        is_pending_offline: true,
      })
    }

    if (item.type === 'todo' && item.method === 'post') {
      todos.value.unshift({
        id: item.id,
        title: item.payload.title,
        due_at: item.payload.due_at || null,
        is_done: false,
        created_at: item.created_at,
        is_pending_offline: true,
      })
    }
  })

  summary.value = buildOfflineSummary(classes.value, favorites.value, todos.value)
  cachedScheduleRoutes.value = readStorage(OFFLINE_SCHEDULE_ROUTES_KEY, {})
}

const nextClassFacility = computed(() => {
  const building = summary.value?.next_class?.class?.building
  return building
    ? localFacilities.value.find((facility) => (facility.name || '').toLowerCase().includes(building.toLowerCase())) || null
    : null
})

const findFacilityForBuilding = (buildingName) => {
  if (!buildingName) {
    return null
  }

  const normalized = String(buildingName).trim().toLowerCase()

  // First Pass: Exact Match
  let match = localFacilities.value.find((facility) => 
    String(facility.name || '').trim().toLowerCase() === normalized
  )

  // Second Pass: Starts With Match (if no exact match)
  if (!match) {
    match = localFacilities.value.find((facility) => 
      String(facility.name || '').trim().toLowerCase().startsWith(normalized)
    )
  }

  // Third Pass: Inclusions (as a last resort)
  if (!match) {
    match = localFacilities.value.find((facility) => 
      String(facility.name || '').trim().toLowerCase().includes(normalized)
    )
  }

  return match || null
}

const getScheduleFacilityId = (scheduleItem) => {
  if (scheduleItem?.class?.facility_id) return scheduleItem.class.facility_id
  return findFacilityForBuilding(scheduleItem?.class?.building)?.id || null
}

const getClassFacilityId = (classItem) => {
  if (classItem?.facility_id) return classItem.facility_id
  return findFacilityForBuilding(classItem?.building)?.id || null
}

const getNoteFacilityId = (note) => {
  if (note?.facility_id) {
    return Number(note.facility_id)
  }

  return null
}

const api = async (work, success = null) => {
  try {
    const result = await work()
    if (success) toast.success(success)
    return result
  } catch (error) {
    console.error(error)
    toast.error(error.response?.data?.message || 'Request failed.')
    throw error
  }
}

const loadAll = async () => {
  isLoading.value = true
  try {
    if (!isOnline.value) {
      loadOfflineState()
      return
    }

    const [profileRes, summaryRes, classRes, eventRes, noteRes, favoriteRes, todoRes, notificationRes] = await Promise.all([
      axios.get('/student/profile'),
      axios.get('/student/dashboard/summary'),
      axios.get('/student/classes'),
      axios.get('/student/events'),
      axios.get('/student/notes'),
      axios.get('/student/favorites'),
      axios.get('/student/todos'),
      axios.get('/student/notifications'),
    ])

    profile.value = { ...profile.value, ...profileRes.data, avatar: null }
    summary.value = summaryRes.data
    classes.value = classRes.data
    events.value = eventRes.data
    notes.value = noteRes.data
    favorites.value = favoriteRes.data
    todos.value = todoRes.data
    notifications.value = notificationRes.data

    startReminderEngine()
    offlineMeta.value = readStorage(OFFLINE_META_KEY, { ...EMPTY_OFFLINE_META })
  } finally {
    isLoading.value = false
  }
}

const syncOfflineQueue = async () => {
  if (!isOnline.value || !offlineQueue.value.length || isSyncingOffline.value) {
    return
  }

  isSyncingOffline.value = true

  try {
    const pending = []

    for (const item of offlineQueue.value) {
      try {
        await axios.post(item.url, item.payload)
      } catch (error) {
        console.error('Failed to sync offline queue item:', item, error)
        pending.push(item)
      }
    }

    offlineQueue.value = pending
    writeStorage(OFFLINE_QUEUE_KEY, offlineQueue.value)
    await loadAll()

    if (pending.length === 0) {
      toast.success('Offline changes synced successfully.')
    } else {
      toast.warning(`${pending.length} offline item(s) are still pending sync.`)
    }
  } finally {
    isSyncingOffline.value = false
  }
}

// Persist last online position for better offline start points
const tracking = useGuestTracking()
watch(() => tracking.userLocation.value, (newLoc) => {
  if (newLoc && isOnline.value) {
    localStorage.setItem(LAST_ONLINE_POSITION_KEY, JSON.stringify({
      lat: newLoc.lat,
      lng: newLoc.lng,
      timestamp: new Date().toISOString()
    }))
  }
}, { deep: true })

const handleConnectionChange = () => {
  const nowOnline = navigator.onLine
  const shouldSync = !isOnline.value && nowOnline
  isOnline.value = nowOnline

  if (shouldSync) {
    syncOfflineQueue()
    return
  }

  if (!nowOnline) {
    loadOfflineState()
  }
}

const handleBeforeUnload = (event) => {
  if (isOnline.value) {
    return
  }

  event.preventDefault()
  event.returnValue = 'Offline Mode - Refresh disabled'
}

const addClass = async () => {
  const payload = {
    ...classForm.value,
    schedules: [{
      day_of_week: Number(classForm.value.day_of_week),
      start_time: classForm.value.start_time,
      end_time: classForm.value.end_time,
    }],
  }

  if (!isOnline.value) {
    queueOfflineAction({ type: 'class', url: '/student/classes', payload })
    loadOfflineState()
    classForm.value.subject_name = ''
    classForm.value.subject_code = ''
    classForm.value.facility_id = null
    toast.info('Class saved offline and queued for sync.')
    return
  }

  await api(async () => {
    await axios.post('/student/classes', payload)
    classForm.value.subject_name = ''
    classForm.value.subject_code = ''
    classForm.value.facility_id = null
    await loadAll()
  }, 'Class added.')
}

const deleteClass = async (id) => {
  if (!isOnline.value) {
    toast.info('Class removal is disabled while offline.')
    return
  }

  await api(async () => {
    await axios.delete(`/student/classes/${id}`)
    await loadAll()
  }, 'Class removed.')
}

const addNote = async () => {
  const facilityId = noteForm.value.facility_id ? Number(noteForm.value.facility_id) : null
  const facility = localFacilities.value.find((item) => item.id === facilityId)
  const checklist = noteForm.value.note_type === 'checklist'
    ? noteForm.value.checklist_raw.split('\n').map((line) => line.trim()).filter(Boolean)
    : null

  const payload = {
    note_type: noteForm.value.note_type,
    content: noteForm.value.note_type === 'text' ? noteForm.value.content : null,
    checklist,
    facility_id: facilityId,
    marker_id: facility?.marker?.id || facility?.marker_id || null,
  }

  if (!isOnline.value) {
    queueOfflineAction({ type: 'note', url: '/student/notes', payload })
    loadOfflineState()
    noteForm.value.content = ''
    noteForm.value.checklist_raw = ''
    dispatchStudentNotesUpdated()
    toast.info('Note saved offline and queued for sync.')
    return
  }

  await api(async () => {
    await axios.post('/student/notes', payload)
    noteForm.value.content = ''
    noteForm.value.checklist_raw = ''
    await loadAll()
    dispatchStudentNotesUpdated()
  }, 'Note added.')
}

const deleteNote = async (id) => {
  if (!isOnline.value) {
    toast.info('Note deletion is disabled while offline.')
    return
  }

  await api(async () => {
    await axios.delete(`/student/notes/${id}`)
    await loadAll()
    dispatchStudentNotesUpdated()
  }, 'Note removed.')
}

const addFavorite = async () => {
  if (!isOnline.value) {
    queueOfflineAction({ type: 'favorite', url: '/student/favorites', payload: favoriteForm.value })
    loadOfflineState()
    favoriteForm.value = { facility_id: null, label: '' }
    toast.info('Favorite saved offline and queued for sync.')
    return
  }

  await api(async () => {
    await axios.post('/student/favorites', favoriteForm.value)
    favoriteForm.value = { facility_id: null, label: '' }
    await loadAll()
  }, 'Favorite added.')
}

const deleteFavorite = async (id) => {
  if (!isOnline.value) {
    toast.info('Favorite removal is disabled while offline.')
    return
  }

  await api(async () => {
    await axios.delete(`/student/favorites/${id}`)
    await loadAll()
  }, 'Favorite removed.')
}

const addTodo = async () => {
  if (!isOnline.value) {
    queueOfflineAction({ type: 'todo', url: '/student/todos', payload: todoForm.value })
    loadOfflineState()
    todoForm.value = { title: '', due_at: '' }
    toast.info('Task saved offline and queued for sync.')
    return
  }

  await api(async () => {
    await axios.post('/student/todos', todoForm.value)
    todoForm.value = { title: '', due_at: '' }
    await loadAll()
  }, 'Task added.')
}

const toggleTodo = async (todo) => {
  if (!isOnline.value) {
    toast.info('Task toggling is disabled while offline.')
    return
  }

  await api(async () => {
    await axios.post(`/student/todos/${todo.id}/toggle`)
    await loadAll()
  }, 'Task updated.')
}

const deleteTodo = async (id) => {
  if (!isOnline.value) {
    toast.info('Task deletion is disabled while offline.')
    return
  }

  await api(async () => {
    await axios.delete(`/student/todos/${id}`)
    await loadAll()
  }, 'Task removed.')
}

const saveProfile = async () => {
  if (!isOnline.value) {
    toast.info('Profile updates require internet.')
    return
  }

  await api(async () => {
    const formData = new FormData()
    Object.entries(profile.value).forEach(([key, value]) => {
      if (value !== null && value !== '') formData.append(key, value)
    })
    await axios.post('/student/profile', formData)
    await loadAll()
    router.reload({ only: ['auth'] })
  }, 'Profile updated.')
}

const saveNotifications = async () => {
  if (!isOnline.value) {
    toast.info('Notification settings require internet.')
    return
  }

  await api(async () => {
    await axios.post('/student/notifications', notifications.value)
  }, 'Notification settings saved.')
}

const changePassword = async () => {
  if (!isOnline.value) {
    toast.info('Password changes require internet.')
    return
  }

  await api(async () => {
    await axios.patch('/profile/change-password', passwordForm.value)
    passwordForm.value = { current_password: '', new_password: '', new_password_confirmation: '' }
  }, 'Password updated.')
}

const onAvatarChange = (event) => {
  const file = event.target.files?.[0]
  if (file) profile.value.avatar = file
}

const downloadOffline = (section = 'all') => api(async () => {
  if (!isOnline.value) {
    toast.info('Reconnect to download the latest offline pack.')
    return
  }

  isDownloading.value = true
  const response = await axios.get('/student/offline-pack')
  offlinePack.value = response.data
  writeStorage(OFFLINE_PACK_KEY, response.data)
  seedOfflineRouteCaches(response.data)

  const requestedSections = section === 'all'
    ? ['main', 'building-maps', 'schedule-routes']
    : [section]

  if (requestedSections.includes('schedule-routes')) {
    await precalculateScheduleRoutes(response.data)
  }

  mergeOfflineDownloads(requestedSections)
}, 'Offline package downloaded.').finally(() => {
  isDownloading.value = false
  downloadProgress.value = { current: 0, total: 0, status: '' }
})

const printDashboard = () => {
  document.body.classList.add('print-dashboard')
  window.print()
  setTimeout(() => document.body.classList.remove('print-dashboard'), 500)
}

const handleStudentNotesUpdated = () => {
  if (isOnline.value) {
    loadAll()
  } else {
    loadOfflineState()
  }
}

onMounted(() => {
  offlineMeta.value = readStorage(OFFLINE_META_KEY, { ...EMPTY_OFFLINE_META })
  offlineQueue.value = readStorage(OFFLINE_QUEUE_KEY, [])
  loadAll()
  if (isOnline.value && offlineQueue.value.length) {
    syncOfflineQueue()
  }
  window.addEventListener('student-notes-updated', handleStudentNotesUpdated)
  window.addEventListener('online', handleConnectionChange)
  window.addEventListener('offline', handleConnectionChange)
  window.addEventListener('beforeunload', handleBeforeUnload)
  window.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt)
  window.addEventListener('appinstalled', handleAppInstalled)
  isInstalled.value = window.matchMedia?.('(display-mode: standalone)')?.matches || window.navigator.standalone === true
})

onBeforeUnmount(() => {
  window.removeEventListener('student-notes-updated', handleStudentNotesUpdated)
  window.removeEventListener('online', handleConnectionChange)
  window.removeEventListener('offline', handleConnectionChange)
  window.removeEventListener('beforeunload', handleBeforeUnload)
  window.removeEventListener('beforeinstallprompt', handleBeforeInstallPrompt)
  window.removeEventListener('appinstalled', handleAppInstalled)
})
</script>

<template>
  <div :class="embedded ? 'w-full' : 'absolute right-3 top-20 z-40 w-[min(360px,calc(100vw-1.5rem))] rounded-3xl border border-gray-100 bg-white shadow-2xl sm:right-4'">
    <div v-if="showHeader" class="flex items-center justify-between border-b border-gray-100 bg-green-900 px-4 py-3 text-white">
      <div>
        <div class="flex items-center gap-2">
          <p class="text-xs uppercase tracking-[0.2em] text-green-200">Student Dashboard</p>
          <span :class="['rounded-full px-2 py-0.5 text-[10px] font-semibold', isOnline ? 'bg-white/10 text-green-100' : 'bg-amber-200 text-amber-900']">
            {{ isOnline ? 'Online' : 'Offline Mode' }}
          </span>
        </div>
        <h3 class="text-base font-semibold">Hi, {{ user?.name || 'Student' }}</h3>
      </div>
      <button v-if="onClose" class="rounded-full bg-white/10 px-3 py-1 text-xs font-semibold" @click="onClose && onClose()">Close</button>
    </div>

    <div class="flex gap-1 overflow-x-auto border-b border-gray-100 bg-gray-50 px-2 py-2 text-xs font-medium text-gray-600">
      <button class="whitespace-nowrap rounded-full px-3 py-1.5" :class="activeTab === 'home' ? 'bg-white text-green-900 shadow' : ''" @click="activeTab = 'home'">Home</button>
      <button class="whitespace-nowrap rounded-full px-3 py-1.5" :class="activeTab === 'planner' ? 'bg-white text-green-900 shadow' : ''" @click="activeTab = 'planner'">Schedule</button>
      <button class="whitespace-nowrap rounded-full px-3 py-1.5" :class="activeTab === 'notes-storage' ? 'bg-white text-green-900 shadow' : ''" @click="activeTab = 'notes-storage'">Notes</button>
      <button class="whitespace-nowrap rounded-full px-3 py-1.5" :class="activeTab === 'offline' ? 'bg-white text-green-900 shadow' : ''" @click="activeTab = 'offline'">Offline</button>
      <button class="whitespace-nowrap rounded-full px-3 py-1.5" :class="activeTab === 'settings' ? 'bg-white text-green-900 shadow' : ''" @click="activeTab = 'settings'">Settings</button>
    </div>

    <div :class="embedded ? 'px-4 py-3' : 'max-h-[70vh] overflow-y-auto px-4 py-3'">
      <div v-if="isLoading" class="py-10 text-center text-sm text-gray-500">
        {{ isOnline ? 'Loading personalized dashboard...' : 'Loading offline dashboard...' }}
      </div>

      <div v-else-if="activeTab === 'home'" class="space-y-4">
        <div v-if="!isOnline" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
          <p class="font-semibold">Offline Mode</p>
          <p class="mt-1 text-xs leading-relaxed">Cached dashboard data is active. New create actions are queued locally and will sync when the connection returns.</p>
        </div>

        <div class="rounded-2xl border border-green-100 bg-green-50 p-4">
          <div class="flex items-start justify-between gap-3">
            <div>
              <p class="text-xs uppercase tracking-[0.2em] text-green-700">Next Class</p>
              <div v-if="summary.next_class" class="mt-2">
                <p class="text-sm font-semibold text-green-900">{{ summary.next_class.class.subject_name }}</p>
                <p class="text-xs text-green-700">{{ summary.next_class.class.building }} - {{ summary.next_class.class.room }}</p>
                <p class="text-xs text-green-700">Starts at {{ summary.next_class.start_time }}</p>
              </div>
              <p v-else class="mt-2 text-xs text-green-700">No upcoming classes today.</p>
            </div>
            <button v-if="nextClassFacility" class="rounded-full bg-green-900 px-3 py-1 text-[10px] font-semibold text-white" @click="emit('route-to', nextClassFacility.id)">Route</button>
          </div>
        </div>

        <div>
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Today's Schedule</p>
          <div class="mt-2 space-y-2">
            <div v-for="item in summary.today" :key="item.id" class="rounded-xl border border-gray-100 bg-white p-3">
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <p class="text-sm font-semibold text-gray-900">{{ item.class.subject_name }}</p>
                  <p class="text-xs text-gray-500">{{ item.start_time }} - {{ item.end_time }} - {{ item.class.building }} {{ item.class.room }}</p>
                </div>
                <button v-if="getScheduleFacilityId(item)" class="shrink-0 rounded-full bg-green-900 px-3 py-1 text-[10px] font-semibold text-white" @click="emit('route-to', getScheduleFacilityId(item))">Route</button>
              </div>
            </div>
            <p v-if="summary.today.length === 0" class="text-xs text-gray-400">No schedule for today.</p>
          </div>
        </div>

        <div>
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Quick Favorites</p>
          <div class="mt-2 grid grid-cols-2 gap-2">
            <div v-for="favorite in summary.favorites" :key="favorite.id" class="rounded-xl border border-gray-100 bg-white px-3 py-2 text-xs">
              <div class="flex items-center justify-between gap-2">
                <span class="truncate">{{ favorite.label || favorite.facility?.name || 'Favorite' }}</span>
                <button v-if="favorite.facility_id" class="text-[10px] text-green-700" @click="emit('route-to', favorite.facility_id)">Route</button>
              </div>
            </div>
          </div>
        </div>

        <div>
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Reminders</p>
          <div class="mt-2 space-y-2">
            <div v-for="todo in summary.todos" :key="todo.id" class="rounded-xl border border-gray-100 bg-white px-3 py-2 text-xs">
              <p class="font-semibold text-gray-900">{{ todo.title }}</p>
              <p class="text-[10px] text-gray-500">{{ todo.due_at ? `Due ${todo.due_at}` : 'No due date' }}</p>
            </div>
          </div>
        </div>

        <button class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700" @click="printDashboard">Print Dashboard</button>
      </div>

      <div v-else-if="activeTab === 'planner'" class="space-y-4">
        <div class="rounded-2xl border border-gray-100 bg-white p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Classes</p>
          <p class="mt-1 text-xs text-gray-400">Use this area for schedule planning only.</p>
          <div class="mt-3 grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
            <input v-model="classForm.subject_name" class="sm:col-span-2 rounded-lg border border-gray-200 px-3 py-2" placeholder="Subject name" />
            <input v-model="classForm.subject_code" class="rounded-lg border border-gray-200 px-3 py-2" placeholder="Code" />
            
            <!-- Searchable Building Select -->
            <div class="relative">
              <input 
                v-model="buildingSearch" 
                @focus="isBuildingSelectOpen = true"
                @blur="setTimeout(() => isBuildingSelectOpen = false, 200)"
                class="w-full rounded-lg border border-gray-200 px-3 py-2" 
                placeholder="Building (Search...)" 
              />
              <div v-if="isBuildingSelectOpen" class="absolute left-0 right-0 top-full z-10 mt-1 max-h-48 overflow-y-auto rounded-lg border border-gray-100 bg-white shadow-xl">
                <div 
                  v-for="facility in filteredBuildings" 
                  :key="facility.id"
                  @click="selectBuilding(facility)"
                  class="cursor-pointer px-3 py-2 hover:bg-green-50 text-xs flex items-center justify-between"
                >
                  <span>{{ facility.name }}</span>
                  <span class="text-[10px] text-gray-400 capitalize">{{ facility.type }}</span>
                </div>
                <div v-if="filteredBuildings.length === 0" class="px-3 py-2 text-gray-400 text-xs">No matching buildings</div>
              </div>
            </div>

            <input v-model="classForm.room" class="rounded-lg border border-gray-200 px-3 py-2" placeholder="Room" />
            <select v-model="classForm.day_of_week" class="rounded-lg border border-gray-200 px-3 py-2">
              <option v-for="(day, index) in dayLabels" :key="day" :value="index">{{ day }}</option>
            </select>
            <input v-model="classForm.start_time" type="time" class="rounded-lg border border-gray-200 px-3 py-2" />
            <input v-model="classForm.end_time" type="time" class="rounded-lg border border-gray-200 px-3 py-2" />
          </div>
          <button class="mt-3 w-full rounded-lg bg-green-900 px-3 py-2.5 text-sm font-semibold text-white" @click="addClass">Add Class</button>
          <div class="mt-3 space-y-2">
            <div v-for="item in classes" :key="item.id" class="rounded-xl border border-gray-100 bg-gray-50 px-3 py-3 text-xs">
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <p class="font-semibold text-gray-900">{{ item.subject_name }}<span v-if="item.is_pending_offline" class="text-amber-600"> • Pending sync</span></p>
                  <p class="mt-1 text-[11px] text-gray-500">{{ item.building || 'No building selected' }}<span v-if="item.room"> {{ item.room }}</span></p>
                  <p v-if="item.schedules?.[0]" class="mt-1 text-[10px] text-gray-400">{{ dayLabels[item.schedules[0].day_of_week] }} {{ item.schedules[0].start_time }}-{{ item.schedules[0].end_time }}</p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                  <button v-if="getClassFacilityId(item)" class="rounded-full bg-green-900 px-3 py-1 text-[10px] font-semibold text-white" @click="emit('route-to', getClassFacilityId(item))">Route</button>
                  <button class="text-[10px] text-red-600" @click="deleteClass(item.id)">Remove</button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">To-Do</p>
          <div class="mt-3 space-y-2 text-sm">
            <input v-model="todoForm.title" class="w-full rounded-lg border border-gray-200 px-3 py-2" placeholder="Task title" />
            <input v-model="todoForm.due_at" type="datetime-local" class="w-full rounded-lg border border-gray-200 px-3 py-2" />
            <button class="w-full rounded-lg bg-green-900 px-3 py-2.5 text-sm font-semibold text-white" @click="addTodo">Add Task</button>
          </div>
          <div class="mt-3 space-y-2">
            <div v-for="todo in todos" :key="todo.id" class="flex items-center justify-between rounded-xl border border-gray-100 bg-gray-50 px-3 py-2 text-xs">
              <span :class="todo.is_done ? 'line-through text-gray-400' : ''">{{ todo.title }}<span v-if="todo.is_pending_offline" class="text-amber-600"> • Pending sync</span></span>
              <div class="flex gap-2">
                <button class="text-[10px] text-green-700" @click="toggleTodo(todo)">{{ todo.is_done ? 'Undo' : 'Done' }}</button>
                <button class="text-[10px] text-red-600" @click="deleteTodo(todo.id)">Delete</button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div v-else-if="activeTab === 'notes-storage'" class="space-y-4">
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-emerald-700">Notes Storage</p>
          <p class="mt-1 text-xs text-emerald-800">Your notes are stored in your account database and synced to the map.</p>
          <p class="mt-2 text-[11px] text-emerald-900">{{ notes.length }} saved note(s) - {{ favorites.length }} favorite(s)</p>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Add Note</p>
          <div class="mt-3 space-y-2 text-sm">
            <select v-model="noteForm.note_type" class="w-full rounded-lg border border-gray-200 px-3 py-2">
              <option value="text">Text Note</option>
              <option value="checklist">Checklist</option>
            </select>
            <textarea v-if="noteForm.note_type === 'text'" v-model="noteForm.content" class="w-full rounded-lg border border-gray-200 px-3 py-2" rows="3" placeholder="Write your note"></textarea>
            <textarea v-else v-model="noteForm.checklist_raw" class="w-full rounded-lg border border-gray-200 px-3 py-2" rows="3" placeholder="One checklist item per line"></textarea>
            <select v-model="noteForm.facility_id" class="w-full rounded-lg border border-gray-200 px-3 py-2">
              <option :value="null">Link to a facility (optional)</option>
              <option v-for="facility in localFacilities" :key="facility.id" :value="facility.id">{{ facility.name }}</option>
            </select>
            <button class="w-full rounded-lg bg-green-900 px-3 py-2.5 text-sm font-semibold text-white" @click="addNote">Add Note</button>
          </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Saved Notes</p>
          <div class="mt-3 space-y-2">
            <div v-for="note in notes" :key="`note-${note.id}`" class="flex items-start justify-between rounded-xl border border-gray-100 bg-gray-50 px-3 py-2 text-xs">
              <span class="pr-3">{{ note.content || 'Checklist note' }}<span v-if="note.is_pending_offline" class="text-amber-600"> • Pending sync</span></span>
              <div class="flex shrink-0 items-center gap-2">
                <button v-if="getNoteFacilityId(note)" class="rounded-full bg-green-900 px-3 py-1 text-[10px] font-semibold text-white" @click="emit('route-to', getNoteFacilityId(note))">Route</button>
                <button class="text-[10px] text-red-600" @click="deleteNote(note.id)">Delete</button>
              </div>
            </div>
            <p v-if="notes.length === 0" class="text-xs text-gray-400">No notes saved yet.</p>
          </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Favorites</p>
          <div class="mt-3 space-y-2 text-sm">
            <select v-model="favoriteForm.facility_id" class="w-full rounded-lg border border-gray-200 px-3 py-2">
              <option :value="null">Select facility</option>
              <option v-for="facility in localFacilities" :key="facility.id" :value="facility.id">{{ facility.name }}</option>
            </select>
            <input v-model="favoriteForm.label" class="w-full rounded-lg border border-gray-200 px-3 py-2" placeholder="Custom label (optional)" />
            <button class="w-full rounded-lg bg-gray-900 px-3 py-2.5 text-sm font-semibold text-white" @click="addFavorite">Add Favorite</button>
          </div>
          <div class="mt-3 space-y-2">
            <div v-for="favorite in favorites" :key="`favorite-${favorite.id}`" class="flex items-center justify-between rounded-xl border border-gray-100 bg-gray-50 px-3 py-2 text-xs">
              <span>{{ favorite.label || favorite.facility?.name || 'Favorite' }}<span v-if="favorite.is_pending_offline" class="text-amber-600"> • Pending sync</span></span>
              <button class="text-[10px] text-red-600" @click="deleteFavorite(favorite.id)">Remove</button>
            </div>
            <p v-if="favorites.length === 0" class="text-xs text-gray-400">No favorites saved yet.</p>
          </div>
        </div>
      </div>

      <div v-else-if="activeTab === 'offline'" class="space-y-4">
        <div class="rounded-[24px] border border-emerald-100 bg-white p-4 shadow-sm">
          <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Offline Status</p>
          <div class="mt-3 space-y-1 text-sm">
            <p class="flex items-center justify-between gap-3"><span class="text-slate-500">Status:</span><span class="font-semibold text-slate-900">{{ isOnline ? 'Online' : 'Offline Mode' }}</span></p>
            <p class="flex items-center justify-between gap-3"><span class="text-slate-500">Last updated:</span><span class="font-medium text-slate-800">{{ offlineLastUpdatedLabel }}</span></p>
          </div>
          <p class="mt-3 rounded-2xl border border-amber-100 bg-amber-50 px-3 py-2 text-[11px] leading-relaxed text-amber-900">
            {{ isOnline ? 'Your offline pack is ready to use whenever the connection drops.' : 'Offline Mode - Refresh disabled. Reads now come from cached data and queued create actions will sync when internet returns.' }}
          </p>
        </div>

        <div class="rounded-[24px] border border-slate-100 bg-white p-4 shadow-sm">
          <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Offline Downloads</p>
          <div class="mt-4 space-y-3">
            <button class="w-full rounded-xl bg-green-800 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-green-900 disabled:cursor-not-allowed disabled:opacity-50" :disabled="isDownloading || !isOnline" @click="downloadOffline('main')">
              {{ isDownloading ? 'Downloading...' : 'Download Main Campus Map' }}
            </button>
            <button class="w-full rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-950 disabled:cursor-not-allowed disabled:opacity-50" :disabled="isDownloading || !isOnline" @click="downloadOffline('building-maps')">
              {{ isDownloading ? 'Downloading...' : 'Download Building Maps' }}
            </button>
            <button class="w-full rounded-xl border border-emerald-200 bg-white px-4 py-3 text-sm font-semibold text-emerald-900 shadow-sm transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50" :disabled="isDownloading || !isOnline" @click="downloadOffline('schedule-routes')">
              <span v-if="downloadProgress.status">{{ downloadProgress.status }} ({{ downloadProgress.current }}/{{ downloadProgress.total }})</span>
              <span v-else>{{ isDownloading ? 'Downloading...' : 'Download My Schedule Routes' }}</span>
            </button>
            <button v-if="offlineMeta.downloads?.includes('schedule-routes')" 
              class="w-full rounded-xl border border-red-100 bg-red-50 px-4 py-2.5 text-xs font-semibold text-red-700 shadow-sm transition hover:bg-red-100" 
              @click="clearOfflineRoutes"
            >
              Clear Saved Offline Routes
            </button>
          </div>
          <div class="mt-4 rounded-2xl border border-slate-100 bg-slate-50 px-3 py-3 text-xs text-slate-600">
            <p>Status: {{ offlineMeta.hasPack ? 'Ready offline' : 'Not downloaded yet' }}</p>
            <p class="mt-1">Downloads: {{ offlineMeta.downloads?.length ? offlineMeta.downloads.join(', ') : 'None yet' }}</p>
            
            <!-- Optimized Route List -->
            <div v-if="Object.keys(cachedScheduleRoutes).length > 0" class="mt-3 border-t border-slate-200 pt-3">
              <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Optimized for Road Navigation:</p>
              <div class="mt-2 flex flex-wrap gap-1.5">
                <span v-for="(route, id) in cachedScheduleRoutes" :key="id" class="rounded-lg bg-emerald-100/50 px-2 py-1 text-[10px] font-medium text-emerald-800 border border-emerald-200/50">
                  {{ getFacilityName(id) }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <div class="rounded-[24px] border border-slate-100 bg-white p-4 shadow-sm">
          <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Offline Features</p>
          <div class="mt-4 space-y-3 text-sm">
            <div v-for="feature in offlineFeatures" :key="feature.label" class="flex items-center justify-between gap-4 border-b border-slate-100 pb-3 last:border-b-0 last:pb-0">
              <span class="text-slate-800">{{ feature.label }}</span>
              <span :class="feature.status === 'Requires internet' ? 'text-slate-400' : 'text-emerald-700'" class="text-xs font-medium">{{ feature.status }}</span>
            </div>
          </div>
        </div>

        <div class="rounded-[24px] border border-slate-100 bg-white p-4 shadow-sm">
          <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Pending Queue</p>
          <div class="mt-3 rounded-xl border border-gray-100 bg-gray-50 px-3 py-2 text-xs">
            <p>{{ queuedCreateCount }} pending create action(s)</p>
            <p>{{ isSyncingOffline ? 'Sync in progress...' : (isOnline ? 'Ready to sync' : 'Will sync when internet returns') }}</p>
          </div>
          <button class="mt-3 w-full rounded-lg bg-gray-900 px-3 py-2.5 text-sm font-semibold text-white disabled:opacity-50" :disabled="!isOnline || isSyncingOffline || !offlineQueue.length" @click="syncOfflineQueue">
            {{ isSyncingOffline ? 'Syncing...' : 'Sync Offline Queue' }}
          </button>
          <div class="mt-3 space-y-2">
            <div v-for="item in offlineQueue" :key="item.id" class="rounded-xl border border-gray-100 bg-gray-50 px-3 py-2 text-xs">
              <p class="font-semibold text-gray-900">{{ item.type }}</p>
              <p class="text-[10px] text-gray-500">{{ item.created_at }}</p>
            </div>
            <p v-if="offlineQueue.length === 0" class="text-xs text-gray-400">No pending offline actions.</p>
          </div>
        </div>
      </div>

      <div v-else class="space-y-4">
        <div class="rounded-2xl border border-gray-100 bg-white p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Profile</p>
          <div class="mt-3 grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
            <input v-model="profile.name" class="sm:col-span-2 rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-gray-500" disabled />
            <input v-model="profile.email" type="email" class="sm:col-span-2 rounded-lg border border-gray-200 px-3 py-2" placeholder="Notification Email" />
            <input v-model="profile.id_number" class="sm:col-span-2 rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-gray-500" disabled />
            <select v-model="profile.course" class="rounded-lg border border-gray-200 px-3 py-2">
              <option value="">Select program</option>
              <option v-for="program in programs" :key="program" :value="program">{{ program }}</option>
            </select>
            <select v-model="profile.year_level" class="rounded-lg border border-gray-200 px-3 py-2">
              <option value="">Select year level</option>
              <option v-for="year in [1,2,3,4]" :key="year" :value="String(year)">{{ year }}</option>
            </select>
            <select v-model="profile.preferred_theme" class="rounded-lg border border-gray-200 px-3 py-2">
              <option value="light">Light</option>
              <option value="dark">Dark</option>
            </select>
            <select v-model="profile.preferred_language" class="rounded-lg border border-gray-200 px-3 py-2">
              <option value="en">English</option>
              <option value="fil">Filipino</option>
            </select>
            <input type="file" class="sm:col-span-2 text-xs" @change="onAvatarChange" />
          </div>
          <button class="mt-3 w-full rounded-lg bg-green-900 px-3 py-2.5 text-sm font-semibold text-white" @click="saveProfile">Save Profile</button>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Notifications and Offline</p>
          <div class="mt-3 space-y-2 text-xs">
            <label class="flex items-center justify-between"><span>Class reminders</span><input v-model="notifications.class_reminders" type="checkbox" /></label>
            <label class="flex items-center justify-between"><span>Route alerts</span><input v-model="notifications.route_alerts" type="checkbox" /></label>
            <label class="flex items-center justify-between"><span>Campus events</span><input v-model="notifications.campus_events" type="checkbox" /></label>
            <label class="flex items-center justify-between"><span>Emergency alerts</span><input v-model="notifications.emergency_alerts" type="checkbox" /></label>
            <label class="flex items-center justify-between"><span>Weather warnings</span><input v-model="notifications.weather_alerts" type="checkbox" /></label>
          </div>
          <button class="mt-3 w-full rounded-lg bg-gray-900 px-3 py-2.5 text-sm font-semibold text-white" @click="saveNotifications">Save Settings</button>

          <!-- Application Installation -->
          <div class="mt-4 border-t border-gray-100 pt-4">
            <p class="text-xs uppercase tracking-[0.2em] text-gray-500 mb-3">Application Installation</p>
            <div v-if="isInstalled" class="rounded-xl bg-green-50 px-3 py-2 text-[11px] text-green-800 border border-green-100 flex items-center gap-2">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3 w-3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
              Application is already installed
            </div>
            <div v-else class="space-y-2">
              <button 
                @click="installApp"
                class="w-full flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 active:scale-95"
              >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 12 4-4m-4 4-4-4M5 20h14" />
                </svg>
                Install App (PWA)
              </button>
              <a
                href="/download/navigator.apk"
                download
                class="w-full flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-white px-4 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50 active:scale-95"
              >
                Download (.apk)
              </a>
              <p class="text-[10px] text-gray-400 text-center px-1 leading-relaxed">
                If the install pop-up doesn't appear, use your browser menu or download the APK.
              </p>
            </div>
          </div>
          <div class="mt-3 rounded-xl border border-gray-100 bg-gray-50 px-3 py-2 text-xs">
            <p>Status: {{ offlineMeta.hasPack ? 'Ready offline' : 'Not downloaded yet' }}</p>
            <p>Last updated: {{ offlineMeta.lastUpdated || 'Never' }}</p>
          </div>
          <button class="mt-3 w-full rounded-lg border border-green-200 bg-white px-3 py-2.5 text-sm font-semibold text-green-900 disabled:opacity-50" :disabled="isDownloading" @click="downloadOffline">Download Offline Pack</button>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Change Password</p>
          <div class="mt-3 space-y-2 text-sm">
            <input v-model="passwordForm.current_password" type="password" class="w-full rounded-lg border border-gray-200 px-3 py-2" placeholder="Current password" />
            <input v-model="passwordForm.new_password" type="password" class="w-full rounded-lg border border-gray-200 px-3 py-2" placeholder="New password" />
            <input v-model="passwordForm.new_password_confirmation" type="password" class="w-full rounded-lg border border-gray-200 px-3 py-2" placeholder="Confirm new password" />
          </div>
          <button class="mt-3 w-full rounded-lg bg-green-900 px-3 py-2.5 text-sm font-semibold text-white" @click="changePassword">Update Password</button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
:global(.print-dashboard .print-only) {
  display: block;
}
</style>

