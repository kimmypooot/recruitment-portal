<template>
  <AppointingAuthorityLayout>
    <div class="space-y-5">
      <!-- Position -->
      <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs">
        <div class="h-1.5 bg-primary"></div>
        <div class="p-5 sm:p-6">
          <BaseBadge variant="warning" class="rounded-full">Final selection</BaseBadge>
          <h1 class="mt-2 text-xl font-bold text-gray-900">{{ vacancy?.position_title ?? 'Loading' }}</h1>
          <dl v-if="vacancy" class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div v-for="[label, value] in details" :key="label" class="rounded-lg bg-gray-50 px-4 py-3">
              <dt class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">{{ label }}</dt>
              <dd class="mt-1 text-sm font-semibold text-gray-900">{{ value || '—' }}</dd>
            </div>
          </dl>
        </div>
      </section>

      <div v-if="loading" class="rounded-xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-500">Loading</div>

      <div v-else-if="!hasEndorsed" class="rounded-xl border border-gray-200 bg-white p-10 text-center">
        <p class="text-sm font-semibold text-gray-700">No endorsed applicants yet</p>
        <p class="mt-1 text-xs text-gray-500">They appear here once the board endorses them in deliberation.</p>
      </div>

      <template v-else>
        <p role="status" class="rounded-xl border px-4 py-3 text-sm"
          :class="appointee ? 'border-green-200 bg-green-50 text-green-800' : 'border-gray-200 bg-white text-gray-600'">
          <template v-if="appointee"><strong>{{ appointee.name ?? appointee.token }}</strong> has been appointed to this position.</template>
          <template v-else-if="canDecide">Appoint one of the endorsed applicants. An appointment cannot be changed afterwards.</template>
          <template v-else>Waiting for the Appointing Authority's decision.</template>
        </p>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs">
          <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 px-5 py-4">
            <h2 class="font-semibold text-gray-800">Endorsed Applicants</h2>
            <span class="text-xs text-gray-500">{{ applications.length }} endorsed · open a row for the findings</span>
          </div>

          <div class="table-grid">
            <table class="w-full text-sm">
              <thead class="bg-table-head">
                <tr>
                  <th v-for="(heading, i) in headings" :key="heading"
                    class="px-3 py-3 text-xs font-medium text-gray-500" :class="i === 0 ? 'text-left' : 'text-center'">{{ heading }}</th>
                </tr>
              </thead>
              <tbody>
                <template v-for="app in applications" :key="app.id">
                  <tr class="transition-colors" :class="app.aa_decision?.action === 'appointed' ? 'bg-green-50/50' : 'hover:bg-gray-50'">
                    <td class="px-3 py-3">
                      <button type="button" class="flex items-start gap-1.5 text-left" :aria-expanded="!!expanded[app.id]" @click="toggleOpen(app.id)">
                        <span aria-hidden="true" class="text-gray-400">{{ expanded[app.id] ? '▾' : '▸' }}</span>
                        <span>
                          <span v-if="app.name" class="block font-medium text-gray-900">{{ app.name }}</span>
                          <span class="whitespace-nowrap font-mono text-xs" :class="app.name ? 'text-gray-500' : 'font-semibold text-primary'">{{ app.token }}</span>
                        </span>
                      </button>
                    </td>
                    <td class="px-3 py-3 text-center">
                      <BaseBadge v-if="app.qs_result" :variant="app.qs_result === 'qualified' ? 'success' : 'danger'" class="rounded-full capitalize">{{ app.qs_result }}</BaseBadge>
                      <span v-else class="text-gray-400">—</span>
                    </td>
                    <td class="px-3 py-3 text-center font-medium text-gray-800">{{ app.exam_scores?.TWE?.percentage != null ? app.exam_scores.TWE.percentage + '%' : '—' }}</td>
                    <td class="px-3 py-3 text-center font-medium text-gray-800">{{ app.cbwe_average ?? '—' }}</td>
                    <td class="px-3 py-3 text-center font-medium text-gray-800">{{ app.bei_average ?? '—' }}</td>
                    <td class="px-3 py-3 text-center">
                      <span v-if="app.background_investigation" class="font-bold text-green-600" role="img" aria-label="Report submitted">✓</span>
                      <span v-else class="text-gray-400">—</span>
                    </td>
                    <td class="px-3 py-3 text-center">
                      <span v-if="app.eopt" class="inline-flex gap-1" role="img" :aria-label="eoptSummary(app.eopt)">
                        <BaseTooltip v-for="(val, key) in app.eopt" :key="key" :text="`${eoptLabel(key)}: ${eoptRatingLabel(val)}`"><span class="h-2.5 w-2.5 rounded-full" :class="eoptDotClass(val)"></span></BaseTooltip>
                      </span>
                      <span v-else class="text-gray-400">—</span>
                    </td>
                    <td class="px-3 py-3 text-center font-bold text-gray-900">{{ app.deliberation?.rank ?? '—' }}</td>
                    <td class="px-3 py-3 text-center">
                      <BaseBadge variant="secondary" class="rounded-full capitalize">{{ app.deliberation?.action?.replace('_', ' ') }}</BaseBadge>
                    </td>
                    <td class="px-3 py-3 text-center">
                      <div class="flex flex-col items-center gap-1.5">
                        <BaseSelect size="xs" class="w-36" v-if="canDecide && app.aa_decision?.action !== 'appointed'" v-model="decisions[app.id].action" :aria-label="`Decision for ${app.token}`" @update:model-value="$nextTick(() => { decisions[app.id].dirty = true })">
                          <option value="">— Select —</option>
                          <option value="appointed" :disabled="!!appointee">Appointed</option>
                          <option value="not_appointed">Not Appointed</option>
                        </BaseSelect>
                        <BaseButton v-if="decisions[app.id].dirty" size="sm" :disabled="saving[app.id] || !decisions[app.id].action" @click="saveDecision(app.id)">
                          {{ saving[app.id] ? 'Saving' : 'Confirm' }}
                        </BaseButton>
                        <template v-else-if="app.aa_decision">
                          <BaseBadge :variant="app.aa_decision.action === 'appointed' ? 'success' : 'secondary'" class="rounded-full">
                            {{ app.aa_decision.action === 'appointed' ? 'Appointed' : 'Not Appointed' }}
                          </BaseBadge>
                          <span class="text-[11px] text-gray-500">by {{ app.aa_decision.decided_by }}</span>
                        </template>
                        <BaseBadge v-else variant="warning" class="rounded-full">Pending</BaseBadge>
                      </div>
                    </td>
                  </tr>

                  <tr v-if="expanded[app.id]">
                    <td :colspan="headings.length" class="bg-gray-50 p-4">
                      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div class="rounded-lg border border-gray-200 bg-white p-4">
                          <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-gray-500">EOPT Results</h3>
                          <ul v-if="app.eopt" class="space-y-3">
                            <li v-for="(val, key) in app.eopt" :key="key" class="flex items-start gap-2.5">
                              <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full" :class="eoptDotClass(val)"></span>
                              <div>
                                <p class="text-sm font-medium text-gray-800">{{ eoptLabel(key) }} — {{ eoptRatingLabel(val) }}</p>
                                <p class="text-xs leading-relaxed text-gray-500">{{ eoptMeaning(key, val) }}</p>
                              </div>
                            </li>
                          </ul>
                          <p v-else class="text-sm text-gray-500">No EOPT result.</p>
                        </div>
                        <div class="rounded-lg border border-gray-200 bg-white p-4">
                          <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Background Investigation</h3>
                          <template v-if="app.background_investigation?.on_competencies">
                            <template v-for="[heading, text] in [['I. On Competencies', app.background_investigation.on_competencies], ['II. On Performance', app.background_investigation.on_performance]]" :key="heading">
                              <p class="text-xs font-semibold text-gray-700">{{ heading }}</p>
                              <p class="mb-3 max-h-48 overflow-y-auto whitespace-pre-wrap break-words text-xs leading-relaxed text-gray-600">{{ text }}</p>
                            </template>
                          </template>
                          <p v-else class="text-sm text-gray-500">
                            {{ app.background_investigation ? 'The findings are shown once identities are revealed.' : 'No report submitted.' }}
                          </p>
                        </div>
                      </div>
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>
        </section>
      </template>

      <p v-if="error" role="alert" class="rounded-lg bg-red-50 px-4 py-2 text-sm text-red-600">{{ error }}</p>

      <BaseButton href="/appointing-authority/dashboard" variant="secondary">← Back to Appointments</BaseButton>
    </div>
  </AppointingAuthorityLayout>
