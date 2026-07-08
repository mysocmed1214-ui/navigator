<script setup>
import { ref, onMounted, watch, computed, onBeforeUnmount, toRefs } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import {
  MagnifyingGlassIcon,
  XMarkIcon,
  UserCircleIcon,
  MapPinIcon,
  Square3Stack3DIcon,
  ClockIcon,
  InformationCircleIcon,
  CameraIcon,
  MicrophoneIcon,
  SpeakerWaveIcon,
  SpeakerXMarkIcon,
  ChevronDownIcon,
  ChevronUpIcon,
  BuildingOffice2Icon,
  UserIcon,
  ArchiveBoxIcon,
  CalculatorIcon
} from '@heroicons/vue/24/outline'
import axios from 'axios'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import 'leaflet.markercluster'
import 'leaflet.markercluster/dist/MarkerCluster.css'
import 'leaflet.markercluster/dist/MarkerCluster.Default.css'
import { useReactiveStore } from '../../store/reactives/reactive'
import { useToast } from 'vue-toastification'
import { useMapRouting } from '../../composables/useMapRouting'
import { useGuestTracking } from '../../composables/useGuestTracking'
import { useFacilityMarkers } from '../../composables/useFacilityMarkers'
import { useVoiceNavigation } from '../../composables/useVoiceNavigation'
import { useVoiceSearch } from '../../composables/useVoiceSearch'
import { useMapLayers } from '../../composables/useMapLayers'
import { ReCompass3Fill } from '@kalimahapps/vue-icons';
import ARNavigation from '../ar/ARNavigation.vue'
import FeedbackAuthModal from '../modals/FeedbackAuthModal.vue'
import UserPanel from './UserPanel.vue'
import GuestSearchPanel from './GuestSearchPanel.vue'
import GuestWelcomeModal from './GuestWelcomeModal.vue'
import AppButton from '../ui/AppButton.vue'
import AppPanel from '../ui/AppPanel.vue'
import AppEmptyState from '../ui/AppEmptyState.vue'


// Props
const props = defineProps({
  facilities: {
    type: Array,
    default: () => []
  },
  notes: {
    type: Array,
    default: () => []
  },
  polygons: {
    type: Array,
    default: () => []
  }
})

const toast = useToast()
const react = useReactiveStore()
const {
  isSearching,
  showSearchResults,
  showGuestModal,
  isGuestInfoComplete,
  showInstructions,
  isSavingFeedback,
  map,
  searchQuery,
  destinationMarker,
  routePolyline,
  routeInfo,
  privateRoutes,
  guestStep,
  selectedMarker,
  feedback,
  message,
  filteredLocations,
  selectedLocation,
  geoJsonLayers,
  navigationInstructions,
} = toRefs(react)

// Use composables
const routingUtils = useMapRouting()
const tracking = useGuestTracking()
const { 
  addFacilityMarker, 
  displayPolygons, 
  markerTypeIcons, 
  facilityMarkers, 
  polygonLayers,
  highlightFacilityMarker
} = useFacilityMarkers()
const voiceNavigation = useVoiceNavigation()
const voiceSearch = useVoiceSearch()
const { fetchActiveLayers } = useMapLayers(map)
const page = usePage()

const guestInfo = ref({
  id: null,
  nickname: '',
  role: ''
})
const isOffline = ref(typeof navigator !== 'undefined' ? !navigator.onLine : false)
const offlinePack = ref(null)
const sessionCheckInterval = ref(null)
const transportMode = ref('walking')
const lastRouteCalculationPosition = ref(null)
const navigationInstructionsContainer = ref(null)
const isSavingGuestInfo = ref(false)
const isMapInitializing = ref(true)
const isPhotoSectionLoading = ref(false)

const transportModes = [
  { value: 'walking', label: 'Walking', icon: '🚶', speed: 5 },
  { value: 'riding', label: 'Riding', icon: '🚴', speed: 15 },
  { value: 'driving', label: 'Driving', icon: '🚗', speed: 40 }
]

const noteMarkers = ref([])

const guestRoles = [
  { value: 'student', label: 'Student', icon: '🎓' },
  { value: 'faculty', label: 'Faculty', icon: '👨‍🏫' },
  { value: 'visitor', label: 'Visitor', icon: '👤' },
]
const localNotes = ref([])
const localFeedback = ref([])
const facilityPhotos = ref({})
const isDetailsPanelVisible = ref(false)
const isRoutingActive = ref(false)
const selectedPhotoFile = ref(null)
const photoPreviewUrl = ref(null)
const photoCaption = ref('')
const isUploadingPhoto = ref(false)
const noteContent = ref('')
const isSavingNote = ref(false)
const photoInput = ref(null)
const isShowingNoteInput = ref(false)
const isShowingFeedbackInput = ref(false)
const isPhotoGalleryOpen = ref(false)
const currentPhotoIndex = ref(0)
const showAllPhotos = ref(false)
const selectedCategory = ref('All')
const activeBaseLayer = ref('navigation')
const photoFallbackUrl = new URL('../../../assets/logo.png', import.meta.url).href
const showAllSteps = ref(false)
const routeDetails = ref(null)
const activeRoute = ref([])
const activeRouteTurnSteps = ref([])
const shouldAnnounceRouteStart = ref(false)

// AR Navigation state
const isARNavigationActive = ref(false)
const isARMinimized = ref(false)
const showDetailsWhileMinimized = ref(false)
const currentRoutePoints = ref([])
const mapRotation = ref(0)
const isRotating = ref(false)
const isCompassModeActive = ref(false)
const isControlsMinimized = ref(false)
let baseLayerRegistry = null
const compassError = ref(false)
const isRoutePanelMinimized = ref(false)
const markerClusterGroup = ref(null)
const FACILITY_LABEL_MIN_ZOOM = 18

const updateFacilityLabelVisibility = () => {
  if (!map.value) return

  const mapEl = map.value.getContainer?.() || document.getElementById('map')
  if (!mapEl) return

  mapEl.classList.toggle('facility-labels-visible', map.value.getZoom() >= FACILITY_LABEL_MIN_ZOOM)
}

// Auth Modal state
const showAuthModal = ref(false)
const authModalRole = ref('student') // 'student' | 'faculty' | 'visitor'
const pendingFeedback = ref(null)

const STORAGE_TYPE = 'localStorage'
const OFFLINE_PACK_KEY = 'offline_pack_v1'
const OFFLINE_SCHEDULE_ROUTES_KEY = 'offline_schedule_routes_v1'
const OFFLINE_FAVORITE_ROUTES_KEY = 'offline_favorite_routes_v1'
const OFFLINE_ROUTE_CACHE_ORIGIN_KEY = 'offline_route_cache_origin_v1'
const LAST_ONLINE_POSITION_KEY = 'last_online_position_v1'
const OFFLINE_DOWNLOAD_ORIGIN_KEY = 'offline_download_origin_v1'
const ACTIVE_ROUTE_KEY = 'active_route_v1'

const readOfflinePack = () => {
  try {
    const raw = localStorage.getItem(OFFLINE_PACK_KEY)
    offlinePack.value = raw ? JSON.parse(raw) : null
  } catch {
    offlinePack.value = null
  }
}

const sourceFacilities = computed(() =>
  isOffline.value && Array.isArray(offlinePack.value?.facilities)
    ? offlinePack.value.facilities
    : props.facilities
)

const sourcePolygons = computed(() =>
  isOffline.value && Array.isArray(offlinePack.value?.polygons)
    ? offlinePack.value.polygons
    : props.polygons
)

const sourceNotes = computed(() =>
  isOffline.value && Array.isArray(offlinePack.value?.map_notes)
    ? offlinePack.value.map_notes
    : props.notes
)

const hydrateFeedback = () => {
  const aggregated = []

  if (Array.isArray(sourceFacilities.value)) {
    sourceFacilities.value.forEach(facility => {
      const markerFeedbacks = facility?.marker?.feedbacks
      if (Array.isArray(markerFeedbacks)) {
        markerFeedbacks.forEach(feedbackItem => {
          if (feedbackItem) {
            aggregated.push(feedbackItem)
          }
        })
      }
    })
  }

  localFeedback.value = aggregated
}

const hydratePhotos = () => {
  const mapping = {}

  if (Array.isArray(sourceFacilities.value)) {
    sourceFacilities.value.forEach(facility => {
      if (!facility || !facility.id) {
        return
      }

      mapping[facility.id] = Array.isArray(facility.photos)
        ? [...facility.photos]
        : []
    })
  }

  facilityPhotos.value = mapping
}

hydrateFeedback()
hydratePhotos()

const fetchFacilityPhotos = async (facilityId) => {
  if (!facilityId) {
    return
  }

  isPhotoSectionLoading.value = true

  try {
    const response = await axios.get(`/pub/facilities/${facilityId}/photos`)
    facilityPhotos.value = {
      ...facilityPhotos.value,
      [facilityId]: Array.isArray(response.data?.photos) ? response.data.photos : []
    }
  } catch (error) {
    console.error('Error fetching facility photos:', error)
  } finally {
    isPhotoSectionLoading.value = false
  }
}

watch(sourceNotes, (newNotes) => {
  localNotes.value = Array.isArray(newNotes) ? [...newNotes] : []
}, { deep: true })

watch(sourceFacilities, () => {
  hydrateFeedback()
  hydratePhotos()
}, { deep: true })

const currentFacilityId = computed(() => selectedLocation.value?.id ?? null)
const currentMarkerId = computed(() => selectedLocation.value?.marker_id ?? selectedLocation.value?.marker?.id ?? null)

const currentFacilityPhotos = computed(() => {
  if (!currentFacilityId.value) {
    return []
  }

  const allPhotos = facilityPhotos.value[currentFacilityId.value] || []

  // Show only first 2 photos unless "Show All" is clicked
  if (!showAllPhotos.value && allPhotos.length > 2) {
    return allPhotos.slice(0, 2)
  }

  return allPhotos
})

const allFacilityPhotos = computed(() => {
  if (!currentFacilityId.value) {
    return []
  }
  return facilityPhotos.value[currentFacilityId.value] || []
})

const displayedPhotosCount = computed(() => {
  if (!currentFacilityId.value) {
    return { displayed: 0, total: 0 }
  }

  const allPhotos = facilityPhotos.value[currentFacilityId.value] || []
  return {
    displayed: currentFacilityPhotos.value.length,
    total: allPhotos.length
  }
})

const nextNavigationInstruction = computed(() => navigationInstructions.value?.[0] ?? null)

const readJsonStorage = (key, fallback) => {
  try {
    const raw = localStorage.getItem(key)
    return raw ? JSON.parse(raw) : fallback
  } catch {
    return fallback
  }
}

const writeJsonStorage = (key, value) => {
  localStorage.setItem(key, JSON.stringify(value))
}

const getCachedOfflineRoute = (targetFacilityId) => {
  if (!targetFacilityId) return null

  const scheduleRoutes = readJsonStorage(OFFLINE_SCHEDULE_ROUTES_KEY, {})
  const favoriteRoutes = readJsonStorage(OFFLINE_FAVORITE_ROUTES_KEY, {})
  const userPos = tracking.userLocation.value

  // 1. Identify all matching variants for this target
  const variants = []
  
  // Check for specialized keys created during download
  Object.keys(scheduleRoutes).forEach(key => {
    if (key === targetFacilityId || 
        key === `direct_${targetFacilityId}` || 
        key.endsWith(`_to_${targetFacilityId}`)) {
      variants.push(scheduleRoutes[key])
    }
  })

  // 2. Fallbacks
  if (favoriteRoutes[targetFacilityId]) {
    variants.push(favoriteRoutes[targetFacilityId])
  }

  if (!variants.length) return null

  // 3. Selection Logic
  if (userPos) {
    // Sort all available road-paths by how close they are to user's current position
    variants.sort((a, b) => {
      const distA = routingUtils.calculateDistance(userPos.lat, userPos.lng, a.points[0].lat, a.points[0].lng)
      const distB = routingUtils.calculateDistance(userPos.lat, userPos.lng, b.points[0].lat, b.points[0].lng)
      return distA - distB
    })
  }

  // Pick the road-path whose starting point is closest to the user
  return variants[0] || null
}

const cacheOfflineRoute = (facilityId, routePoints) => {
  if (!facilityId || !Array.isArray(routePoints) || !routePoints.length || isOffline.value) {
    return
  }

  const payload = {
    facilityId,
    points: routePoints,
    updatedAt: new Date().toISOString(),
  }

  const scheduleRoutes = readJsonStorage(OFFLINE_SCHEDULE_ROUTES_KEY, {})
  const favoriteRoutes = readJsonStorage(OFFLINE_FAVORITE_ROUTES_KEY, {})

  scheduleRoutes[facilityId] = payload
  favoriteRoutes[facilityId] = payload

  writeJsonStorage(OFFLINE_SCHEDULE_ROUTES_KEY, scheduleRoutes)
  writeJsonStorage(OFFLINE_FAVORITE_ROUTES_KEY, favoriteRoutes)

  if (tracking.userLocation.value) {
    writeJsonStorage(OFFLINE_ROUTE_CACHE_ORIGIN_KEY, {
      lat: tracking.userLocation.value.lat,
      lng: tracking.userLocation.value.lng,
      updatedAt: new Date().toISOString(),
    })
  }
}

const buildOfflineCampusFallbackRoute = (userPos, destPos) => {
  if (!privateRoutes.value?.features?.length) {
    return null
  }

  const campusGraph = routingUtils.buildCampusGraph(privateRoutes.value.features)

  if (!campusGraph.size) {
    return null
  }

  const startNodeId = routingUtils.findNearestNode(userPos, campusGraph, 50000)
  const goalNodeId = routingUtils.findNearestNode(destPos, campusGraph, 50000)

  if (!startNodeId || !goalNodeId) {
    return null
  }

  const startNode = campusGraph.get(startNodeId)
  const goalNode = campusGraph.get(goalNodeId)
  const privateRoute = routingUtils.findPathAStar(startNodeId, goalNodeId, campusGraph)

  if (!startNode || !goalNode || !privateRoute?.length) {
    return null
  }

  const route = []
  const pushPoint = (point) => {
    if (!Number.isFinite(point?.lat) || !Number.isFinite(point?.lng)) {
      return
    }

    const lastPoint = route[route.length - 1]
    if (!lastPoint || lastPoint.lat !== point.lat || lastPoint.lng !== point.lng) {
      route.push(point)
    }
  }

  pushPoint(userPos)
  pushPoint({ lat: startNode.lat, lng: startNode.lng })
  privateRoute.forEach(pushPoint)
  pushPoint({ lat: goalNode.lat, lng: goalNode.lng })
  pushPoint(destPos)

  return route.length >= 2 ? route : null
}

const appendRoutePoint = (route, point) => {
  if (!Number.isFinite(point?.lat) || !Number.isFinite(point?.lng)) {
    return
  }

  const lastPoint = route[route.length - 1]
  if (
    !lastPoint ||
    routingUtils.calculateDistance(lastPoint.lat, lastPoint.lng, point.lat, point.lng) > 0.5
  ) {
    route.push(point)
  }
}

const mergeRouteSegments = (...segments) => {
  const route = []

  segments.forEach(segment => {
    if (!Array.isArray(segment)) return
    segment.forEach(point => appendRoutePoint(route, point))
  })

  return route
}

const findNearestCustomRouteStart = (point, graph, maxDistance = 150) => {
  let nearest = null
  let minDistance = Infinity

  for (const [nodeId, node] of graph.entries()) {
    const distance = routingUtils.calculateDistance(point.lat, point.lng, node.lat, node.lng)
    const isRouteStart = node.neighbors.length <= 1

    if (isRouteStart && distance < minDistance && distance <= maxDistance) {
      minDistance = distance
      nearest = { id: nodeId, lat: node.lat, lng: node.lng, distance }
    }
  }

  if (nearest) {
    return nearest
  }

  const fallbackNodeId = routingUtils.findNearestNode(point, graph, maxDistance)
  const fallbackNode = fallbackNodeId ? graph.get(fallbackNodeId) : null

  return fallbackNode
    ? { id: fallbackNodeId, lat: fallbackNode.lat, lng: fallbackNode.lng, distance: null }
    : null
}

const getFeatureRoutePoints = (feature) => {
  const coordinates = feature?.geometry?.coordinates
  if (!Array.isArray(coordinates) || coordinates.length < 2) {
    return []
  }

  return coordinates
    .map(([lng, lat]) => ({
      lat: Number(lat),
      lng: Number(lng)
    }))
    .filter(point => Number.isFinite(point.lat) && Number.isFinite(point.lng))
}

const getNormalizedFeatureRoutePoints = (feature) => {
  const points = getFeatureRoutePoints(feature)
  if (points.length < 2) {
    return []
  }

  const startMeta = {
    lat: Number(feature?.properties?.start_lat),
    lng: Number(feature?.properties?.start_lng)
  }
  const endMeta = {
    lat: Number(feature?.properties?.end_lat),
    lng: Number(feature?.properties?.end_lng)
  }

  if (
    !Number.isFinite(startMeta.lat) ||
    !Number.isFinite(startMeta.lng) ||
    !Number.isFinite(endMeta.lat) ||
    !Number.isFinite(endMeta.lng)
  ) {
    return points
  }

  const firstPoint = points[0]
  const lastPoint = points[points.length - 1]
  const forwardScore =
    routingUtils.calculateDistance(firstPoint.lat, firstPoint.lng, startMeta.lat, startMeta.lng) +
    routingUtils.calculateDistance(lastPoint.lat, lastPoint.lng, endMeta.lat, endMeta.lng)
  const reverseScore =
    routingUtils.calculateDistance(firstPoint.lat, firstPoint.lng, endMeta.lat, endMeta.lng) +
    routingUtils.calculateDistance(lastPoint.lat, lastPoint.lng, startMeta.lat, startMeta.lng)

  return reverseScore < forwardScore ? [...points].reverse() : points
}

const buildConnectorCandidates = (point, feature) => {
  const orderedPoints = getNormalizedFeatureRoutePoints(feature)
  if (orderedPoints.length < 2) {
    return []
  }

  const startPoint = orderedPoints[0]
  const endPoint = orderedPoints[orderedPoints.length - 1]

  return [
    {
      featureId: feature.properties?.id ?? null,
      anchorPoint: startPoint,
      oppositePoint: endPoint,
      routePoints: orderedPoints,
      anchorDistance: routingUtils.calculateDistance(point.lat, point.lng, startPoint.lat, startPoint.lng)
    },
    {
      featureId: feature.properties?.id ?? null,
      anchorPoint: endPoint,
      oppositePoint: startPoint,
      routePoints: [...orderedPoints].reverse(),
      anchorDistance: routingUtils.calculateDistance(point.lat, point.lng, endPoint.lat, endPoint.lng)
    }
  ]
}

const findBestOriginConnector = (userPoint, features, threshold = 120) => {
  const candidates = []

  features.forEach(feature => {
    if (feature?.geometry?.type !== 'LineString') {
      return
    }

    buildConnectorCandidates(userPoint, feature).forEach(candidate => {
      if (candidate.anchorDistance <= threshold) {
        candidates.push(candidate)
      }
    })
  })

  if (!candidates.length) {
    return null
  }

  candidates.sort((a, b) => a.anchorDistance - b.anchorDistance)
  const best = candidates[0]

  return {
    featureId: best.featureId,
    exitPoint: best.oppositePoint,
    routeHead: mergeRouteSegments([userPoint, best.anchorPoint], best.routePoints)
  }
}

const findBestDestinationConnector = (destPoint, features, threshold = 120) => {
  const candidates = []

  features.forEach(feature => {
    if (feature?.geometry?.type !== 'LineString') {
      return
    }

    buildConnectorCandidates(destPoint, feature).forEach(candidate => {
      if (candidate.anchorDistance <= threshold) {
        candidates.push(candidate)
      }
    })
  })

  if (!candidates.length) {
    return null
  }

  candidates.sort((a, b) => a.anchorDistance - b.anchorDistance)
  const best = candidates[0]

  return {
    featureId: best.featureId,
    entryPoint: best.oppositePoint,
    routeTail: mergeRouteSegments(best.routePoints, [destPoint])
  }
}

