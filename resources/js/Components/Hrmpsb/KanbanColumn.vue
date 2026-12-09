<template>
  <div class="kanban-column flex-shrink-0 w-80 flex flex-col"
    :class="[
      'bg-gray-50 rounded-xl border',
      isAccessible ? '' : 'opacity-50',
      reorderMode ? 'cursor-move' : '',
    ]"
    @dragover.prevent="onDragOver"
    @dragleave="onDragLeave"
    @drop="onDrop"
    :data-column-key="column.key"
    ref="columnRef">

    <!-- Column Header -->
    <div class="kanban-column-header flex items-center justify-between px-4 py-3 border-b border-gray-200 bg-white/50 rounded-t-xl sticky top-0 z-10"
      :class="[
        'text-xs font-semibold uppercase tracking-wider',
        stageColorClass(column.key),
      ]"
      :style="stageColorStyle(column.key)">

      <div class="flex items-center gap-2 min-w-0">
        <!-- Stage indicator -->
        <div class="flex items-center gap-1.5">
          <span class="w-2.5 h-2.5 rounded-full flex-shrink-0"
            :class="stageIndicatorClass(column.key)"></span>
          <span class="truncate">{{ column.short }}</span>
        </div>

        <!-- Drag handle (reorder mode) -->
        <button v-if="reorderMode"
          @mousedown.prevent="startDrag"
          @click.prevent
          class="p-1.5 rounded hover:bg-gray-200 text-gray-400 hover:text-gray-600 flex-shrink-0"
          aria-label="Drag to reorder column"
          :data-column-index="columnIndex">
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 16h16"/>
          </svg>
        </button>
      </div>

      <!-- Stats badges -->
      <div class="flex items-center gap-1.5 flex-shrink-0">
        <span v-if="stats" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white/80 backdrop-blur-sm"
          :class="[
            stats.total > 0 ? 'text-gray-700' : 'text-gray-400',
          ]">
          {{ stats.total }}
        </span>

        <!-- Accessibility indicator -->
        <BaseTooltip v-if="!isAccessible" text="Stage not yet accessible"><span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-amber-100 text-amber-700">
          <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
          </svg>
          Locked
        </span></BaseTooltip>
      </div>
    </div>

    <!-- Column Content (Applicant Cards) -->
    <div class="kanban-column-content flex-1 overflow-y-auto p-3 space-y-3 min-h-[300px]"
      :class="{ 'drag-over': isDragOver }"
      ref="contentRef"
      @scroll="onScroll">

      <!-- Empty state -->
      <div v-if="!applicants.length && !isDragOver"
        class="flex flex-col items-center justify-center h-full min-h-[200px] text-gray-500 py-8">
        <svg v-if="isAccessible" class="w-10 h-10 mb-2 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zm-2 8a4 4 0 11-8 0 4 4 0 018 0z"/>
        </svg>
        <svg v-else class="w-10 h-10 mb-2 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
        <p class="text-xs text-center px-4">{{ isAccessible ? 'No applicants in this stage' : 'Complete previous stage first' }}</p>
      </div>

      <!-- Applicant Cards -->
      <template v-for="app in applicants" :key="app.id">
        <KanbanCard
          :applicant="app"
          :column-key="column.key"
          :user="user"
          :vacancy-id="vacancyId"
          :is-current-stage="isApplicantInCurrentStage(app, column.key)"
          @open-drawer="$emit('open-drawer', app.id)"
          @dragstart="onCardDragStart"
          @dragend="onCardDragEnd"
        />
      </template>
    </div>

    <!-- Column Footer (Add card placeholder in reorder mode) -->
    <div v-if="reorderMode" class="px-3 pb-3">
      <div class="h-20 border-2 border-dashed border-gray-300 rounded-lg flex items-center justify-center text-xs text-gray-500">
        Drop column here
      </div>
    </div>
  </div>
</template>

<script setup>
import BaseTooltip from '@/Components/UI/BaseTooltip.vue'
import { ref, computed } from 'vue'
import KanbanCard from './KanbanCard.vue'

const props = defineProps({
  column: { type: Object, required: true },
  applicants: { type: Array, default: () => [] },
  stats: { type: Object, default: () => ({}) },
  reorderMode: { type: Boolean, default: false },
  isAccessible: { type: Boolean, default: true },
  user: { type: Object, default: null },
  vacancyId: { type: Number, required: true },
  columnIndex: { type: Number, default: 0 },
})

const emit = defineEmits(['open-drawer', 'move-applicant', 'reorder'])

const isDragOver = ref(false)
const draggedCardId = ref(null)

