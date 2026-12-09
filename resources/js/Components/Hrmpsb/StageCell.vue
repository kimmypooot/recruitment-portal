<template>
  <BaseTooltip :text="tooltip">
    <div class="flex items-center justify-center h-full min-h-[36px]"
      :class="[
        cellClass,
        compact ? 'px-0.5' : 'px-1',
      ]">

      <!-- Locked stage -->
      <div v-if="isLocked"
        class="inline-flex items-center justify-center w-full h-full text-[10px] font-semibold bg-blue-50 text-blue-600 border border-blue-200 rounded">
        <svg class="w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
        Locked
      </div>

      <!-- Not started / Pending -->
      <div v-else-if="!hasData"
        class="inline-flex items-center justify-center w-full h-full text-[10px] font-semibold bg-gray-50 text-gray-500 border border-gray-200 rounded">
        <span class="flex items-center gap-1">
          <span class="w-1.5 h-1.5 rounded-full bg-gray-300"></span>
          Pending
        </span>
      </div>

      <!-- Passed -->
      <div v-else-if="passed"
        class="inline-flex items-center justify-center w-full h-full text-[10px] font-semibold bg-green-50 text-green-700 border border-green-200 rounded">
        <svg class="w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
        </svg>
        Passed
      </div>

      <!-- Failed -->
      <div v-else-if="failed"
        class="inline-flex items-center justify-center w-full h-full text-[10px] font-semibold bg-red-50 text-red-700 border border-red-200 rounded">
        <svg class="w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
        </svg>
        Failed
      </div>

      <!-- In Progress (has data but not passed/failed) -->
      <div v-else
        class="inline-flex items-center justify-center w-full h-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 rounded">
        <span class="flex items-center gap-1">
          <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
          In Progress
        </span>
      </div>
    </div>
  </BaseTooltip>
</template>

<script setup>
import BaseTooltip from '@/Components/UI/BaseTooltip.vue'
import { computed } from 'vue'

const props = defineProps({
  app: { type: Object, required: true },
  stageKey: { type: String, required: true },
  stageFlags: { type: Object, default: () => ({}) },
  compact: { type: Boolean, default: false },
})

const scores = computed(() => props.app.scores || {})
const stageData = computed(() => scores.value[props.stageKey.replace('-', '_')])

const hasData = computed(() => !!stageData.value)

const isLocked = computed(() => {
  const prerequisites = {
    'qs': 'pre_assessment_exists',
    'twe': 'qs_locked',
    'cbwe': 'twe_exists',
    'bei': 'cbwe_locked',
    'eopt': 'bei_locked',
    'background': 'eopt_exists',
    'deliberation': 'background_check_locked',
    'appointing-authority': 'deliberation_exists',
  }
  const prereq = prerequisites[props.stageKey]
  if (!prereq) return false
  return !props.stageFlags[prereq]
})

const passed = computed(() => {
  if (!stageData.value) return false
  const data = stageData.value

  switch (props.stageKey) {
    case 'qs':
      return data.my_evaluation?.overall_qualified === true || (data.summary?.qualified_count > (data.summary?.total_count || 1) / 2)
    case 'twe':
      return data.result?.passed === true
    case 'cbwe':
      return data.my_rating?.average_score !== undefined || data.average_score !== undefined
    case 'bei':
      return data.my_rating?.total_rating !== undefined || data.average_rating !== undefined
    case 'eopt':
      return data.completed === true
    case 'background':
      return data.locked === true
    case 'deliberation':
      return data.result?.action === 'endorsed'
    case 'appointing-authority':
      return data.decision?.action === 'appointed'
    default:
      return data.completed === true
  }
})

const failed = computed(() => {
  if (!stageData.value) return false
  const data = stageData.value

  switch (props.stageKey) {
    case 'qs':
      return data.my_evaluation?.overall_qualified === false && (data.summary?.qualified_count <= (data.summary?.total_count || 1) / 2)
    case 'twe':
      return data.result?.passed === false
    case 'deliberation':
      return data.result?.action === 'not_recommended'
    case 'appointing-authority':
      return data.decision?.action === 'not_appointed'
    default:
      return false
  }
})

const tooltip = computed(() => {
  if (isLocked.value) return 'Stage locked — complete previous stage first'
  if (passed.value) return 'Passed'
  if (failed.value) return 'Failed'
  if (hasData.value) return 'In Progress'
  return 'Not started'
})

const cellClass = computed(() => {
  if (isLocked.value) return 'bg-blue-50'
  if (passed.value) return 'bg-green-50'
  if (failed.value) return 'bg-red-50'
  if (hasData.value) return 'bg-amber-50'
  return ''
})
</script>

<style scoped>
@reference "../../../css/app.css";

/* Pulse animation for in-progress */
@keyframes pulse-dot {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

.animate-pulse {
  animation: pulse-dot 1.5s ease-in-out infinite;
}

@media (prefers-reduced-motion: reduce) {
  .animate-pulse {
    animation: none;
  }
}
</style>