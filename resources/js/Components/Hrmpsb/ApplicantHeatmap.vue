<template>
  <div class="applicant-heatmap bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <!-- Header -->
    <div class="px-5 py-4 border-b border-gray-200 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-primary flex items-center justify-center flex-shrink-0">
          <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
          </svg>
        </div>
        <div>
          <h3 class="text-sm font-semibold text-gray-900">{{ title }}</h3>
          <p class="text-xs text-gray-500">{{ subtitle }}</p>
        </div>
      </div>

      <div class="flex items-center gap-2 flex-wrap">
        <!-- Compact mode toggle -->
        <button @click="compact = !compact"
          class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-medium rounded-lg transition-colors"
          :class="compact ? 'bg-primary text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
          :title="compact ? 'Expanded view' : 'Compact view'">
          <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path v-if="compact" stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h12m-12 0a2 2 0 012-2h12a2 2 0 012 2v12a2 2 0 01-2 2h-2.5"/>
            <path v-else stroke-linecap="round" stroke-linejoin="round" d="M4 16v4m0 0h12m-12 0a2 2 0 00-2-2v-12a2 2 0 002-2h12a2 2 0 002 2v12a2 2 0 00-2 2h-2.5"/>
          </svg>
          {{ compact ? 'Expand' : 'Compact' }}
        </button>

        <!-- Export button -->
        <button v-if="showExport" @click="exportCSV"
          class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-medium rounded-lg transition-colors bg-gray-100 text-gray-700 hover:bg-gray-200"
          :disabled="exporting">
          <svg v-if="exporting" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
          </svg>
          <svg v-else class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
          </svg>
          {{ exporting ? 'Exporting…' : 'Export CSV' }}
        </button>
      </div>
    </div>

    <!-- Legend -->
    <div class="px-5 py-3 border-b border-gray-100 bg-gray-50/30 flex flex-wrap items-center gap-3 text-xs">
      <span class="font-semibold text-gray-500">Legend:</span>
      <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded text-[10px] font-semibold bg-green-100 text-green-700">
        <span class="w-2 h-2 rounded-full bg-green-500"></span> Passed
      </span>
      <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded text-[10px] font-semibold bg-red-100 text-red-700">
        <span class="w-2 h-2 rounded-full bg-red-500"></span> Failed
      </span>
      <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded text-[10px] font-semibold bg-amber-100 text-amber-700">
        <span class="w-2 h-2 rounded-full bg-amber-400"></span> Pending
      </span>
      <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded text-[10px] font-semibold bg-gray-100 text-gray-500">
        <span class="w-2 h-2 rounded-full bg-gray-300"></span> Not Started
      </span>
      <span v-if="showLocked" class="inline-flex items-center gap-1.5 px-2 py-1 rounded text-[10px] font-semibold bg-blue-100 text-blue-700">
        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg> Locked
      </span>
      <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded text-[10px] font-semibold bg-rose-100 text-rose-700">
        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
        </svg> Conflict
      </span>
    </div>

    <!-- Heatmap Table -->
    <div class="overflow-x-auto overflow-y-visible">
      <table class="w-full min-w-max text-sm" :class="{ 'compact-mode': compact }">
        <thead class="bg-gray-50 sticky top-0 z-10">
          <tr>
            <th class="px-3 py-2 text-left text-[10px] font-bold text-gray-500 uppercase tracking-wider sticky left-0 z-20 bg-gray-50 border-r border-gray-200"
              :style="{ width: compact ? '120px' : '160px', minWidth: compact ? '120px' : '160px' }">
              Applicant
            </th>
            <th v-for="stage in stages" :key="stage.key"
              class="px-2 py-2 text-center text-[10px] font-bold text-gray-500 uppercase tracking-wider sticky top-0 z-10 border-l border-gray-100"
              :style="{ width: compact ? '56px' : '72px', minWidth: compact ? '56px' : '72px' }"
              :title="stage.label">
              <div class="flex flex-col items-center gap-0.5">
                <span :class="stageDotClass(stage.key)"></span>
                {{ stage.short }}
              </div>
            </th>
            <th class="px-3 py-2 text-center text-[10px] font-bold text-gray-500 uppercase tracking-wider sticky right-0 z-10 bg-gray-50 border-l border-gray-200"
              :style="{ width: '60px', minWidth: '60px' }">
              Score
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-for="app in applicants" :key="app.id"
            class="hover:bg-gray-50 transition-colors"
            :class="[
              app.conflict_of_interest ? 'bg-rose-50/50' : '',
            ]">

              <!-- Applicant Column (Sticky) -->
              <td class="px-3 py-2 sticky left-0 z-20 bg-white border-r border-gray-200"
                :style="{ width: compact ? '120px' : '160px', minWidth: compact ? '120px' : '160px' }">
                <div class="flex items-center gap-2 min-w-0">
                  <button @click.stop="$emit('open-drawer', app.id)"
                    class="flex-shrink-0 inline-flex items-center justify-center w-7 h-7 rounded-full text-[10px] font-bold font-mono text-primary bg-primary/10 border border-primary/20"
                    :title="app.unmasked && app.name ? app.name : 'View details'">
                    {{ app.token ?? app.anonymized_name }}
                  </button>
                  <div class="min-w-0">
                    <p v-if="app.unmasked && app.name" class="text-xs font-medium text-gray-900 truncate">{{ app.name }}</p>
                    <p v-else class="text-xs font-medium text-gray-900 truncate">{{ app.anonymized_name }}</p>
                    <p class="text-[10px] text-gray-500 truncate">{{ app.status?.replace('_', ' ') }}</p>
                  </div>
                  <span v-if="app.conflict_of_interest" class="flex-shrink-0 w-4 h-4 rounded-full bg-rose-100 border border-rose-200 flex items-center justify-center" title="Conflict of interest">
                    <svg class="w-2.5 h-2.5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                  </span>
                </div>
              </td>

              <!-- Stage Cells -->
              <td v-for="stage in stages" :key="stage.key"
                class="px-1 py-1 text-center border-l border-gray-100"
                :style="{ width: compact ? '56px' : '72px', minWidth: compact ? '56px' : '72px' }"
                :title="cellTooltip(app, stage.key)">
                <StageCell
                  :app="app"
                  :stage-key="stage.key"
                  :stage-flags="stageFlags"
                  :compact="compact"
                />
              </td>

              <!-- Average Score Column -->
              <td class="px-3 py-2 text-center sticky right-0 z-10 bg-white border-l border-gray-200"
                :style="{ width: '60px', minWidth: '60px' }">
                <span v-if="averageScore(app) !== null" class="text-xs font-bold" :class="averageScoreClass(app)">
                  {{ averageScore(app) }}
                </span>
                <span v-else class="text-[10px] text-gray-300">—</span>
              </td>
            </tr>

            <tr v-if="!applicants.length">
              <td :colspan="stages.length + 2" class="px-5 py-12 text-center text-gray-500">
                <div class="flex flex-col items-center gap-2">
                  <svg class="w-10 h-10 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                  </svg>
                  <p class="text-sm font-medium">No applicants to display</p>
                </div>
              </td>
            </tr>
        </tbody>
      </table>
    </div>

    <!-- Footer Stats -->
    <div v-if="applicants.length" class="px-5 py-3 border-t border-gray-100 bg-gray-50/50 flex flex-wrap items-center justify-between gap-3 text-xs text-gray-500">
      <span>{{ applicants.length }} applicant{{ applicants.length !== 1 ? 's' : '' }}</span>
      <span>
        <template v-for="stage in stages" :key="stage.key">
          <span class="mr-2" :class="stageDotClass(stage.key) + ' inline-block w-2 h-2 rounded-full'"></span>
          {{ stageStats[stage.key]?.passed || 0 }}/{{ stageStats[stage.key]?.total || 0 }}
        </template>
      </span>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import StageCell from './StageCell.vue'

