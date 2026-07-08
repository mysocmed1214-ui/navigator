<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { ChatBubbleLeftRightIcon, ChevronDownIcon, ChevronUpIcon, ClockIcon } from '@heroicons/vue/24/outline'
import { useToast } from 'vue-toastification'
import axios from 'axios'
import StudentDashboardPanel from './StudentDashboardPanel.vue'
import StudentNotificationCenter from './StudentNotificationCenter.vue'

const props = defineProps({
  facilities: { type: Array, default: () => [] },
})

const emit = defineEmits(['route-to'])

const page = usePage()
const toast = useToast()
const isOpen = ref(false)
const isLoggingOut = ref(false)
const activities = ref([])
const isLoadingAct = ref(false)
const activeTab = ref('dashboard')
const activeTabKey = 'user_panel_active_tab_v1'

const user = computed(() => page.props.auth?.user)
const roleLabel = computed(() => {
  const role = user.value?.role
  if (role === 'faculty') return { text: 'Faculty', cls: 'bg-blue-100 text-blue-800' }
  if (role === 'visitor') return { text: 'Visitor', cls: 'bg-amber-100 text-amber-800' }
  return { text: 'Student', cls: 'bg-green-100 text-green-800' }
})
const initials = computed(() => (user.value?.name || '').split(' ').map((word) => word[0]).join('').slice(0, 2).toUpperCase())

const toggle = async () => {
  isOpen.value = !isOpen.value
  if (isOpen.value && activities.value.length === 0) await loadActivities()
}

const loadActiveTab = () => {
  const saved = localStorage.getItem(activeTabKey)
  if (saved === 'dashboard' || saved === 'notifications' || saved === 'account') activeTab.value = saved
}

const loadActivities = async () => {
  isLoadingAct.value = true
  try {
    const response = await axios.get('/user/activity')
    activities.value = response.data.activities || []
  } catch (error) {
    console.error('Failed to load activities', error)
  } finally {
    isLoadingAct.value = false
  }
}

const logout = async () => {
  if (!confirm('Are you sure you want to logout?')) return
  isLoggingOut.value = true
  try {
    await axios.post('/logout')
    toast.success('Logged out successfully')
    
    // Completely wipe out the guest tracking session so the welcome modal triggers on reload
    sessionStorage.removeItem('guestInfo')

    setTimeout(() => window.location.reload(), 600)
  } catch (error) {
    toast.error('Logout failed. Please try again.')
    isLoggingOut.value = false
  }
}

onMounted(loadActiveTab)
watch(activeTab, () => localStorage.setItem(activeTabKey, activeTab.value))
</script>

