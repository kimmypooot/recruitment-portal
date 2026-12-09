<template>
  <BaseTooltip :text="label"><button type="button" :aria-label="label" class="p-2 rounded-lg transition-colors" :class="ghost ? 'text-white/75 hover:text-white hover:bg-white/10' : 'border border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-500 hover:text-gray-700'" @click="cycle">
    <!-- sun -->
    <svg v-if="mode === 'light'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
      <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
    </svg>
    <!-- moon -->
    <svg v-else-if="mode === 'dark'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
      <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
    </svg>
    <!-- monitor (follow system) -->
    <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
      <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
    </svg>
  </button></BaseTooltip>
</template>

<script setup>
import BaseTooltip from '@/Components/UI/BaseTooltip.vue'
import { computed } from 'vue'
import { useTheme } from '@/composables/useTheme'

defineProps({ ghost: { type: Boolean, default: false } })
const { mode, cycle } = useTheme()
const label = computed(() => ({
  light: 'Theme: light (click for dark)',
  dark: 'Theme: dark (click to follow system)',
  system: 'Theme: follows system (click for light)',
}[mode.value]))
</script>