const props = defineProps({
  applicants: { type: Array, default: () => [] },
  stages: { type: Array, default: () => [] },
  stageFlags: { type: Object, default: () => ({}) },
  title: { type: String, default: 'Applicant Heatmap' },
  subtitle: { type: String, default: 'Cross-stage evaluation overview' },
  showExport: { type: Boolean, default: false },
  showLocked: { type: Boolean, default: true },
})

const emit = defineEmits(['open-drawer'])
const compact = ref(false)
const exporting = ref(false)

const stageStats = computed(() => {
  const stats = {}
  props.stages.forEach(stage => {
    const passed = props.applicants.filter(a => isStagePassed(stage.key, a)).length
    const failed = props.applicants.filter(a => isStageFailed(stage.key, a)).length
    const pending = props.applicants.filter(a => isStagePending(stage.key, a)).length
    stats[stage.key] = { passed, failed, pending, total: passed + failed + pending }
  })
  return stats
})

function stageDotClass(key) {
  const map = {
    'pre-assessment': 'bg-slate-400',
    'qs': 'bg-indigo-500',
    'twe': 'bg-blue-500',
    'cbwe': 'bg-violet-500',
    'bei': 'bg-purple-500',
    'eopt': 'bg-pink-500',
    'background': 'bg-teal-500',
    'deliberation': 'bg-emerald-500',
    'appointing-authority': 'bg-amber-500',
  }
  return map[key] || 'bg-gray-400'
}

function stageTooltip(app, stageKey) {
  const scores = app.scores || {}
  const stageData = scores[stageKey.replace('-', '_')]
  if (!stageData) return `${stageLabel(stageKey)}: Not started`

  const passed = isStagePassed(stageKey, app)
  const failed = isStageFailed(stageKey, app)

  if (passed) return `${stageLabel(stageKey)}: Passed`
  if (failed) return `${stageLabel(stageKey)}: Failed`
  return `${stageLabel(stageKey)}: In progress`
}

