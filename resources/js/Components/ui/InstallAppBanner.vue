<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

const deferredPrompt = ref(null)
const isInstalled = ref(false)
const isDismissed = ref(false)
const showIosHelp = ref(false)
const showManualSteps = ref(false)

const DISMISS_KEY = 'install_app_banner_dismissed_v1'

const isIosDevice = () => /iphone|ipad|ipod/i.test(window.navigator.userAgent)
const isStandaloneMode = () =>
  window.matchMedia?.('(display-mode: standalone)')?.matches || window.navigator.standalone === true

const bannerTitle = computed(() => {
  if (showIosHelp.value) {
    return 'Add Campus Navigator to Home Screen'
  }

  return 'Install Campus Navigator'
})

const bannerMessage = computed(() => {
  if (deferredPrompt.value) {
    return 'Add this app to your home screen for faster access and a more app-like experience.'
  }

  if (showIosHelp.value) {
    return 'On iPhone or iPad, tap Share and choose Add to Home Screen to install this app.'
  }

  return 'Use your browser menu to install or create a shortcut for this app on your device.'
})

const primaryActionLabel = computed(() => {
  if (deferredPrompt.value) {
    return 'Install App'
  }

  if (showIosHelp.value) {
    return 'How to Install'
  }

  return 'Open Browser Menu'
})

const canShowBanner = computed(() => !isInstalled.value && !isDismissed.value)

const dismissBanner = () => {
  isDismissed.value = true
  sessionStorage.setItem(DISMISS_KEY, '1')
}

const installApp = async () => {
  if (!deferredPrompt.value) {
    showManualSteps.value = true
    return
  }

  deferredPrompt.value.prompt()
  const choice = await deferredPrompt.value.userChoice

  if (choice?.outcome !== 'accepted') {
    dismissBanner()
  }

  deferredPrompt.value = null
}

const handleBeforeInstallPrompt = (event) => {
  event.preventDefault()
  deferredPrompt.value = event
}

const handleAppInstalled = () => {
  isInstalled.value = true
  deferredPrompt.value = null
}

onMounted(() => {
  isDismissed.value = sessionStorage.getItem(DISMISS_KEY) === '1'
  isInstalled.value = isStandaloneMode()
  showIosHelp.value = isIosDevice() && !isInstalled.value

  window.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt)
  window.addEventListener('appinstalled', handleAppInstalled)
})

onBeforeUnmount(() => {
  window.removeEventListener('beforeinstallprompt', handleBeforeInstallPrompt)
  window.removeEventListener('appinstalled', handleAppInstalled)
})
</script>

<template>
  <transition name="fade">
    <div
      v-if="canShowBanner"
      class="pointer-events-none fixed inset-x-0 top-0 z-[10001] flex justify-center px-3 pt-[max(0.75rem,env(safe-area-inset-top))]"
    >
      <div class="pointer-events-auto w-full max-w-xl rounded-[24px] border border-emerald-100 bg-white/95 p-3 shadow-xl shadow-slate-900/10 backdrop-blur sm:p-4">
        <div class="flex items-start gap-3">
          <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 sm:h-11 sm:w-11">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 12 4-4m-4 4-4-4M5 20h14" />
            </svg>
          </div>
          <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-slate-900 sm:text-[15px]">{{ bannerTitle }}</p>
            <p class="mt-1 text-xs leading-5 text-slate-600 sm:text-sm">
              {{ bannerMessage }}
            </p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
              <button
                class="rounded-full bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-800"
                @click="installApp"
              >
                {{ primaryActionLabel }}
              </button>
              <a
                v-if="!deferredPrompt && !isIosDevice()"
                href="/download/navigator.apk"
                download
                class="rounded-full border border-emerald-600 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50"
              >
                Download (.apk)
              </a>
              <span v-if="!deferredPrompt" class="text-[11px] leading-5 text-slate-500 sm:text-xs">
                {{ showIosHelp ? 'Use Safari Share menu.' : 'If install is unavailable, use your browser menu.' }}
              </span>
            </div>
            <div v-if="showManualSteps && !deferredPrompt" class="mt-3 rounded-2xl border border-slate-200 bg-slate-50 px-3 py-2 text-[11px] leading-5 text-slate-600 sm:text-xs">
              <p v-if="showIosHelp">Tap the browser Share button, then choose <span class="font-semibold text-slate-800">Add to Home Screen</span>.</p>
              <p v-else>Tap the browser menu, then look for <span class="font-semibold text-slate-800">Install app</span>, <span class="font-semibold text-slate-800">Add to Home screen</span>, or <span class="font-semibold text-slate-800">Create shortcut</span>.</p>
            </div>
          </div>
          <button class="shrink-0 rounded-full p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Close install banner" @click="dismissBanner">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18" />
            </svg>
          </button>
        </div>
      </div>
    </div>
  </transition>
</template>
