<script setup>
import AppButton from '../ui/AppButton.vue'
import AppPanel from '../ui/AppPanel.vue'

defineProps({
  show: {
    type: Boolean,
    default: false,
  },
  guestStep: {
    type: Number,
    default: 1,
  },
  guestInfo: {
    type: Object,
    required: true,
  },
  guestRoles: {
    type: Array,
    default: () => [],
  },
  isSaving: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['continue', 'back', 'save', 'select-role', 'authenticate'])
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm">
    <AppPanel class="w-full max-w-md" padding="lg">
      <div v-if="guestStep === 1" class="space-y-6">
        <div class="text-center">
          <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-3xl bg-green-900 p-3 shadow-lg shadow-green-950/30">
            <img src="../../../assets/logo.png" alt="ASSCAT Logo" class="h-full w-full object-contain" />
          </div>
          <p class="mt-4 text-[11px] font-semibold uppercase tracking-[0.28em] text-green-700">ASSCAT Navigator</p>
          <h2 class="mt-2 text-2xl font-semibold text-slate-900">Welcome to campus</h2>
          <p class="mt-2 text-sm leading-relaxed text-slate-500">Enter a nickname so we can personalize your map session without changing any backend access rules.</p>
        </div>

        <div class="space-y-2">
          <label class="text-sm font-medium text-slate-700">Nickname</label>
          <input
            v-model="guestInfo.nickname"
            type="text"
            maxlength="50"
            placeholder="Enter your nickname"
            class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-green-700 focus:outline-none focus:ring-2 focus:ring-green-100"
            @keyup.enter="emit('continue')"
          />
          <p class="text-xs text-slate-500">This helps label notes, feedback, and your guest session clearly.</p>
        </div>

        <AppButton block :disabled="!guestInfo.nickname?.trim()" @click="emit('continue')">
          Continue
        </AppButton>
      </div>

      <div v-else class="space-y-6">
        <div class="text-center">
          <p class="text-[11px] font-semibold uppercase tracking-[0.28em] text-green-700">Step 2 of 2</p>
          <h2 class="mt-2 text-2xl font-semibold text-slate-900">Choose your role</h2>
          <p class="mt-2 text-sm leading-relaxed text-slate-500">Pick the role that best matches your visit. You can still explore the map right away.</p>
        </div>

        <div class="space-y-3">
          <button
            v-for="role in guestRoles"
            :key="role.value"
            type="button"
            :class="[
              'flex w-full items-center gap-4 rounded-3xl border px-4 py-4 text-left transition',
              guestInfo.role === role.value
                ? 'border-green-800 bg-green-50 shadow-sm shadow-green-900/10'
                : 'border-slate-200 bg-white hover:border-green-200 hover:bg-slate-50',
            ]"
            @click="emit('select-role', role.value)"
          >
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-2xl">
              {{ role.icon }}
            </div>
            <div>
              <p class="text-sm font-semibold text-slate-900">{{ role.label }}</p>
              <p class="mt-1 text-xs text-slate-500">
                {{ role.value === 'visitor' ? 'Guest browsing and general wayfinding' : `Explore as ${role.label.toLowerCase()}` }}
              </p>
            </div>
          </button>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row">
          <AppButton block variant="secondary" @click="emit('back')">Back</AppButton>
          <AppButton
            block
            variant="secondary"
            :disabled="!guestInfo.role"
            @click="emit('authenticate')"
          >
            {{ guestInfo.role === 'visitor' ? 'Login or Register' : `Continue as ${guestInfo.role || 'student'}` }}
          </AppButton>
        </div>

        <AppButton block :loading="isSaving" :disabled="!guestInfo.role" @click="emit('save')">
          Explore as guest
        </AppButton>
        <p class="text-center text-xs leading-relaxed text-slate-500">
          Logging in unlocks the student tools and account features. Guest mode keeps map navigation simple.
        </p>
      </div>
    </AppPanel>
  </div>
</template>
