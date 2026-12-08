<template>
  <HrmpsbLayout :title="`Pipeline Board — ${vacancy?.position_title ?? '…'}`" :vacancyId="props.vacancyId">
    <div class="space-y-6 pb-20 sm:pb-6">

      <!-- Vacancy Banner -->
      <VacancyBanner
        :vacancy="vacancy"
        :stage="1"
        stageLabel="Pipeline Overview"
        stageKey="pre-assessment"
        :loading="loading"
      />

      <!-- Loading State -->
      <div v-if="loading" class="space-y-4">
        <div class="h-8 bg-white rounded-xl border border-gray-200 animate-pulse flex items-center justify-center px-4">
          <div class="flex items-center gap-2 text-gray-500">
            <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <span class="text-sm font-medium">Loading pipeline data…</span>
          </div>
        </div>
        <div v-for="n in 3" :key="n" class="h-40 bg-white rounded-xl border border-gray-200 animate-pulse" />
      </div>

      <!-- Error State -->
      <div v-else-if="error" class="bg-red-50 border border-red-200 rounded-xl p-5 text-center">
        <p class="text-sm font-semibold text-red-700 mb-1">{{ error }}</p>
        <button @click="reload" class="mt-3 text-sm text-primary hover:underline">Retry</button>
      </div>

      <!-- Pipeline Board -->
      <template v-else>
        <!-- Toolbar -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="flex items-center gap-4 flex-wrap">
            <h2 class="text-sm font-semibold text-gray-900">Kanban Board</h2>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold"
              :class="vacancy?.status === 'published' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'">
              {{ capitalize(vacancy?.status) }}
            </span>
          </div>

          <div class="flex items-center gap-2 flex-wrap">
            <!-- Search -->
            <div class="relative">
              <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
              </svg>
              <input type="text" v-model="filters.search" placeholder="Search applicants…"
                class="pl-10 pr-4 py-2 w-64 sm:w-80 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition"
                @input="debouncedSetFilters({ search: filters.search })" />
            </div>

            <!-- Status Filter -->
            <select v-model="filters.status" @change="setFilters({ status: filters.status })"
              class="px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition bg-white">
              <option value="">All Statuses</option>
              <option value="submitted">Submitted</option>
              <option value="under_review">Under Review</option>
              <option value="qualified">Qualified</option>
              <option value="disqualified">Disqualified</option>
              <option value="exam_scheduled">Exam Scheduled</option>
              <option value="interviewed">Interviewed</option>
              <option value="passed">Passed</option>
              <option value="failed">Failed</option>
              <option value="withdrawn">Withdrawn</option>
              <option value="shortlisted">Shortlisted</option>
              <option value="for_interview">For Interview</option>
              <option value="recommended">Recommended</option>
              <option value="appointed">Appointed</option>
              <option value="completed">Completed</option>
            </select>

            <!-- Conflict Filter -->
            <label class="inline-flex items-center gap-1.5 px-3 py-2 text-sm text-gray-700 border border-gray-300 rounded-lg cursor-pointer hover:bg-gray-50 transition">
              <input type="checkbox" v-model="filters.hasConflict" @change="setFilters({ hasConflict: filters.hasConflict })"
                class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary" />
              Conflicts Only
            </label>

            <!-- Column Reorder Mode -->
            <button @click="reorderMode = !reorderMode"
              class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium rounded-lg transition-colors"
              :class="reorderMode ? 'bg-primary text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 16h16"/>
              </svg>
              {{ reorderMode ? 'Done Reordering' : 'Reorder Columns' }}
            </button>

            <!-- Clear Filters -->
            <BaseButton variant="secondary" v-if="hasActiveFilters" @click="clearFilters">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
              </svg>
              Clear Filters
            </BaseButton>
          </div>
        </div>

        <!-- Kanban Columns -->
        <div class="kanban-board" :class="{ 'reorder-mode': reorderMode }">
          <template v-for="col in columns" :key="col.key">
            <KanbanColumn
              :column="col"
              :applicants="filteredApplicantsByStage[col.key] || []"
              :stats="stageStats[col.key]"
              :reorder-mode="reorderMode"
              :is-accessible="col.isAccessible"
              :user="user"
              :vacancy-id="vacancyId"
              @open-drawer="openDrawer"
              @move-applicant="handleMoveApplicant"
              @reorder="handleColumnReorder"
            />
          </template>

          <!-- Empty column placeholder -->
          <div v-if="columns.length === 0" class="flex-1 flex items-center justify-center py-12 text-gray-500">
            <p class="text-sm">No pipeline stages configured</p>
          </div>
        </div>

        <!-- Legend -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
          <div class="flex flex-wrap items-center gap-4 text-sm">
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Status Legend:</span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-green-100 text-green-700">✓ Passed</span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-red-100 text-red-700">✗ Failed</span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-700">⏳ Pending</span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-600">⭘ Not Started</span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-blue-100 text-blue-700" v-if="user?.can_access_admin || user?.is_secretariat">🔒 Locked</span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-700">⚠ Conflict</span>
          </div>
        </div>
      </template>

      <!-- Back Navigation -->
      <div class="flex justify-start pt-2">
        <a href="/hrmpsb/dashboard" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
          </svg>
          Back to Dashboard
        </a>
      </div>
    </div>
  </HrmpsbLayout>

  <!-- Applicant Context Drawer -->
  <ApplicantContextDrawer
    v-model="drawerOpen"
    :application-id="drawerAppId"
    :vacancy-id="vacancyId"
  />