// Stage color mapping
const stageColors = {
  'pre-assessment': { bg: 'bg-slate-50', text: 'text-slate-700', border: 'border-slate-200', indicator: 'bg-slate-400', ring: 'ring-slate-400' },
  'qs': { bg: 'bg-indigo-50', text: 'text-indigo-700', border: 'border-indigo-200', indicator: 'bg-indigo-500', ring: 'ring-indigo-500' },
  'twe': { bg: 'bg-blue-50', text: 'text-blue-700', border: 'border-blue-200', indicator: 'bg-blue-500', ring: 'ring-blue-500' },
  'cbwe': { bg: 'bg-violet-50', text: 'text-violet-700', border: 'border-violet-200', indicator: 'bg-violet-500', ring: 'ring-violet-500' },
  'bei': { bg: 'bg-purple-50', text: 'text-purple-700', border: 'border-purple-200', indicator: 'bg-purple-500', ring: 'ring-purple-500' },
  'eopt': { bg: 'bg-pink-50', text: 'text-pink-700', border: 'border-pink-200', indicator: 'bg-pink-500', ring: 'ring-pink-500' },
  'background': { bg: 'bg-teal-50', text: 'text-teal-700', border: 'border-teal-200', indicator: 'bg-teal-500', ring: 'ring-teal-500' },
  'deliberation': { bg: 'bg-emerald-50', text: 'text-emerald-700', border: 'border-emerald-200', indicator: 'bg-emerald-500', ring: 'ring-emerald-500' },
  'appointing-authority': { bg: 'bg-amber-50', text: 'text-amber-700', border: 'border-amber-200', indicator: 'bg-amber-500', ring: 'ring-amber-500' },
}

function stageColorClass(key) {
  return stageColors[key]?.text || 'text-gray-700'
}

function stageColorStyle(key) {
  const colors = stageColors[key]
  if (!colors) return {}
  return {
    backgroundColor: `var(--color-stage-${key.replace('-', '-')}-light, var(--color-${colors.bg.replace('bg-', '').replace('-50', '-100')}))`,
    borderColor: `var(--color-stage-${key.replace('-', '-')}-border, var(--color-${colors.border.replace('border-', '').replace('-200', '-200')}))`,
  }
}

function stageIndicatorClass(key) {
  return stageColors[key]?.indicator || 'bg-gray-400'
}

// Check if applicant is in this stage (for highlighting)
function isApplicantInCurrentStage(app, columnKey) {
  // This would be determined by the store's determineApplicantStage
  // For now, we'll check if the applicant has data for this stage
  const scores = app.scores || {}
  return !!scores[columnKey.replace('-', '_')]
}

// Drag and drop handlers for column reordering
function startDrag(e) {
  if (!props.reorderMode) return
  draggedCardId.value = `column-${props.column.key}`
  e.dataTransfer.effectAllowed = 'move'
  e.dataTransfer.setData('text/plain', `column-${props.column.key}`)
}

function onDragOver(e) {
  e.preventDefault()
  e.dataTransfer.dropEffect = 'move'
  if (e.currentTarget.closest('.kanban-column')) {
    isDragOver.value = true
  }
}

function onDragLeave(e) {
  if (!e.currentTarget.contains(e.relatedTarget)) {
    isDragOver.value = false
  }
}

function onDrop(e) {
  e.preventDefault()
  isDragOver.value = false

  const data = e.dataTransfer.getData('text/plain')
  if (data.startsWith('column-')) {
    // Column reorder - handled by parent
    emit('reorder', { fromKey: data.replace('column-', ''), toKey: props.column.key })
  } else if (data.startsWith('card-')) {
    // Card drop - handled by parent via move-applicant
    const cardId = parseInt(data.replace('card-', ''))
    emit('move-applicant', {
      applicantId: cardId,
      fromStage: null, // Will be determined by parent
      toStage: props.column.key,
    })
  }
}

function onCardDragStart(appId) {
  draggedCardId.value = `card-${appId}`
}

function onCardDragEnd() {
  draggedCardId.value = null
}
</script>

<style scoped>
@reference "../../../css/app.css";

.kanban-column {
  @apply min-h-[400px] max-h-[calc(100vh-280px)];
}

.kanban-column-content {
  @apply transition-colors duration-200;
}

.kanban-column-content.drag-over {
  @apply bg-primary/5 border-2 border-primary rounded-lg;
}

/* Scrollbar for column content */
.kanban-column-content::-webkit-scrollbar {
  width: 6px;
}
.kanban-column-content::-webkit-scrollbar-track {
  @apply bg-transparent;
}
.kanban-column-content::-webkit-scrollbar-thumb {
  @apply bg-gray-300 rounded-full hover:bg-gray-400;
}

/* Sticky header shadow on scroll */
.kanban-column-header {
  @apply transition-shadow duration-200;
}
.kanban-column-header.scrolled {
  @apply shadow-xs;
}
</style>