const buildOrderedCustomFeatureRoute = (userPos, destPos, feature) => {
  const featurePoints = getFeatureRoutePoints(feature)
  if (featurePoints.length < 2) {
    return null
  }

  const forwardStart = featurePoints[0]
  const forwardEnd = featurePoints[featurePoints.length - 1]
  const destinationToForwardEnd = routingUtils.calculateDistance(
    destPos.lat,
    destPos.lng,
    forwardEnd.lat,
    forwardEnd.lng
  )
  const destinationToReverseEnd = routingUtils.calculateDistance(
    destPos.lat,
    destPos.lng,
    forwardStart.lat,
    forwardStart.lng
  )

  const candidates = [
    {
      orderedPoints: featurePoints,
      startPoint: forwardStart,
      endPoint: forwardEnd,
      destinationDistance: destinationToForwardEnd
    },
    {
      orderedPoints: [...featurePoints].reverse(),
      startPoint: forwardEnd,
      endPoint: forwardStart,
      destinationDistance: destinationToReverseEnd
    }
  ]

  let bestRoute = null
  let bestDistance = Infinity

  candidates.forEach(({ orderedPoints, startPoint, endPoint, destinationDistance }) => {
    const fullRoute = mergeRouteSegments([userPos, startPoint], orderedPoints, [destPos])
    const totalDistance =
      routingUtils.calculateDistance(userPos.lat, userPos.lng, startPoint.lat, startPoint.lng) +
      routingUtils.calculateRouteDistance(orderedPoints) +
      destinationDistance

    if (totalDistance < bestDistance) {
      bestDistance = totalDistance
      bestRoute = fullRoute
    }
  })

  return bestRoute?.length ? bestRoute : null
}

const buildBestCustomFeatureRoute = (userPos, destPos, features, threshold = 120) => {
  if (!Array.isArray(features) || !features.length) {
    return null
  }

  const candidates = []

  features.forEach(feature => {
    if (feature?.geometry?.type !== 'LineString') {
      return
    }

    const nearest = routingUtils.getNearestPointOnLine(destPos, feature.geometry.coordinates)
    if (!nearest || nearest.distance > threshold) {
      return
    }

    const route = buildOrderedCustomFeatureRoute(userPos, destPos, feature)
    if (!route?.length) {
      return
    }

    candidates.push({
      featureId: feature.properties?.id ?? null,
      distance: routingUtils.calculateRouteDistance(route),
      route
    })
  })

  if (!candidates.length) {
    return null
  }

  candidates.sort((a, b) => a.distance - b.distance)
  return candidates[0].route
}

const buildReadablePopupContent = (location, address) => `
  <div id="popup-${location.id}" style="padding:14px 14px 12px;min-width:230px;font-family:system-ui,sans-serif;background:#ffffff;">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
      <div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#ecfdf5,#dcfce7);border:1px solid #bbf7d0;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;">${location.icon}</div>
      <div style="min-width:0;">
        <div style="font-size:9px;font-weight:800;color:#15803d;text-transform:uppercase;letter-spacing:0.14em;margin-bottom:2px;">Campus Facility</div>
        <strong style="font-size:13px;font-weight:700;color:#0f172a;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${location.name}</strong>
      </div>
    </div>
    <p class="popup-address" style="font-size:11px;color:#475569;margin:0 0 10px;line-height:1.5;">${address}</p>
    <button
      onclick="window.dispatchEvent(new CustomEvent('open-facility-panel', { detail: ${location.id} }))"
      style="width:100%;background:#15803d;color:white;border:none;padding:9px 12px;border-radius:10px;font-size:11.5px;font-weight:700;cursor:pointer;letter-spacing:0.02em;box-shadow:0 6px 16px rgba(21,128,61,0.18);transition:opacity 0.15s;"
      onmouseover="this.style.opacity='0.9'"
      onmouseout="this.style.opacity='1'"
    >
      View Details
    </button>
  </div>
`

const getPhotoUrl = (photo) => {
  if (photo?.url) {
    return photo.url
  }

  return photoFallbackUrl
}

const handlePhotoError = (event) => {
  const target = event?.target
  if (!target || target.dataset.fallbackApplied === 'true') {
    return
  }

  target.dataset.fallbackApplied = 'true'
  target.src = photoFallbackUrl
}

const currentFacilityNotes = computed(() => {
  if (!currentMarkerId.value) {
    return []
  }

  return localNotes.value.filter(note => note.marker_id === currentMarkerId.value)
})

const currentAuthUserId = computed(() => page.props.auth?.user?.id ?? null)

const isOwnedByCurrentViewer = (note) => {
  if (!note) {
    return false
  }

  if (currentAuthUserId.value && note.user_id === currentAuthUserId.value) {
    return true
  }

  return !!guestInfo.value.id && note.guest_id === guestInfo.value.id
}

const currentFacilityFeedback = computed(() => {
  if (!currentMarkerId.value) {
    return []
  }

  return localFeedback.value.filter(entry => entry.marker_id === currentMarkerId.value)
})

const parsedFloorDirectory = computed(() => {
  const desc = selectedLocation.value?.description || '';
  // Check if it follows the [Floor] • Office pattern or just has bullets
  if (!desc.includes('•') && !desc.includes('[') && !desc.includes('·')) return null;

  const sections = [];
  
  // Pattern 1: [Floor Name] • Office 1 • Office 2
  if (desc.includes('[')) {
    const parts = desc.split('[');
    parts.forEach(part => {
      if (part.includes(']')) {
        const [floor, officeList] = part.split(']');
        const offices = officeList
          .split(/[•·]|&bull;/)
          .map(o => o.trim())
          .filter(o => o.length > 0);
        
        if (floor.trim() || offices.length > 0) {
          sections.push({
            floor: floor.trim() || 'General',
            offices: offices
          });
        }
      }
    });
  } 
  // Pattern 2: Floor Name • Office 1 • Office 2 (First part is floor)
  else {
    const offices = desc.split(/[•·]|&bull;/).map(o => o.trim()).filter(Boolean);
    if (offices.length > 1) {
      sections.push({
        floor: offices[0],
        offices: offices.slice(1)
      });
    }
  }

  return sections.length > 0 ? sections : null;
})

const debounce = (func, delay) => {
  let timeoutId
  return (...args) => {
    clearTimeout(timeoutId)
    timeoutId = setTimeout(() => func(...args), delay)
  }
}

const getAcronym = (text) => {
  if (!text) return ''
  const skipWords = ['and', 'of', 'the', 'for', 'in', 'on', 'at', 'with', '&', 'to'];
  return text
    .split(/\s+/)
    .filter(word => !skipWords.includes(word.toLowerCase()))
    .map(word => word[0])
    .join('')
    .toUpperCase()
}

const syncGuestIdentity = async () => {
    const user = page.props.auth?.user
    const storageKey = 'guestInfo'
    const saved = sessionStorage.getItem(storageKey)
    let currentGuest = saved ? JSON.parse(saved) : null
    
    // If authenticated, we MUST sync with the authenticated identity
    if (user) {
        // If session is empty or identity (name/role) differs, force a sync
        if (!currentGuest || currentGuest.nickname !== user.name) {
            console.log(`🔄 Syncing identity for ${user.name}...`)
            try {
                const response = await axios.post('/guests', {
                    name: user.name,
                    role: user.role || 'student',
                    user_id: user.id
                })
                
                const data = response.data
                const syncedData = {
                    id: data.id,
                    nickname: user.name,
                    role: data.role,
                    expiresAt: Date.now() + (24 * 60 * 60 * 1000)
                }
                
                sessionStorage.setItem(storageKey, JSON.stringify(syncedData))
                guestInfo.value = syncedData
                isGuestInfoComplete.value = true
                showGuestModal.value = false
            } catch (error) {
                console.error('Failed to sync authenticated guest identity:', error)
            }
        }
    }
}

const logSearchToBackend = async (query) => {
  if (!query.trim() || !guestInfo.value.id) return
  try {
    await axios.post('/search-logs', {
      guest_id: guestInfo.value.id,
      query: query.trim(),
      search_at: new Date().toISOString(),
    })
    console.log('Search logged successfully')
  } catch (error) {
    console.error('Failed to log search:', error)
  }
}

const debouncedLogSearch = debounce(logSearchToBackend, 500)

// Watch for navigation instructions updates and scroll to top
watch(navigationInstructions, () => {
  if (navigationInstructionsContainer.value) {
    // Scroll to top when instructions update
    navigationInstructionsContainer.value.scrollTop = 0
  }
}, { deep: true })

watch(searchQuery, (query) => {
  if (query.length > 0) {
    debouncedLogSearch(query)
    selectedCategory.value = 'All'
  }

  if (query.length > 0) {
    isSearching.value = true
      filteredLocations.value = locations.value.filter(loc => {
        const queryLower = query.toLowerCase()
        const nameLower = (loc.name || '').toLowerCase()
        const acronym = getAcronym(loc.name)
        
        return nameLower.includes(queryLower) ||
          acronym.includes(query.toUpperCase()) ||
          (loc.department && loc.department.toLowerCase().includes(queryLower)) ||
          (loc.description && loc.description.toLowerCase().includes(queryLower)) ||
          (loc.floor_number && loc.floor_number.toLowerCase().includes(queryLower)) ||
          (loc.category && loc.category.toLowerCase().includes(queryLower))
      })
    showSearchResults.value = true
  } else {
    showSearchResults.value = false
    filteredLocations.value = []
  }
  isSearching.value = false
})

watch(selectedCategory, (category) => {
  if (category !== 'All') {
    searchQuery.value = ''
    isSearching.value = true
    filteredLocations.value = locations.value.filter(loc => 
      loc.category && loc.category.toLowerCase() === category.toLowerCase()
    )
    showSearchResults.value = true
  } else if (!searchQuery.value) {
    showSearchResults.value = false
    filteredLocations.value = []
  }
  isSearching.value = false
})

const categories = computed(() => {
  const cats = new Set(locations.value.map(loc => loc.category).filter(Boolean))
  return ['All', ...Array.from(cats).sort()]
})

const startSessionChecker = () => {
  sessionCheckInterval.value = setInterval(() => {
    const savedGuestInfo = sessionStorage.getItem('guestInfo')
    if (savedGuestInfo) {
      try {
        const parsed = JSON.parse(savedGuestInfo)
        if (parsed.expiresAt && Date.now() > parsed.expiresAt) {
          console.log('⏱️ Session expired, reloading page...')
          clearSessionAndReload()
        }
      } catch (error) {
        console.error('Error checking session:', error)
        clearSessionAndReload()
      }
    }
  }, 60000)
}

const clearSessionAndReload = () => {
  sessionStorage.removeItem('guestInfo')
  window.location.reload()
}

const loadGuestInfoFromSession = () => {
  const savedGuestInfo = sessionStorage.getItem('guestInfo')
  if (savedGuestInfo) {
    try {
      const parsed = JSON.parse(savedGuestInfo)
      if (parsed.expiresAt && Date.now() > parsed.expiresAt) {
        console.log('⏱️ Session expired, clearing stored data')
        sessionStorage.removeItem('guestInfo')
        return false
      }
      guestInfo.value = parsed
      isGuestInfoComplete.value = true
      showGuestModal.value = false
      startSessionChecker()
      return true
    } catch (error) {
      console.error('Error parsing guest info:', error)
      sessionStorage.removeItem('guestInfo')
    }
  }
  return false
}

const locations = computed(() => {
  if (!sourceFacilities.value || !Array.isArray(sourceFacilities.value)) {
    console.warn('No facilities data')
    return []
  }

  return sourceFacilities.value
    .filter(facility => {
      const hasValidMarker = facility &&
        facility.marker &&
        facility.marker.longitude !== null &&
        facility.marker.latitude !== null &&
        !isNaN(parseFloat(facility.marker.longitude)) &&
        !isNaN(parseFloat(facility.marker.latitude))

      if (!hasValidMarker) {
        // console.warn('Skipping facility with invalid marker:', facility)
      }
      return hasValidMarker
    })
    .map(facility => {
      try {
        const markerType = facility.marker?.type?.toLowerCase() || 'default'
        return {
          id: facility.id,
          marker_id: facility.marker.id,
          name: facility.name || 'Unnamed Facility',
          lng: parseFloat(facility.marker.longitude),
          lat: parseFloat(facility.marker.latitude),
          department: facility.marker?.type || 'Unknown',
          markerType: markerType,
          category: facility.category || 'General',
          description: facility.description || '',
          floor_number: facility.floor_number ? String(facility.floor_number) : 'Not specified',
          status: facility.status || 'Not specified',
          hours: facility.hours || 'Not specified',
          icon: markerTypeIcons[markerType] || markerTypeIcons.default,
          marker: facility.marker,
          photos: Array.isArray(facility.photos) ? facility.photos : [],
          feedbacks: facility.marker?.feedbacks || [],
        }
      } catch (error) {
        console.error('Error processing facility:', facility, error)
        return null
      }
    })
    .filter(location => location !== null)
})

const goToStep2 = () => {
  if (!guestInfo.value.nickname.trim()) {
    toast.error('Please enter your nickname')
    return
  }
  guestStep.value = 2
}

const backToStep1 = () => {
  guestStep.value = 1
}

// Handle role selection:
//  student & faculty → open auth modal (allowlist verification)
//  visitor           → open auth modal (quick register, no ID)
const handleRoleSelection = (roleValue) => {
  guestInfo.value.role = roleValue
}

const continueWithSelectedRole = () => {
  if (!guestInfo.value.role) {
    toast.error('Please select your role first')
    return
  }

  authModalRole.value = guestInfo.value.role
  showGuestModal.value = false
  showAuthModal.value = true
}

const saveGuestInfo = async () => {
  if (!guestInfo.value.nickname || !guestInfo.value.role) {
    toast.error('Please complete all steps')
    return
  }

  isSavingGuestInfo.value = true

  try {
    const response = await axios.post('/guests', {
      name: guestInfo.value.nickname,
      role: guestInfo.value.role,
    })

    const data = response.data
    guestInfo.value.id = data.id

    const guestData = {
      ...guestInfo.value,
      expiresAt: Date.now() + (24 * 60 * 60 * 1000)
    }

    sessionStorage.setItem('guestInfo', JSON.stringify(guestData))
    isGuestInfoComplete.value = true
    showGuestModal.value = false

    toast.success(`Welcome, ${guestInfo.value.nickname}!`)
    startSessionChecker()

    if (!map.value) {
      await initializeMap()
    } else {
      if (tracking.userLocation.value) {
        tracking.updateUserMarker(guestInfo.value, map.value, handleLocationUpdate)
      } else {
        tracking.startTracking(guestInfo.value, map.value, handleLocationUpdate)
      }
    }
  } catch (error) {
    console.error('Error saving guest info:', error)
    toast.error(error.response?.data?.message || 'Failed to save guest information')
  } finally {
    isSavingGuestInfo.value = false
  }
}

const calculateETA = (distanceMeters) => {
  const currentMode = transportModes.find(m => m.value === transportMode.value)
  const speedKmH = currentMode ? currentMode.speed : 5
  const speedMS = speedKmH * 1000 / 3600
  const timeSeconds = distanceMeters / speedMS
  const timeMinutes = Math.ceil(timeSeconds / 60)

  const now = new Date()
  const eta = new Date(now.getTime() + timeSeconds * 1000)

  return {
    minutes: timeMinutes,
    arrivalTime: eta.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })
  }
}

const generateInstructions = (route, isPrivatePath) => {
  return routingUtils.generateEnhancedInstructions(route, isPrivatePath)
}

const buildVoiceTurnSteps = (route) => {
  if (!Array.isArray(route) || route.length < 3) {
    return []
  }

  const steps = []
  let cumulativeDistance = 0

  for (let i = 1; i < route.length - 1; i++) {
    cumulativeDistance += routingUtils.calculateDistance(
      route[i - 1].lat,
      route[i - 1].lng,
      route[i].lat,
      route[i].lng
    )

    const turnAngle = routingUtils.calculateTurnAngle(route[i - 1], route[i], route[i + 1])

    if (Math.abs(turnAngle) > 20) {
      const instruction = routingUtils.getTurnInstruction(turnAngle)
      steps.push({
        index: i,
        cumulativeDistance,
        text: instruction.text,
        icon: instruction.icon
      })
    }
  }

  return steps
}

const getUpcomingVoiceStep = (userLocation) => {
  if (!userLocation || activeRoute.value.length < 2) {
    return null
  }

  let nearestIndex = 0
  let nearestDistance = Infinity

  activeRoute.value.forEach((point, index) => {
    const pointDistance = routingUtils.calculateDistance(
      userLocation.lat,
      userLocation.lng,
      point.lat,
      point.lng
    )

    if (pointDistance < nearestDistance) {
      nearestDistance = pointDistance
      nearestIndex = index
    }
  })

  let distanceToDestination = nearestDistance
  for (let i = nearestIndex; i < activeRoute.value.length - 1; i++) {
    distanceToDestination += routingUtils.calculateDistance(
      activeRoute.value[i].lat,
      activeRoute.value[i].lng,
      activeRoute.value[i + 1].lat,
      activeRoute.value[i + 1].lng
    )
  }

  const nextTurn = activeRouteTurnSteps.value.find(step => step.index > nearestIndex)

  if (!nextTurn) {
    return {
      distanceToDestination,
      distanceToNextTurn: null,
      nextTurnInstruction: null
    }
  }

  let distanceToNextTurn = nearestDistance
  for (let i = nearestIndex; i < nextTurn.index; i++) {
    distanceToNextTurn += routingUtils.calculateDistance(
      activeRoute.value[i].lat,
      activeRoute.value[i].lng,
      activeRoute.value[i + 1].lat,
      activeRoute.value[i + 1].lng
    )
  }

  return {
    distanceToDestination,
    distanceToNextTurn,
    nextTurnInstruction: {
      text: nextTurn.text,
      icon: nextTurn.icon
    }
  }
}

const findVoiceSearchMatches = (query) => {
  const normalizedQuery = query.trim().toLowerCase()

  if (!normalizedQuery) {
    return []
  }

  return locations.value.filter(location =>
    location.name?.toLowerCase().includes(normalizedQuery) ||
    location.department?.toLowerCase().includes(normalizedQuery) ||
    location.description?.toLowerCase().includes(normalizedQuery) ||
    location.category?.toLowerCase().includes(normalizedQuery)
  )
}

const handleVoiceSearch = () => {
  const started = voiceSearch.startListening(
    (cleanedTranscript, rawTranscript) => {
      const finalQuery = cleanedTranscript?.trim() || rawTranscript?.trim() || ''

      if (!finalQuery) {
        toast.info('No destination heard. Please try again.')
        return
      }

      searchQuery.value = finalQuery
      selectedCategory.value = 'All'

      const matches = findVoiceSearchMatches(finalQuery)

      if (matches.length === 1) {
        toast.success(`Navigating to ${matches[0].name}`)
        shouldAnnounceRouteStart.value = true
        selectSearchResult(matches[0])
        return
      }

      if (matches.length > 1) {
        toast.info(`Found ${matches.length} matches for "${finalQuery}"`)
        return
      }

      toast.info(`No facility matched "${finalQuery}"`)
    },
    (error) => {
      if (error?.error === 'not-allowed' || error?.error === 'service-not-allowed') {
        toast.error('Microphone permission was denied.')
        return
      }

      toast.error('Voice search is not available on this browser.')
    }
  )

  if (started) {
    toast.info('Listening... say a destination name.')
  }
}

const openLocationPanel = (location, { centerOnMap = true } = {}) => {
  if (!location) {
    return
  }

  const isSameLocation = selectedLocation.value && selectedLocation.value.id === location.id

  selectedMarker.value = location
  selectedLocation.value = location
  isDetailsPanelVisible.value = true

  if (!isSameLocation) {
    feedback.value = ''
    noteContent.value = ''
    isShowingNoteInput.value = false
    clearPhotoSelection()
    showAllPhotos.value = false // Reset photo display

    // Load notes from localStorage/sessionStorage for this facility
    const storage = STORAGE_TYPE === 'localStorage' ? localStorage : sessionStorage
    const storageKey = `facility_notes_${location.id}`
    const storedNotes = storage.getItem(storageKey)

    if (storedNotes) {
      try {
        const parsedNotes = JSON.parse(storedNotes)
        const now = Date.now()

        // Filter out expired notes
        const validNotes = parsedNotes.filter(note => {
          if (note.expiresAt && note.expiresAt < now) {
            return false // Expired
          }
          return true
        })

        // Save back without expired notes
        if (validNotes.length !== parsedNotes.length) {
          storage.setItem(storageKey, JSON.stringify(validNotes))
        }

        // Merge valid notes with local notes
        const storageNoteIds = new Set(validNotes.map(n => n.id))
        const otherNotes = localNotes.value.filter(n => !storageNoteIds.has(n.id))
        localNotes.value = [...validNotes, ...otherNotes]
      } catch (e) {
        console.warn('Error parsing stored notes:', e)
      }
    }
  }

  if (location.id) {
    fetchFacilityPhotos(location.id)
  }

  if (centerOnMap && map.value) {
    try {
      map.value.panTo([location.lat, location.lng], { animate: true })
    } catch (error) {
      console.warn('Failed to pan to location:', error)
    }
  }
}