</template>

<script setup>
import BaseButton from '@/Components/UI/BaseButton.vue'
import { ref, computed, onMounted, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import HrmpsbLayout from '@/Layouts/HrmpsbLayout.vue'
import VacancyBanner from '@/Components/Hrmpsb/VacancyBanner.vue'
import KanbanColumn from '@/Components/Hrmpsb/KanbanColumn.vue'
import ApplicantContextDrawer from '@/Components/Hrmpsb/ApplicantContextDrawer.vue'
import { usePipelineBoardStore } from '@/stores/pipelineBoard'
import { useToast } from '@/composables/useToast'

const toast = useToast()
const store = usePipelineBoardStore()

const props = defineProps({ vacancyId: Number })

const reorderMode = ref(false)
const drawerOpen = ref(false)
const drawerAppId = ref(null)
let debounceTimer = null

// Local filters (synced with store)
const filters = ref({
  search: '',
  status: '',
  hasConflict: false,
})

const vacancyId = computed(() => store.vacancyId)
const vacancy = computed(() => store.vacancy)
const loading = computed(() => store.loading)
const error = computed(() => store.error)
const columns = computed(() => store.columns)
const filteredApplicantsByStage = computed(() => store.filteredApplicantsByStage)
const stageStats = computed(() => store.stageStats)
const user = computed(() => store.user)

const hasActiveFilters = computed(() =>
  filters.value.search || filters.value.status || filters.value.hasConflict
)

function capitalize(str) {
  if (!str) return ''
  return str.charAt(0).toUpperCase() + str.slice(1)
}

function debouncedSetFilters(newFilters) {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    store.setFilters(newFilters)
    Object.assign(filters.value, newFilters)
  }, 300)
}

function setFilters(newFilters) {
  store.setFilters(newFilters)
  Object.assign(filters.value, newFilters)
}

function clearFilters() {
  store.clearFilters()
  filters.value = { search: '', status: '', hasConflict: false }
}

async function reload() {
  await store.load(props.vacancyId)
}

function openDrawer(applicationId) {
  drawerAppId.value = applicationId
  drawerOpen.value = true
}

async function handleMoveApplicant({ applicantId, fromStage, toStage }) {
  const success = await store.moveApplicant(applicantId, fromStage, toStage)
  if (success) {
    toast.success('Applicant moved successfully.')
  } else {
    toast.error('Failed to move applicant.')
  }
}

function handleColumnReorder({ fromIndex, toIndex }) {
  store.reorderColumn(fromIndex, toIndex)
}

onMounted(() => {
  store.load(props.vacancyId)

  // Sync local filters with store
  watch(() => store.filters, (newFilters) => {
    Object.assign(filters.value, newFilters)
  }, { immediate: true, deep: true })
})

onBeforeUnmount(() => {
  clearTimeout(debounceTimer)
})
</script>

<style scoped>
@reference "../../../css/app.css";

.kanban-board {
  @apply flex gap-4 overflow-x-auto pb-4 -mx-4 px-4;
}

.kanban-board.reorder-mode .kanban-column {
  @apply opacity-75;
}

.kanban-board.reorder-mode .kanban-column-header {
  @apply cursor-move;
}

/* Scrollbar styling */
.kanban-board::-webkit-scrollbar {
  height: 8px;
}
.kanban-board::-webkit-scrollbar-track {
  @apply bg-gray-100 rounded;
}
.kanban-board::-webkit-scrollbar-thumb {
  @apply bg-gray-300 rounded hover:bg-gray-400;
}

/* Drag over styles */
.kanban-column.drag-over .kanban-column-content {
  @apply bg-primary/5 border-2 border-primary;
}

.kanban-card.dragging {
  @apply opacity-50 rotate-1 shadow-xl;
}

/* Focus styles for accessibility */
.kanban-card:focus-visible {
  @apply outline-none ring-2 ring-primary ring-offset-2;
}
</style>