</template>

<script setup>
import BaseTooltip from '@/Components/UI/BaseTooltip.vue'
import BaseSelect from '@/Components/UI/BaseSelect.vue'
import { ref, reactive, computed, onMounted } from 'vue'
import BaseBadge from '@/Components/UI/BaseBadge.vue'
import BaseButton from '@/Components/UI/BaseButton.vue'
import AppointingAuthorityLayout from '@/Layouts/AppointingAuthorityLayout.vue'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useConfirm } from '@/composables/useConfirm'
import { formatDateLong as formatDate } from '@/utils/dates'

const toast = useToast()
const { confirm } = useConfirm()
const props = defineProps({ vacancyId: Number, eoptDefinitions: Object })

const loading = ref(true)
const error = ref(null)
const vacancy = ref(null)
const applications = ref([])
const decisions = reactive({})
const saving = reactive({})
const expanded = reactive({})

const hasEndorsed = computed(() => applications.value.length > 0)
const canDecide = ref(false)
const appointee = computed(() => applications.value.find(a => a.aa_decision?.action === 'appointed') ?? null)
const headings = ['Applicant', 'QS', 'TWE', 'CBWE Avg', 'BEI Avg', 'BI', 'EOPT', 'Rank', 'Deliberation', 'Decision']
const details = computed(() => [
  ['Plantilla Item No.', vacancy.value?.plantilla_no],
  ['Salary Grade', vacancy.value?.salary_grade && `SG-${vacancy.value.salary_grade}`],
  ['Publication', vacancy.value?.published_at && `${formatDate(vacancy.value.published_at)} – ${vacancy.value.deadline_at ? formatDate(vacancy.value.deadline_at) : 'Open'}`],
  ['Place of Assignment', vacancy.value?.place_of_assignment],
])
const eoptSummary = (eopt) => Object.entries(eopt).map(([key, val]) => `${eoptLabel(key)}: ${eoptRatingLabel(val)}`).join(', ')