const closeFacilityPanel = () => {
  selectedLocation.value = null
  isDetailsPanelVisible.value = false
  searchQuery.value = ''
  showSearchResults.value = false
}

const startRouteToSelected = () => {
  if (!selectedLocation.value || !map.value) {
    toast.error('Select a destination first')
    return
  }

  shouldAnnounceRouteStart.value = true
  createRoute(L.latLng(selectedLocation.value.lat, selectedLocation.value.lng), selectedLocation.value)
}

const createRoute = async (clickLatLng, location = null, routeColor = null) => {
  if (!tracking.userLocation.value) {
    toast.error('Waiting for GPS location...')
    return
  }

  if (location) {
    const isNewSelection = !selectedLocation.value || selectedLocation.value.id !== location.id
    if (isNewSelection || !isDetailsPanelVisible.value) {
      openLocationPanel(location, { centerOnMap: false })
    }
  } else {
    isDetailsPanelVisible.value = false
    selectedLocation.value = null
  }

  // Clear existing route safely
  if (routePolyline.value && map.value) {
    try {
      if (map.value.hasLayer(routePolyline.value)) {
        map.value.removeLayer(routePolyline.value)
      }
    } catch (e) {
      console.warn('Error removing route polyline:', e)
    }
    routePolyline.value = null
  }
  if (destinationMarker.value && map.value) {
    try {
      if (map.value.hasLayer(destinationMarker.value)) {
        map.value.removeLayer(destinationMarker.value)
      }
    } catch (e) {
      console.warn('Error removing destination marker:', e)
    }
    destinationMarker.value = null
  }
  if (map.value) {
    map.value.closePopup()
  }

  const userPos = { lat: tracking.userLocation.value.lat, lng: tracking.userLocation.value.lng }
  const destPos = { lat: clickLatLng.lat, lng: clickLatLng.lng }
  const originConnector = findBestOriginConnector(userPos, privateRoutes.value?.features || [], 120)
  const destinationConnector = findBestDestinationConnector(destPos, privateRoutes.value?.features || [], 120)
  const routingStartPos = originConnector?.exitPoint || userPos
  const routingDestPos = destinationConnector?.entryPoint || destPos
  const finalizeRoute = (mainRoute = []) => mergeRouteSegments(
    originConnector?.routeHead || [],
    mainRoute,
    destinationConnector?.routeTail || []
  )

  // Store the position where we're calculating this route from
  lastRouteCalculationPosition.value = { lat: userPos.lat, lng: userPos.lng }

  console.log('Calculating optimal route...')

  if (isOffline.value) {
    const cachedRoute = location?.id ? getCachedOfflineRoute(location.id) : null

    if (cachedRoute?.points?.length) {
      drawRouteOnMap(cachedRoute.points, 'public', false, routeColor || '#2563EB')
      toast.info('Using cached offline route')
      return
    }

    const campusFallbackRoute = buildOfflineCampusFallbackRoute(routingStartPos, routingDestPos)
    if (campusFallbackRoute?.length) {
      drawRouteOnMap(finalizeRoute(campusFallbackRoute), 'private', true, routeColor)
      toast.info('Using campus offline route')
      return
    }

    drawRouteOnMap(finalizeRoute([routingStartPos, routingDestPos]), 'direct', false, routeColor)
    toast.info('Using direct offline fallback')
    return
  }

  // Check if user clicked ON a campus path (within 30m)
  if (privateRoutes.value && privateRoutes.value.features) {
    const clickedLineString = routingUtils.findClickedLineString(routingDestPos, privateRoutes.value.features, 30)

    if (clickedLineString) {
      console.log('User clicked on a campus path! Using hybrid route...')

      const lineCoords = clickedLineString.feature.geometry.coordinates
      const nearestPoint = clickedLineString.point

      // Get the entry point of the LineString
      const lineStart = {
        lat: lineCoords[0][1],
        lng: lineCoords[0][0]
      }

      // Step 1: Public route from user to campus path start
      const publicToLine = await routingUtils.getPublicRoute(routingStartPos, lineStart, transportMode.value)
      let fullRoute = []

      if (publicToLine && publicToLine.length > 0) {
        fullRoute = [...publicToLine]
      } else {
        fullRoute = [routingStartPos, lineStart]
      }

      // Step 2: Follow the campus path to the clicked point
      for (let i = 0; i <= nearestPoint.index; i++) {
        const [lng, lat] = lineCoords[i]
        fullRoute.push({ lat, lng })
      }

      drawRouteOnMap(finalizeRoute(fullRoute), 'hybrid', true, routeColor)
      console.log('Hybrid route to campus path completed')
      return
    }
  }

  // If no private routes available, use public route only
  if (!privateRoutes.value || !privateRoutes.value.features || privateRoutes.value.features.length === 0) {
    console.warn('No campus paths available, using public route only')
    const publicRoute = await routingUtils.getPublicRoute(routingStartPos, routingDestPos, transportMode.value)
    if (publicRoute) {
      drawRouteOnMap(finalizeRoute(publicRoute), 'public', false, routeColor)
    } else {
      drawRouteOnMap(finalizeRoute([routingStartPos, routingDestPos]), 'direct', false, routeColor)
    }
    return
  }

  // Build campus graph from private routes
  const campusGraph = routingUtils.buildCampusGraph(privateRoutes.value.features)

  if (campusGraph.size === 0) {
    console.warn('Campus graph is empty, using public route only')
    const publicRoute = await routingUtils.getPublicRoute(routingStartPos, routingDestPos, transportMode.value)
    if (publicRoute) {
      drawRouteOnMap(finalizeRoute(publicRoute), 'public', false, routeColor)
    } else {
      drawRouteOnMap(finalizeRoute([routingStartPos, routingDestPos]), 'direct', false, routeColor)
    }
    return
  }

  const orderedCustomFeatureRoute = buildBestCustomFeatureRoute(
    routingStartPos,
    routingDestPos,
    privateRoutes.value.features,
    120
  )

  if (orderedCustomFeatureRoute?.length) {
    console.log('Using ordered custom route feature')
    drawRouteOnMap(finalizeRoute(orderedCustomFeatureRoute), 'private', true, routeColor)
    return
  }

  // Calculate all possible route options
  const routeOptions = []

  // Option 1: Public route only
  try {
    const publicRoute = await routingUtils.getPublicRoute(routingStartPos, routingDestPos, transportMode.value)
    if (publicRoute && publicRoute.length > 0) {
      const distance = routingUtils.calculateRouteDistance(publicRoute)
      routeOptions.push({
        type: 'public',
        route: publicRoute,
        distance: distance,
        isPrivate: false
      })
      console.log(`Public route: ${Math.round(distance)}m`)
    }
  } catch (error) {
    console.error('Public route error:', error)
  }

  // Option 2: Private campus route (if both points are near campus)
  try {
    const routeStart = findNearestCustomRouteStart(routingStartPos, campusGraph, 150)
    const goalNodeId = routingUtils.findNearestNode(routingDestPos, campusGraph, 100)

    if (routeStart && goalNodeId) {
      const startNodeId = routeStart.id
      console.log(`🔍 Trying A* from ${startNodeId} to ${goalNodeId}`)
      const privatePath = routingUtils.findPathAStar(routeStart.id, goalNodeId, campusGraph)

      if (privatePath && privatePath.length > 0) {
        const privateRoute = mergeRouteSegments(
          [routingStartPos, { lat: routeStart.lat, lng: routeStart.lng }],
          privatePath,
          [routingDestPos]
        )
        const distance = routingUtils.calculateRouteDistance(privateRoute)
        routeOptions.push({
          type: 'private',
          route: privateRoute,
          distance: distance,
          isPrivate: true
        })
        console.log(`Campus route: ${Math.round(distance)}m`)
      }
    }
  } catch (error) {
    console.error('Campus route error:', error)
  }

  // Option 3: Hybrid routes (public to campus entrance + private path)
  try {
    const routeStart = findNearestCustomRouteStart(routingStartPos, campusGraph, 250)

    if (routeStart) {
      const entrancePos = { lat: routeStart.lat, lng: routeStart.lng }
      const publicToEntrance = await routingUtils.getPublicRoute(routingStartPos, entrancePos, transportMode.value)

      if (publicToEntrance && publicToEntrance.length > 0) {
        const goalNodeId = routingUtils.findNearestNode(routingDestPos, campusGraph, 100)

        if (goalNodeId) {
          const privatePath = routingUtils.findPathAStar(routeStart.id, goalNodeId, campusGraph)

          if (privatePath && privatePath.length > 0) {
            const hybridRoute = mergeRouteSegments(publicToEntrance, privatePath, [routingDestPos])
            const distance = routingUtils.calculateRouteDistance(hybridRoute)
            routeOptions.push({
              type: 'hybrid',
              route: hybridRoute,
              distance: distance,
              isPrivate: true
            })
            console.log(`Hybrid route: ${Math.round(distance)}m`)
          }
        }
      }
    }
  } catch (error) {
    console.error('Hybrid route error:', error)
  }

  // Select the best route (shortest distance), but prioritize road-following routes over direct ones
  if (routeOptions.length === 0) {
    console.warn('All routing failed, using direct line fallback')
    drawRouteOnMap(finalizeRoute([routingStartPos, routingDestPos]), 'direct', false)
    return
  }

  // Prefer custom campus paths over public-road shortcuts when a valid campus route exists.
  const campusRoutes = routeOptions.filter(r => r.isPrivate)
  const roadRoutes = routeOptions.filter(r => r.type !== 'direct')
  const finalOptions = campusRoutes.length > 0
    ? campusRoutes
    : roadRoutes.length > 0
      ? roadRoutes
      : routeOptions

  const bestRoute = finalOptions.reduce((best, current) =>
    current.distance < best.distance ? current : best
  )

  console.log(`Selected: ${bestRoute.type.toUpperCase()} route (${Math.round(bestRoute.distance)}m)`)
  drawRouteOnMap(finalizeRoute(bestRoute.route), bestRoute.type, bestRoute.isPrivate)
}

const drawRouteOnMap = (route, routeType, isPrivatePath, routeColor = null) => {
  if (!map.value) {
    console.warn('Cannot draw route: map not initialized')
    return
  }

  // Remove old route layers safely before adding new ones
  if (routePolyline.value) {
    try {
      if (routePolyline.value.shadowLayer && map.value.hasLayer(routePolyline.value.shadowLayer)) {
        map.value.removeLayer(routePolyline.value.shadowLayer)
      }
      if (map.value.hasLayer(routePolyline.value)) {
        map.value.removeLayer(routePolyline.value)
      }
    } catch (e) {
      console.warn('Error removing old route polyline:', e)
    }
    routePolyline.value = null
  }

  if (destinationMarker.value) {
    try {
      if (map.value.hasLayer(destinationMarker.value)) {
        map.value.removeLayer(destinationMarker.value)
      }
    } catch (e) {
      console.warn('Error removing old destination marker:', e)
    }
    destinationMarker.value = null
  }

  const routeCoords = route.map(p => [p.lat, p.lng])

  const routeColors = {
    public: '#4CAF50',
    private: '#FF6B6B',
    hybrid: '#2196F3',
    direct: '#9E9E9E'
  }

  // Use database color if provided, otherwise use type-based color
  const finalColor = routeColor || routeColors[routeType] || '#9E9E9E'

  routePolyline.value = L.polyline(routeCoords, {
    color: finalColor,
    weight: 10, // Thicker for premium look
    opacity: 0.9,
    smoothFactor: 1.2,
    lineCap: 'round',
    lineJoin: 'round',
    className: 'map-route-line-main'
  }).addTo(map.value)

  // Add a "shadow" glow effect using another polyline
  const routeShadow = L.polyline(routeCoords, {
    color: finalColor,
    weight: 18,
    opacity: 0.2,
    smoothFactor: 1.2,
    lineCap: 'round',
    lineJoin: 'round',
    interactive: false
  }).addTo(map.value)

  // Store shadow with main line for combined removal
  routePolyline.value.shadowLayer = routeShadow

  isRoutingActive.value = true
  isDetailsPanelVisible.value = false // Auto-close details panel to declutter screen during navigation

  // Destination marker removed - using facility marker instead

  const totalDistance = routingUtils.calculateRouteDistance(route)
  const distanceText = totalDistance > 1000
    ? `${(totalDistance / 1000).toFixed(2)} km`
    : `${Math.round(totalDistance)} m`

  const eta = calculateETA(totalDistance)

  const routeLabels = {
    public: '🟢 Public Roads',
    private: '🔴 Campus Path',
    hybrid: '🔵 Public → Campus',
    direct: '⚪ Direct Line'
  }

  const currentMode = transportModes.find(m => m.value === transportMode.value)
  routeInfo.value = `${routeLabels[routeType]}\n${currentMode.icon} ${currentMode.label}\n📏 ${distanceText}\n⏱️ ${eta.minutes} min\n🕐 Arrive at ${eta.arrivalTime}`
  routeDetails.value = {
    arrivalTime: eta.arrivalTime,
    duration: eta.minutes,
    distance: distanceText
  }
  activeRoute.value = route
  if (selectedLocation.value?.id) {
    cacheOfflineRoute(selectedLocation.value.id, route)
    writeJsonStorage(ACTIVE_ROUTE_KEY, {
      facilityId: selectedLocation.value.id,
      points: route,
      updatedAt: new Date().toISOString(),
    })
  }
  activeRouteTurnSteps.value = buildVoiceTurnSteps(route)

  // Generate updated navigation instructions (use original route array with {lat, lng} objects)
  navigationInstructions.value = generateInstructions(route, isPrivatePath)
  showInstructions.value = true

  voiceNavigation.prepareForRoute({ preserveStart: !shouldAnnounceRouteStart.value })

  if (shouldAnnounceRouteStart.value) {
    const firstTurnText = activeRouteTurnSteps.value[0]?.text || navigationInstructions.value[0]?.text || ''
    voiceNavigation.announceStart(distanceText, eta.minutes, eta.arrivalTime, firstTurnText)
    shouldAnnounceRouteStart.value = false
  }

  // Generate updated navigation instructions

  // Fit bounds to the new route with safeguards
  try {
    if (routePolyline.value && map.value.hasLayer(routePolyline.value)) {
      map.value.fitBounds(routePolyline.value.getBounds(), { padding: [120, 120], maxZoom: 17, animate: true })
    }
  } catch (error) {
    console.warn('Error fitting bounds:', error)
  }

  toast.success(`Route via ${routeLabels[routeType]}`)
}

// AR Navigation Functions
const startARNavigation = () => {
  if (!routePolyline.value) {
    toast.error('Please create a route first')
    return
  }
  
  if (!selectedLocation.value) {
    toast.error('No destination selected')
    return
  }
  
  // Convert polyline to route points for AR
  const routeLatLngs = routePolyline.value.getLatLngs()

  const allPoints = routeLatLngs.map(latlng => ({
    lat: latlng.lat,
    lng: latlng.lng
  }))

  currentRoutePoints.value = allPoints
  
  isARMinimized.value = false
  isARNavigationActive.value = true
}

const handleARStarted = () => {
  toast.success('AR Navigation activated! Point your camera around.')
}

const handleARStopped = () => {
  isARMinimized.value = false
  isARNavigationActive.value = false
  toast.info('Returned to map view')
}

const handleDestinationReached = () => {
  toast.success('🎉 You have arrived at your destination!')
  
  // Optional: Auto-exit AR after 3 seconds
  setTimeout(() => {
    isARMinimized.value = false
    isARNavigationActive.value = false
  }, 3000)
}

const loadAllNotesFromStorage = () => {
  // Load notes from all facilities in localStorage/sessionStorage
  const storage = STORAGE_TYPE === 'localStorage' ? localStorage : sessionStorage
  const allNotes = []
  const now = Date.now()

  // Iterate through all storage keys
  for (let i = 0; i < storage.length; i++) {
    const key = storage.key(i)
    if (key && key.startsWith('facility_notes_')) {
      try {
        const notesData = storage.getItem(key)
        if (notesData) {
          const notes = JSON.parse(notesData)
          // Filter out expired notes
          const validNotes = notes.filter(note => {
            if (note.expiresAt && note.expiresAt < now) {
              return false // Expired
            }
            return true
          })

          // Update storage if we filtered out expired notes
          if (validNotes.length !== notes.length) {
            storage.setItem(key, JSON.stringify(validNotes))
          }

          allNotes.push(...validNotes)
        }
      } catch (e) {
        console.warn(`Error parsing notes from ${key}:`, e)
      }
    }
  }

  const existingStudentNotes = localNotes.value.filter(note => note?.user_id)
  const mergedById = new Map()
  ;[...allNotes, ...existingStudentNotes].forEach((note) => {
    if (!note?.id) return
    mergedById.set(note.id, note)
  })
  localNotes.value = Array.from(mergedById.values())
  console.log(`📝 Loaded ${allNotes.length} notes from ${STORAGE_TYPE}`)
}

// Jump to user's current GPS location
const jumpToMyLocation = () => {
  if (!map.value) {
    toast.error('Map not initialized')
    return
  }

  if (!tracking.userLocation.value) {
    toast.error('GPS location not available yet')
    return
  }

  const { lat, lng } = tracking.userLocation.value

  map.value.flyTo([lat, lng], 18, {
    animate: true,
    duration: 1.5
  })

  toast.success('Centered on your location')

  // Open popup if marker exists
  if (tracking.userMarker.value) {
    setTimeout(() => {
      tracking.userMarker.value.openPopup()
      setTimeout(() => tracking.userMarker.value.closePopup(), 2000)
    }, 1500)
  }
}

const deleteNote = async (noteId) => {
  try {
    const storage = STORAGE_TYPE === 'localStorage' ? localStorage : sessionStorage

    // Find the note to get its facility ID
    const noteToDelete = localNotes.value.find(n => n.id === noteId)
    if (!noteToDelete) {
    //   toast.error('Note not found')
      return
    }

    if (noteToDelete.user_id && currentAuthUserId.value && noteToDelete.user_id === currentAuthUserId.value) {
      await axios.delete(`/student/notes/${noteId}`)

      const noteMarkerIndex = noteMarkers.value.findIndex(nm => nm.noteId === noteId)
      if (noteMarkerIndex !== -1 && map.value) {
        const marker = noteMarkers.value[noteMarkerIndex].marker
        if (marker && map.value.hasLayer(marker)) {
          map.value.removeLayer(marker)
        }
        noteMarkers.value.splice(noteMarkerIndex, 1)
      }

      localNotes.value = localNotes.value.filter(note => note.id !== noteId)
      window.dispatchEvent(new CustomEvent('student-notes-updated'))
      toast.success('Note deleted')
      return
    }

    // Get the facility associated with this note's marker
    let removedFromStorage = false
    const facility = locations.value.find(loc => loc.marker_id === noteToDelete.marker_id)
    if (facility) {
      const storageKey = `facility_notes_${facility.id}`
      const existingNotesData = storage.getItem(storageKey)

      if (existingNotesData) {
        let notesArray = JSON.parse(existingNotesData)
        const filtered = notesArray.filter(note => note.id !== noteId)
        if (filtered.length !== notesArray.length) {
          if (filtered.length === 0) {
            storage.removeItem(storageKey)
          } else {
            storage.setItem(storageKey, JSON.stringify(filtered))
          }
          removedFromStorage = true
        }
      }
    }

    if (!removedFromStorage) {
      for (let i = 0; i < storage.length; i++) {
        const key = storage.key(i)
        if (!key || !key.startsWith('facility_notes_')) continue
        try {
          const data = storage.getItem(key)
          if (!data) continue
          let notesArr = JSON.parse(data)
          const filtered = notesArr.filter(n => n.id !== noteId)
          if (filtered.length !== notesArr.length) {
            if (filtered.length === 0) {
              storage.removeItem(key)
            } else {
              storage.setItem(key, JSON.stringify(filtered))
            }
            removedFromStorage = true
            break
          }
        } catch (e) {
          console.warn('Error checking storage key for note deletion:', key, e)
        }
      }
    }

    // Remove from map - ensure safe removal
    const noteMarkerIndex = noteMarkers.value.findIndex(nm => nm.noteId === noteId)
    if (noteMarkerIndex !== -1 && map.value) {
      const marker = noteMarkers.value[noteMarkerIndex].marker
      if (marker) {
        try {
          // Remove all event listeners first
          marker.off()
          // Remove from map if it's still there
          if (map.value.hasLayer(marker)) {
            map.value.removeLayer(marker)
          }
        } catch (e) {
          console.warn('Error removing note marker:', e)
        }
      }
      noteMarkers.value.splice(noteMarkerIndex, 1)
    }

    // Remove from local state (this will trigger the watch and redisplay)
    localNotes.value = localNotes.value.filter(note => note.id !== noteId)

    if (removedFromStorage) {
      toast.success('Note deleted')
    } else {
      toast.warning('Note removed from view but not found in storage')
    }
  } catch (error) {
    console.error('Error deleting note:', error)
    // toast.error('Failed to delete note')
  }
}

