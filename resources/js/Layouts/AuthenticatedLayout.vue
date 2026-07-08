<script setup>
import { ref, toRefs, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { BxSolidNavigation, AkDashboard, ClBuilding01, BsChatDots, BsFileText, BsMap, BsSearch, BsPersonCircle, BsBoxArrowRight, BsClipboardCheck, BsChevronLeft, BsChevronRight } from '@kalimahapps/vue-icons';
import { route } from 'ziggy-js';
import axios from 'axios';
import { useReactiveStore } from '../store/reactives/reactive';
import Loader from '../Components/loader/Loader.vue';

const reactive = useReactiveStore();
const { isLoading } = toRefs(reactive);

const message = ref('Processing logout...');
const mobileMenuOpen = ref(false);
const sidebarCollapsed = ref(false);

const logout = async () => {
  try {
    isLoading.value = true;
    message.value = 'Processing logout...';
    const response = await axios.post(route('logout'));
    message.value = response.data.message || 'Logged out successfully. Redirecting to login page...';
    setTimeout(() => { window.location.href = route('login'); }, 2000);
  } catch (error) {
    message.value = 'An error occurred during logout. Please try again.';
    setTimeout(() => { isLoading.value = false; }, 2000);
  }
};

const navItems = [
  { name: 'Overview', route: 'reports.dashboard', icon: AkDashboard },
  { name: 'Facilities', route: 'facility.get', icon: ClBuilding01 },
  { name: 'Allowlist', route: 'admin.allowlist', icon: BsClipboardCheck },
  { name: 'Feedbacks', route: 'feedback.index', icon: BsChatDots },
  { name: 'Campus Map', route: 'map.get', icon: BsMap },
  { name: 'Search Logs', route: 'logs.index', icon: BsSearch },
];
</script>

<template>
  <div class="antialiased">
    <div class="min-h-screen bg-gray-50/80">

      <!-- Mobile Header -->
      <div class="lg:hidden fixed top-0 left-0 right-0 z-30 bg-gradient-to-r from-green-950 to-green-800 shadow-lg">
        <div class="flex items-center justify-between px-4 py-3">
          <Link :href="route('dashboard')" class="flex items-center gap-2.5">
            <div class="h-8 w-8 bg-white/10 backdrop-blur-sm rounded-xl flex items-center justify-center ring-1 ring-white/20">
              <img src="../../assets/logo.png" alt="ASSCAT Logo" class="h-7 w-7 object-contain"/>
            </div>
            <span class="text-sm font-semibold text-white tracking-wide">ASSCAT Navigator</span>
          </Link>
          <button
            @click="mobileMenuOpen = !mobileMenuOpen"
            class="p-2 text-white/80 hover:text-white hover:bg-white/10 rounded-xl transition-all duration-200"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path :class="{ hidden: mobileMenuOpen, 'inline-flex': !mobileMenuOpen }" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
              <path :class="{ hidden: !mobileMenuOpen, 'inline-flex': mobileMenuOpen }" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
          </button>
        </div>
      </div>

      <!-- Sidebar -->
      <aside
        :class="[
          'fixed top-0 left-0 z-40 h-screen bg-gradient-to-b from-green-950 via-green-900 to-green-950 flex flex-col transition-all duration-300 ease-in-out shadow-2xl',
          sidebarCollapsed ? 'lg:w-20' : 'lg:w-64',
          'lg:translate-x-0',
          mobileMenuOpen ? 'translate-x-0 w-72' : '-translate-x-full lg:translate-x-0'
        ]"
      >
        <!-- Logo Section -->
        <div class="hidden lg:flex items-center gap-3 px-5 py-5 border-b border-white/10 flex-shrink-0 relative overflow-hidden">
          <div class="absolute inset-0 bg-gradient-to-r from-white/5 to-transparent pointer-events-none"></div>
          <div class="h-10 w-10 bg-white/15 backdrop-blur-sm rounded-2xl flex items-center justify-center ring-1 ring-white/20 flex-shrink-0 shadow-lg">
            <img src="../../assets/logo.png" alt="ASSCAT Logo" class="h-9 w-9 object-contain"/>
          </div>
          <Transition name="slide-fade">
            <div v-if="!sidebarCollapsed" class="flex flex-col overflow-hidden">
              <span class="text-base font-bold text-white tracking-wide leading-tight">ASSCAT</span>
              <span class="text-[11px] font-medium text-green-300/80 leading-tight">Campus Navigator</span>
            </div>
          </Transition>
          <!-- Collapse Toggle Button -->
          <button
            @click="sidebarCollapsed = !sidebarCollapsed"
            class="ml-auto h-7 w-7 rounded-lg bg-white/10 hover:bg-white/20 text-white/70 hover:text-white flex items-center justify-center transition-all duration-200 flex-shrink-0"
            :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
          >
            <BsChevronLeft v-if="!sidebarCollapsed" class="h-3.5 w-3.5" />
            <BsChevronRight v-else class="h-3.5 w-3.5" />
          </button>
        </div>

        <!-- Navigation Label -->
        <div v-if="!sidebarCollapsed" class="px-5 pt-5 pb-2 hidden lg:block">
          <span class="text-[10px] font-bold text-green-400/60 uppercase tracking-widest">Main Menu</span>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto mt-14 lg:mt-0 scrollbar-thin">
          <Link
            v-for="item in navItems"
            :key="item.route"
            :href="route(item.route)"
            :class="[
              'group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 relative overflow-hidden',
              route().current(item.route)
                ? 'bg-white text-green-900 shadow-md shadow-black/20'
                : 'text-green-100/80 hover:bg-white/10 hover:text-white'
            ]"
            :title="sidebarCollapsed ? item.name : ''"
            @click="mobileMenuOpen = false"
          >
            <!-- Active indicator accent -->
            <span v-if="route().current(item.route)" class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-5 bg-green-700 rounded-r-full"></span>
            <component
              :is="item.icon"
              :class="['flex-shrink-0 transition-transform duration-200 group-hover:scale-110',
                route().current(item.route) ? 'h-5 w-5 text-green-800' : 'h-5 w-5']"
            />
            <Transition name="slide-fade">
              <span v-if="!sidebarCollapsed" class="leading-none whitespace-nowrap">{{ item.name }}</span>
            </Transition>
          </Link>
        </nav>

        <!-- User Section -->
        <div class="border-t border-white/10 bg-white/5 flex-shrink-0">
          <div :class="['px-3 py-3', sidebarCollapsed ? 'flex flex-col items-center gap-2' : '']">
            <!-- User Info -->
            <div v-if="!sidebarCollapsed" class="flex items-center gap-3 mb-2 px-2 py-2 rounded-xl bg-white/10 backdrop-blur-sm">
              <div class="h-8 w-8 rounded-xl bg-gradient-to-br from-green-400 to-green-600 flex items-center justify-center text-white font-bold text-sm flex-shrink-0 shadow-md">
                {{ $page.props.auth.user.name.charAt(0).toUpperCase() }}
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-white truncate leading-tight">{{ $page.props.auth.user.name }}</p>
                <p class="text-[11px] text-green-300/70 truncate">{{ $page.props.auth.user.email }}</p>
              </div>
            </div>
            <div v-else class="h-8 w-8 rounded-xl bg-gradient-to-br from-green-400 to-green-600 flex items-center justify-center text-white font-bold text-sm flex-shrink-0 shadow-md mx-auto">
              {{ $page.props.auth.user.name.charAt(0).toUpperCase() }}
            </div>

            <!-- Actions -->
            <div :class="['space-y-1', sidebarCollapsed ? 'flex flex-col items-center w-full' : '']">
              <Link
                :href="route('profile.index')"
                :class="['flex items-center gap-2 text-sm text-green-100/70 hover:bg-white/10 hover:text-white rounded-xl transition-all duration-200', sidebarCollapsed ? 'p-2 justify-center w-10 h-10' : 'px-3 py-2']"
                :title="sidebarCollapsed ? 'Profile' : ''"
                @click="mobileMenuOpen = false"
              >
                <BsPersonCircle class="h-4 w-4 flex-shrink-0" />
                <span v-if="!sidebarCollapsed">Profile</span>
              </Link>
              <button
                @click="logout"
                :class="['flex items-center gap-2 text-sm text-red-300/70 hover:bg-red-500/20 hover:text-red-200 rounded-xl transition-all duration-200', sidebarCollapsed ? 'p-2 justify-center w-10 h-10' : 'px-3 py-2 w-full']"
                :title="sidebarCollapsed ? 'Log Out' : ''"
              >
                <BsBoxArrowRight class="h-4 w-4 flex-shrink-0" />
                <span v-if="!sidebarCollapsed">Log Out</span>
              </button>
            </div>
          </div>
        </div>
      </aside>

      <!-- Mobile Overlay -->
      <Transition name="fade-overlay">
        <div
          v-if="mobileMenuOpen"
          @click="mobileMenuOpen = false"
          class="fixed inset-0 z-30 bg-black/60 backdrop-blur-sm lg:hidden"
        ></div>
      </Transition>

      <!-- Main Content -->
      <div
        :class="[
          'transition-all duration-300 ease-in-out pt-14 lg:pt-0',
          sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64'
        ]"
      >
        <!-- Page Heading -->
        <header v-if="$slots.header" class="bg-white/80 backdrop-blur-sm border-b border-gray-200/80 sticky top-0 z-20 shadow-sm">
          <div class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
            <slot name="header" />
          </div>
        </header>

        <!-- Page Content -->
        <main class="min-h-screen">
          <slot />
        </main>
      </div>
    </div>

    <Loader :is-loading="isLoading" :message="message" />
  </div>
</template>

<style scoped>
nav::-webkit-scrollbar { width: 4px; }
nav::-webkit-scrollbar-track { background: transparent; }
nav::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.15); border-radius: 10px; }
nav::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.25); }
nav { scrollbar-width: thin; scrollbar-color: rgba(255, 255, 255, 0.15) transparent; }

.slide-fade-enter-active,
.slide-fade-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
  overflow: hidden;
  white-space: nowrap;
}
.slide-fade-enter-from,
.slide-fade-leave-to {
  opacity: 0;
  transform: translateX(-8px);
}

.fade-overlay-enter-active,
.fade-overlay-leave-active {
  transition: opacity 0.25s ease;
}
.fade-overlay-enter-from,
.fade-overlay-leave-to {
  opacity: 0;
}
</style>
