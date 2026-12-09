<template>
  <BaseTooltip :text="tooltip">
    <div class="flex flex-col items-center gap-0.5 flex-shrink-0">
      <span class="stage-dot w-2.5 h-2.5 rounded-full transition-all duration-300"
        :class="dotClass">
        <span v-if="isCompleted" class="w-full h-full flex items-center justify-center">
          <svg class="w-2 h-2 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
          </svg>
        </span>
        <span v-else-if="isFailed" class="w-full h-full flex items-center justify-center">
          <svg class="w-2 h-2 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
          </svg>
        </span>
      </span>
      <span class="text-[10px] font-semibold uppercase tracking-wider text-center text-gray-500"
        :class="labelClass">{{ stage.short }}</span>
    </div>
  </BaseTooltip>
</template>

<script setup>
import BaseTooltip from '@/Components/UI/BaseTooltip.vue'
import { computed } from 'vue'

const props = defineProps({
  stage: { type: Object, required: true },
  applicant: { type: Object, required: true },
  isCurrent: { type: Boolean, default: false },
  isCompleted: { type: Boolean, default: false },
  isFailed: { type: Boolean, default: false },
  isPending: { type: Boolean, default: false },
})

const tooltip = computed(() => {
  if (props.isCompleted) return `${props.stage.label} — Completed`
  if (props.isFailed) return `${props.stage.label} — Failed`
  if (props.isPending) return `${props.stage.label} — In Progress`
  if (props.isCurrent) return `${props.stage.label} — Current Stage`
  return `${props.stage.label} — Not Started`
})

const dotClass = computed(() => {
  if (props.isCompleted) return 'stage-dot completed'
  if (props.isFailed) return 'stage-dot failed'
  if (props.isPending) return 'stage-dot pending'
  if (props.isCurrent) return 'stage-dot current'
  return 'stage-dot not-started'
})

const labelClass = computed(() => {
  if (props.isCompleted) return 'text-green-600'
  if (props.isFailed) return 'text-red-600'
  if (props.isPending) return 'text-amber-600'
  if (props.isCurrent) return 'text-primary'
  return 'text-gray-400'
})
</script>

<style scoped>
@reference "../../../css/app.css";

.stage-dot {
  @apply relative;
}

.stage-dot::before {
  content: '';
  @apply absolute inset-0 rounded-full opacity-0 transition-opacity;
}

.stage-dot.completed::before {
  @apply bg-green-500 opacity-30 animate-ping;
}

.stage-dot.current::before {
  @apply bg-primary opacity-30 animate-ping;
}

@media (prefers-reduced-motion: reduce) {
  .stage-dot::before {
    @apply animate-none;
  }
}
</style>