const openNoteDestination = (note) => {
  if (!note?.marker_id) {
    return
  }

  const facility = locations.value.find(location => location.marker_id === note.marker_id)
  if (!facility) {
    toast.error('Destination for this note was not found')
    return
  }

  openLocationPanel(facility)

  if (!tracking.userLocation.value) {
    toast.info(`Opened ${facility.name}. Turn on GPS to start navigation.`)
    return
  }

  shouldAnnounceRouteStart.value = true
  createRoute(L.latLng(facility.lat, facility.lng), facility)
}

const saveNote = async () => {
  if (!noteContent.value.trim()) {
    toast.error('Please enter a note before saving')
    return
  }

  if (!page.props.auth?.user) {
    authModalRole.value = guestInfo.value.role || 'student'
    showAuthModal.value = true
    toast.info('Please log in to save notes to your student dashboard.')
    return
  }

  if (!selectedLocation.value) {
    toast.error('Select a destination to attach the note')
    return
  }

  isSavingNote.value = true

  try {
    await axios.post('/student/notes', {
      note_type: 'text',
      content: noteContent.value.trim(),
      facility_id: selectedLocation.value.id,
      marker_id: selectedLocation.value.marker_id,
    })
    await loadStudentNotes()
    window.dispatchEvent(new CustomEvent('student-notes-updated'))
    isShowingNoteInput.value = false
    noteContent.value = ''
    toast.success('Note saved')
    debouncedDisplayNotes()
  } catch (error) {
    console.error('Error saving note:', error)
    toast.error('Failed to save note')
  } finally {
    isSavingNote.value = false
  }
}

const handlePhotoSelected = (event) => {
  const file = event?.target?.files?.[0]

  if (!file) {
    return
  }

  if (photoPreviewUrl.value) {
    URL.revokeObjectURL(photoPreviewUrl.value)
  }

  selectedPhotoFile.value = file
  photoPreviewUrl.value = URL.createObjectURL(file)

  if (event?.target) {
    event.target.value = ''
  }
}

const clearPhotoSelection = () => {
  if (photoPreviewUrl.value) {
    URL.revokeObjectURL(photoPreviewUrl.value)
  }

  selectedPhotoFile.value = null
  photoPreviewUrl.value = null
  photoCaption.value = ''

  if (photoInput.value) {
    photoInput.value.value = ''
  }
}

const openNoteInput = () => {
  if (!page.props.auth?.user) {
    authModalRole.value = guestInfo.value.role || 'student'
    showAuthModal.value = true
    toast.info('Please log in to add notes.')
    return
  }
  noteContent.value = ''
  isShowingNoteInput.value = true
}

const uploadPhoto = async () => {
  if (!selectedLocation.value) {
    toast.error('Select a destination before uploading photos')
    return
  }

  if (!guestInfo.value.id) {
    toast.error('Guest information not found')
    return
  }

  if (!selectedPhotoFile.value) {
    toast.error('Choose a photo to upload')
    return
  }

  isUploadingPhoto.value = true

  try {
    const formData = new FormData()
    formData.append('photo', selectedPhotoFile.value)
    formData.append('guest_id', guestInfo.value.id)
    if (photoCaption.value.trim()) {
      formData.append('caption', photoCaption.value.trim())
    }

    const response = await axios.post(`/pub/facilities/${selectedLocation.value.id}/photos`, formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })

    const uploadedPhoto = response.data.photo
    const facilityId = selectedLocation.value.id
    facilityPhotos.value = {
      ...facilityPhotos.value,
      [facilityId]: [uploadedPhoto, ...(facilityPhotos.value[facilityId] || [])]
    }

    toast.success(response.data.message || 'Photo uploaded successfully!')
    clearPhotoSelection()
  } catch (error) {
    console.error('Error uploading photo:', error)
    toast.error('Failed to upload photo')
  } finally {
    isUploadingPhoto.value = false
  }
}

const triggerPhotoPicker = () => {
  if (photoInput.value) {
    photoInput.value.click()
  }
}

const formatTimestamp = (value) => {
  if (!value) {
    return ''
  }

  try {
    return new Date(value).toLocaleString('en-US', {
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    })
  } catch (error) {
    console.warn('Failed to format timestamp:', error)
    return value
  }
}

const displayNotesOnMap = () => {
  // Notes are now displayed as permanent bubbles using separate markers
  // This avoids all tooltip animation issues during zoom
  if (!map.value || !map.value._loaded || !Array.isArray(facilityMarkers.value)) {
    console.warn('displayNotesOnMap: Map or markers not ready')
    return
  }

  if (!guestInfo.value?.id && !currentAuthUserId.value) {
    console.warn('displayNotesOnMap: Viewer identity not available')
    return
  }

  if (isZoomInProgress || map.value._animatingZoom || map.value._isZooming) {
    console.warn('displayNotesOnMap: BLOCKED - Zoom in progress!')
    // Don't retry automatically - let zoomend handler trigger it
    return
  }

  // Extra safety: Wait a tick to ensure any pending zoom animations are complete
  if (map.value._zoom !== map.value.getZoom()) {
    console.warn('displayNotesOnMap: Zoom level mismatch, delaying...')
    setTimeout(() => displayNotesOnMap(), 300)
    return
  }

//   console.log('displayNotesOnMap: Starting (safe to proceed)')

  // First, remove all existing note markers safely
  noteMarkers.value.forEach(nm => {
    if (nm.marker && map.value) {
      try {
        // Remove all event listeners
        nm.marker.off()
        // Remove from map only if it's still there
        if (map.value.hasLayer(nm.marker)) {
          map.value.removeLayer(nm.marker)
        }
      } catch (e) {
        console.warn('Error removing note marker:', e)
      }
    }
  })
  noteMarkers.value = []

  // Create new note markers for each facility with a note
  facilityMarkers.value.forEach((marker, index) => {
    const location = locations.value[index]
    if (!location) return

    // Find user's note for this facility
    const userNote = localNotes.value.find(note =>
      note.marker_id === location.marker_id &&
      isOwnedByCurrentViewer(note)
    )

    if (userNote) {
      try {
        // Escape HTML to prevent XSS
        const escapeHtml = (text) => {
          const div = document.createElement('div')
          div.textContent = text
          return div.innerHTML
        }

        // Create note bubble HTML using CSS classes defined in the style section
        const noteBubbleHTML = `
          <div class="note-bubble-container" data-note-id="${userNote.id}">
            <div class="note-bubble-header">
              <div class="note-bubble-meta">
                <span class="note-bubble-label">Pinned note</span>
                <span class="note-bubble-title">${escapeHtml(location.name)}</span>
                <span class="note-bubble-time">${formatTimestamp(userNote.created_at)}</span>
              </div>
              <button
                class="note-bubble-delete"
                title="Delete note"
                data-note-id="${userNote.id}"
              >
                <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
                  <path d="M9 3L3 9M3 3L9 9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
              </button>
            </div>
            <button
              type="button"
              class="note-bubble-action"
              title="Open this location and navigate"
              data-note-id="${userNote.id}"
            >
              <div class="note-bubble-kicker">Tap to open destination</div>
              <div class="note-bubble-content">${escapeHtml(userNote.content)}</div>
            </button>
            <div class="note-bubble-arrow"></div>
          </div>
        `

        // Create a custom DivIcon for the note bubble
        const noteBubbleIcon = L.divIcon({
          className: 'note-bubble-marker',
          html: noteBubbleHTML,
          iconSize: [248, 'auto'],
          iconAnchor: [124, 78] // Center horizontally, position above marker
        })

        // SAFETY CHECK: Verify map is still valid and not zooming before adding marker
        if (!map.value || isZoomInProgress || map.value._animatingZoom) {
          console.warn(`Aborting note marker creation for ${location.name} - zoom in progress`)
          return
        }

        const noteMarker = L.marker([location.lat, location.lng], {
          icon: noteBubbleIcon,
          interactive: true,
          zIndexOffset: 1000,
          bubblingMouseEvents: true
        })

        // Add to map with error handling
        try {
          noteMarker.addTo(map.value)
        } catch (addError) {
          console.error(`Failed to add note marker to map:`, addError)
          return
        }

        // Store reference to note marker
        noteMarkers.value.push({
          noteId: userNote.id,
          marker: noteMarker,
          facilityMarkerId: location.marker_id
        })

        // Add click handler for delete button after marker is added to map
        setTimeout(() => {
          const deleteBtn = document.querySelector(`.note-bubble-delete[data-note-id="${userNote.id}"]`)
          if (deleteBtn) {
            deleteBtn.addEventListener('click', (e) => {
              e.stopPropagation()
              deleteNote(userNote.id)
            })
          }

          const noteAction = document.querySelector(`.note-bubble-action[data-note-id="${userNote.id}"]`)
          if (noteAction) {
            noteAction.addEventListener('click', (e) => {
              e.stopPropagation()
              openNoteDestination(userNote)
            })
          }
        }, 150)

      } catch (error) {
        console.error(`❌ Error creating note marker for ${location.name}:`, error)
      }
    }
  })

// Notes created on map
}

// Debounce timer for note display to prevent rapid updates during zoom
let noteDisplayTimeout = null
let isZoomInProgress = false // Track zoom state globally

const debouncedDisplayNotes = () => {
  // Skip if zoom is in progress
  if (isZoomInProgress) {
    console.warn('debouncedDisplayNotes: Skipping due to zoom in progress')
    return
  }

  if (noteDisplayTimeout) {
    clearTimeout(noteDisplayTimeout)
  }
  noteDisplayTimeout = setTimeout(() => {
    // Double-check zoom state before executing
    if (!isZoomInProgress && map.value && !map.value._animatingZoom) {
      displayNotesOnMap()
    }
  }, 250) // Increased delay to 250ms
}

watch(localNotes, () => {
  if (map.value && !isZoomInProgress) {
    debouncedDisplayNotes()
  }
}, { deep: true })

// Re-trigger note display once guestInfo becomes available.
// This handles the race where notes were loaded before guestInfo.id was set.
watch(() => guestInfo.value.id, (newId) => {
  if (newId && map.value && localNotes.value.length > 0) {
    debouncedDisplayNotes()
  }
})

watch(() => currentAuthUserId.value, (newId) => {
  if (newId) {
    loadStudentNotes()
  }
})

watch(sourcePolygons, () => {
  if (map.value) {
    displayPolygons(sourcePolygons.value, map.value)
  }
}, { deep: true, immediate: false })

// Toggle polygon visibility based on map mode
watch(activeBaseLayer, (newLayer) => {
  if (!map.value || !polygonLayers.value) return
  if (newLayer === 'satellite') {
    polygonLayers.value.forEach(layer => map.value.hasLayer(layer) && map.value.removeLayer(layer))
  } else {
    polygonLayers.value.forEach(layer => !map.value.hasLayer(layer) && layer.addTo(map.value))
  }
})

const loadPrivateRoutes = async () => {
  if (isOffline.value && offlinePack.value?.routes) {
    privateRoutes.value = {
      type: 'FeatureCollection',
      features: offlinePack.value.routes.map((route) => {
        let geometry = null
        
        // Handle standard GeoJSON geometry if present
        if (route.geometry) {
          geometry = typeof route.geometry === 'string' ? JSON.parse(route.geometry) : route.geometry
        } 
        // Convert path_data (array of points) to GeoJSON LineString if geometry is missing
        else if (route.path_data) {
          const points = typeof route.path_data === 'string' ? JSON.parse(route.path_data) : route.path_data
          if (Array.isArray(points) && points.length > 1) {
            geometry = {
              type: 'LineString',
              coordinates: points.map(p => [
                Number(p.lng ?? p.longitude), 
                Number(p.lat ?? p.latitude)
              ])
            }
          }
        }

        return {
          type: 'Feature',
          geometry,
          properties: {
            ...route,
            color: route.color || route.properties?.color,
          },
        }
      }).filter((feature) => feature.geometry?.type === 'LineString'),
    }

    if (map.value) {
      refreshPrivateRoutesOnMap()
    }
    
    console.log(`[Offline Navigation] Loaded ${privateRoutes.value.features.length} road segments into memory`)
    return
  }

  try {
    const response = await axios.get('/routes/export/geojson-pub', {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })

    privateRoutes.value = response.data

    if (map.value) {
      refreshPrivateRoutesOnMap()
    }
    console.log('Loaded routes from database:', privateRoutes.value)
  } catch (error) {
    console.error('Error loading routes from database:', error)
    toast.error('Failed to load campus paths')
  }
}

const refreshPrivateRoutesOnMap = () => {
  if (!map.value || !privateRoutes.value || !privateRoutes.value.features) {
    console.warn('Cannot refresh private routes: Map or data not ready')
    return
  }

  // Remove existing route layers
  geoJsonLayers.value.forEach(layer => {
    if (map.value && map.value.hasLayer && map.value.hasLayer(layer)) {
      try {
        map.value.removeLayer(layer)
      } catch (error) {
        console.warn('Error removing route layer:', error)
      }
    }
  })
  geoJsonLayers.value = []

  // Add new route layers with database color
  privateRoutes.value.features.forEach((feature) => {
    if (feature.geometry && feature.geometry.type === 'LineString') {
      const routeColor = feature.properties?.color || '#FF6B6B'

      const layer = L.geoJSON(feature, {
        style: {
          color: routeColor,
          weight: 6,
          opacity: 0.9,
          dashArray: '10, 5',
          lineCap: 'round',
          lineJoin: 'round'
        }
      }).addTo(map.value)

      layer.on('click', (e) => {
        L.DomEvent.stopPropagation(e)
        createRoute(e.latlng, null, feature.properties?.color)
      })

      geoJsonLayers.value.push(layer)
    }
  })

// Routes added
//   toast.success('Campus paths updated in real-time!')
}

// Load and refresh facilities with their markers
const loadFacilities = async () => {
  try {
    // In Inertia, we need to fetch from root to get facilities
    const response = await axios.get('/', {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })

    if (response.data && response.data.props && response.data.props.facilities) {
      react.facilities = response.data.props.facilities

      // Clear all existing facility markers and cluster group
      if (markerClusterGroup.value && map.value) {
        markerClusterGroup.value.clearLayers()
      }
      
      facilityMarkers.value.forEach(marker => {
        if (map.value && map.value.hasLayer && map.value.hasLayer(marker)) {
          try {
            map.value.removeLayer(marker)
          } catch (error) {
            console.warn('Error removing marker:', error)
          }
        }
      })
      facilityMarkers.value = []

      // Re-add all facility markers with full setup (popups, events, geocoding)
      if (locations.value.length > 0) {
        // Ensure cluster group exists
        if (!markerClusterGroup.value && map.value) {
          markerClusterGroup.value = L.markerClusterGroup({
            disableClusteringAtZoom: 18,
            spiderfyOnMaxZoom: true,
            showCoverageOnHover: false,
            zoomToBoundsOnClick: true,
            chunkedLoading: true,
            // Custom icons for clusters to match theme
            iconCreateFunction: function (cluster) {
              const count = cluster.getChildCount();
              return L.divIcon({
                html: `<div class="bg-green-700 text-white rounded-full w-8 h-8 flex items-center justify-center font-bold border-2 border-white shadow-lg text-xs">${count}</div>`,
                className: 'marker-cluster-custom',
                iconSize: L.point(32, 32)
              });
            }
          }).addTo(map.value)
        }

        for (let i = 0; i < locations.value.length; i++) {
          const location = locations.value[i]
          
          // Pass null for map to prevent immediate addition, we'll add to cluster group instead
          const marker = addFacilityMarker(location, null)

          if (marker) {
            // Add to cluster group
            if (markerClusterGroup.value) {
              markerClusterGroup.value.addLayer(marker)
            }
            // Remove any existing popup
            if (typeof marker.unbindPopup === 'function') {
              marker.unbindPopup()
            }

            // Get address from reverse geocoding
            let address = location.marker?.label || location.department || 'Loading location...'

            // Initial popup with loading text
            let popupContent = buildReadablePopupContent(location, address)

            marker.bindPopup(popupContent, {
              closeButton: false,
              className: 'facility-popup',
              offset: [0, -15]
            })

            // Fetch real address in background with staggered delay to avoid rate limiting
            setTimeout(() => {
              console.log(`Geocoding ${location.name} at [${location.lat}, ${location.lng}]`)
              reverseGeocode(location.lat, location.lng)
                .then(geocodedAddress => {
                  if (geocodedAddress) {
                    address = geocodedAddress
                    // console.log(`Updated popup for ${location.name}: ${address}`)
                    // Update popup content with real address
                    popupContent = buildReadablePopupContent(location, address)
                    marker.setPopupContent(popupContent)
                  } else {
                    console.warn(`No geocoded address for ${location.name}, keeping fallback`)
                  }
                })
                .catch(err => {
                  console.error(`Geocoding failed for ${location.name}:`, err)
                })
            }, i * 1000)

            // Show popup on hover
            marker.on('mouseover', function() {
              this.openPopup()
            })

            // Keep popup open on hover over popup itself
            marker.on('popupopen', function() {
              const popup = this.getPopup()
              const popupElement = popup.getElement()

              if (popupElement) {
                popupElement.addEventListener('mouseenter', () => {
                  marker.openPopup()
                })
                popupElement.addEventListener('mouseleave', () => {
                  marker.closePopup()
                })
              }
            })

            // Close popup when mouse leaves marker
            marker.on('mouseout', function() {
              const markerElement = this
              setTimeout(() => {
                const popup = markerElement.getPopup()
                if (popup && popup.getElement()) {
                  const popupElement = popup.getElement()
                  if (!popupElement.matches(':hover')) {
                    markerElement.closePopup()
                  }
                }
              }, 100)
            })

            // Click opens the sidebar panel
            marker.on('click', () => {
              openLocationPanel(location)
            })
          }
        }
      }

// Facilities loaded
    }
  } catch (error) {
    console.error('Error loading facilities:', error)
    toast.error('Failed to load facilities')
  }
}

// Load and refresh polygons
const loadPolygons = async () => {
  try {
    const response = await axios.get('/facilities/polygons', {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })

    if (response.data) {
      // Clear existing polygon layers
      polygonLayers.value.forEach(layer => {
        if (map.value && map.value.hasLayer && map.value.hasLayer(layer)) {
          try {
            map.value.removeLayer(layer)
          } catch (error) {
            console.warn('Error removing polygon:', error)
          }
        }
      })
      polygonLayers.value = []

      // Re-display all polygons
      displayPolygons(response.data, map.value)
// Polygons loaded
    }
  } catch (error) {
    console.error('Error loading polygons:', error)
    toast.error('Failed to load polygons')
  }
}

