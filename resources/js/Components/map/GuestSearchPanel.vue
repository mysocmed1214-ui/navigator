<script setup>
import { MagnifyingGlassIcon, MicrophoneIcon, XMarkIcon } from '@heroicons/vue/24/outline'
import AppEmptyState from '../ui/AppEmptyState.vue'

defineProps({
  searchQuery: { type: String, default: '' },
  categories: { type: Array, default: () => [] },
  selectedCategory: { type: String, default: 'All' },
  filteredLocations: { type: Array, default: () => [] },
  isSearching: { type: Boolean, default: false },
  showSearchResults: { type: Boolean, default: false },
  isListening: { type: Boolean, default: false },
  totalLocations: { type: Number, default: 0 },
  resultLabel: { type: String, default: 'Campus Navigator' },
})

const emit = defineEmits([
  'update:searchQuery',
  'clear',
  'voice-search',
  'update:selectedCategory',
  'select-result',
])

const highlightText = (text, query) => {
  if (!query || !text) return text
  const escapedQuery = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
  const regex = new RegExp(`(${escapedQuery})`, 'gi')
  return text.replace(regex, '<span class="text-red-500 font-bold">$1</span>')
}

// Map category to SVG-style icon character for that "outlined box" look
const categoryIcon = (cat) => {
  const map = {
    'Academic':   '🏛',
    'Building':   '🚪',
    'Class':      '🗓',
    'Classroom':  '🗓',
    'Labs':       '🔬',
    'Default':    '📍',
    'Office':     '🏢',
    'Library':    '📚',
    'Cafeteria':  '🍽',
    'Clinic':     '🏥',
    'Sports':     '⚽',
  }
  return map[cat] ?? '📍'
}
</script>

<template>
  <!-- Positioned to leave room for the RM avatar on the right -->
  <div class="absolute left-3 right-2 top-3 z-30 sm:right-auto sm:left-1/2 sm:top-4 sm:w-full sm:max-w-xl sm:-translate-x-1/2 sm:px-4">

    <!-- ===== ROW 1: WHITE PILL SEARCH BAR ===== -->
    <!-- Full capsule / rounded-full — mic is inside, RM button appears outside right end -->
    <div class="flex items-center gap-2 rounded-full bg-white px-4 py-2.5 shadow-md border border-gray-100">
      <!-- Search icon -->
      <MagnifyingGlassIcon class="h-4 w-4 shrink-0 text-gray-400" />

      <!-- Input -->
      <input
        :value="searchQuery"
        type="text"
        placeholder="Search building, office..."
        class="w-full border-0 bg-transparent text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none focus:ring-0"
        @input="emit('update:searchQuery', $event.target.value)"
      />

      <!-- Clear X button -->
      <button
        v-if="searchQuery"
        type="button"
        class="p-1 text-gray-400 hover:text-gray-600 transition"
        @click="emit('clear')"
      >
        <XMarkIcon class="h-3.5 w-3.5" />
      </button>

      <!-- Mic — green circle matching the RM avatar style -->
      <button
        type="button"
        :class="[
          'flex h-8 w-8 shrink-0 items-center justify-center rounded-full transition',
          isListening ? 'bg-green-500 text-white' : 'bg-green-700 text-white hover:bg-green-800',
        ]"
        :title="isListening ? 'Listening...' : 'Voice search'"
        @click="emit('voice-search')"
      >
        <MicrophoneIcon class="h-4 w-4" />
      </button>

      <!-- Slot for the user profile button (RM avatar) -->
      <template v-if="$slots['user-button']">
        <div class="h-6 w-px shrink-0 bg-gray-200 mx-1"></div>
        <slot name="user-button" />
      </template>
    </div>

    <!-- ===== ROW 2: GREEN CATEGORY PILLS ROW ===== -->
    <div
      class="mt-1.5 flex items-center gap-2 overflow-x-auto rounded-full bg-[#e8f5ee] bg-opacity-90 px-3 py-2 shadow-sm"
      style="scrollbar-width: none; -webkit-overflow-scrolling: touch;"
    >
      <button
        v-for="category in categories"
        :key="category"
        type="button"
        :class="[
          'shrink-0 flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[12px] font-semibold transition-all duration-150',
          selectedCategory === category
            ? 'bg-green-800 text-white'
            : 'text-green-900 hover:bg-green-700/20',
        ]"
        @click="emit('update:selectedCategory', category)"
      >
        <!-- "All" just text, others show icon -->
        <span v-if="category !== 'All'" class="text-[11px]">{{ categoryIcon(category) }}</span>
        {{ category }}
      </button>
    </div>

    <!-- ===== SEARCH RESULTS DROPDOWN ===== -->
    <div
      v-if="showSearchResults"
      class="mt-2 overflow-hidden rounded-2xl bg-white border border-gray-100 shadow-xl"
    >
      <!-- Loading -->
      <div v-if="isSearching" class="px-4 py-5 text-center">
        <div class="mx-auto h-5 w-5 animate-spin rounded-full border-2 border-gray-100 border-t-green-700"></div>
        <p class="mt-2 text-xs text-gray-400">Searching...</p>
      </div>

      <!-- Empty -->
      <AppEmptyState
        v-else-if="filteredLocations.length === 0"
        title="No matches found"
        message="Try another keyword or category."
        compact
      >
        <template #icon><MagnifyingGlassIcon class="h-5 w-5" /></template>
      </AppEmptyState>

      <!-- Results -->
      <div v-else class="max-h-[45vh] overflow-y-auto sm:max-h-[58vh]">
        <!-- Count -->
        <div class="sticky top-0 z-10 border-b border-gray-100 bg-white px-4 py-2">
          <p class="text-[10px] font-semibold uppercase tracking-widest text-gray-400">
            {{ filteredLocations.length }} {{ filteredLocations.length === 1 ? 'Result' : 'Results' }}
          </p>
        </div>

        <!-- List -->
        <div class="divide-y divide-gray-100">
          <button
            v-for="location in filteredLocations"
            :key="location.id"
            type="button"
            class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-gray-50 active:bg-gray-100"
            @click="emit('select-result', location)"
          >
            <!-- Icon bubble -->
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-xl">
              {{ location.icon }}
            </div>

            <!-- Info -->
            <div class="min-w-0 flex-1">
              <div class="flex items-center justify-between gap-2">
                <p class="truncate text-sm font-semibold text-gray-800" v-html="highlightText(location.name, searchQuery)"></p>
                <span class="shrink-0 rounded-full bg-green-50 px-2 py-0.5 text-[10px] font-semibold text-green-700">
                  Floor {{ location.floor_number ?? 'G' }}
                </span>
              </div>
              <div class="mt-0.5 flex items-center gap-1.5">
                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-medium text-gray-500">{{ location.category || 'General' }}</span>
                <span v-if="location.department" class="truncate text-[10px] text-gray-400">· {{ location.department }}</span>
              </div>
              <p v-if="location.description" class="mt-1 line-clamp-1 text-[11px] text-gray-400" v-html="highlightText(location.description, searchQuery)"></p>
            </div>

            <!-- Arrow -->
            <svg class="h-4 w-4 shrink-0 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
          </button>
        </div>
      </div>
    </div>

  </div>
</template>
