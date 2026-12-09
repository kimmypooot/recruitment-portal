<template>
  <HrmpsbLayout title="Final Deliberation" :vacancyId="props.vacancyId">
    <div class="space-y-6 pb-20 sm:pb-6">

      <!-- Vacancy Banner -->
      <VacancyBanner
        :vacancy="vacancy"
        :stage="8"
        stageLabel="Final Deliberation &amp; Selection"
        stageKey="deliberation"
        :loading="loading"
      />

      <!-- Actions row -->
      <div class="flex items-center justify-end gap-3 flex-wrap">
        <!-- Lock button -->
        <BaseButton
          v-if="canLock && !locked"
          @click="showLockConfirm = true">Lock Deliberation</BaseButton>
        <!-- Unmask button -->
        <BaseButton variant="danger"
          v-if="canUnmask && !allUnmasked"
          @click="confirmUnmask = true">Reveal Identities</BaseButton>
        <!-- Generate Comparative Assessment Result -->
        <BaseButton variant="success"
          v-if="locked && canGenerateCAR && !carExists"
          @click="generateCAR"
          :disabled="!!(carGenerating)">
          <span v-if="carGenerating" class="flex items-center gap-1.5">
            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
            </svg>
            Generating
          </span>
          <span v-else>Generate Comparative Assessment Result</span>
        </BaseButton>
        <!-- Download CAR -->
        <BaseButton variant="success" v-if="locked && carExists" @click="downloadCAR">
          Download Comparative Assessment Result
        </BaseButton>
        <!-- Forward to Appointing Authority -->
        <BaseButton
          v-if="locked && carExists"
          :href="'/appointing-authority/' + vacancyId">Forward to Appointing Authority →</BaseButton>
      </div>

      <!-- Lock banner -->
      <div v-if="locked" class="flex items-center gap-3 bg-amber-50 border border-amber-200 text-amber-800 text-sm rounded-xl px-4 py-3">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
        Deliberation results have been locked. No further changes are allowed.
      </div>

      <!-- Lock confirmation -->
      <div v-if="showLockConfirm" class="bg-amber-50 border border-amber-300 rounded-xl p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <p class="text-sm text-amber-800 font-medium">
          Locking will prevent any further changes to deliberation results and decisions. This action cannot be undone.
        </p>
        <div class="flex gap-2">
          <BaseButton variant="secondary" @click="showLockConfirm = false">Cancel</BaseButton>
          <BaseButton @click="lockDeliberation" :disabled="!!(locking)">
            {{ locking ? 'Locking' : 'Confirm Lock' }}
          </BaseButton>
        </div>
      </div>

      <!-- Unmask confirmation -->
      <div v-if="confirmUnmask" class="bg-red-50 border border-red-300 rounded-xl p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <p class="text-sm text-red-800 font-medium">
          This will reveal all applicant identities to all deliberation participants. This action cannot be undone.
        </p>
        <div class="flex gap-2">
          <BaseButton variant="secondary" @click="confirmUnmask = false">Cancel</BaseButton>
          <BaseButton variant="danger" @click="unmaskAll" :disabled="!!(unmasking)">
            {{ unmasking ? 'Revealing' : 'Confirm Reveal' }}
          </BaseButton>
        </div>
      </div>

      <!-- Unmasked banner -->
      <div v-if="allUnmasked" class="bg-blue-50 border border-blue-200 rounded-xl p-3 text-sm text-blue-800 font-medium">
        Applicant identities have been revealed for final deliberation.
      </div>

      <!-- Consolidated Assessment Table -->
      <div class="bg-white rounded-xl shadow-xs border border-gray-200 overflow-clip">
        <div class="px-6 py-4 border-b border-gray-200">
          <h2 class="font-semibold text-gray-800">Comparative Assessment</h2>
        </div>
        <div class="overflow-x-auto overflow-y-visible">
          <table class="w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-3 py-3 text-left font-medium text-gray-600">Applicant</th>
                <th class="px-3 py-3 text-center font-medium text-gray-600">QS</th>
                <th class="px-3 py-3 text-center font-medium text-gray-600">TWE</th>
                <th class="px-3 py-3 text-center font-medium text-gray-600">CBWE Avg</th>
                <th class="px-3 py-3 text-center font-medium text-gray-600">BEI Avg</th>
                <th class="px-3 py-3 text-center font-medium text-gray-600">BI</th>
                <th class="px-3 py-3 text-center font-medium text-gray-600">EOPT</th>
                <th class="px-3 py-3 text-center font-medium text-gray-600">Action</th>
                <th class="px-3 py-3 text-center font-medium text-gray-600">Rank</th>
                <th class="px-3 py-3 text-center font-medium text-gray-600">Remarks</th>
                <th class="px-3 py-3 text-left font-medium text-gray-600">Decision</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-if="loading">
                <td colspan="11" class="px-4 py-8 text-center text-gray-500">Loading</td>
              </tr>
              <tr v-else-if="applications.length === 0">
                <td colspan="11" class="px-4 py-8 text-center text-gray-500">No applications in deliberation.</td>
              </tr>
              <template v-for="app in applications" :key="app.id">
                <DeliberationExpansionPanel
                  :application="app"
                  :application-id="app.id"
                  :columns="11"
                  :initially-expanded="false">
                  <template #trigger="{ application, isExpanded }">
                    <td class="px-3 py-3">
                      <span aria-hidden="true" class="mr-1 text-gray-400">{{ isExpanded ? '▾' : '▸' }}</span>
                      <div v-if="application.unmasked" data-stop @click="openDrawer(application)" class="inline-block align-top cursor-pointer hover:bg-gray-50 rounded px-1 -mx-1">
                        <p class="font-medium text-gray-900">{{ application.name }}</p>
                        <p class="text-xs text-gray-500 font-mono">{{ application.token }}</p>
                      </div>
                      <span v-else data-stop class="whitespace-nowrap text-xs font-mono text-indigo-700 font-semibold cursor-pointer hover:underline" @click="openDrawer(application)">{{ application.token }}</span>
                    </td>
                    <td class="px-3 py-3 text-center">
                      <span class="capitalize text-xs px-2 py-0.5 rounded-md font-medium"
                        :class="{ qualified: 'bg-green-100 text-green-800', disqualified: 'bg-red-100 text-red-700' }[application.qs_result] ?? 'text-gray-500'">
                        {{ application.qs_result ?? '—' }}
                      </span>
                    </td>
                    <td class="px-3 py-3 text-center">
                      {{ application.exam_scores?.TWE?.percentage != null ? application.exam_scores.TWE.percentage + '%' : '—' }}
                    </td>
                    <td class="px-3 py-3 text-center">
                      {{ application.cbwe_average ?? '—' }}
                    </td>
                    <td class="px-3 py-3 text-center font-semibold">
                      {{ application.bei_average ?? '—' }}
                    </td>
                    <td class="px-3 py-3 text-center">
                      <span v-if="application.background_investigation?.submitted"
                        class="inline-flex whitespace-nowrap items-center gap-1 text-xs px-2 py-0.5 rounded-full bg-green-100 text-green-800 cursor-help"
                        :title="'By: ' + (application.background_investigation.investigator ?? 'N/A')"
                      >
                        ✓ Submitted
                      </span>
                      <span v-else class="text-xs text-gray-500">—</span>
                    </td>
                    <td class="px-3 py-3 text-center">
                      <div v-if="application.eopt" class="flex items-center justify-center gap-1" role="img" :aria-label="eoptAriaLabel(application.eopt)">
                        <div v-for="cat in eoptCategories" :key="cat" class="relative group">
                          <span class="inline-block w-4 h-4 rounded-full text-[10px] font-bold leading-4 text-white cursor-default"
                            :class="eoptDotClass(application.eopt[cat])"
                            :title="eoptCategoryLabel(cat) + ': ' + eoptRatingLabel(application.eopt[cat])"
                            aria-hidden="true">
                          </span>
                          <div
                            class="absolute z-50 top-full left-1/2 -translate-x-1/2 mt-1.5 w-56 px-2.5 py-2 bg-gray-900 text-white text-[11px] leading-tight rounded-lg shadow-xl opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity whitespace-normal">
                          <p class="font-semibold mb-0.5">{{ eoptCategoryLabel(cat) }} — {{ eoptRatingLabel(application.eopt[cat]) }}</p>
                          <p>{{ eoptDefinition(cat, application.eopt[cat]) }}</p>
                        </div>
                      </div>
                    </div>
                    <span v-else class="text-xs text-gray-500">—</span>
                    </td>
                    <td class="px-3 py-3 text-center">
                      <label :for="'action-' + application.id" class="sr-only">Deliberation Action</label>
                      <select
                        v-if="canDecide"
                        :id="'action-' + application.id"
                        v-model="decisions[application.id].action"
                        :disabled="locked"
                        class="w-32 text-xs border border-gray-200 rounded px-2 pr-7 py-1"
                      >
                        <option value="">—</option>
                        <option value="endorsed">Endorsed</option>
                        <option value="not_recommended">Not Recommended</option>
                      </select>
                      <span v-else class="capitalize text-xs text-gray-500">{{ application.deliberation?.action?.replace('_', ' ') ?? '—' }}</span>
                    </td>
                    <td class="px-3 py-3 text-center">
                      <label :for="'rank-' + application.id" class="sr-only">Rank</label>
                      <input
                        v-if="canDecide"
                        :id="'rank-' + application.id"
                        v-model.number="decisions[application.id].rank"
                        type="number"
                        min="1"
                        :disabled="locked"
                        class="w-14 text-xs border border-gray-200 rounded px-2 py-1 text-center disabled:bg-gray-100 disabled:text-gray-400"
                        placeholder="—"
                        aria-label="Rank"
                      />
                      <span v-else>{{ application.deliberation?.rank ?? '—' }}</span>
                    </td>
                    <td class="px-3 py-3 text-center">
                      <label :for="'remarks-' + application.id" class="sr-only">Remarks</label>
                      <textarea
                        v-if="canDecide"
                        :id="'remarks-' + application.id"
                        v-model="decisions[application.id].remarks"
                        rows="2"
                        :disabled="locked"
                        class="text-xs border border-gray-200 rounded px-2 py-1 w-32 resize-none disabled:bg-gray-100 disabled:text-gray-400"
                        placeholder="Optional remarks"
                        aria-label="Remarks"
                      ></textarea>
                      <span v-else class="text-xs text-gray-500 truncate block max-w-[120px]">{{ application.deliberation?.remarks ?? '—' }}</span>
                    </td>
                    <td class="px-3 py-3">
                      <BaseButton size="sm"
                        v-if="canDecide && decisions[application.id].action"
                        @click="saveDecision(application.id)"
                        :disabled="!!(saving[application.id] || locked)"
                        :aria-label="'Save decision for ' + (application.token ?? application.id)">{{ saving[application.id] ? 'Saving' : 'Save' }}</BaseButton>
                      <span v-else-if="application.deliberation?.action" class="text-xs text-green-600 font-medium" aria-label="Decision saved">✓ Saved</span>
                    </td>
                  </template>
                  <template #content="{ application }">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                      <!-- QS Details -->
                      <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">QS Evaluation</h4>
                        <div v-if="application.qs_eval_detail" class="space-y-1 text-sm">
                          <div class="flex justify-between">
                            <span class="text-gray-500">Education:</span>
                            <span class="font-medium">{{ application.qs_eval_detail.education }}</span>
                          </div>
                          <div class="flex justify-between">
                            <span class="text-gray-500">Experience:</span>
                            <span class="font-medium">{{ application.qs_eval_detail.experience }}</span>
                          </div>
                          <div class="flex justify-between">
                            <span class="text-gray-500">Training:</span>
                            <span class="font-medium">{{ application.qs_eval_detail.training }}</span>
                          </div>
                          <div class="flex justify-between">
                            <span class="text-gray-500">Eligibility:</span>
                            <span class="font-medium">{{ application.qs_eval_detail.eligibility }}</span>
                          </div>
                        </div>
                        <div v-else class="text-sm text-gray-500">No QS evaluation data</div>
                      </div>

                      <!-- TWE Details -->
                      <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">TWE</h4>
                        <div v-if="application.exam_scores?.TWE" class="space-y-1 text-sm">
                          <div class="flex justify-between">
                            <span class="text-gray-500">Score:</span>
                            <span class="font-medium">{{ application.exam_scores.TWE.raw_score }} / {{ application.exam_scores.TWE.max_score }}</span>
                          </div>
                          <div class="flex justify-between">
                            <span class="text-gray-500">Percentage:</span>
                            <span class="font-medium" :class="application.exam_scores.TWE.passed ? 'text-green-600' : 'text-red-600'">{{ application.exam_scores.TWE.percentage }}%</span>
                          </div>
                          <div class="flex justify-between">
                            <span class="text-gray-500">Result:</span>
                            <span class="font-medium" :class="application.exam_scores.TWE.passed ? 'text-green-600' : 'text-red-600'">{{ application.exam_scores.TWE.passed ? 'Passed' : 'Failed' }}</span>
                          </div>
                        </div>
                        <div v-else class="text-sm text-gray-500">No TWE data</div>
                      </div>

                      <!-- CBWE Details -->
                      <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">CBWE</h4>
                        <div v-if="application.cbwe_detail" class="space-y-1 text-sm">
                          <div class="flex justify-between">
                            <span class="text-gray-500">Average:</span>
                            <span class="font-medium">{{ application.cbwe_average ?? '—' }}</span>
                          </div>
                          <div v-for="(score, comp) in application.cbwe_detail" :key="comp" class="flex justify-between text-xs">
                            <span class="text-gray-500">{{ comp }}</span>
                            <span class="font-medium">{{ score }}</span>
                          </div>
                        </div>
                        <div v-else class="text-sm text-gray-500">No CBWE data</div>
                      </div>

                      <!-- BEI Details -->
                      <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">BEI</h4>
                        <div v-if="application.bei_detail" class="space-y-1 text-sm">
                          <div class="flex justify-between">
                            <span class="text-gray-500">Average:</span>
                            <span class="font-medium">{{ application.bei_average ?? '—' }}</span>
                          </div>
                          <div v-for="(score, comp) in application.bei_detail" :key="comp" class="flex justify-between text-xs">
                            <span class="text-gray-500">{{ comp }}</span>
                            <span class="font-medium">{{ score }}</span>
                          </div>
                        </div>
                        <div v-else class="text-sm text-gray-500">No BEI data</div>
                      </div>

                      <!-- EOPT Details -->
                      <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">EOPT</h4>
                        <div v-if="application.eopt" class="flex flex-wrap gap-2">
                          <div v-for="cat in eoptCategories" :key="cat" class="flex items-center gap-1.5">
                            <span class="inline-block w-3 h-3 rounded-full text-[10px] font-bold leading-4 text-white"
                              :class="eoptDotClass(application.eopt[cat])"></span>
                            <span class="text-xs">{{ eoptCategoryLabel(cat) }}: {{ eoptRatingLabel(application.eopt[cat]) }}</span>
                          </div>
                        </div>
                        <div v-else class="text-sm text-gray-500">No EOPT data</div>
                      </div>

                      <!-- Background Investigation -->
                      <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Background Investigation</h4>
                        <div v-if="application.background_investigation" class="space-y-1 text-sm">
                          <div class="flex justify-between">
                            <span class="text-gray-500">Investigator:</span>
                            <span class="font-medium">{{ application.background_investigation.investigator }}</span>
                          </div>
                          <div class="flex justify-between">
                            <span class="text-gray-500">Status:</span>
                            <span class="font-medium" :class="application.background_investigation.submitted ? 'text-green-600' : 'text-amber-600'">
                              {{ application.background_investigation.submitted ? 'Submitted' : 'Pending' }}
                            </span>
                          </div>
                          <div class="flex justify-between">
                            <span class="text-gray-500">Submitted:</span>
                            <span class="font-medium">{{ application.background_investigation.submitted_at ? formatDateLong(application.background_investigation.submitted_at) : '—' }}</span>
                          </div>
                          <template v-for="[heading, text] in [['On Competencies', application.background_investigation.on_competencies], ['On Performance', application.background_investigation.on_performance]]" :key="heading">
                            <div v-if="text" class="pt-2">
                              <p class="text-xs font-semibold text-gray-600">{{ heading }}</p>
                              <p class="max-h-32 overflow-y-auto whitespace-pre-wrap break-words text-xs text-gray-600">{{ text }}</p>
                            </div>
                          </template>
                        </div>
                        <div v-else class="text-sm text-gray-500">No background investigation data</div>
                      </div>

                      <!-- Deliberation Details -->
                      <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Deliberation</h4>
                        <div v-if="application.deliberation" class="space-y-1 text-sm">
                          <div class="flex justify-between">
                            <span class="text-gray-500">Action:</span>
                            <span class="capitalize font-medium" :class="application.deliberation.action === 'endorsed' ? 'text-green-600' : 'text-red-600'">{{ application.deliberation.action?.replace('_', ' ') }}</span>
                          </div>
                          <div class="flex justify-between">
                            <span class="text-gray-500">Rank:</span>
                            <span class="font-medium">{{ application.deliberation.rank }}</span>
                          </div>
                          <div class="flex justify-between">
                            <span class="text-gray-500">Remarks:</span>
                            <span class="font-medium">{{ application.deliberation.remarks }}</span>
                          </div>
                        </div>
                        <div v-else class="text-sm text-gray-500">No deliberation data</div>
                      </div>

                      <!-- Appointing Authority Decision -->
                      <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">AA Decision</h4>
                        <div v-if="application.appointing_authority_decision" class="space-y-1 text-sm">
                          <div class="flex justify-between">
                            <span class="text-gray-500">Decision:</span>
                            <span class="capitalize font-medium" :class="application.appointing_authority_decision.action === 'appointed' ? 'text-green-600' : 'text-red-600'">{{ application.appointing_authority_decision.action?.replace('_', ' ') }}</span>
                          </div>
                          <div class="flex justify-between">
                            <span class="text-gray-500">Remarks:</span>
                            <span class="font-medium">{{ application.appointing_authority_decision.remarks }}</span>
                          </div>
                        </div>
                        <div v-else class="text-sm text-gray-500">No AA decision data</div>
                      </div>

                    </div>
                  </template>
                </DeliberationExpansionPanel>
              </template>
              </tbody>
            </table>
          </div>
        </div>

      <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

      <!-- Back nav -->
      <div class="flex justify-start pt-2">
        <BaseButton :href="'/hrmpsb/background-check/' + vacancyId" variant="secondary">← Background Investigation</BaseButton>
      </div>
    </div>
  </HrmpsbLayout>

  <!-- Applicant Context Drawer -->
  <ApplicantContextDrawer
    v-model="drawerOpen"
    :application-id="drawerAppId"
    :vacancy-id="props.vacancyId"
    :display-code="drawerDisplayCode" />