const handleLocationUpdate = (newLocation) => {
  const upcomingVoiceStep = getUpcomingVoiceStep(newLocation)
  if (upcomingVoiceStep) {
    voiceNavigation.processGPSUpdate(
      upcomingVoiceStep.distanceToDestination,
      upcomingVoiceStep.distanceToNextTurn,
      upcomingVoiceStep.nextTurnInstruction
    )
  }

  // Only recalculate if there's an active destination and routing is active
  if (selectedLocation.value && isRoutingActive.value) {
    // Check if we need to recalculate based on distance moved since last calculation
    if (lastRouteCalculationPosition.value) {
      const distanceMoved = routingUtils.calculateDistance(
        lastRouteCalculationPosition.value.lat,
        lastRouteCalculationPosition.value.lng,
        newLocation.lat,
        newLocation.lng
      )

      // Recalculate route only if moved more than 10 meters
      if (distanceMoved > 10) {
        lastRouteCalculationPosition.value = { lat: newLocation.lat, lng: newLocation.lng }

        // Show a subtle notification about route update
        toast.info(`Updating route from new position...`, { timeout: 2000 })

        // Recalculate route - this will update instructions automatically
        shouldAnnounceRouteStart.value = false
        createRoute(L.latLng(selectedLocation.value.lat, selectedLocation.value.lng), selectedLocation.value)
      } else {
        console.log(`User moved ${Math.round(distanceMoved)}m (< 10m threshold, keeping current route)`)
      }
    } else if (routePolyline.value) {
      // First recalculation since panel opened while route exists
      lastRouteCalculationPosition.value = { lat: newLocation.lat, lng: newLocation.lng }
      shouldAnnounceRouteStart.value = false
      createRoute(L.latLng(selectedLocation.value.lat, selectedLocation.value.lng), selectedLocation.value)
    }
  }
}

// Reverse geocode coordinates to get address (city and province only)
const reverseGeocode = async (lat, lng) => {
  try {
    // console.log(`Geocoding: ${lat}, ${lng}`)

    // Use backend proxy endpoint instead of direct API call
    const response = await axios.get('/api/geocode/reverse', {
      params: {
        lat: lat,
        lng: lng
      }
    })

    if (response.data && response.data.success) {
      const address = response.data.address
    //   console.log(`Geocoded: ${address}`)
      return address
    }

    console.warn('No address data in response')
    return null
  } catch (error) {
    console.error('Reverse geocoding error:', error)
    return null
  }
}

const initializeMap = async () => {
  try {
    isMapInitializing.value = true
    await loadPrivateRoutes()

    // NOTE: loadAllNotesFromStorage() is intentionally called AFTER the map
    // 'load' event fires (see below), so that guestInfo is guaranteed to be
    // populated before the notes watcher triggers displayNotesOnMap().

    // Define base map layers
    const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 20,
      attribution: '© OpenStreetMap contributors'
    })

    const standard = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 24,
      maxNativeZoom: 19,
      attribution: '&copy; OpenStreetMap contributors'
    })

    const satelliteBase = L.tileLayer(
      'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
      {
        maxZoom: 18,
        attribution: 'Tiles © Esri — Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community'
      }
    )

    const satelliteFallback = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      minZoom: 19,
      maxZoom: 24,
      maxNativeZoom: 19,
      attribution: '&copy; OpenStreetMap contributors'
    })

    const satellite = L.layerGroup([satelliteBase, satelliteFallback])

    // Initialize map with standard view and performance optimizations
    map.value = L.map('map', {
      center: [8.169500, 126.001838],
      zoom: 17,
      layers: [standard],
      zoomControl: true,
      preferCanvas: true, // Crucial for 60fps on mobile
      inertia: true, // Smooth inertia
      inertiaDeceleration: 3000,
      inertiaMaxSpeed: 3000,
      easeLinearity: 0.2,
      renderer: L.canvas({ padding: 0.1 }),
      zoomSnap: 0, // 0 allows fluid fractional zooming on mobile
      zoomDelta: 0.5,
      wheelPxPerZoomLevel: 120,
      fadeAnimation: false,
      zoomAnimation: false, 
      bounceAtZoomLimits: false // Prevent bounce lag
    })

    // Suppress CSS transitions during zoom to ensure stability
    map.value.on('zoomstart', () => {
      const mapEl = document.getElementById('map')
      if (mapEl) mapEl.classList.add('is-zooming')
    })

    map.value.on('zoom', updateFacilityLabelVisibility)

    map.value.on('zoomend', () => {
      const mapEl = document.getElementById('map')
      if (mapEl) mapEl.classList.remove('is-zooming')
      updateFacilityLabelVisibility()
    })

    activeBaseLayer.value = 'navigation'

    // Registry of base layers for manual control switching
    baseLayerRegistry = {
      navigation: { layer: standard },
      satellite: { layer: satellite }
    }

    const baseMaps = {
      "Street Map": standard,
      "Satellite View": satellite
    }

    map.value.whenReady(() => {
    //   console.log('Map is fully loaded and ready')
      updateFacilityLabelVisibility()

      // Add facility markers
      if (locations.value.length > 0) {
        console.log(`Adding ${locations.value.length} facility markers`)

        for (let i = 0; i < locations.value.length; i++) {
          const location = locations.value[i]
          const marker = addFacilityMarker(location, map.value)

          if (marker) {
            // Remove any existing popup
            if (typeof marker.unbindPopup === 'function') {
              marker.unbindPopup()
            }

            // Get address from reverse geocoding
            let address = location.marker?.label || location.department || 'Loading location...'

            // Initial popup with default text (Geocoding will happen on click)
            let popupContent = buildReadablePopupContent(location, address)

            marker.bindPopup(popupContent, {
              closeButton: false,
              className: 'facility-popup',
              offset: [0, -15]
            })

            // Lazy Geocoding: Only when the popup opens
            marker.on('popupopen', () => {
              const popupElement = document.querySelector(`#popup-${location.id} .popup-address`)
              if (popupElement && popupElement.textContent === 'Loading...') {
                reverseGeocode(location.lat, location.lng)
                  .then(address => {
                    if (address) popupElement.textContent = address
                  })
              }
            })

            // Show popup on hover
            marker.on('mouseover', function() {
              this.openPopup()
            })

            // Keep popup open on hover over popup itself
            marker.on('popupopen', function() {
              const popup = this.getPopup()
              const popupElement = popup.getElement()

              if (popupElement) {
                popupElement.addEventListener('mouseenter', () => {
                  marker.openPopup()
                })
                popupElement.addEventListener('mouseleave', () => {
                  marker.closePopup()
                })
              }
            })

            // Close popup when mouse leaves marker (with small delay)
            marker.on('mouseout', function() {
              const markerElement = this
              setTimeout(() => {
                const popup = markerElement.getPopup()
                if (popup && popup.getElement()) {
                  const popupElement = popup.getElement()
                  if (!popupElement.matches(':hover')) {
                    markerElement.closePopup()
                  }
                }
              }, 100)
            })

            // Click opens the sidebar panel
            marker.on('click', () => {
              openLocationPanel(location)
            })
          }
        }
      }

      // Load notes from storage NOW (guestInfo is already set at this point)
      // and display them after a short settle delay.
      loadAllNotesFromStorage()
      setTimeout(() => {
        displayNotesOnMap()
      }, 300)

      // Display polygons on map load
      if (sourcePolygons.value && sourcePolygons.value.length > 0) {
        displayPolygons(sourcePolygons.value, map.value)
      }

      // Add campus route layers with enhanced visibility
      if (privateRoutes.value && privateRoutes.value.features) {
        privateRoutes.value.features.forEach((feature) => {
          if (feature.geometry && feature.geometry.type === 'LineString') {
            // Get color from database or use default
            const routeColor = feature.properties?.color || '#FF6B6B'

            const layer = L.geoJSON(feature, {
              style: {
                color: routeColor,
                weight: 6,
                opacity: 0.9,
                dashArray: '10, 5',
                lineCap: 'round',
                lineJoin: 'round'
              }
            }).addTo(map.value)

            layer.on('click', (e) => {
              L.DomEvent.stopPropagation(e)
              createRoute(e.latlng, null, feature.properties?.color)
            })

            geoJsonLayers.value.push(layer)
          }
        })
      }

      // Map click handler for route creation
      map.value.on('click', (e) => {
        // If map is rotated, we need to correct the latlng
        if (mapRotation.value !== 0) {
          const point = map.value.mouseEventToContainerPoint(e.originalEvent)
          const center = map.value.getSize().divideBy(2)
          
          // Rotate point around center
          const radians = (mapRotation.value * Math.PI) / 180
          const cos = Math.cos(-radians)
          const sin = Math.sin(-radians)
          
          const dx = point.x - center.x
          const dy = point.y - center.y
          
          const rotatedX = dx * cos - dy * sin + center.x
          const rotatedY = dx * sin + dy * cos + center.y
          
          const correctedLatLng = map.value.containerPointToLatLng([rotatedX, rotatedY])
          createRoute(correctedLatLng)
        } else {
          createRoute(e.latlng)
        }
      })

      // Protect note markers during zoom animations
      let pendingNoteDisplay = false

      map.value.on('zoomstart', () => {
        // Flag that zoom is in progress
        isZoomInProgress = true
        map.value._isZooming = true
        // console.log('Zoom started - blocking note operations')
      })

    map.value.on('zoomend', () => {
        // Clear zoom flag after animation completes
        // console.log('Zoom ended - allowing note operations')

        // Small delay to ensure animation is fully complete
        setTimeout(() => {
            isZoomInProgress = false
            map.value._isZooming = false

            // If notes were pending display during zoom, show them now
            if (pendingNoteDisplay) {
                pendingNoteDisplay = false
                // console.log('Displaying pending notes after zoom')
                debouncedDisplayNotes()
            }
        }, 100)

    })

      // Track if notes need to be displayed after zoom
      const originalDebouncedDisplayNotes = debouncedDisplayNotes
      window.addEventListener('notesPending', () => {
        if (isZoomInProgress) {
          pendingNoteDisplay = true
        }
      })

      // Start GPS tracking after map is ready
      setTimeout(() => {
        tracking.startTracking(guestInfo.value, map.value, handleLocationUpdate)
      }, 500)

      // Sync identity for the active user
      syncGuestIdentity()

      // Fetch and display active map layers
      fetchActiveLayers()

      isMapInitializing.value = false
    })

  } catch (error) {
    console.error('Error initializing map:', error)
    isMapInitializing.value = false
    toast.error('Failed to initialize map. Please refresh the page.')
  }
}

const selectSearchResult = (location) => {
  openLocationPanel(location)
  searchQuery.value = location.name
  showSearchResults.value = false
  shouldAnnounceRouteStart.value = true
  createRoute(L.latLng(location.lat, location.lng), location)
  
  // Highlight the marker on the map
  if (location.id) {
    highlightFacilityMarker(location.id, map.value)
  }
}

const normalizeStudentNote = (note) => {
  if (!note) {
    return null
  }

  return {
    ...note,
    guest_id: note.guest_id ?? guestInfo.value.id ?? null,
    guest: note.guest ?? {
      id: guestInfo.value.id ?? currentAuthUserId.value,
      name: guestInfo.value.nickname || page.props.auth?.user?.name || 'Student',
    },
  }
}

const loadStudentNotes = async () => {
  if (!page.props.auth?.user) {
    return
  }

  try {
    const response = await axios.get('/student/notes')
    const normalized = Array.isArray(response.data)
      ? response.data.map(normalizeStudentNote).filter(Boolean)
      : []

    const studentNoteIds = new Set(normalized.map(note => note.id))
    const otherNotes = localNotes.value.filter(note => !studentNoteIds.has(note.id))
    localNotes.value = [...otherNotes, ...normalized]

    if (map.value && !isZoomInProgress) {
      debouncedDisplayNotes()
    }
  } catch (error) {
    console.error('Failed to load student notes:', error)
  }
}

const handleStudentNotesUpdated = async () => {
  await loadStudentNotes()
}

const routeToFacility = (facilityId) => {
  if (!facilityId) {
    return
  }

  const location = locations.value.find((item) => item.id === facilityId)
  if (!location) {
    toast.error('Facility not found on the map.')
    return
  }

  openLocationPanel(location)
  searchQuery.value = location.name
  showSearchResults.value = false
  shouldAnnounceRouteStart.value = true
  createRoute(L.latLng(location.lat, location.lng), location)
}

const clearSearch = () => {
  searchQuery.value = ''
  selectedLocation.value = null
  selectedMarker.value = null
  showSearchResults.value = false
  lastRouteCalculationPosition.value = null // Reset route calculation tracker
  isRoutingActive.value = false
  showAllSteps.value = false
  routeDetails.value = null
  isDetailsPanelVisible.value = false
  noteContent.value = ''
  isShowingNoteInput.value = false
  feedback.value = ''
  clearPhotoSelection()

  if (routePolyline.value && map.value) {
    try {
      if (map.value.hasLayer(routePolyline.value)) {
        map.value.removeLayer(routePolyline.value)
      }
    } catch (e) {
      console.warn('Error removing route polyline:', e)
    }
    routePolyline.value = null
  }
  if (destinationMarker.value && map.value) {
    try {
      if (map.value.hasLayer(destinationMarker.value)) {
        map.value.removeLayer(destinationMarker.value)
      }
    } catch (e) {
      console.warn('Error removing destination marker:', e)
    }
    destinationMarker.value = null
  }

  routeInfo.value = null
  routeInfo.value = null
  showInstructions.value = false
  activeRoute.value = []
  activeRouteTurnSteps.value = []
  shouldAnnounceRouteStart.value = false
  voiceSearch.stopListening()
  voiceNavigation.resetVoiceState()
}

const saveFeedback = async () => {
  if (!feedback.value.trim()) {
    toast.error('Please enter your feedback')
    return
  }

  if (!selectedLocation.value) {
    toast.error('Select a destination before sending feedback')
    return
  }

  // Check if user is authenticated
  if (!page.props.auth?.user) {
    // Store pending feedback
    pendingFeedback.value = {
      marker_id: selectedLocation.value.marker_id,
      message: feedback.value.trim()
    }
    // Preserve the role the user declared at the start of the session
    authModalRole.value = guestInfo.value.role || 'student'
    // Show auth modal
    showAuthModal.value = true
    return
  }

  // If authenticated, proceed with normal feedback submission
  isSavingFeedback.value = true

  try {
    const response = await axios.post('/create/feedback', {
      marker_id: selectedLocation.value.marker_id,
      message: feedback.value.trim(),
    })

    const createdFeedback = {
      ...response.data.feedback,
      message: feedback.value.trim(),
      marker_id: selectedLocation.value.marker_id,
      guest: {
        id: guestInfo.value.id,
        name: guestInfo.value.nickname
      }
    }

    localFeedback.value = [...localFeedback.value, createdFeedback]
    message.value = response.data.message
    toast.success(message.value || 'Feedback saved successfully!')
    feedback.value = ''
  } catch (error) {
    console.error('Error saving feedback:', error)
    console.error('Error response:', error.response)
    console.error('Error status:', error.response?.status)
    console.error('Error data:', error.response?.data)
    
    // Handle 403 - Not in allowlist (for authenticated users)
    if (error.response?.status === 403) {
      const errorMsg = error.response?.data?.error || 'You are not authorized to submit feedback'
      const details = error.response?.data?.details || ''
      toast.error(`${errorMsg}${details ? '\n' + details : ''}`, { duration: 6000 })
      return
    }
    
    // Handle other errors
    const errorMsg = error.response?.data?.error || error.response?.data?.message || 'Failed to save feedback'
    toast.error(errorMsg)
  }
}

// Handle successful authentication from modal
const handleAuthSuccess = async (user) => {
  // Close modal
  showAuthModal.value = false
  
  // Clear any existing guest session info to prefer auth user state
  sessionStorage.removeItem('guestInfo')
  
  // Store pending feedback in sessionStorage
  if (pendingFeedback.value) {
    sessionStorage.setItem('pendingFeedback', JSON.stringify(pendingFeedback.value))
    toast.success('Authentication successful! Reloading to submit feedback...')
  } else {
    toast.success('Login successful!')
  }
  
  // Full page reload to refresh CSRF token and auth state
  setTimeout(() => {
    window.location.reload()
  }, 500)
}

// Photo Gallery Functions
const openPhotoGallery = (index) => {
  currentPhotoIndex.value = index
  isPhotoGalleryOpen.value = true
}

const closePhotoGallery = () => {
  isPhotoGalleryOpen.value = false
}

const nextPhoto = () => {
  if (currentPhotoIndex.value < currentFacilityPhotos.value.length - 1) {
    currentPhotoIndex.value++
  }
}

const previousPhoto = () => {
  if (currentPhotoIndex.value > 0) {
    currentPhotoIndex.value--
  }
}

const refreshMapLayers = () => {
  if (!map.value) return

  // Clear existing markers and polygons using the composable cleanup
  cleanup(map.value)

  // Re-render markers from pivoted source
  if (locations.value.length > 0) {
    for (const location of locations.value) {
      const marker = addFacilityMarker(location, map.value)
      if (marker) {
        let address = location.marker?.label || location.department || 'Campus Facility'
        let popupContent = buildReadablePopupContent(location, address)
        marker.bindPopup(popupContent, { closeButton: false, className: 'facility-popup', offset: [0, -15] })
        
        marker.on('mouseover', function() { this.openPopup() })
        marker.on('click', () => { openLocationPanel(location) })
      }
    }
  }

  // Re-render polygons from pivoted source
  if (sourcePolygons.value?.length) {
    displayPolygons(sourcePolygons.value, map.value)
  }
}

const handleOfflineStateChange = () => {
  isOffline.value = !navigator.onLine
  readOfflinePack()

  if (isOffline.value) {
    hydrateFeedback()
    hydratePhotos()
    localNotes.value = Array.isArray(sourceNotes.value) ? [...sourceNotes.value] : []
    loadPrivateRoutes()
    refreshMapLayers()
    toast.info('Offline mode active. Using cached campus data.')
  } else {
    // If coming back online, we could optionally reload or just let it stay
    // For now, let's refresh to get live markers back
    refreshMapLayers()
  }
}

const handleOfflineBeforeUnload = (event) => {
  if (!isOffline.value) {
    return
  }

  event.preventDefault()
  event.returnValue = 'Offline Mode - Refresh disabled'
}

// Use a watcher to handle auth and guest session state reactively (Crucial for mobile reliability)
watch(() => page.props.auth?.user, (user) => {
  if (user) {
    // 1. Authenticated User Path
    guestInfo.value = {
      id: user.guest?.id || null,
      nickname: user.name,
      role: user.guest?.role || user.role || 'student',
    }
    isGuestInfoComplete.value = true
    showGuestModal.value = false
    console.log(`User authenticated: ${guestInfo.value.nickname}`)
  } else {
    // 2. Guest Path (Check for existing session)
    const hasSession = loadGuestInfoFromSession()
    if (hasSession) {
      isGuestInfoComplete.value = true
      showGuestModal.value = false
      console.log(`Guest session resumed: ${guestInfo.value.nickname}`)
    } else {
      // 3. New Visitor Path (Show modal)
      showGuestModal.value = true
      isGuestInfoComplete.value = false
      console.log('New visitor: showing nickname modal')
    }
  }
}, { immediate: true })

// Persist last online position for better offline start points
watch(() => tracking.userLocation.value, (newLoc) => {
  if (newLoc && !isOffline.value) {
    localStorage.setItem(LAST_ONLINE_POSITION_KEY, JSON.stringify({
      lat: newLoc.lat,
      lng: newLoc.lng,
      timestamp: new Date().toISOString()
    }))
  }
}, { deep: true })

