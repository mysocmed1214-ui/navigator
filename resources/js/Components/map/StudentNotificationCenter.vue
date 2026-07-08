<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import axios from 'axios'
import { useToast } from 'vue-toastification'

const props = defineProps({
  isOpen: { type: Boolean, default: false },
  onClose: { type: Function, default: null },
  embedded: { type: Boolean, default: false },
  showHeader: { type: Boolean, default: true },
  facilities: { type: Array, default: () => [] },
})

const emit = defineEmits(['route-to'])

const toast = useToast()
const isLoading = ref(false)
const summary = ref({ next_class: null, todos: [] })
const classes = ref([])
const settings = ref({
  class_reminders: true,
  route_alerts: true,
  campus_events: true,
  emergency_alerts: true,
  weather_alerts: false,
})

const reminderItems = computed(() => {
  const items = []
  
  const findFacilityId = (name) => {
    if (!name || !props.facilities.length) return null
    const f = props.facilities.find(item => (item.name || '').toLowerCase().includes(name.toLowerCase()))
    return f ? f.id : null
  }

  // 1. Next immediate class
  if (summary.value.next_class) {
    items.push({
      title: `Next Class: ${summary.value.next_class.class.subject_name}`,
      detail: `${summary.value.next_class.class.building || ''} ${summary.value.next_class.class.room || ''}`.trim(),
      type: 'class-next',
      facility_id: findFacilityId(summary.value.next_class.class.building)
    })
  }

  // 2. Tomorrow's classes (24-hour warning)
  if (settings.value.class_reminders && classes.value.length) {
    const tomorrowDay = (new Date().getDay() + 1) % 7
    classes.value.forEach(cls => {
      (cls.schedules || []).forEach(sched => {
        if (Number(sched.day_of_week) === tomorrowDay) {
          items.push({
            title: `Tomorrow: ${cls.subject_name}`,
            detail: `Starts at ${sched.start_time}${cls.building ? ` in ${cls.building}` : ''}`,
            type: 'class-tomorrow',
            facility_id: findFacilityId(cls.building)
          })
        }
      })
    })
  }

  // 3. To-dos
  summary.value.todos.forEach((todo) => {
    items.push({
      title: todo.title,
      detail: todo.due_at ? `Due ${todo.due_at}` : 'No due date',
      type: 'todo'
    })
  })

  return items
})

const handleItemClick = (item) => {
  if (item.facility_id) {
    emit('route-to', item.facility_id)
    if (props.onClose) props.onClose()
  }
}

const loadData = async () => {
  isLoading.value = true
  try {
    const [sum, notif, cls] = await Promise.all([
      axios.get('/student/dashboard/summary'),
      axios.get('/student/notifications'),
      axios.get('/student/classes'),
    ])
    summary.value = sum.data
    settings.value = notif.data
    classes.value = cls.data
  } catch (error) {
    console.error('Failed to load reminders:', error)
    toast.error(error.response?.data?.message || 'Failed to load reminders.')
  } finally {
    isLoading.value = false
  }
}

const saveSettings = async () => {
  try {
    await axios.post('/student/notifications', settings.value)
    toast.success('Notification settings saved.')
  } catch (error) {
    console.error('Failed to save notification settings:', error)
    toast.error(error.response?.data?.message || 'Failed to save notification settings.')
  }
}

watch(() => props.isOpen, (open) => {
  if (open) loadData()
})

onMounted(() => {
  if (props.isOpen || props.embedded) loadData()
})
</script>

<template>
  <div :class="embedded ? 'w-full' : 'absolute right-4 top-20 z-40 w-[320px] rounded-3xl border border-gray-100 bg-white shadow-2xl'">
    <div v-if="showHeader" class="flex items-center justify-between border-b border-gray-100 bg-green-900 px-4 py-3 text-white">
      <div>
        <p class="text-xs uppercase tracking-[0.2em] text-green-200">Notifications</p>
        <h3 class="text-base font-semibold">Reminders Center</h3>
      </div>
      <button class="rounded-full bg-white/10 px-3 py-1 text-xs font-semibold" @click="onClose && onClose()">Close</button>
    </div>

    <div :class="embedded ? 'px-4 py-3' : 'max-h-[60vh] overflow-y-auto px-4 py-3'">
      <div v-if="isLoading" class="py-8 text-center text-sm text-gray-500">Loading reminders...</div>
      <div v-else class="space-y-3">
        <div class="rounded-2xl border border-gray-100 bg-white p-3">
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Upcoming</p>
          <div class="mt-2 space-y-2">
            <div 
              v-for="(item, index) in reminderItems" 
              :key="index" 
              class="rounded-xl border border-gray-100 bg-gray-50 px-3 py-2 text-xs transition-colors"
              :class="item.facility_id ? 'cursor-pointer hover:bg-green-50 active:bg-green-100' : ''"
              @click="handleItemClick(item)"
            >
              <div class="flex items-start justify-between gap-2">
                <div>
                  <p class="font-semibold text-gray-900">{{ item.title }}</p>
                  <p class="text-[10px] text-gray-500">{{ item.detail }}</p>
                </div>
                <div v-if="item.facility_id" class="text-[9px] font-bold text-green-700 uppercase pt-0.5">View</div>
              </div>
            </div>
            <p v-if="reminderItems.length === 0" class="text-xs text-gray-400">No reminders yet.</p>
          </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-3">
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Notification Settings</p>
          <div class="mt-3 space-y-2 text-xs">
            <label class="flex items-center justify-between"><span>Enable Class reminders</span><input v-model="settings.class_reminders" type="checkbox" /></label>
          </div>
          <button class="mt-3 w-full rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white" @click="saveSettings">Save Settings</button>
        </div>
      </div>
    </div>
  </div>
</template>
