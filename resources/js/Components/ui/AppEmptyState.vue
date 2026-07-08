<script setup>
defineProps({
  title: {
    type: String,
    required: true,
  },
  message: {
    type: String,
    default: '',
  },
  compact: {
    type: Boolean,
    default: false,
  },
})
</script>

<template>
  <div :class="compact ? 'rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-5 text-center' : 'rounded-3xl border border-dashed border-slate-200 bg-slate-50 px-5 py-8 text-center'">
    <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm">
      <slot name="icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h10m-10 5h16" />
        </svg>
      </slot>
    </div>
    <p class="mt-3 text-sm font-semibold text-slate-900">{{ title }}</p>
    <p v-if="message" class="mt-1 text-sm leading-relaxed text-slate-500">{{ message }}</p>
    <div v-if="$slots.default" class="mt-4">
      <slot />
    </div>
  </div>
</template>