onMounted(() => {
  readOfflinePack()
  window.addEventListener('online', handleOfflineStateChange)
  window.addEventListener('offline', handleOfflineStateChange)
  window.addEventListener('beforeunload', handleOfflineBeforeUnload)
  window.addEventListener('student-notes-updated', handleStudentNotesUpdated)
  // Check for pending feedback after auth (from modal flow)
  if (page.props.auth?.user) {
    initializeMap()
    loadStudentNotes()
    
    // Check for pending feedback after auth (from modal flow)
    const storedFeedback = sessionStorage.getItem('pendingFeedback')
    if (storedFeedback) {
      try {
        const feedbackData = JSON.parse(storedFeedback)
        sessionStorage.removeItem('pendingFeedback')
        
        // Auto-submit the pending feedback
        toast.info('Submitting your feedback...')
        
        axios.post('/create/feedback', feedbackData)
          .then(response => {
            toast.success('Feedback submitted successfully! 🎉')
            
            // Optionally add to local feedback list
            const createdFeedback = {
              ...response.data.feedback,
              message: feedbackData.message,
              marker_id: feedbackData.marker_id,
              guest: {
                id: guestInfo.value.id,
                name: guestInfo.value.nickname
              }
            }
            localFeedback.value = [...localFeedback.value, createdFeedback]
          })
          .catch(error => {
            console.error('Error auto-submitting feedback:', error)
            
            if (error.response?.status === 403) {
              toast.error('Your ID is not authorized to submit feedback. Please contact administrator.', { duration: 6000 })
            } else {
              toast.error('Failed to submit feedback. Please try again.')
            }
          })
      } catch (error) {
        console.error('Error parsing pending feedback:', error)
        sessionStorage.removeItem('pendingFeedback')
      }
    }
  } else {
    // Guest or anonymous initialization
    initializeMap()
  }

  // Listen for custom event from popup button
  window.addEventListener('open-facility-panel', (event) => {
    const facilityId = event.detail
    const facility = locations.value.find(loc => loc.id === facilityId)
    if (facility) {
      openLocationPanel(facility)
    }
  })

  // Listen for delete note from tooltip
  window.addEventListener('delete-note', (event) => {
    const noteId = event.detail
    if (confirm('Are you sure you want to delete this note?')) {
      deleteNote(noteId)
    }
  })

  // Listen for real-time updates
  window.Echo.channel('main-channel')
    .listen('.MainEvent', (e) => {
      // Route events - reload all routes
      if (e.type === "route") {
        loadPrivateRoutes()
        console.log('Route event:', e.action)
      }

      // Facility events - reload all facilities and markers
      if (e.type === "facility") {
        loadFacilities()
        console.log('Facility event:', e.action)
      }

      // Marker events - reload facilities (which include markers)
      if (e.type === "marker") {
        loadFacilities()
        console.log('Marker event:', e.action)
      }

      // Polygon events - reload all polygons
      if (e.type === "polygon") {
        loadPolygons()
        console.log('Polygon event:', e.action)
      }

      // Photo events - add to local cache if creating
      if (e.type === 'photo' && e.action === 'create' && e.data) {
        const facilityId = e.data?.facility_id
        if (facilityId) {
          const existing = facilityPhotos.value[facilityId] || []
          const alreadyPresent = existing.some(photo => photo.id === e.data.id)

          if (!alreadyPresent) {
            facilityPhotos.value = {
              ...facilityPhotos.value,
              [facilityId]: [e.data, ...existing]
            }
          }
        }
      }

      // Feedback events - add to local cache if creating
      if (e.type === 'feedback' && e.action === 'create' && e.data) {
        const exists = localFeedback.value.some(item => item.id === e.data.id)
        if (!exists) {
          localFeedback.value = [...localFeedback.value, e.data]
        }
      }
    })
})

onBeforeUnmount(() => {
  window.removeEventListener('online', handleOfflineStateChange)
  window.removeEventListener('offline', handleOfflineStateChange)
  window.removeEventListener('beforeunload', handleOfflineBeforeUnload)
  window.removeEventListener('student-notes-updated', handleStudentNotesUpdated)
  voiceSearch.stopListening()
  voiceNavigation.resetVoiceState()

  // Clean up tracking
  tracking.stopTracking(map.value)

  // Clear session checker
  if (sessionCheckInterval.value) {
    clearInterval(sessionCheckInterval.value)
  }

  clearPhotoSelection()

  // Clean up map layers safely
  if (map.value) {
    try {
      if (routePolyline.value && map.value.hasLayer(routePolyline.value)) {
        map.value.removeLayer(routePolyline.value)
      }
      if (destinationMarker.value && map.value.hasLayer(destinationMarker.value)) {
        map.value.removeLayer(destinationMarker.value)
      }

      geoJsonLayers.value.forEach(layer => {
        if (map.value.hasLayer(layer)) {
          map.value.removeLayer(layer)
        }
      })

      noteMarkers.value.forEach(nm => {
        if (nm.marker && map.value.hasLayer(nm.marker)) {
          map.value.removeLayer(nm.marker)
        }
      })
    } catch (error) {
      console.warn('Error during cleanup:', error)
    }
  }

  console.log('Component unmounted, cleanup complete')
})
// ─── Map Rotation & Compass Follow helpers ───────────────────────────────────
const toggleCompassMode = async () => {
  if (isCompassModeActive.value) {
    stopCompassMode()
  } else {
    startCompassMode()
  }
}

const startCompassMode = async () => {
  // Handle iOS permission
  if (typeof DeviceOrientationEvent !== 'undefined' && typeof DeviceOrientationEvent.requestPermission === 'function') {
    try {
      const permissionState = await DeviceOrientationEvent.requestPermission()
      if (permissionState === 'granted') {
        window.addEventListener('deviceorientation', handleCompassOrientation, true)
        isCompassModeActive.value = true
        toast.info('Compass Follow Mode ON')
      } else {
        toast.error('Permission denied for compass')
      }
    } catch (error) {
      console.error(error)
      toast.error('Could not access compass')
    }
  } else {
    // Android / Chrome - Prefer 'deviceorientationabsolute' for true north
    const eventName = 'ondeviceorientationabsolute' in window ? 'deviceorientationabsolute' : 'deviceorientation'
    window.addEventListener(eventName, handleCompassOrientation, true)
    isCompassModeActive.value = true
    toast.info('Compass Follow Mode ON')
  }
}

const stopCompassMode = () => {
  window.removeEventListener('deviceorientation', handleCompassOrientation, true)
  window.removeEventListener('deviceorientationabsolute', handleCompassOrientation, true)
  isCompassModeActive.value = false
  toast.info('Compass Follow Mode OFF')
}

const reloadPage = () => {
  window.location.reload()
}

// Low-pass filter for smooth rotation
let lastHeading = null
const smoothingFactor = 0.15 // Lower is smoother but slower

const handleCompassOrientation = (event) => {
  if (!isCompassModeActive.value) return
  
  let heading = 0
  if (event.webkitCompassHeading) {
    heading = event.webkitCompassHeading
  } else if (event.alpha !== null) {
    // Handle absolute alpha if available
    heading = (event.absolute || event.type === 'deviceorientationabsolute') 
      ? 360 - event.alpha 
      : 360 - event.alpha // Fallback
  }
  
  if (lastHeading === null) {
    lastHeading = heading
  } else {
    // Shortest path interpolation to prevent 360->0 jumps
    let diff = heading - lastHeading
    if (diff > 180) diff -= 360
    if (diff < -180) diff += 360
    lastHeading += diff * smoothingFactor
  }
  
  mapRotation.value = -Math.round(lastHeading)
}

const setBaseLayer = (mode) => {
  if (!baseLayerRegistry || !baseLayerRegistry[mode] || activeBaseLayer.value === mode) {
    return
  }

  const currentLayer = baseLayerRegistry[activeBaseLayer.value]?.layer
  if (currentLayer && map.value && map.value.hasLayer(currentLayer)) {
    map.value.removeLayer(currentLayer)
  }

  const targetLayer = baseLayerRegistry[mode].layer
  if (map.value) {
    targetLayer.addTo(map.value)
  }
  activeBaseLayer.value = mode
}

const rotateLeft = () => {
  if (isCompassModeActive.value) stopCompassMode()
  mapRotation.value = (mapRotation.value - 45) % 360
}

const rotateRight = () => {
  if (isCompassModeActive.value) stopCompassMode()
  mapRotation.value = (mapRotation.value + 45) % 360
}

const resetRotation = () => {
  if (isCompassModeActive.value) stopCompassMode()
  mapRotation.value = 0
}

const stopARNavigation = () => {
  isARNavigationActive.value = false
  if (isCompassModeActive.value) stopCompassMode()
}

// Sync Rotation & Compass state with Leaflet Controls (Removed as using Vue-native controls now)

// Performance tracking
const rotationFrameId = ref(null)
const mapContainer = ref(null)

</script>