</template>

<script setup>
import BaseButton from '@/Components/UI/BaseButton.vue'
import { ref, computed, reactive, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import HrmpsbLayout from '@/Layouts/HrmpsbLayout.vue'
import VacancyBanner from '@/Components/Hrmpsb/VacancyBanner.vue'
import ApplicantContextDrawer from '@/Components/Hrmpsb/ApplicantContextDrawer.vue'
import DeliberationExpansionPanel from '@/Components/Hrmpsb/DeliberationExpansionPanel.vue'
import api from '@/services/api'
import { formatDateLong } from '@/utils/dates'
import { useToast } from '@/composables/useToast'

const toast = useToast()

const props = defineProps({ vacancyId: Number })

const loading = ref(true)
const unmasking = ref(false)
const locking = ref(false)
const confirmUnmask = ref(false)
const showLockConfirm = ref(false)
const error = ref(null)
const vacancy = ref(null)
const applications = ref([])
const canUnmask = ref(false)
const canDecide = ref(false)
const canLock = ref(false)
const locked = ref(false)
const canGenerateCAR = ref(false)
const carGenerating = ref(false)
const carExists = ref(false)
const carDownloadUrl = ref('')

const decisions = reactive({})
const saving = reactive({})

const allUnmasked = computed(() => applications.value.every(a => a.unmasked))

const eoptCategories = ['emotional_stability', 'extraversion', 'openness_to_experience', 'agreeableness', 'conscientiousness']
const eoptDefinitions = ref({})

// Drawer state
const drawerOpen       = ref(false)
const drawerAppId      = ref(null)
const drawerDisplayCode = ref('')

function openDrawer(app) {
  drawerAppId.value = app.id
  drawerDisplayCode.value = app.token ?? ''
  drawerOpen.value = true
}

function eoptCategoryLabel(cat) {
  const map = {
    emotional_stability: 'Emotional Stability',
    extraversion: 'Extraversion',
    openness_to_experience: 'Openness to Experience',
    agreeableness: 'Agreeableness',
    conscientiousness: 'Conscientiousness',
  }
  return map[cat] ?? cat
}

function eoptRatingLabel(rating) {
  const map = {
    very_high: 'Very High',
    high: 'High',
    average: 'Average',
    low: 'Low',
    very_low: 'Very Low',
  }
  return map[rating] ?? rating
}

function eoptDotClass(rating) {
  return {
    very_high: 'bg-emerald-600',
    high:      'bg-green-500',
    average:   'bg-amber-400',
    low:       'bg-orange-500',
    very_low:  'bg-red-500',
  }[rating] ?? 'bg-gray-300'
}

function eoptAriaLabel(eopt) {
  if (!eopt) return 'No EOPT results'
  const parts = []
  for (const cat of eoptCategories) {
    if (eopt[cat]) {
      parts.push(`${eoptCategoryLabel(cat)}: ${eoptRatingLabel(eopt[cat])}`)
    }
  }
  return parts.join(', ') || 'No EOPT results'
}

function eoptDefinition(category, rating) {
  return eoptDefinitions.value[category]?.[rating] ?? ''
}

async function load() {
  loading.value = true
  try {
    const [delibRes, carRes] = await Promise.all([
      api.get(`/deliberation/${props.vacancyId}`),
      api.get(`/deliberation/${props.vacancyId}/comparative-assessment`).catch(() => null),
    ])
    const data = delibRes.data
    vacancy.value = data.vacancy
    applications.value = data.applications
    canUnmask.value = data.can_unmask
    canDecide.value = data.can_decide
    canLock.value = data.can_lock
    locked.value = data.locked
    canGenerateCAR.value = data.can_lock
    eoptDefinitions.value = data.eopt_definitions ?? {}

    // CAR status
    if (carRes?.data) {
      carExists.value = carRes.data.exists
      carDownloadUrl.value = carRes.data.download_url ?? ''
    }

    // Init decision rows
    data.applications.forEach(app => {
      decisions[app.id] = {
        action: app.deliberation?.action ?? '',
        rank: app.deliberation?.rank ?? null,
        remarks: app.deliberation?.remarks ?? '',
      }
    })
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Failed to load deliberation data.'
  } finally {
    loading.value = false
  }
}

async function unmaskAll() {
  unmasking.value = true
  error.value = null
  try {
    await api.patch(`/deliberation/${props.vacancyId}/unmask`)
    confirmUnmask.value = false
    toast.success('Applicant identities revealed for deliberation.')
    await load()
  } catch (e) {
    const msg = e.response?.data?.message ?? 'Failed to reveal identities.'
    error.value = msg
    toast.error(msg)
  } finally {
    unmasking.value = false
  }
}

async function lockDeliberation() {
  locking.value = true
  error.value = null
  try {
    await api.patch(`/deliberation/${props.vacancyId}/lock`)
    showLockConfirm.value = false
    toast.success('Deliberation results locked successfully.')
    await load()
  } catch (e) {
    const msg = e.response?.data?.message ?? 'Failed to lock deliberation results.'
    error.value = msg
    toast.error(msg)
  } finally {
    locking.value = false
  }
}

async function generateCAR() {
  carGenerating.value = true
  error.value = null
  try {
    const { data } = await api.post(`/deliberation/${props.vacancyId}/comparative-assessment/generate`)
    carExists.value = true
    carDownloadUrl.value = data.download_url
    toast.success('Comparative Assessment Result generated successfully.')
  } catch (e) {
    const msg = e.response?.data?.message ?? 'Failed to generate Comparative Assessment Result.'
    error.value = msg
    toast.error(msg)
  } finally {
    carGenerating.value = false
  }
}

// Fetched with the sign-in token; a plain link would be refused.
async function downloadCAR() {
  try {
    const { data } = await api.get(carDownloadUrl.value, { responseType: 'blob' })
    const link = document.createElement('a')
    link.href = URL.createObjectURL(data)
    link.download = `Comparative-Assessment-${vacancy.value?.position_title ?? ''}.pdf`
    link.click()
    URL.revokeObjectURL(link.href)
  } catch {
    toast.error('Could not download the Comparative Assessment Result.')
  }
}

async function saveDecision(applicationId) {
  saving[applicationId] = true
  error.value = null
  try {
    await api.post(`/deliberation/${props.vacancyId}/decide`, {
      application_id: applicationId,
      action: decisions[applicationId].action,
      rank: decisions[applicationId].rank || null,
      remarks: decisions[applicationId].remarks || null,
    })
    toast.success('Decision saved.')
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

