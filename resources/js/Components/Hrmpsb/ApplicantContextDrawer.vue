<template>
  <!-- Backdrop -->
  <Transition
    enter-active-class="transition-opacity duration-200"
    enter-from-class="opacity-0"
    enter-to-class="opacity-100"
    leave-active-class="transition-opacity duration-150"
    leave-from-class="opacity-100"
    leave-to-class="opacity-0">
    <div v-if="modelValue" class="fixed inset-0 z-40 bg-black/40" @click="$emit('update:modelValue', false)" />
  </Transition>

  <!-- Drawer panel -->
  <Transition
    enter-active-class="transition-transform duration-300 ease-out"
    enter-from-class="translate-x-full"
    enter-to-class="translate-x-0"
    leave-active-class="transition-transform duration-200 ease-in"
    leave-from-class="translate-x-0"
    leave-to-class="translate-x-full">
    <div v-if="modelValue"
      class="fixed inset-y-0 right-0 z-50 w-full max-w-2xl bg-white shadow-2xl flex flex-col"
      :style="{ maxWidth: '560px' }"
      ref="drawerRef">

      <!-- Header -->
      <div class="flex items-start justify-between px-5 py-4 border-b border-gray-200 bg-gradient-to-r from-primary to-primary-dark text-white flex-shrink-0 sticky top-0 z-10 rounded-t-xl">
        <div class="min-w-0">
          <p class="text-xs font-semibold uppercase tracking-wider text-white/70 mb-1">Applicant Details</p>
          <div class="flex items-center gap-2 flex-wrap">
            <p v-if="profile && profile.unmasked" class="text-base font-bold">{{ profile.name }}</p>
            <p v-else-if="profile" class="text-base font-bold font-mono">{{ profile.token ?? displayCode }}</p>
            <p v-else class="text-base font-bold text-white/50">Loading…</p>
            <span v-if="profile?.conflict_of_interest"
              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-700 border border-rose-200">
              <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
              </svg>
              Conflict
            </span>
          </div>
          <p v-if="profile" class="text-xs text-white/60 mt-0.5">{{ profile.status?.replace('_', ' ') }}</p>
        </div>
        <button @click="$emit('update:modelValue', false)"
          class="p-1.5 rounded-lg hover:bg-white/15 transition-colors flex-shrink-0"
          aria-label="Close drawer">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
          </svg>
        </button>
      </div>

      <!-- Masked notice -->
      <div v-if="profile && !profile.unmasked"
        class="mx-4 mt-3 flex items-start gap-2 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2.5 text-xs text-amber-800 flex-shrink-0">
        <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
        <span>Applicant identity is concealed during this evaluation stage to ensure impartial assessment.</span>
      </div>

      <!-- Loading state -->
      <div v-if="loading" class="flex-1 flex flex-col p-5 gap-4 overflow-y-auto">
        <div v-for="n in 4" :key="n" class="space-y-2">
          <div class="h-4 bg-gray-100 rounded w-1/3 animate-pulse"></div>
          <div class="h-16 bg-gray-50 rounded-lg animate-pulse"></div>
        </div>
      </div>

      <!-- Error state -->
      <div v-else-if="error" class="flex-1 flex items-center justify-center p-8 text-center">
        <div>
          <p class="text-sm font-semibold text-red-700 mb-1">Failed to load profile</p>
          <p class="text-xs text-gray-500">{{ error }}</p>
          <button @click="load" class="mt-3 text-xs text-primary hover:underline">Retry</button>
        </div>
      </div>

      <!-- Content -->
      <div v-else-if="profile" class="flex-1 overflow-y-auto p-5 space-y-5" ref="contentRef">

        <!-- Stage Progress Overview -->
        <section>
          <div class="flex items-center justify-between mb-3">
            <h3 class="section-heading">Pipeline Progress</h3>
            <span v-if="profile.unmasked" class="text-xs text-gray-500">Click stage to navigate</span>
          </div>
          <div class="flex items-center gap-1 overflow-x-auto pb-2 -mx-1 px-1">
            <template v-for="(stage, idx) in pipelineStages" :key="stage.key">
              <button
                v-if="!isStageLocked(stage.key)"
                @click="navigateToStage(stage.key)"
                class="flex flex-col items-center gap-1 flex-shrink-0 px-2 py-1.5 rounded-lg transition-all min-w-[60px]"
                :class="stageButtonClass(stage.key)"
                :title="stageTooltip(stage.key)">
                <span class="w-2.5 h-2.5 rounded-full transition-all"
                  :class="stageDotClass(stage.key)"></span>
                <span class="text-[10px] font-semibold uppercase tracking-wider text-center">{{ stage.short }}</span>
              </button>
              <span v-else class="flex flex-col items-center gap-1 flex-shrink-0 px-2 py-1.5 rounded-lg min-w-[60px] opacity-50 cursor-not-allowed">
                <span class="w-2.5 h-2.5 rounded-full bg-gray-300"></span>
                <span class="text-[10px] font-semibold uppercase tracking-wider text-center text-gray-500">{{ stage.short }}</span>
                <svg class="w-3 h-3 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
              </span>
              <span v-if="idx < pipelineStages.length - 1" class="flex-1 h-0.5 mx-1 mt-2.5 bg-gray-200 rounded overflow-hidden flex-shrink-0">
                <span class="block h-full bg-green-400"
                  :style="{ width: isStageCompleted(stage.key) ? '100%' : '0%' }"></span>
              </span>
            </template>
          </div>
        </section>

        <!-- Submitted Documents -->
        <section>
          <h3 class="section-heading">Submitted Documents</h3>
          <div class="credential-card space-y-2">
            <template v-for="(label, key) in DOC_LABELS" :key="key">
              <div class="flex items-center gap-2.5">
                <!-- Status icon -->
                <span v-if="profile.documents[key]"
                  class="flex-shrink-0 w-5 h-5 rounded-full bg-green-100 flex items-center justify-center">
                  <svg class="w-3 h-3 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                  </svg>
                </span>
                <span v-else-if="key === 'interest_reply' && !profile.is_internal"
                  class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-100 flex items-center justify-center">
                  <svg class="w-3 h-3 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                  </svg>
                </span>
                <span v-else
                  class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-100 flex items-center justify-center">
                  <svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                  </svg>
                </span>

                <!-- Label -->
                <span class="text-xs flex-1 min-w-0"
                  :class="profile.documents[key] ? 'text-gray-800' : 'text-gray-400'">
                  {{ label }}
                </span>

                <!-- View button -->
                <button
                  v-if="profile.documents[key] && profile.document_links[key]"
                  @click="viewDocument(key, profile.document_links[key])"
                  :disabled="viewingDoc === key"
                  class="flex-shrink-0 flex items-center gap-1 text-xs px-2.5 py-1 rounded-md font-medium transition-colors"
                  :class="viewingDoc === key
                    ? 'bg-gray-100 text-gray-400 cursor-not-allowed'
                    : 'bg-primary/10 text-primary hover:bg-primary/20'">
                  <svg v-if="viewingDoc === key"
                    class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                  </svg>
                  <svg v-else class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                  </svg>
                  {{ viewingDoc === key ? 'Opening…' : 'View' }}
                </button>

                <span v-else-if="!profile.documents[key]"
                  class="flex-shrink-0 text-[10px] text-gray-500 italic">Not submitted</span>
              </div>
            </template>
          </div>
        </section>

        <!-- Scores Detail -->
        <section v-if="hasScores">
          <h3 class="section-heading">Evaluation Scores</h3>
          <div class="credential-card space-y-3">
            <template v-for="stage in scoreStages" :key="stage.key">
              <ScoreDetailRow
                :stage="stage"
                :data="profile.scores?.[stage.scoreKey]"
                :is-current="stage.key === currentStageKey"
              />
            </template>
          </div>
        </section>

        <!-- Eligibility -->
        <section v-if="profile.eligibility">
          <h3 class="section-heading">Civil Service Eligibility</h3>
          <div class="credential-card">
            <p class="text-sm text-gray-800">{{ profile.eligibility }}</p>
          </div>
        </section>

        <!-- Education -->
        <section v-if="profile.education?.length">
          <h3 class="section-heading">Educational Attainment</h3>
          <div class="space-y-2">
            <div v-for="ed in profile.education" :key="ed.id" class="credential-card">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <p class="text-sm font-semibold text-gray-900">{{ ed.degree_course ?? ed.level }}</p>
                  <p class="text-xs text-gray-600 mt-0.5">{{ ed.school_name }}</p>
                </div>
                <span v-if="ed.year_graduated" class="text-xs text-gray-500 flex-shrink-0">{{ ed.year_graduated }}</span>
              </div>
              <p v-if="ed.honors" class="text-xs text-indigo-600 mt-1">{{ ed.honors }}</p>
            </div>
          </div>
        </section>

        <!-- Work Experience -->
        <section v-if="profile.experience?.length">
          <h3 class="section-heading">Work Experience</h3>
          <div class="space-y-2">
            <div v-for="exp in profile.experience" :key="exp.id" class="credential-card">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <p class="text-sm font-semibold text-gray-900 truncate">{{ exp.position_title }}</p>
                  <p class="text-xs text-gray-600 mt-0.5">{{ exp.department_agency }}</p>
                </div>
                <div class="text-right flex-shrink-0">
                  <p class="text-xs text-gray-500">{{ formatPeriod(exp.date_from, exp.date_to, exp.is_present) }}</p>
                  <p v-if="exp.monthly_salary" class="text-xs text-gray-500 mt-0.5">₱{{ Number(exp.monthly_salary).toLocaleString() }}/mo</p>
                </div>
              </div>
              <p v-if="exp.appointment_status" class="text-xs text-indigo-600 mt-1 capitalize">{{ exp.appointment_status }}</p>
            </div>
          </div>
        </section>

        <!-- Trainings -->
        <section v-if="profile.trainings?.length">
          <h3 class="section-heading">Relevant Training &amp; Seminars</h3>
          <div class="space-y-2">
            <div v-for="tr in profile.trainings" :key="tr.id" class="credential-card">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <p class="text-sm font-medium text-gray-900">{{ tr.title }}</p>
                  <p class="text-xs text-gray-500 mt-0.5">{{ tr.conducted_by }}</p>
                </div>
                <div class="text-right flex-shrink-0">
                  <p class="text-xs text-gray-500">{{ formatTrainingPeriod(tr.date_from, tr.date_to) }}</p>
                  <p v-if="tr.hours" class="text-xs text-gray-500">{{ tr.hours }}h</p>
                </div>
              </div>
              <span v-if="tr.type" class="inline-block mt-1 text-[10px] font-semibold uppercase tracking-wider text-indigo-600 bg-indigo-50 px-1.5 py-0.5 rounded">
                {{ tr.type }}
              </span>
            </div>
          </div>
        </section>

      </div>
    </div>
  </Transition>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import axios from 'axios'