<template>
  <div class="relative flex h-screen w-full">
    <!-- Feedback Auth Modal -->
    <FeedbackAuthModal
      v-if="showAuthModal"
      :pending-feedback="pendingFeedback"
      :role="authModalRole"
      @close="showAuthModal = false"
      @success="handleAuthSuccess"
    />
    <transition name="details-panel">
      <aside
        v-if="isGuestInfoComplete && isDetailsPanelVisible && selectedLocation"
        class="z-20 flex flex-col bg-white/80 backdrop-blur-2xl shadow-[0_0_50px_rgba(0,0,0,0.1)]
               fixed bottom-0 left-0 right-0 max-h-[85vh] rounded-t-[3rem]
               md:relative md:h-full md:w-full md:max-w-md md:border-r md:rounded-none md:max-h-full border-t border-white/40"
      >
        <!-- Mobile Drag Handle -->
        <div class="md:hidden flex justify-center pt-2 pb-1">
          <div class="w-12 h-1 bg-gray-300 rounded-full"></div>
        </div>

        <div class="relative border-b border-gray-200 bg-white shadow-sm">
            <div class="absolute top-0 left-0 right-0 h-1 bg-green-900/10"></div>

            <div class="px-4 py-3">
                <div class="flex items-start justify-between gap-3">

                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-3 mb-2">
                    <div class="flex-shrink-0 flex items-center justify-center w-10 h-10 rounded-lg bg-gray-50 border border-gray-200 text-2xl shadow-sm">
                        {{ selectedLocation.icon }}
                    </div>

                    <div class="min-w-0">
                        <h2 class="text-sm font-bold text-gray-900 leading-tight truncate">
                        {{ selectedLocation.name }}
                        </h2>
                        <div class="flex items-center gap-2 mt-0.5">
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-green-50 text-green-700 border border-green-100 uppercase tracking-wide">
                            {{ selectedLocation.category }}
                        </span>
                        <span class="text-[10px] text-gray-500 truncate">
                            {{ selectedLocation.department }}
                        </span>
                        </div>
                    </div>
                    </div>

                    <div class="grid grid-cols-2 gap-x-2 gap-y-1.5 mt-2 bg-gray-50/50 rounded-md p-2 border border-gray-100">

                    <div v-if="selectedLocation.marker?.label" class="flex items-center gap-1.5 min-w-0">
                        <MapPinIcon class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" />
                        <span class="text-[11px] font-medium text-gray-700 truncate" title="Location">
                        Location: {{ selectedLocation.marker.label ?? 'Not specified' }}
                        </span>
                    </div>

                    <div v-if="selectedLocation.marker?.floor || selectedLocation.floor_number" class="flex items-center gap-1.5 min-w-0">
                        <Square3Stack3DIcon class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" />
                        <span class="text-[11px] font-medium text-gray-700 truncate">
                        Floor:{{ selectedLocation.floor_number ?? 'Not specified' }}
                        </span>
                    </div>

                    <div v-if="selectedLocation.hours" class="col-span-2 flex items-start gap-1.5 min-w-0 pt-1 border-t border-gray-100">
                        <ClockIcon class="w-3.5 h-3.5 text-green-600 flex-shrink-0 mt-0.5" />
                        <span class="text-[11px] font-medium text-gray-700 leading-snug">
                        Hours: {{ selectedLocation.hours ?? 'Operating hours not specified' }}
                        </span>
                    </div>
                    </div>
                </div>

                  <button 
                    @click="closeFacilityPanel"
                    class="flex h-10 w-10 items-center justify-center rounded-2xl border border-gray-100 bg-gray-50 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 active:scale-95"
                    aria-label="Close"
                  >
                    <XMarkIcon class="h-5 w-5" />
                  </button>
                </div>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto bg-gray-50">
          <section class="space-y-4 px-4 py-4 bg-white">
            <!-- Floor Directory Redesign -->
            <div v-if="parsedFloorDirectory" class="space-y-6">
              <div v-for="(section, idx) in parsedFloorDirectory" :key="idx" class="group/section">
                <!-- Section Divider / Floor Label -->
                <div class="flex items-center gap-3 mb-4">
                  <div class="h-px flex-1 bg-gray-100 group-hover/section:bg-green-100 transition-colors"></div>
                  <div class="flex flex-col items-center">
                    <h3 class="text-[10px] font-bold text-gray-400 uppercase tracking-[0.25em] group-hover/section:text-green-600 transition-colors">
                      {{ section.floor }}
                    </h3>
                  </div>
                  <div class="h-px flex-1 bg-gray-100 group-hover/section:bg-green-100 transition-colors"></div>
                </div>

                <!-- Offices Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div 
                    v-for="(office, oIdx) in section.offices" 
                    :key="oIdx" 
                    class="group flex items-center gap-3.5 p-3.5 rounded-[1.25rem] bg-gray-50/50 border border-gray-100 hover:bg-white hover:border-green-200 hover:shadow-md hover:shadow-green-900/5 hover:-translate-y-0.5 transition-all duration-300"
                  >
                    <!-- Icon Container -->
                    <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-xl bg-white border border-gray-100 text-gray-400 group-hover:text-green-600 group-hover:border-green-100 group-hover:rotate-3 transition-all shadow-sm">
                      <BuildingOffice2Icon v-if="office.toLowerCase().includes('office') || office.toLowerCase().includes('dept')" class="w-5 h-5" />
                      <UserIcon v-else-if="office.toLowerCase().includes('registrar') || office.toLowerCase().includes('hrm') || office.toLowerCase().includes('director') || office.toLowerCase().includes('dean')" class="w-5 h-5" />
                      <ArchiveBoxIcon v-else-if="office.toLowerCase().includes('storage') || office.toLowerCase().includes('supply') || office.toLowerCase().includes('warehouse')" class="w-5 h-5" />
                      <CalculatorIcon v-else-if="office.toLowerCase().includes('accounting') || office.toLowerCase().includes('budget') || office.toLowerCase().includes('cashier')" class="w-5 h-5" />
                      <InformationCircleIcon v-else class="w-5 h-5" />
                    </div>
                    
                    <!-- Text Content -->
                    <div class="min-w-0">
                      <p class="text-[13px] font-bold text-gray-800 group-hover:text-green-900 transition-colors leading-tight truncate">
                        {{ office }}
                      </p>
                      <p class="text-[10px] text-gray-400 font-medium group-hover:text-green-600/60 transition-colors mt-0.5">
                        Office Unit
                      </p>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Fallback for simple description -->
            <div v-else-if="selectedLocation.description" class="rounded-2xl border border-gray-100 bg-gray-50/50 p-4">
              <p class="text-[13px] leading-relaxed text-gray-600">
                {{ selectedLocation.description }}
              </p>
            </div>

            <div class="flex flex-wrap gap-2.5">
              <AppButton class="flex-1" @click="startRouteToSelected">
                <ReCompass3Fill class="h-5 w-5" /> Start Trip
              </AppButton>
              
              <!-- AR Navigation Button -->
              <button
                v-if="!isARNavigationActive"
                type="button"
                @click="startARNavigation"
                :disabled="!routePolyline"
                :class="[
                  'inline-flex flex-1 items-center justify-center gap-2 rounded-2xl px-4 py-3 text-sm font-bold text-white transition-all shadow-lg active:scale-95',
                  routePolyline 
                    ? 'bg-gradient-to-br from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 shadow-indigo-900/20' 
                    : 'bg-gray-300 cursor-not-allowed opacity-60 shadow-none'
                ]"
              >
                📱 AR View
              </button>
              
              <button
                v-if="routePolyline"
                type="button"
                @click="clearSearch"
                class="inline-flex items-center justify-center p-3 rounded-2xl border border-gray-200 bg-white text-gray-500 transition-all hover:bg-gray-50 active:scale-95"
              >
                <XMarkIcon class="h-5 w-5" />
              </button>
            </div>

            <!-- Duplicate navigation instructions block removed to favor iOS HUD -->
          </section>

          <section class="border-t border-gray-200 px-4 py-4 bg-white">
            <div class="mb-3 flex items-center justify-between">
              <h3 class="text-sm font-semibold text-gray-800">Photos</h3>
              <span class="text-xs text-gray-500">{{ displayedPhotosCount.total }} total</span>
            </div>

            <div class="space-y-3">

              <div v-if="isPhotoSectionLoading" class="grid grid-cols-2 gap-3">
                <div v-for="index in 2" :key="`photo-skeleton-${index}`" class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                  <div class="h-28 animate-pulse bg-slate-200"></div>
                  <div class="space-y-2 px-3 py-3">
                    <div class="h-3 rounded-full bg-slate-200"></div>
                    <div class="h-3 w-2/3 rounded-full bg-slate-100"></div>
                  </div>
                </div>
              </div>

              <div v-else-if="displayedPhotosCount.total > 0" class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                  <article
                    v-for="(photo, index) in currentFacilityPhotos"
                    :key="photo.id"
                    @click="openPhotoGallery(index)"
                    class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm cursor-pointer transition hover:shadow-md hover:border-gray-300"
                  >
                    <img
                      :src="getPhotoUrl(photo)"
                      :alt="photo.caption || selectedLocation.name"
                      class="h-28 w-full object-cover bg-gray-100"
                      @error="handlePhotoError"
                    />
                    <div class="space-y-1 px-3 py-2 bg-gray-50">
                      <p class="text-xs font-medium text-gray-900 truncate">
                        {{ photo.caption || 'Shared photo' }}
                      </p>
                      <p class="text-[11px] text-gray-500">
                        {{ photo.guest?.name || 'Guest' }} • {{ formatTimestamp(photo.created_at) }}
                      </p>
                    </div>
                  </article>
                </div>

                <!-- Show More Button -->
                <button
                  v-if="displayedPhotosCount.total > 2 && !showAllPhotos"
                  @click="showAllPhotos = true"
                  class="w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-100 hover:border-gray-400"
                >
                  + {{ displayedPhotosCount.total - 2 }} More Photo{{ displayedPhotosCount.total - 2 > 1 ? 's' : '' }}
                </button>

                <!-- Show Less Button -->
                <button
                  v-if="showAllPhotos && displayedPhotosCount.total > 2"
                  @click="showAllPhotos = false"
                  class="w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-100 hover:border-gray-400"
                >
                  Show Less
                </button>
              </div>

              <AppEmptyState
                v-else
                title="No photos yet"
                message="Be the first to share what this place looks like."
                compact
              />
            </div>
          </section>

          <section class="border-t border-gray-200 px-4 py-4 space-y-3 bg-white">
            <div class="flex items-center justify-between">
              <h3 class="text-sm font-semibold text-gray-800">Notes</h3>
              <span class="text-xs text-gray-500">{{ currentFacilityNotes.length }} total</span>
            </div>

            <!-- Info: One note per guest -->
            <div class="text-xs text-gray-500 bg-green-50 border border-green-200 rounded-lg px-3 py-2 space-y-1">
              <p>You can add one note that will appear on the map. It expires after 24 hours and is stored in your browser ({{ STORAGE_TYPE === 'localStorage' ? 'persists across sessions' : 'session only' }}).</p>
              <p class="font-semibold text-green-700">Notes appear as purple bubbles above markers. Click the ✕ button to delete!</p>
            </div>

            <!-- Note Input - Hidden by Default -->
            <div v-if="isShowingNoteInput" class="space-y-2 rounded-lg border border-gray-300 bg-gray-50 p-3 shadow-sm">
              <textarea
                v-model="noteContent"
                rows="3"
                maxlength="500"
                placeholder="Share a quick note or tip about this spot..."
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-400 focus:outline-none focus:ring-1 focus:ring-gray-400 bg-white"
                autofocus
                @keydown.enter.prevent
              ></textarea>
              <div class="flex justify-end gap-2">
                <button
                  type="button"
                  class="rounded-md border border-gray-300 px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100 transition"
                  @click.prevent="isShowingNoteInput = false"
                >
                  Cancel
                </button>
                <button
                  type="button"
                  class="rounded-md bg-green-900 px-3 py-2 text-xs font-semibold text-white hover:bg-green-800 transition"
                  :disabled="isSavingNote || !noteContent.trim()"
                  @click.prevent="saveNote"
                >
                  {{ isSavingNote ? 'Saving...' : 'Save Note' }}
                </button>
              </div>
            </div>

            <!-- Add Note Button - Only Show if Input is Hidden -->
            <div v-if="!isShowingNoteInput">
              <AppButton block variant="secondary" @click.prevent="openNoteInput">
                + Add Note
              </AppButton>
            </div>

            <!-- Display Notes as Chat Bubbles -->
            <div v-if="currentFacilityNotes.length" class="space-y-3">
              <article
                v-for="note in currentFacilityNotes"
                :key="note.id"
                :class="[
                  'rounded-lg p-3 shadow-sm transition',
                  isOwnedByCurrentViewer(note)
                    ? 'ml-8 bg-green-100 border-l-4 border-green-700'
                    : 'mr-8 bg-gray-100 border-l-4 border-gray-400'
                ]"
              >
                <div class="flex items-start justify-between gap-3">
                  <div>
                    <p class="text-xs font-semibold text-gray-700">
                      {{ note.guest?.name || page.props.auth?.user?.name || 'Guest' }}
                      <span v-if="isOwnedByCurrentViewer(note)" class="text-green-700"> (You)</span>
                    </p>
                    <p class="text-xs text-gray-500">{{ formatTimestamp(note.created_at) }}</p>
                  </div>
                  <button
                    v-if="isOwnedByCurrentViewer(note)"
                    type="button"
                    class="rounded-md p-1 text-gray-400 transition hover:bg-gray-200 hover:text-red-500"
                    @click.prevent="deleteNote(note.id)"
                    title="Delete note"
                  >
                    <XMarkIcon class="h-4 w-4" />
                  </button>
                </div>
                <p class="mt-2 text-sm text-gray-800 leading-relaxed">{{ note.content }}</p>
              </article>
            </div>
            <AppEmptyState
              v-else
              title="No notes yet"
              message="Share a quick tip or reminder for the next visitor."
              compact
            />
          </section>

          <section class="border-t border-gray-200 px-4 py-4 space-y-3 bg-white">
            <div class="flex items-center justify-between">
              <h3 class="text-sm font-semibold text-gray-800">Feedback</h3>
              <span class="text-xs text-gray-500">{{ currentFacilityFeedback.length }} total</span>
            </div>

            <!-- Feedback Input - Hidden by Default -->
            <div v-if="isShowingFeedbackInput" class="space-y-2 rounded-lg border border-gray-300 bg-gray-50 p-3 shadow-sm">
              <textarea
                v-model="feedback"
                rows="3"
                maxlength="500"
                placeholder="How was your experience here?"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-400 focus:outline-none focus:ring-1 focus:ring-gray-400 bg-white"
                autofocus
              ></textarea>
              <div class="flex justify-end gap-2">
                <button
                  type="button"
                  class="rounded-md border border-gray-300 px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100 transition"
                  @click.prevent="isShowingFeedbackInput = false"
                >
                  Cancel
                </button>
                <button
                  type="button"
                  class="rounded-md bg-green-900 px-3 py-2 text-xs font-semibold text-white hover:bg-green-800 transition"
                  :disabled="isSavingFeedback || !feedback.trim()"
                  @click.prevent="saveFeedback"
                >
                  {{ isSavingFeedback ? 'Sending...' : 'Submit Feedback' }}
                </button>
              </div>
            </div>

            <!-- Add Feedback Button - Only Show if Input is Hidden -->
            <div v-if="!isShowingFeedbackInput">
              <AppButton block variant="secondary" @click.prevent="isShowingFeedbackInput = !isShowingFeedbackInput">
                + Add Feedback
              </AppButton>
            </div>

            <!-- Feedback List with Scroll Container -->
            <div v-if="currentFacilityFeedback.length" class="space-y-2">
              <h4 class="text-xs font-semibold text-gray-600 uppercase tracking-wide">Recent Feedback</h4>
              <div class="max-h-60 overflow-y-auto space-y-3 pr-2 scrollbar-thin scrollbar-thumb-gray-300 scrollbar-track-gray-100">
                <article
                  v-for="item in currentFacilityFeedback"
                  :key="item.id"
                  class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-3 shadow-sm"
                >
                  <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold text-gray-800">{{ item.guest?.name || 'Guest' }}</p>
                    <p class="text-xs text-gray-500">{{ formatTimestamp(item.created_at) }}</p>
                  </div>
                  <p class="mt-2 text-sm text-gray-700">{{ item.message }}</p>
                </article>
              </div>
            </div>
            <AppEmptyState
              v-else
              title="No feedback yet"
              message="Share your experience to help future visitors."
              compact
            />
          </section>
        </div>
      </aside>
    </transition>

    <div class="relative flex-1 overflow-hidden">
      <div
        id="map"
        :class="[
          'absolute transition-all duration-500 ease-in-out origin-center',
          !isGuestInfoComplete ? 'blur-sm pointer-events-none' : ''
        ]"
        :style="{ 
          transform: `rotate(${mapRotation}deg) translate3d(0,0,0)`,
          width: '250%',
          height: '250%',
          top: '-75%',
          left: '-75%',
          'will-change': 'transform',
          'backface-visibility': 'hidden',
          perspective: '1000px',
          'transition-duration': isCompassModeActive ? '100ms' : '500ms', // Faster for compass
          '--map-rotation': mapRotation
        }"
      ></div>

      <div
        v-if="isMapInitializing && isGuestInfoComplete"
        class="absolute inset-0 z-10 flex items-start justify-center bg-slate-950/10 px-4 pt-24 backdrop-blur-[2px]"
      >
        <div class="w-full max-w-md space-y-3 rounded-[32px] border border-white/70 bg-white/92 p-5 shadow-xl shadow-slate-900/10">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-green-700">Preparing map</p>
              <p class="mt-1 text-sm text-slate-500">Loading routes, facility markers, and your current position.</p>
            </div>
            <div class="h-9 w-9 animate-spin rounded-full border-2 border-slate-200 border-t-green-700"></div>
          </div>
          <div class="space-y-2">
            <div class="h-3 rounded-full bg-slate-200/80"></div>
            <div class="h-3 w-4/5 rounded-full bg-slate-200/70"></div>
            <div class="h-24 rounded-[24px] bg-slate-100"></div>
          </div>
        </div>
      </div>

      <div 
        v-if="isGuestInfoComplete" 
        class="fixed z-[9999] transition-all duration-500 ease-in-out"
        :class="[
          isControlsMinimized ? 'sm:top-24 sm:right-4 bottom-32 right-4' : 'bottom-28 right-4 lg:bottom-6 lg:right-4 sm:top-24 sm:right-4'
        ]"
      >
        <!-- The actual controls container -->
        <div 
          class="flex transition-all duration-500"
          :class="[
            isControlsMinimized 
              ? 'w-12 h-12 rounded-full items-center justify-center bg-green-700 border-2 border-white/50 shadow-2xl shadow-green-900/40' 
              : 'gap-2 items-center flex-col sm:flex-row lg:flex-col bg-transparent'
          ]"
        >
          <!-- Expansion button (When minimized) -->
          <button 
            v-if="isControlsMinimized"
            @click="isControlsMinimized = false"
            class="flex h-full w-full items-center justify-center text-white"
            title="Expand Map Tools"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="w-6 h-6">
              <path d="M4 6h16M4 12h16m-7 6h7" />
            </svg>
          </button>

          <!-- The actual controls (Shown when not minimized) -->
          <template v-if="!isControlsMinimized">
            <!-- Separate Floating Minimize Button (Above the stack) -->
            <button 
              @click="isControlsMinimized = true"
              class="absolute -top-11 right-0 flex h-10 w-10 items-center justify-center rounded-full border border-white/70 bg-slate-900 text-white shadow-lg shadow-slate-900/20 transition hover:bg-slate-800 active:scale-95"
              title="Collapse map tools"
            >
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3.5" stroke="currentColor" class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>

            <!-- Locate Me Button -->
            <button 
              @click="jumpToMyLocation"
              class="guest-control-button shadow-lg w-10 h-10 lg:w-11 lg:h-11 flex items-center justify-center bg-white/95 backdrop-blur-xl rounded-2xl border border-white/40 active:scale-95 transition-all text-gray-700"
              title="Jump to my location"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 lg:w-6 lg:h-6">
                <circle cx="12" cy="12" r="3" />
                <path d="M12 5V3" />
                <path d="M12 21v-2" />
                <path d="M5 12H3" />
                <path d="M21 12h-2" />
              </svg>
            </button>

            <!-- Refresh Page Button -->
            <button 
              @click="reloadPage"
              class="guest-control-button shadow-lg w-10 h-10 lg:w-11 lg:h-11 flex items-center justify-center bg-white/95 backdrop-blur-xl rounded-2xl border border-white/40 active:scale-95 transition-all text-blue-600"
              title="Refresh Page"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 lg:w-6 lg:h-6">
                <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                <path d="M3 3v5h5" />
              </svg>
            </button>

            <!-- Base Layer Toggle -->
            <div class="bg-white/95 backdrop-blur-xl rounded-2xl shadow-lg border border-white/40 overflow-hidden flex flex-col sm:flex-row lg:flex-col">
              <button 
                @click="setBaseLayer('navigation')"
                :class="['p-2.5 lg:p-3 transition-colors', activeBaseLayer === 'navigation' ? 'bg-green-700 text-white' : 'text-gray-600 hover:bg-gray-100']"
                title="Standard view"
              >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 lg:w-5 lg:h-5">
                  <path d="M9 20l-6-2V6l6 2 6-2 6 2v12l-6-2-6 2z" />
                </svg>
              </button>
              <div class="h-px w-full bg-gray-100 sm:h-full sm:w-px lg:h-px lg:w-full"></div>
              <button 
                @click="setBaseLayer('satellite')"
                :class="['p-2.5 lg:p-3 transition-colors', activeBaseLayer === 'satellite' ? 'bg-green-700 text-white' : 'text-gray-600 hover:bg-gray-100']"
                title="Satellite view"
              >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 lg:w-5 lg:h-5">
                  <path d="M4 4h6l10 10-6 6L4 10V4z" />
                </svg>
              </button>
            </div>

            <!-- Rotation & Compass Controls -->
            <div class="flex flex-col sm:flex-row lg:flex-col gap-2 items-center">
              <!-- Manual Rotation Reset -->
              <button 
                @click="resetRotation"
                :class="[
                  'w-10 h-10 lg:w-11 lg:h-11 flex items-center justify-center rounded-2xl bg-white/95 backdrop-blur-xl shadow-lg transition-all duration-300 border border-white/40',
                  mapRotation !== 0 ? 'text-green-600' : 'text-gray-400'
                ]"
                :style="{ transform: `rotate(${mapRotation}deg)` }"
                title="Reset Rotation"
              >
                 <svg viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5 lg:w-6 lg:h-6">
                    <path d="M12 2L4.5 20.29l.71.71L12 18l6.79 3 .71-.71z" />
                  </svg>
              </button>

              <!-- Compass Follow Mode Toggle -->
              <button 
                @click="toggleCompassMode"
                :class="[
                  'w-10 h-10 lg:w-11 lg:h-11 flex items-center justify-center rounded-2xl transition-all duration-300 shadow-lg border active:scale-95',
                  isCompassModeActive 
                    ? 'bg-sky-500 text-white border-sky-400 shadow-sky-400/30' 
                    : 'bg-white/95 text-gray-400 border-white/40'
                ]"
                title="Follow Compass"
              >
                 <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 lg:w-6 lg:h-6">
                    <circle cx="12" cy="12" r="10" />
                    <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76" />
                  </svg>
              </button>
            </div>
          </template>
        </div>
      </div>

      <!-- Back to AR Floating Button -->
      <div v-if="isARNavigationActive && isARMinimized" class="absolute bottom-6 right-6 z-30">
        <button 
          @click="isARMinimized = false"
          class="flex items-center gap-2 rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-600 px-5 py-3.5 text-sm font-bold text-white shadow-2xl shadow-indigo-900/30 transition-all hover:scale-[1.02] active:scale-95"
        >
          <ReCompass3Fill class="h-5 w-5" />
          Back to AR Mode
        </button>
      </div>

      <GuestSearchPanel
        v-if="isGuestInfoComplete && !isRoutingActive"
        :search-query="searchQuery"
        :categories="categories"
        :selected-category="selectedCategory"
        :filtered-locations="filteredLocations"
        :is-searching="isSearching"
        :show-search-results="showSearchResults"
        :is-listening="voiceSearch.isListening"
        :total-locations="locations.length"
        @update:search-query="searchQuery = $event"
        @clear="clearSearch"
        @voice-search="handleVoiceSearch"
        @update:selected-category="selectedCategory = $event"
        @select-result="selectSearchResult"
      >
        <!-- Inject the user profile button inside the search pill -->
        <template #user-button>
          <UserPanel v-if="page.props.auth?.user" :facilities="sourceFacilities" @route-to="routeToFacility" />
          <div v-else class="flex items-center gap-1.5">
            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-green-900 text-white">
              <UserCircleIcon class="h-4 w-4" />
            </div>
          </div>
        </template>
      </GuestSearchPanel>

      <div
        v-if="isRoutingActive && routeDetails"
        class="absolute left-2.5 right-2.5 top-2.5 z-30 sm:left-1/2 sm:top-4 sm:w-full sm:max-w-md sm:-translate-x-1/2"
      >
        <AppPanel padding="none" class="shadow-2xl !bg-white/95 !backdrop-blur-md border border-white/40 overflow-hidden">
          <!-- Header Area with Minimize Toggle -->
          <div class="px-3 py-2.5 sm:px-5 sm:py-4 transition-all duration-300">
            <div class="flex items-start justify-between gap-3">
              <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                  <p class="text-[9px] font-bold uppercase tracking-[0.2em] text-green-700 sm:text-[11px] sm:tracking-[0.22em]">Active Route</p>
                  <!-- Minimize/Expand Button (Moved to left for visibility) -->
                  <button 
                    @click="isRoutePanelMinimized = !isRoutePanelMinimized"
                    class="rounded-full bg-slate-100/80 p-1 text-slate-500 backdrop-blur-sm transition-all hover:bg-slate-200 hover:text-slate-700 active:scale-90"
                    :title="isRoutePanelMinimized ? 'Expand' : 'Minimize'"
                  >
                    <ChevronUpIcon v-if="!isRoutePanelMinimized" class="h-3.5 w-3.5" />
                    <ChevronDownIcon v-else class="h-3.5 w-3.5" />
                  </button>
                </div>
                
                <div v-show="!isRoutePanelMinimized" class="flex items-baseline gap-2">
                  <p class="mt-0.5 text-sm font-bold text-slate-900 sm:text-lg">{{ routeDetails.distance }}</p>
                  <p class="text-[10px] text-slate-500 sm:text-xs">{{ routeDetails.duration }} min</p>
                </div>
                <p v-show="!isRoutePanelMinimized" class="mt-0.5 text-[10px] text-slate-400 sm:text-sm">
                  Arriving around {{ routeDetails.arrivalTime }}
                </p>
                <!-- Condensed summary when minimized -->
                <div v-show="isRoutePanelMinimized" class="mt-0.5 flex items-center gap-2">
                  <p class="text-xs font-bold text-slate-700">{{ routeDetails.distance }}</p>
                  <span class="text-[10px] text-slate-300">|</span>
                  <p class="text-[10px] font-medium text-slate-500">{{ transportMode }} mode</p>
                </div>
              </div>
              
              <div v-show="!isRoutePanelMinimized" class="rounded-xl bg-green-50 px-2 py-1.5 text-right sm:rounded-2xl sm:px-3 sm:py-2">
                <p class="text-[9px] font-bold uppercase text-green-800 sm:text-[11px]">{{ transportMode }}</p>
                <p class="text-[9px] text-green-600/70 sm:text-xs">Mode</p>
              </div>
            </div>
            
            <div v-if="nextNavigationInstruction && !isRoutePanelMinimized" class="mt-2.5 overflow-hidden rounded-xl border border-slate-100 bg-slate-50/50 sm:mt-4 sm:rounded-2xl transition-all animate-in fade-in slide-in-from-top-2 duration-300">
              <div class="flex items-center gap-2.5 px-3 py-2 sm:gap-3 sm:px-4 sm:py-3">
                <span class="text-sm sm:text-lg">{{ nextNavigationInstruction.icon }}</span>
                <div class="min-w-0 flex-1">
                  <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 sm:text-[11px]">Next step</p>
                  <p class="truncate text-xs font-medium text-slate-900 sm:text-sm">{{ nextNavigationInstruction.text }}</p>
                </div>
                <p class="shrink-0 text-[10px] font-bold text-green-700 sm:text-xs">{{ nextNavigationInstruction.distance }}</p>
              </div>
            </div>
          </div>
        </AppPanel>
      </div>



      <!-- Navigation Controls (Floating Buttons) -->
      <Transition name="fade">
        <div v-if="isRoutingActive && !isARNavigationActive" class="absolute bottom-[calc(2.5rem+env(safe-area-inset-bottom))] sm:bottom-6 left-4 right-4 z-20 flex flex-col items-center gap-3 w-auto max-w-none sm:left-1/2 sm:right-auto sm:-translate-x-1/2 sm:w-full sm:max-w-sm">
          <div class="flex items-center gap-2 w-full animate-in fade-in slide-in-from-bottom-4 duration-500">
            <button 
              @click="isDetailsPanelVisible = true" 
              class="flex-1 bg-white/95 backdrop-blur-md border border-gray-200 shadow-xl rounded-2xl py-3 px-4 flex items-center justify-center gap-2 group active:scale-95 transition-all"
            >
              <div class="bg-blue-50 text-blue-600 rounded-lg p-1 group-hover:bg-blue-100 transition-colors">
                <InformationCircleIcon class="h-5 w-5" />
              </div>
              <span class="text-xs font-bold text-gray-900">Details</span>
            </button>

            <button 
              @click="startARNavigation" 
              class="flex-1 bg-green-700 shadow-xl shadow-green-900/20 rounded-2xl py-3 px-4 flex items-center justify-center gap-2 active:scale-95 transition-all border border-green-600/50 hover:bg-green-800"
            >
              <div class="bg-white/20 rounded-lg p-1">
                <CameraIcon class="h-5 w-5 text-white" />
              </div>
              <span class="text-xs font-bold text-white">AR View</span>
            </button>

            <button 
              @click="clearSearch" 
              class="bg-white/95 backdrop-blur-md border border-red-100 text-red-600 p-3 rounded-2xl shadow-xl hover:bg-red-50 transition-all active:scale-95"
              title="End Navigation"
            >
              <XMarkIcon class="h-5 w-5" />
            </button>

            <button
              @click="voiceNavigation.isVoiceEnabled = !voiceNavigation.isVoiceEnabled"
              :class="[
                'bg-white/95 backdrop-blur-md p-3 rounded-2xl shadow-xl transition-all active:scale-95 border',
                voiceNavigation.isVoiceEnabled
                  ? 'border-emerald-100 text-emerald-600 hover:bg-emerald-50'
                  : 'border-gray-200 text-gray-500 hover:bg-gray-50'
              ]"
              :title="voiceNavigation.isVoiceEnabled ? 'Turn voice guidance off' : 'Turn voice guidance on'"
            >
              <SpeakerWaveIcon v-if="voiceNavigation.isVoiceEnabled" class="h-5 w-5" />
              <SpeakerXMarkIcon v-else class="h-5 w-5" />
            </button>
          </div>
        </div>
      </Transition>

      <!-- Transport Mode Selector -->
      <div v-if="isGuestInfoComplete && !isRoutingActive" class="absolute bottom-[calc(2.5rem+env(safe-area-inset-bottom))] sm:bottom-4 left-4 z-10">
        <!-- Offline Badge -->
        <div v-if="isOffline" class="mb-2 flex items-center gap-1.5 rounded-full bg-amber-500/90 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-white shadow-lg backdrop-blur sm:text-xs">
          <div class="h-2 w-2 animate-pulse rounded-full bg-white"></div>
          Offline Data Active
        </div>
        <div class="flex max-w-[calc(100vw-6rem)] flex-wrap gap-1 rounded-lg bg-white p-1.5 shadow-lg sm:max-w-none sm:p-2">
          <button
            v-for="mode in transportModes"
            :key="mode.value"
            @click="transportMode = mode.value"
            :class="[
              'min-w-[44px] rounded-md px-2.5 py-2 text-xs font-medium transition sm:px-3 sm:text-sm',
              transportMode === mode.value
                ? 'bg-green-900 text-white'
                : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
            ]"
            :title="mode.label"
          >
            <span class="text-base sm:text-lg">{{ mode.icon }}</span>
            <span class="hidden text-xs lg:inline">{{ mode.label }}</span>
          </button>
        </div>
      </div>



      <!-- Route Info Floating Panel -->
      <div
        v-if="false"
        class="absolute left-4 top-20 hidden w-64 rounded-lg border border-gray-200 bg-white shadow-lg sm:block sm:w-72"
      >
        <div class="flex items-center justify-between border-b border-gray-200 bg-green-900 px-3 py-2">
          <h3 class="text-xs font-semibold text-white">Route Info</h3>
          <button
            @click="routeInfo = null"
            class="flex h-5 w-5 items-center justify-center rounded text-gray-400 transition hover:text-white"
          >
            ×
          </button>
        </div>
        <p class="max-h-40 overflow-y-auto px-3 py-2 text-xs leading-relaxed text-gray-700">
          {{ routeInfo }}
        </p>
      </div>

      <!-- Navigation Instructions Floating Panel -->
      <div
        v-if="false"
        class="absolute bottom-20 left-4 right-4 z-20 flex max-h-52 flex-col overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg sm:bottom-4 sm:left-auto sm:w-72"
      >
        <div class="flex items-center justify-between border-b border-gray-200 bg-green-900 px-3 py-2">
          <h3 class="text-xs font-semibold text-white">Navigation</h3>
          <button
            @click="showInstructions = false"
            class="flex h-5 w-5 items-center justify-center rounded text-gray-400 transition hover:text-white"
          >
            ×
          </button>
        </div>
        <div ref="navigationInstructionsContainer" class="overflow-y-auto">
          <div
            v-for="(instruction, idx) in navigationInstructions"
            :key="idx"
            class="flex items-start gap-2 border-b border-gray-100 px-3 py-2 text-xs last:border-b-0"
          >
            <span class="mt-0.5 text-sm">{{ instruction.icon }}</span>
            <div class="min-w-0 flex-1">
              <p class="font-medium text-gray-900">{{ instruction.text }}</p>
              <p class="text-gray-500">{{ instruction.distance }}</p>
            </div>
          </div>
        </div>
      </div>


    </div>

    <GuestWelcomeModal
      :show="showGuestModal"
      :guest-step="guestStep"
      :guest-info="guestInfo"
      :guest-roles="guestRoles"
      :is-saving="isSavingGuestInfo"
      @continue="goToStep2"
      @back="backToStep1"
      @save="saveGuestInfo"
      @select-role="handleRoleSelection"
      @authenticate="continueWithSelectedRole"
    />

    <!-- Photo Gallery Modal -->
    <div
      v-if="isPhotoGalleryOpen"
      @click="closePhotoGallery"
      class="fixed inset-0 z-[10000] flex items-center justify-center bg-black/90 p-4"
    >
      <div
        @click.stop
        class="relative w-full max-w-5xl"
      >
        <!-- Close Button -->
        <button
          @click="closePhotoGallery"
          class="absolute -top-12 right-0 text-white hover:text-gray-300 transition"
        >
          <XMarkIcon class="h-8 w-8" />
        </button>

        <!-- Image Container -->
        <div class="relative bg-white rounded-lg overflow-hidden shadow-2xl">
          <img
            v-if="allFacilityPhotos[currentPhotoIndex]"
            :src="getPhotoUrl(allFacilityPhotos[currentPhotoIndex])"
            :alt="allFacilityPhotos[currentPhotoIndex].caption || 'Photo'"
            class="w-full max-h-[80vh] object-contain bg-gray-100"
            @error="handlePhotoError"
          />

          <!-- Photo Info -->
          <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
            <p v-if="allFacilityPhotos[currentPhotoIndex]?.caption" class="text-sm font-medium text-gray-900 mb-1">
              {{ allFacilityPhotos[currentPhotoIndex].caption }}
            </p>
            <p class="text-xs text-gray-600">
              {{ allFacilityPhotos[currentPhotoIndex]?.guest?.name || 'Guest' }} •
              {{ formatTimestamp(allFacilityPhotos[currentPhotoIndex]?.created_at) }}
            </p>
            <p class="text-xs text-gray-500 mt-1">
              Photo {{ currentPhotoIndex + 1 }} of {{ allFacilityPhotos.length }}
            </p>
          </div>

          <!-- Navigation Buttons -->
          <button
            v-if="currentPhotoIndex > 0"
            @click="previousPhoto"
            class="absolute left-4 top-1/2 -translate-y-1/2 bg-white/90 hover:bg-white rounded-full p-3 shadow-lg transition"
          >
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
            </svg>
          </button>

          <button
            v-if="currentPhotoIndex < allFacilityPhotos.length - 1"
            @click="nextPhoto"
            class="absolute right-4 top-1/2 -translate-y-1/2 bg-white/90 hover:bg-white rounded-full p-3 shadow-lg transition"
          >
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
            </svg>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- AR Navigation Component (Fullscreen Overlay) -->
  <div v-if="isARNavigationActive && selectedLocation" :class="{ 'opacity-0 pointer-events-none': isARMinimized }" class="transition-opacity duration-300">
    <ARNavigation
      :destination="selectedLocation"
      :route-points="currentRoutePoints"
      :all-roads="privateRoutes"
      @ar-started="handleARStarted"
      @ar-stopped="handleARStopped"
      @destination-reached="handleDestinationReached"
      @minimize="isARMinimized = true"
    />
  </div>

  <!-- Back to AR & Switch View Buttons (Shown when minimized) -->
  <div 
    v-if="isARNavigationActive && isARMinimized"
    class="fixed bottom-24 left-1/2 -translate-x-1/2 z-[5000] flex flex-col items-center gap-3 w-full px-6"
  >
    <div class="flex items-center gap-2">
      <!-- Toggle Details Button -->
      <button 
        @click="showDetailsWhileMinimized = !showDetailsWhileMinimized"
        class="flex items-center gap-2 px-4 py-3 bg-white/90 backdrop-blur border border-gray-200 text-blue-600 rounded-full shadow-lg font-bold transition-all transform active:scale-95 text-xs"
      >
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
          <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
        </svg>
        {{ showDetailsWhileMinimized ? 'Hide Details' : 'View Details' }}
      </button>

      <!-- Return to AR Button -->
      <button 
        @click="isARMinimized = false"
        class="flex items-center gap-3 px-6 py-4 bg-blue-600 hover:bg-blue-700 text-white rounded-full shadow-2xl font-bold transition-all transform hover:scale-105 active:scale-95"
      >
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-6 h-6">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
          <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
        </svg>
        Return to AR Navigation
      </button>
    </div>
  </div>
