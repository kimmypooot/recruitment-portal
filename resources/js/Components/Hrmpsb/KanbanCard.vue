<template>
  <article
    class="kanban-card bg-white rounded-xl border shadow-xs hover:shadow-md transition-all duration-200 cursor-pointer flex flex-col"
    :class="[
      'border-gray-200',
      cardBorderClass,
      isDragging ? 'opacity-50 rotate-1 shadow-xl' : '',
      isCurrentStage ? 'ring-2 ring-primary' : '',
      applicant.conflict_of_interest ? 'border-rose-300' : '',
    ]"
    :draggable="draggable && !isCurrentStage"
    @click="onClick"
    @dragstart="onDragStart"
    @dragend="onDragEnd"
    @keydown.enter.space.prevent="onClick"
    tabindex="0"
    role="button"
    :aria-label="ariaLabel">

    <!-- Conflict indicator -->
    <BaseTooltip v-if="applicant.conflict_of_interest" text="Conflict of interest declared"><div class="absolute -top-2 -right-2 w-5 h-5 rounded-full bg-rose-100 border-2 border-white flex items-center justify-center">
      <svg class="w-3 h-3 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
      </svg>
    </div></BaseTooltip>

    <!-- Applicant Token / Name -->
    <div class="p-4 pb-2">
      <div class="flex items-start justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
          <span class="font-mono text-sm font-semibold text-primary bg-primary/10 px-2.5 py-1 rounded-lg flex-shrink-0">
            {{ applicant.token ?? applicant.anonymized_name }}
          </span>
          <span v-if="applicant.unmasked && applicant.name"
            class="text-sm font-medium text-gray-900 truncate">{{ applicant.name }}</span>
        </div>

        <!-- Status Badge -->
        <StatusBadge :status="applicant.status" size="xs" />
      </div>

      <!-- Stage Progress Indicators -->
      <div class="mt-2 flex items-center gap-1.5 overflow-x-auto pb-1">
        <template v-for="(stage, idx) in stageKeys" :key="stage.key">
          <StageIndicator
            :stage="stage"
            :applicant="applicant"
            :is-current="stage.key === columnKey"
            :is-completed="isStageCompleted(stage.key)"
            :is-failed="isStageFailed(stage.key)"
            :is-pending="isStagePending(stage.key)"
          />
        </template>
      </div>
    </div>

    <!-- Key Metrics -->
    <div class="px-4 py-3 bg-gray-50/50 border-t border-gray-100 rounded-b-xl space-y-2">
      <!-- TWE Score -->
      <div v-if="tweResult" class="flex items-center justify-between">
        <span class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">TWE</span>
        <div class="flex items-center gap-1.5">
          <span :class="tweResult.passed ? 'text-green-600' : 'text-red-600'" class="text-sm font-bold">
            {{ tweResult.percentage }}%
          </span>
          <span class="text-[10px] text-gray-500">{{ tweResult.raw_score }}/{{ tweResult.max_score }}</span>
        </div>
      </div>

      <!-- CBWE Average -->
      <div v-if="cbweAvg !== null" class="flex items-center justify-between">
        <span class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">CBWE</span>
        <span class="text-sm font-bold text-violet-600">{{ cbweAvg }}</span>
      </div>

      <!-- BEI Average -->
      <div v-if="beiAvg !== null" class="flex items-center justify-between">
        <span class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">BEI</span>
        <span class="text-sm font-bold text-purple-600">{{ beiAvg }}</span>
      </div>

      <!-- Document Completeness -->
      <div class="flex items-center justify-between pt-1">
        <span class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Docs</span>
        <DocumentProgress :documents="applicant.documents" />
      </div>
    </div>

    <!-- Actions (for secretariat/admin) -->
    <div v-if="canAct" class="px-4 py-3 border-t border-gray-100 flex items-center gap-2">
      <button @click.stop="openDrawer"
        class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors border border-primary text-primary hover:bg-primary/5">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
          <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
        </svg>
        View Details
      </button>

      <BaseButton size="sm" v-if="!isCurrentStage && draggable" @click.stop="moveToNext">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
        </svg>
        Advance
      </BaseButton>
    </div>
  </article>
</template>

<script setup>
import BaseTooltip from '@/Components/UI/BaseTooltip.vue'
import BaseButton from '@/Components/UI/BaseButton.vue'
import { computed } from 'vue'
import StatusBadge from '@/Components/UI/StatusBadge.vue'
import StageIndicator from './StageIndicator.vue'
import DocumentProgress from './DocumentProgress.vue'

const props = defineProps({
  applicant: { type: Object, required: true },
  columnKey: { type: String, required: true },
  user: { type: Object, default: null },
  vacancyId: { type: Number, required: true },
  isCurrentStage: { type: Boolean, default: false },
})

const emit = defineEmits(['open-drawer', 'dragstart', 'dragend'])

const isDragging = ref(false)
const draggable = computed(() => props.user?.can_access_admin || props.user?.is_secretariat)
const canAct = computed(() => draggable.value)