function stageLabel(key) {
  const map = {
    'pre-assessment': 'Pre-Assessment',
    'qs': 'QS Screening',
    'twe': 'TWE',
    'cbwe': 'CBWE',
    'bei': 'BEI',
    'eopt': 'EOPT',
    'background': 'Background Check',
    'deliberation': 'Deliberation',
    'appointing-authority': 'AA Decision',
  }
  return map[key] || key
}

function isStagePassed(stageKey, app) {
  const scores = app.scores || {}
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

function isStageFailed(stageKey, app) {
  const scores = app.scores || {}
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

function isStagePending(stageKey, app) {
  const scores = app.scores || {}
  const stageData = scores[stageKey.replace('-', '_')]
  if (!stageData) return true
  return !isStagePassed(stageKey, app) && !isStageFailed(stageKey, app)
}

function isStageLocked(stageKey) {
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
  const prereq = prerequisites[stageKey]
  if (!prereq) return false
  return !props.stageFlags[prereq]
}

function averageScore(app) {
  const scores = app.scores || {}
  const numericScores = []

  // TWE percentage
  if (scores.twe?.result?.percentage) {
    numericScores.push(scores.twe.result.percentage)
  }

  // CBWE average
  if (scores.cbwe?.my_rating?.average_score !== undefined) {
    numericScores.push(scores.cbwe.my_rating.average_score * 20) // Convert 1-5 to 20-100
  } else if (scores.cbwe?.average_score !== undefined) {
    numericScores.push(scores.cbwe.average_score * 20)
  }

  // BEI average
  if (scores.bei?.my_rating?.total_rating !== undefined) {
    numericScores.push(scores.bei.my_rating.total_rating * 20)
  } else if (scores.bei?.average_rating !== undefined) {
    numericScores.push(scores.bei.average_rating * 20)
  }

  if (numericScores.length === 0) return null
  const avg = numericScores.reduce((a, b) => a + b, 0) / numericScores.length
  return Math.round(avg)
}

function averageScoreClass(app) {
  const avg = averageScore(app)
  if (avg === null) return 'text-gray-400'
  if (avg >= 80) return 'text-green-600'
  if (avg >= 60) return 'text-amber-600'
  return 'text-red-600'
}

async function exportCSV() {
  exporting.value = true
  try {
    // Generate CSV
    const headers = ['Applicant', 'Token', 'Status', ...props.stages.map(s => s.label), 'Average Score']
    const rows = props.applicants.map(app => {
      const row = [
        app.unmasked && app.name ? app.name : app.anonymized_name,
        app.token ?? app.anonymized_name,
        app.status?.replace('_', ' '),
      ]

      props.stages.forEach(stage => {
        const passed = isStagePassed(stage.key, app)
        const failed = isStageFailed(stage.key, app)
        if (passed) row.push('Passed')
        else if (failed) row.push('Failed')
        else if (isStageLocked(stage.key)) row.push('Locked')
        else row.push('Pending')
      })

      row.push(averageScore(app) ?? '—')
      return row
    })

    const csv = [headers, ...rows].map(r => r.map(c => `"${String(c).replace(/"/g, '""')}"`).join(',')).join('\n')

    // Download
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `heatmap-${props.title.toLowerCase().replace(/\s+/g, '-')}-${new Date().toISOString().split('T')[0]}.csv`
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
    URL.revokeObjectURL(url)
  } finally {
    exporting.value = false
  }
}
</script>

<style scoped>
@reference "../../../css/app.css";

.applicant-heatmap table {
  @apply border-collapse;
}

.applicant-heatmap th,
.applicant-heatmap td {
  @apply whitespace-nowrap;
}

/* Compact mode */
.applicant-heatmap.compact-mode th,
.applicant-heatmap.compact-mode td {
  @apply px-1 py-0.5;
}

.applicant-heatmap.compact-mode .stage-dot {
  @apply w-1.5 h-1.5;
}

/* Sticky column shadows */
.applicant-heatmap th.sticky,
.applicant-heatmap td.sticky {
  @apply shadow-sm;
}

/* Stage cell hover */
.applicant-heatmap tbody tr:hover td {
  @apply bg-gray-50/50;
}

.applicant-heatmap tbody tr:hover td:first-child {
  @apply bg-white;
}

/* Scrollbar */
.applicant-heatmap .overflow-x-auto::-webkit-scrollbar {
  height: 8px;
}
.applicant-heatmap .overflow-x-auto::-webkit-scrollbar-track {
  @apply bg-gray-100 rounded;
}
.applicant-heatmap .overflow-x-auto::-webkit-scrollbar-thumb {
  @apply bg-gray-300 rounded hover:bg-gray-400;
}
</style>