import { useConfirm } from '@/composables/useConfirm'

const { alert } = useConfirm()

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  applicationId: { type: Number, default: null },
  vacancyId: { type: Number, default: null },
  displayCode: { type: String, default: '' },
})

defineEmits(['update:modelValue'])

const loading = ref(false)
const error = ref(null)
const profile = ref(null)
const viewingDoc = ref(null)

const pipelineStages = [
  { key: 'pre-assessment', short: 'Pre', label: 'Pre-Assessment', scoreKey: 'pre_assessment' },
  { key: 'qs', short: 'QS', label: 'QS Screening', scoreKey: 'qs' },
  { key: 'twe', short: 'TWE', label: 'Written Exam', scoreKey: 'twe' },
  { key: 'cbwe', short: 'CBWE', label: 'CBWE', scoreKey: 'cbwe' },
  { key: 'bei', short: 'BEI', label: 'BEI', scoreKey: 'bei' },
  { key: 'eopt', short: 'EOPT', label: 'EOPT', scoreKey: 'eopt' },
  { key: 'background', short: 'BG', label: 'Background', scoreKey: 'background' },
  { key: 'deliberation', short: 'Delib', label: 'Deliberation', scoreKey: 'deliberation' },
  { key: 'appointing-authority', short: 'AA', label: 'AA Decision', scoreKey: 'appointing_authority' },
]