const stageKeys = [
  { key: 'pre-assessment', short: 'Pre' },
  { key: 'qs', short: 'QS' },
  { key: 'twe', short: 'TWE' },
  { key: 'cbwe', short: 'CBWE' },
  { key: 'bei', short: 'BEI' },
  { key: 'eopt', short: 'EOPT' },
  { key: 'background', short: 'BG' },
  { key: 'deliberation', short: 'Delib' },
  { key: 'appointing-authority', short: 'AA' },
]

const ariaLabel = computed(() => {
  return `Applicant ${props.applicant.anonymized_name}, ${cardAriaStatus()}`
})

// Computed scores
const tweResult = computed(() => props.applicant.scores?.twe?.result)
const cbweAvg = computed(() => props.applicant.scores?.cbwe?.average_score ? props.applicant.scores.cbwe.average_score.toFixed(1) : null)
const beiAvg = computed(() => props.applicant.scores?.bei?.average_rating ? props.applicant.scores.bei.average_rating.toFixed(1) : null)

function cardBorderClass() {
  if (props.applicant.conflict_of_interest) return 'border-rose-300'
  if (isStageFailed(props.columnKey)) return 'border-red-200'
  if (isStageCompleted(props.columnKey)) return 'border-green-200'
  if (isStagePending(props.columnKey)) return 'border-amber-200'
  return 'border-gray-200'
}

function cardAriaStatus() {
  if (isStageCompleted(props.columnKey)) return 'passed'
  if (isStageFailed(props.columnKey)) return 'failed'
  if (isStagePending(props.columnKey)) return 'pending'
  return 'not started'
}

function isStageCompleted(stageKey) {
  const scores = props.applicant.scores || {}
  const stageData = scores[stageKey.replace('-', '_')]
  if (!stageData) return false

  switch (stageKey) {
    case 'qs':
      return stageData.my_evaluation?.overall_qualified === true || (stageData.summary?.qualified_count > (stageData.summary?.total_count || 1) / 2)
    case 'twe':
      return stageData.result?.passed === true
    case 'cbwe':
      return stageData.my_rating?.average_score !== undefined || stageData.average_score !== undefined
    case 'bei':
      return stageData.my_rating?.total_rating !== undefined || stageData.average_rating !== undefined
    case 'eopt':
      return stageData.completed === true
    case 'background':
      return stageData.locked === true
    case 'deliberation':
      return stageData.result?.action === 'endorsed'
    case 'appointing-authority':
      return stageData.decision?.action === 'appointed'
    default:
      return stageData.completed === true
  }
}

function isStageFailed(stageKey) {
  const scores = props.applicant.scores || {}
  const stageData = scores[stageKey.replace('-', '_')]
  if (!stageData) return false

  switch (stageKey) {
    case 'qs':
      return stageData.my_evaluation?.overall_qualified === false && (stageData.summary?.qualified_count <= (stageData.summary?.total_count || 1) / 2)
    case 'twe':
      return stageData.result?.passed === false
    case 'deliberation':
      return stageData.result?.action === 'not_recommended'
    case 'appointing-authority':
      return stageData.decision?.action === 'not_appointed'
    default:
      return false
  }
}

function isStagePending(stageKey) {
  const scores = props.applicant.scores || {}
  const stageData = scores[stageKey.replace('-', '_')]
  if (!stageData) return true
  return !isStageCompleted(stageKey) && !isStageFailed(stageKey)
}

function onClick() {
  emit('open-drawer', props.applicant.id)
}

function onDragStart(e) {
  if (!draggable.value || props.isCurrentStage) {
    e.preventDefault()
    return
  }
  isDragging.value = true
  e.dataTransfer.effectAllowed = 'move'
  e.dataTransfer.setData('text/plain', `card-${props.applicant.id}`)
  emit('dragstart', props.applicant.id)
}

function onDragEnd() {
  isDragging.value = false
  emit('dragend')
}

function moveToNext() {
  // Find next accessible stage
  const currentIndex = stageKeys.findIndex(s => s.key === props.columnKey)
  for (let i = currentIndex + 1; i < stageKeys.length; i++) {
    // In a real implementation, check stageFlags for accessibility
    emit('move-applicant', {
      applicantId: props.applicant.id,
      fromStage: props.columnKey,
      toStage: stageKeys[i].key,
    })
    break
  }
}

function openDrawer() {
  emit('open-drawer', props.applicant.id)
}
</script>

<script>
import { ref } from 'vue'
</script>

<style scoped>
@reference "../../../css/app.css";

.kanban-card {
  @apply relative;
}

/* Focus styles for accessibility */
.kanban-card:focus-visible {
  @apply outline-none ring-2 ring-primary ring-offset-2;
}

/* Drag preview */
.kanban-card.dragging {
  @apply opacity-50;
}

/* Stage indicator colors */
.stage-dot {
  @apply w-2 h-2 rounded-full transition-all duration-200;
}
.stage-dot.completed {
  @apply bg-green-500;
}
.stage-dot.failed {
  @apply bg-red-500;
}
.stage-dot.pending {
  @apply bg-amber-400 animate-pulse;
}
.stage-dot.current {
  @apply bg-primary ring-2 ring-primary ring-offset-2;
}
.stage-dot.not-started {
  @apply bg-gray-300;
}
.stage-dot.locked {
  @apply bg-gray-400;
}
</style>