function toggleOpen(id) {
  expanded[id] = !expanded[id]
}

const eoptLabels = {
  emotional_stability: 'Emotional Stability',
  extraversion: 'Extraversion',
  openness_to_experience: 'Openness to Experience',
  agreeableness: 'Agreeableness',
  conscientiousness: 'Conscientiousness',
}

function eoptLabel(key) { return eoptLabels[key] ?? key }

function eoptRatingLabel(rating) {
  return {
    very_high: 'Very High',
    high: 'High',
    average: 'Average',
    low: 'Low',
    very_low: 'Very Low',
  }[rating] ?? rating
}

function eoptMeaning(category, rating) {
  return props.eoptDefinitions?.[category]?.[rating]
    ?? rating.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())
}

function eoptDotClass(rating) {
  return {
    very_high: 'bg-emerald-500',
    high: 'bg-green-500',
    average: 'bg-amber-400',
    low: 'bg-orange-500',
    very_low: 'bg-red-500',
  }[rating] ?? 'bg-gray-300'
}

async function load() {
  loading.value = true
  error.value = null
  try {
    const { data } = await api.get(`/deliberation/${props.vacancyId}/appointing-authority`)
    vacancy.value = data.vacancy
    applications.value = data.applications
    canDecide.value = data.can_decide
    data.applications.forEach(app => {
      decisions[app.id] = { action: app.aa_decision?.action ?? '', dirty: false }
      expanded[app.id] = false
    })
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Failed to load data.'
  } finally {
    loading.value = false
  }
}

async function saveDecision(applicationId) {
  const app = applications.value.find(a => a.id === applicationId)
  const who = app.name ?? app.token
  const position = vacancy.value?.position_title
  const confirmed = decisions[applicationId].action === 'appointed'
    ? await confirm(`You are selecting ${who} for ${position}. This fills the position and cannot be changed afterwards.`,
        { title: 'Confirm appointment', confirmText: 'Appoint', variant: 'primary' })
    : await confirm(`${who} will be recorded as not appointed to ${position}.`,
        { title: 'Confirm decision', confirmText: 'Record decision' })
  if (!confirmed) return
  saving[applicationId] = true
  error.value = null
  try {
    await api.patch(`/deliberation/${props.vacancyId}/appointing-authority/decide`, {
      application_id: applicationId,
      action: decisions[applicationId].action,
    })
    decisions[applicationId].dirty = false
    toast.success('Decision recorded successfully.')
    await load()
  } catch (e) {
    const msg = e.response?.data?.message ?? 'Failed to save decision.'
    error.value = msg
    toast.error(msg)
  } finally {
    saving[applicationId] = false
  }
}

onMounted(load)
</script>