const scoreStages = computed(() => pipelineStages.filter(s => s.scoreKey !== 'pre_assessment'))

const currentStageKey = computed(() => {
  // Determine from profile or route
  return profile.value?.current_stage || 'pre-assessment'
})

const hasScores = computed(() => profile.value?.scores && Object.keys(profile.value.scores).length > 0)

const DOC_LABELS = {
  pds: 'Personal Data Sheet (PDS) x Work Experience Sheet',
  tor: 'Transcript of Records',
  app_letter: 'Application Letter',
  coe: 'Certificate of Eligibility',
  ipcr: 'IPCR / Performance Rating',
  interest_reply: 'Signed Reply to Notice of Vacancy',
}

function authHeaders() {
  const token = localStorage.getItem('auth_token')
  return token ? { Authorization: `Bearer ${token}` } : {}
}

function formatDate(str) {
  if (!str) return '—'
  return new Date(str).toLocaleDateString('en-PH', { month: 'short', year: 'numeric' })
}

function formatFullDate(str) {
  if (!str) return '—'
  return new Date(str).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' })
}

function formatTrainingPeriod(from, to) {
  if (!from) return '—'
  if (!to || from === to) return formatFullDate(from)
  return `${formatFullDate(from)} – ${formatFullDate(to)}`
}

function formatPeriod(from, to, isCurrent) {
  const f = from ? formatDate(from) : '—'
  const t = isCurrent ? 'Present' : (to ? formatDate(to) : '—')
  return `${f} – ${t}`
}

async function viewDocument(type, url) {
  viewingDoc.value = type
  try {
    const resp = await axios.get(url, {
      headers: authHeaders(),
      responseType: 'blob',
    })
    const mime = resp.headers['content-type'] ?? 'application/octet-stream'
    const blob = new Blob([resp.data], { type: mime })
    const objUrl = URL.createObjectURL(blob)
    window.open(objUrl, '_blank')
    setTimeout(() => URL.revokeObjectURL(objUrl), 60000)
  } catch (e) {
    await alert('Could not open the document. It may not be available.')
  } finally {
    viewingDoc.value = null
  }
}