<template>
  <div class="relative z-30">
    <button @click="toggle" class="flex items-center gap-2 rounded-full border border-gray-200 bg-white py-1 pl-1 pr-3 shadow-lg transition-all duration-200 hover:shadow-xl">
      <div class="flex h-8 w-8 items-center justify-center rounded-full bg-green-900 text-xs font-bold text-white">{{ initials }}</div>
      <div class="hidden text-left leading-tight sm:block">
        <p class="max-w-[120px] truncate text-xs font-semibold text-gray-800">{{ user?.name }}</p>
        <p class="text-[10px] text-gray-500">{{ roleLabel.text }}</p>
      </div>
      <ChevronDownIcon v-if="!isOpen" class="h-4 w-4 text-gray-400" />
      <ChevronUpIcon v-else class="h-4 w-4 text-gray-400" />
    </button>

    <Transition
      enter-active-class="transition ease-out duration-200"
      enter-from-class="opacity-0 scale-95 translate-y-1"
      enter-to-class="opacity-100 scale-100 translate-y-0"
      leave-active-class="transition ease-in duration-150"
      leave-from-class="opacity-100 scale-100 translate-y-0"
      leave-to-class="opacity-0 scale-95 translate-y-1"
    >
      <div v-if="isOpen" class="absolute right-0 top-full mt-2 w-80 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">
        <div class="bg-gradient-to-br from-green-900 to-green-700 px-4 py-4 text-white">
          <div class="flex items-center gap-3">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-white/20 text-lg font-bold">{{ initials }}</div>
            <div class="min-w-0 flex-1">
              <p class="truncate font-semibold">{{ user?.name }}</p>
              <p class="truncate text-xs text-green-200">{{ user?.email }}</p>
              <span :class="['mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium', roleLabel.cls]">{{ roleLabel.text }}</span>
            </div>
          </div>
          <p v-if="user?.id_number" class="mt-2 text-xs text-green-300">ID: {{ user.id_number }}</p>
        </div>

        <div class="flex gap-1 border-b border-gray-100 bg-gray-50 px-2 py-2 text-xs font-medium text-gray-600">
          <button class="rounded-full px-3 py-1" :class="activeTab === 'dashboard' ? 'bg-white text-green-900 shadow' : ''" @click="activeTab = 'dashboard'">Dashboard</button>
          <button class="rounded-full px-3 py-1" :class="activeTab === 'notifications' ? 'bg-white text-green-900 shadow' : ''" @click="activeTab = 'notifications'">Notifications</button>
          <button class="rounded-full px-3 py-1" :class="activeTab === 'account' ? 'bg-white text-green-900 shadow' : ''" @click="activeTab = 'account'">Account</button>
        </div>

        <div class="max-h-[calc(100vh-120px)] overflow-y-auto px-4 py-3 sm:max-h-[70vh]">
          <StudentDashboardPanel v-if="activeTab === 'dashboard'" :embedded="true" :show-header="false" :is-open="true" :facilities="props.facilities" @route-to="emit('route-to', $event)" />
          <StudentNotificationCenter v-else-if="activeTab === 'notifications'" :embedded="true" :show-header="false" :is-open="true" :facilities="props.facilities" @route-to="emit('route-to', $event)" />

          <div v-else class="space-y-4">
            <div class="rounded-2xl border border-gray-100 bg-white p-3">
              <div class="mb-3 flex items-center gap-2">
                <ClockIcon class="h-4 w-4 text-gray-500" />
                <h3 class="text-sm font-semibold text-gray-700">Recent Feedback</h3>
              </div>
              <div v-if="isLoadingAct" class="flex justify-center py-4"><div class="h-5 w-5 animate-spin rounded-full border-2 border-green-900 border-t-transparent"></div></div>
              <div v-else-if="activities.length === 0" class="py-4 text-center"><ChatBubbleLeftRightIcon class="mx-auto mb-1 h-8 w-8 text-gray-300" /><p class="text-xs text-gray-400">No feedback submitted yet</p></div>
              <ul v-else class="max-h-48 space-y-2 overflow-y-auto">
                <li v-for="item in activities" :key="item.id" class="flex gap-2 rounded-lg bg-gray-50 p-2 transition hover:bg-gray-100">
                  <ChatBubbleLeftRightIcon class="mt-0.5 h-4 w-4 shrink-0 text-green-700" />
                  <div class="min-w-0 flex-1"><p class="truncate text-xs font-medium text-gray-800">{{ item.facility_name }}</p><p class="truncate text-xs italic text-gray-500">"{{ item.message }}"</p><p class="mt-0.5 text-[10px] text-gray-400">{{ item.created_at }}</p></div>
                </li>
              </ul>
              <button @click="loadActivities" class="mt-2 w-full py-1 text-xs font-medium text-green-700 transition hover:text-green-900">Refresh</button>
            </div>

            <button @click="logout" :disabled="isLoggingOut" class="flex w-full items-center justify-center gap-2 rounded-xl bg-red-50 px-4 py-2 text-sm font-medium text-red-700 transition hover:bg-red-100 disabled:cursor-not-allowed disabled:opacity-50">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M18 12H9m0 0l3-3m-3 3l3 3" /></svg>
              {{ isLoggingOut ? 'Logging out...' : 'Logout' }}
            </button>
          </div>
        </div>
      </div>
    </Transition>

    <div v-if="isOpen" class="fixed inset-0 z-[-1]" @click="isOpen = false" />
  </div>
</template>
