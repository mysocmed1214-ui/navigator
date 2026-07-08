<script setup>
import { computed } from 'vue'

const props = defineProps({
  type: {
    type: String,
    default: 'button',
  },
  variant: {
    type: String,
    default: 'primary',
  },
  size: {
    type: String,
    default: 'md',
  },
  block: {
    type: Boolean,
    default: false,
  },
  loading: {
    type: Boolean,
    default: false,
  },
  disabled: {
    type: Boolean,
    default: false,
  },
})

const baseClass =
  'inline-flex items-center justify-center gap-2 rounded-2xl font-semibold transition duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60'

const variantClass = computed(() => ({
  primary: 'bg-green-800 text-white hover:bg-green-700 focus:ring-green-700 shadow-sm shadow-green-900/20',
  secondary: 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 focus:ring-slate-300',
  subtle: 'bg-slate-100 text-slate-700 hover:bg-slate-200 focus:ring-slate-300',
  danger: 'bg-rose-600 text-white hover:bg-rose-500 focus:ring-rose-400 shadow-sm shadow-rose-900/20',
  ghost: 'text-slate-600 hover:bg-slate-100 focus:ring-slate-300',
}[props.variant] || 'bg-green-800 text-white hover:bg-green-700 focus:ring-green-700'))

const sizeClass = computed(() => ({
  sm: 'min-h-10 px-3.5 text-sm',
  md: 'min-h-11 px-4 text-sm',
  lg: 'min-h-12 px-5 text-sm',
  icon: 'h-11 w-11',
}[props.size] || 'min-h-11 px-4 text-sm'))

const classes = computed(() => [
  baseClass,
  variantClass.value,
  sizeClass.value,
  props.block ? 'w-full' : '',
])
</script>

<template>
  <button :type="type" :disabled="disabled || loading" :class="classes">
    <svg
      v-if="loading"
      class="h-4 w-4 animate-spin"
      viewBox="0 0 24 24"
      fill="none"
      aria-hidden="true"
    >
      <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
      <path class="opacity-90" d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="4" stroke-linecap="round" />
    </svg>
    <slot />
  </button>
</template>
