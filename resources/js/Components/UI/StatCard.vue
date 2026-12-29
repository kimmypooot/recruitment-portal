<template>
  <div class="bg-white border border-gray-200 rounded-xl shadow-xs p-5">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1">{{ title }}</p>
        <p class="text-3xl font-bold text-gray-900 tabular-nums">{{ value }}</p>
      </div>
      <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0" :class="bgColor">
        <svg class="w-6 h-6" :class="iconColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" :d="icon" />
        </svg>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  title: { type: String, required: true },
  value: { type: [Number, String], required: true },
  icon: { type: String, required: true },
  color: { type: String, required: true },
})

const colorMap = {
  blue: { bg: 'bg-blue-100', icon: 'text-blue-600' },
  green: { bg: 'bg-green-100', icon: 'text-green-600' },
  red: { bg: 'bg-red-100', icon: 'text-red-600' },
  amber: { bg: 'bg-amber-100', icon: 'text-amber-600' },
  purple: { bg: 'bg-purple-100', icon: 'text-purple-600' },
  indigo: { bg: 'bg-indigo-100', icon: 'text-indigo-600' },
}

const bgColor = computed(() => colorMap[props.color]?.bg || 'bg-gray-100')
const iconColor = computed(() => colorMap[props.color]?.icon || 'text-gray-600')
</script>