</template>

<style scoped>
#map {
  height: 100vh;
  width: 100%;
  position: relative;
  z-index: 0;
  background-color: #f8fafc; /* Restored to "soft white" */
}

/* Disable gliding transitions during zoom to prevent marker "sliding" */
:global(#map.is-zooming .leaflet-marker-icon),
:global(#map.is-zooming .leaflet-marker-shadow),
:global(#map.is-zooming .leaflet-popup),
:global(#map.is-zooming .facility-marker > div) {
    transition: none !important;
}

:global(.guest-map-controls) {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  background: rgba(255, 255, 255, 0.96);
  padding: 12px;
  border-radius: 14px;
  border: 1px solid #e5e7eb;
  box-shadow: 0 10px 30px rgba(15, 23, 42, 0.18);
  backdrop-filter: blur(4px);
}

:global(.guest-base-toggle) {
  display: flex;
  gap: 8px;
}

:global(.guest-control-button) {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  border: 1px solid #e5e7eb;
  background: #f9fafb;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #374151;
  cursor: pointer;
  transition: transform 0.18s ease, background 0.18s ease, color 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
}

:global(.guest-control-button svg) {
  width: 20px;
  height: 20px;
}

:global(.guest-control-button:hover) {
  background: #eef2ff;
  color: #1d4ed8;
  border-color: #c7d2fe;
  box-shadow: 0 8px 18px rgba(59, 130, 246, 0.25);
  transform: translateY(-1px);
}

:global(.guest-control-button.is-active) {
  background: #1d4ed8;
  color: #ffffff;
  border-color: #1d4ed8;
  box-shadow: 0 10px 24px rgba(29, 78, 216, 0.35);
}

:global(.guest-control-button__locate) {
  background: #111827;
  color: #ffffff;
  border-color: #111827;
  width: 48px;
  height: 48px;
}

:global(.guest-control-button__locate:hover) {
  background: #1f2937;
  border-color: #1f2937;
  box-shadow: 0 8px 22px rgba(17, 24, 39, 0.35);
}

.user-marker, .destination-marker, .facility-marker {
  background: none;
  border: none;
}

.facility-label {
  background: white;
  border: 1px solid #3B82F6;
  border-radius: 6px;
  padding: 2px 6px;
  font-size: 11px;
  color: #1E3A8A;
  font-weight: 600;
  box-shadow: 0 1px 4px rgba(0,0,0,0.2);
  white-space: nowrap;
  pointer-events: none;
}

@keyframes pulse {
  0% {
    transform: scale(1);
    opacity: 1;
  }
  50% {
    transform: scale(1.1);
    opacity: 0.8;
  }
  100% {
    transform: scale(1);
    opacity: 1;
  }
}

.user-location-marker {
  background: none !important;
  border: none !important;
}

.user-popup {
  font-family: system-ui, -apple-system, sans-serif;
  font-weight: 500;
}

.leaflet-interactive {
  stroke-linecap: round;
  stroke-linejoin: round;
}

/* Enhanced visibility for satellite view */
.leaflet-overlay-pane .leaflet-interactive {
  filter: drop-shadow(0 0 2px rgba(0, 0, 0, 0.5));
}

/* Ensure facility markers are visible on all base layers */
.facility-marker {
  filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.4));
}

:global(.facility-marker-shell) {
  position: relative;
  width: 28px;
  height: 28px;
}

:global(.facility-marker-pin) {
  position: relative;
  z-index: 2;
}

:global(.facility-marker-name) {
  position: absolute;
  left: 50%;
  top: 32px;
  max-width: 150px;
  padding: 3px 7px;
  border: 1px solid rgba(37, 99, 235, 0.35);
  border-radius: 6px;
  background: rgba(255, 255, 255, 0.96);
  box-shadow: 0 4px 10px rgba(15, 23, 42, 0.18);
  color: #1e3a8a;
  font-size: 11px;
  font-weight: 700;
  line-height: 1.2;
  opacity: 0;
  overflow: hidden;
  pointer-events: none;
  text-align: center;
  text-overflow: ellipsis;
  transform: translate(-50%, -4px);
  transition: opacity 0.15s ease, transform 0.15s ease;
  white-space: nowrap;
  z-index: 1;
}

:global(#map.facility-labels-visible .facility-marker-name) {
  opacity: 1;
  transform: translate(-50%, 0);
}

/* Enhanced polygon borders for satellite view */
.leaflet-overlay-pane svg path.leaflet-interactive {
  stroke-width: 3;
}

/* Facility popup styling — modern dark card */
:global(.facility-popup .leaflet-popup-content-wrapper) {
  background: #ffffff;
  border: 1px solid rgba(226, 232, 240, 0.95);
  border-radius: 18px;
  box-shadow:
    0 18px 36px rgba(15, 23, 42, 0.16),
    0 1px 0 rgba(255,255,255,0.8) inset;
  padding: 0;
  overflow: hidden;
}

:global(.facility-popup .leaflet-popup-content) {
  margin: 0;
  min-width: 230px;
}

:global(.facility-popup .leaflet-popup-tip-container) {
  display: none;
}

:global(.facility-popup .leaflet-popup-tip) {
  background: #ffffff;
  box-shadow: none;
}

/* Polygon tooltip styling */
.polygon-tooltip {
  background: rgba(0, 0, 0, 0.8) !important;
  border: none !important;
  border-radius: 6px !important;
  padding: 6px 12px !important;
  color: white !important;
  font-size: 13px !important;
  font-weight: 500 !important;
  box-shadow: 0 4px 12px rgba(0,0,0,0.3) !important;
}

.polygon-tooltip::before {
  border-top-color: rgba(0, 0, 0, 0.8) !important;
}

/* ── Note Bubble Marker (Custom DivIcon) ──────────────────── */
:global(.note-bubble-marker) {
  background: transparent;
  border: none !important;
  pointer-events: none !important;
}

:global(.note-bubble-container) {
  background: linear-gradient(145deg, #1e293b 0%, #0f172a 100%);
  border: 1px solid rgba(99, 179, 251, 0.22);
  border-radius: 20px;
  padding: 14px 14px 12px;
  min-width: 210px;
  max-width: 256px;
  box-shadow:
    0 24px 48px rgba(0, 0, 0, 0.55),
    0 8px 20px rgba(0, 0, 0, 0.35),
    0 0 0 1px rgba(255,255,255,0.04) inset;
  position: relative;
  animation: bubblePop 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) both;
  backdrop-filter: blur(20px);
  pointer-events: auto !important;
}

@keyframes bubblePop {
  0%   { transform: scale(0.72) translateY(-100%); opacity: 0; }
  100% { transform: scale(1)    translateY(-100%); opacity: 1; }
}

:global(.note-bubble-header) {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin-bottom: 10px;
}

:global(.note-bubble-meta) {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}

:global(.note-bubble-label) {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 9px;
  font-weight: 800;
  color: #38bdf8;
  text-transform: uppercase;
  letter-spacing: 0.16em;
}

:global(.note-bubble-label::before) {
  content: '';
  display: inline-block;
  width: 6px;
  height: 6px;
  background: #38bdf8;
  border-radius: 50%;
  box-shadow: 0 0 6px #38bdf8;
  animation: pulseDot 2s ease-in-out infinite;
}

@keyframes pulseDot {
  0%, 100% { opacity: 1; transform: scale(1); }
  50%       { opacity: 0.5; transform: scale(1.4); }
}

:global(.note-bubble-title) {
  font-size: 13px;
  font-weight: 700;
  color: #f1f5f9;
  line-height: 1.25;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

:global(.note-bubble-time) {
  font-size: 9.5px;
  color: #64748b;
  font-weight: 500;
}

:global(.note-bubble-delete) {
  background: rgba(239, 68, 68, 0.12);
  border: 1px solid rgba(239, 68, 68, 0.2);
  border-radius: 50%;
  width: 28px;
  height: 28px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: #f87171;
  transition: all 0.2s ease;
  flex-shrink: 0;
  padding: 0;
}

:global(.note-bubble-delete:hover) {
  background: #ef4444;
  border-color: #ef4444;
  color: white;
  box-shadow: 0 0 12px rgba(239,68,68,0.5);
  transform: scale(1.05);
}

:global(.note-bubble-delete:active) {
  transform: scale(0.93);
}

:global(.note-bubble-action) {
  display: block;
  width: 100%;
  border: 1px solid rgba(99, 179, 251, 0.16);
  background: linear-gradient(135deg, rgba(30,58,138,0.45), rgba(14,165,233,0.15));
  padding: 10px 12px;
  text-align: left;
  cursor: pointer;
  border-radius: 14px;
  transition:
    transform 0.2s ease,
    box-shadow 0.2s ease,
    border-color 0.2s ease,
    background 0.2s ease;
  position: relative;
  overflow: hidden;
}

:global(.note-bubble-action::before) {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, rgba(56,189,248,0.08), transparent);
  opacity: 0;
  transition: opacity 0.2s ease;
  border-radius: inherit;
}

:global(.note-bubble-action:hover::before) {
  opacity: 1;
}

:global(.note-bubble-kicker) {
  margin-bottom: 5px;
  font-size: 9px;
  font-weight: 800;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: #38bdf8;
}

:global(.note-bubble-content) {
  font-size: 12.5px;
  color: #cbd5e1;
  line-height: 1.55;
  word-break: break-word;
  font-weight: 400;
  display: -webkit-box;
  -webkit-line-clamp: 4;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

:global(.note-bubble-action:hover) {
  border-color: rgba(56, 189, 248, 0.4);
  box-shadow:
    0 8px 24px rgba(14, 165, 233, 0.25),
    0 0 0 1px rgba(56, 189, 248, 0.15) inset;
  transform: translateY(-1px);
}

:global(.note-bubble-action:hover .note-bubble-content) {
  color: #e2e8f0;
}

:global(.note-bubble-action:hover .note-bubble-kicker) {
  color: #7dd3fc;
}

:global(.note-bubble-arrow) {
  position: absolute;
  bottom: -10px;
  left: 50%;
  transform: translateX(-50%);
  width: 0;
  height: 0;
  border-left: 11px solid transparent;
  border-right: 11px solid transparent;
  border-top: 11px solid #1e293b;
  filter: drop-shadow(0 3px 6px rgba(0,0,0,0.5));
}

:global(.note-bubble-arrow::before) {
  content: '';
  position: absolute;
  bottom: 2px;
  left: -12px;
  width: 0;
  height: 0;
  border-left: 12px solid transparent;
  border-right: 12px solid transparent;
  border-top: 12px solid rgba(99, 179, 251, 0.22);
}

@media (max-width: 640px) {
  :global(.note-bubble-container) {
    min-width: 176px;
    max-width: 220px;
    padding: 11px 11px 10px;
    border-radius: 16px;
  }

  :global(.note-bubble-title) { font-size: 12px; }

  :global(.note-bubble-content) {
    font-size: 11.5px;
    -webkit-line-clamp: 3;
  }

  :global(.note-bubble-delete) {
    width: 26px;
    height: 26px;
  }
}

/* Note bubble for own notes (displayed on map) */
.note-bubble-own {
  position: relative;
  background: #DBEAFE;
  border: 2px solid #3B82F6;
  border-radius: 8px;
  padding: 8px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.2);
  max-width: 200px;
}

/* Note bubble for other users' notes */
.note-bubble-other {
  position: relative;
  background: #F3F4F6;
  border: 2px solid #9CA3AF;
  border-radius: 8px;
  padding: 8px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.2);
  max-width: 200px;
}

/* Legacy note-bubble class (for backward compatibility) */
.note-bubble {
  position: relative;
  background: white;
  border: 2px solid #fbbf24;
  border-radius: 8px;
  padding: 8px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.2);
  max-width: 200px;
}

.note-content {
  font-size: 12px;
  color: #374151;
  line-height: 1.4;
}

.note-delete-btn {
  position: absolute;
  top: -8px;
  right: -8px;
  background: #ef4444;
  color: white;
  border: 2px solid white;
  border-radius: 50%;
  width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  box-shadow: 0 2px 4px rgba(0,0,0,0.2);
  transition: all 0.2s;
}

.note-delete-btn:hover {
  background: #dc2626;
  transform: scale(1.1);
}

.note-arrow {
  position: absolute;
  bottom: -10px;
  left: 50%;
  transform: translateX(-50%);
  width: 0;
  height: 0;
  border-left: 10px solid transparent;
  border-right: 10px solid transparent;
  border-top: 10px solid;
  border-top-color: inherit;
}

.note-bubble-own .note-arrow {
  border-top-color: #3B82F6;
}

.note-bubble-other .note-arrow {
  border-top-color: #9CA3AF;
}

/* Animation for navigation instructions update */
@keyframes slideInRight {
  from {
    opacity: 0;
    transform: translateX(10px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

.navigation-instruction-enter-active {
  animation: slideInRight 0.3s ease-out;
}

.details-panel-enter-active,
.details-panel-leave-active {
  transition: transform 0.3s ease, opacity 0.3s ease;
}

/* Desktop: slide from left */
@media (min-width: 768px) {
  .details-panel-enter-from,
  .details-panel-leave-to {
    transform: translateX(-16px);
    opacity: 0;
  }
}

/* Mobile: slide from bottom */
@media (max-width: 767px) {
  .details-panel-enter-from,
  .details-panel-leave-to {
    transform: translateY(100%);
    opacity: 0;
  }
}

/* Custom scrollbar for feedback list */
.scrollbar-thin::-webkit-scrollbar {
  width: 6px;
}

.scrollbar-thin::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 3px;
}

.scrollbar-thin::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 3px;
}

.scrollbar-thin::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}
/* Map Rotation Counter-Correction */
.facility-marker > div,
.leaflet-popup-content-wrapper,
.leaflet-popup-tip {
    transform: rotate(calc(var(--map-rotation, 0) * -1deg)) !important;
    transition: transform 0.5s ease-in-out;
}

.guest-control-button.is-active {
    background: #15803d !important; /* green-700 */
    color: white !important;
    border-color: #15803d !important;
    transform: scale(1.1);
}

.guest-control-button__compass.is-active {
    background: #0ea5e9 !important; /* sky-500 */
    border-color: #0ea5e9 !important;
    animation: pulse-blue 2s infinite;
}

@keyframes pulse-blue {
    0% { box-shadow: 0 0 0 0 rgba(14, 165, 233, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(14, 165, 233, 0); }
    100% { box-shadow: 0 0 0 0 rgba(14, 165, 233, 0); }
}

#map[style*="rotate"] .leaflet-marker-icon,
#map[style*="rotate"] .leaflet-marker-shadow,
#map[style*="rotate"] .leaflet-popup {
    transition: transform 0.5s ease-in-out;
}

/* We will inject dynamic CSS to counter-rotate markers if needed, 
   but for now, we apply a general transition to everything on the map 
   so the rotation looks smooth across all layers. */

.guest-map-controls {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 20px !important;
    margin-right: 12px !important;
}

.guest-control-button {
    width: 44px;
    height: 44px;
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.4);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #475569;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
}

</style>
