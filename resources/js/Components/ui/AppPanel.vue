<script setup>
defineProps({
  title: {
    type: String,
    default: '',
  },
  description: {
    type: String,
    default: '',
  },
  padding: {
    type: String,
    default: 'md',
  },
})

const paddingClass = {
  sm: 'p-4',
  md: 'p-5',
  lg: 'p-6',
}
</script>

<template>
  <section class="rounded-3xl border border-slate-200/70 bg-white/95 shadow-sm shadow-slate-900/5 backdrop-blur">
    <div v-if="title || description || $slots.header" class="border-b border-slate-200/70 px-5 py-4">
      <slot name="header">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h3 v-if="title" class="text-sm font-semibold text-slate-900">{{ title }}</h3>
            <p v-if="description" class="mt-1 text-xs leading-relaxed text-slate-500">{{ description }}</p>
          </div>
          <slot name="header-action" />
        </div>
      </slot>
    </div>
    <div :class="paddingClass[padding] || paddingClass.md">
      <slot />
    </div>
  </section>
</template>