function navigateToStage(stageKey) {
  if (!props.vacancyId) return
  const routeMap = {
    'pre-assessment': `/hrmpsb/pre-assessment/${props.vacancyId}`,
    'qs': `/hrmpsb/qs-evaluation/${props.vacancyId}`,
    'twe': `/hrmpsb/exam-schedule/${props.vacancyId}?exam_type=TWE`,
    'cbwe': `/hrmpsb/cbwe-rating/${props.vacancyId}`,
    'bei': `/hrmpsb/bei-rating/${props.vacancyId}`,
    'eopt': `/hrmpsb/eopt/${props.vacancyId}`,
    'background': `/hrmpsb/background-check/${props.vacancyId}`,
    'deliberation': `/hrmpsb/deliberation/${props.vacancyId}`,
    'appointing-authority': `/appointing-authority/${props.vacancyId}`,
  }
  const path = routeMap[stageKey]
  if (path) {
    window.location.href = path
  }
}

function isStageCompleted(stageKey) {
  if (!profile.value?.scores) return false
  const stageData = profile.value.scores[stageKey.replace('-', '_')]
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
  if (!profile.value?.scores) return false
  const stageData = profile.value.scores[stageKey.replace('-', '_')]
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

function isStageLocked(stageKey) {
  if (!profile.value?.stage_flags) return false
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
  return !profile.value.stage_flags[prereq]
}

function stageButtonClass(stageKey) {
  const completed = isStageCompleted(stageKey)
  const failed = isStageFailed(stageKey)
  const locked = isStageLocked(stageKey)
  const current = stageKey === currentStageKey.value

  if (locked) return 'bg-gray-100 text-gray-400 cursor-not-allowed'
  if (completed) return 'bg-green-100 text-green-700'
  if (failed) return 'bg-red-100 text-red-700'
  if (current) return 'bg-primary text-white ring-2 ring-primary ring-offset-2'
  return 'bg-gray-100 text-gray-600 hover:bg-gray-200'
}

function stageDotClass(stageKey) {
  const completed = isStageCompleted(stageKey)
  const failed = isStageFailed(stageKey)
  const locked = isStageLocked(stageKey)
  const current = stageKey === currentStageKey.value

  if (locked) return 'bg-gray-300'
  if (completed) return 'bg-green-500'
  if (failed) return 'bg-red-500'
  if (current) return 'bg-white ring-2 ring-primary'
  return 'bg-gray-300'
}

function stageTooltip(stageKey) {
  const completed = isStageCompleted(stageKey)
  const failed = isStageFailed(stageKey)
  const locked = isStageLocked(stageKey)
  const current = stageKey === currentStageKey.value

  if (locked) return `${pipelineStages.find(s => s.key === stageKey)?.label} — Locked (previous stage incomplete)`
  if (completed) return `${pipelineStages.find(s => s.key === stageKey)?.label} — Completed`
  if (failed) return `${pipelineStages.find(s => s.key === stageKey)?.label} — Failed`
  if (current) return `${pipelineStages.find(s => s.key === stageKey)?.label} — Current Stage`
  return `${pipelineStages.find(s => s.key === stageKey)?.label} — Pending`
}

async function load() {
  if (!props.applicationId) return
  loading.value = true
  error.value = null
  profile.value = null
  try {
    const { data } = await axios.get(
      `/api/hrmpsb/applications/${props.applicationId}/profile`,
      { headers: authHeaders() }
    )
    profile.value = {
      ...data,
      // Add computed stage flags from the pipeline-full response
      stage_flags: data.stage_flags || {},
      current_stage: data.current_stage || 'pre-assessment',
    }
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Unable to load applicant profile.'
  } finally {
    loading.value = false
  }
}

watch(
  () => [props.modelValue, props.applicationId],
  ([open]) => { if (open) load() },
  { immediate: true }
)
</script>

<style scoped>
@reference "../../../css/app.css";

.section-heading {
  @apply text-xs font-bold uppercase tracking-wider text-gray-400 mb-2;
}

.credential-card {
  @apply bg-gray-50 border border-gray-200 rounded-lg px-4 py-3;
}

/* Scrollbar for content */
.flex-1.overflow-y-auto::-webkit-scrollbar {
  width: 6px;
}
.flex-1.overflow-y-auto::-webkit-scrollbar-track {
  @apply bg-transparent;
}
.flex-1.overflow-y-auto::-webkit-scrollbar-thumb {
  @apply bg-gray-300 rounded-full hover:bg-gray-400;
}
</style>