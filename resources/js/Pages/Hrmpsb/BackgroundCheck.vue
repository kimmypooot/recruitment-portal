<template>
  <HrmpsbLayout title="Background Investigation" :vacancyId="props.vacancyId">
    <div class="space-y-4 pb-20 sm:pb-6">

      <VacancyBanner
        :vacancy="vacancy"
        :stage="7"
        stageLabel="Background Investigation"
        stageKey="background"
        :loading="loading"
      />

      <div v-if="error &amp;&amp; !lockError" class="bg-red-50 border border-red-200 rounded-xl p-3 text-sm text-red-700">
        {{ error }}
      </div>

      <!-- Lock banner -->
      <div v-if="locked" class="flex items-center gap-3 bg-amber-50 border border-amber-200 text-amber-800 text-sm rounded-xl px-4 py-3">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
        Background investigation has been locked. No further actions are allowed.
      </div>

      <!-- Secretariat lock action -->
      <div v-if="isSecretariat && !locked" class="flex flex-col sm:flex-row items-start sm:items-center justify-between bg-blue-50 border border-blue-200 rounded-xl px-4 py-3 gap-3">
        <div class="text-sm text-blue-800">
          <span class="font-semibold">Secretariat view:</span> You can manage investigation links below. Lock when all reports are complete.
        </div>
        <BaseButton size="sm" @click="confirmLock" :disabled="locking">
          {{ locking ? 'Locking' : 'Lock Background Check' }}
        </BaseButton>
      </div>

      <div class="bg-white rounded-xl shadow-xs border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between flex-wrap gap-2">
          <h2 class="font-semibold text-gray-800">Applicant Background Investigation Reports</h2>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-4 py-3 text-left font-medium text-gray-600">#</th>
                <th class="px-4 py-3 text-left font-medium text-gray-600">Applicant</th>
                <th class="px-4 py-3 text-left font-medium text-gray-600">Investigator</th>
                <th class="px-4 py-3 text-center font-medium text-gray-600">Status</th>
                <th class="px-4 py-3 text-center font-medium text-gray-600">Report</th>
                <th class="px-4 py-3 text-left font-medium text-gray-600">I. On Competencies</th>
                <th class="px-4 py-3 text-left font-medium text-gray-600">II. On Performance</th>
                <th v-if="!locked" class="px-4 py-3 text-center font-medium text-gray-600">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-if="loading">
                <td colspan="8" class="px-4 py-8 text-center text-gray-500">Loading</td>
              </tr>
              <tr v-else-if="applications.length === 0">
                <td colspan="8" class="px-4 py-8 text-center text-gray-500">No applications for background investigation.</td>
              </tr>
              <tr v-for="(app, idx) in applications" :key="app.id" class="hover:bg-gray-50">
                <td class="px-4 py-3 text-gray-500 font-mono text-xs align-top">
                  {{ idx + 1 }}
                </td>
                <td class="px-4 py-3 font-medium text-gray-800 align-top cursor-pointer hover:underline" @click="openDrawer(app)">
                  {{ app.applicant?.last_name }}, {{ app.applicant?.first_name }}{{ middleInitial(app.applicant) }}
                </td>
                <td class="px-4 py-3 align-top">
                  <template v-if="reportFor(app)">
                    <p class="text-gray-800">{{ reportFor(app).investigator_name }}</p>
                    <p class="text-xs text-gray-500 break-all">{{ reportFor(app).investigator_email }}</p>
                  </template>
                  <span v-else class="text-gray-500 italic">—</span>
                </td>
                <td class="px-4 py-3 text-center align-top">
                  <BaseBadge v-if="reportFor(app)?.submitted_at" variant="success" class="whitespace-nowrap rounded-full">Submitted</BaseBadge>
                  <p v-if="reportFor(app)?.submitted_at" class="mt-1 whitespace-nowrap font-mono text-[11px] text-gray-600">{{ reportFor(app).reference_no }}</p>
                  <BaseBadge v-else-if="reportFor(app)" variant="warning" class="whitespace-nowrap rounded-full">Link Sent</BaseBadge>
                  <BaseBadge v-else variant="secondary" class="whitespace-nowrap rounded-full">Not Requested</BaseBadge>
                </td>
                <td class="px-4 py-3 text-center align-top">
                  <template v-if="reportFor(app)?.submitted_at">
                    <BaseButton variant="secondary" size="sm" class="whitespace-nowrap"
                      @click="documentViewer.open(pdfUrl(reportFor(app).id), reportFor(app).reference_no)">View PDF</BaseButton>
                  </template>
                  <span v-else class="text-gray-300 italic">—</span>
                </td>
                <td class="px-4 py-3 align-top max-w-xs">
                  <template v-if="reportFor(app)?.submitted_at">
                    <p class="text-xs text-gray-600 leading-relaxed whitespace-pre-wrap line-clamp-3">{{ reportFor(app).on_competencies }}</p>
                    <button type="button" class="mt-1 text-xs font-medium text-indigo-600 hover:text-indigo-800"
                      @click="reading = { title: 'I. On Competencies', reference: reportFor(app).reference_no, text: reportFor(app).on_competencies }">Read more</button>
                  </template>
                  <span v-else class="text-gray-300 italic">—</span>
                </td>
                <td class="px-4 py-3 align-top max-w-xs">
                  <template v-if="reportFor(app)?.submitted_at">
                    <p class="text-xs text-gray-600 leading-relaxed whitespace-pre-wrap line-clamp-3">{{ reportFor(app).on_performance }}</p>
                    <button type="button" class="mt-1 text-xs font-medium text-indigo-600 hover:text-indigo-800"
                      @click="reading = { title: 'II. On Performance', reference: reportFor(app).reference_no, text: reportFor(app).on_performance }">Read more</button>
                  </template>
                  <span v-else class="text-gray-300 italic">—</span>
                </td>
                <td v-if="!locked" class="px-4 py-3 text-center align-top">
                  <BaseButton size="sm"
                    v-if="isSecretariat && !locked && !reportFor(app)"
                    @click="openGenerateModal(app)">Generate Link</BaseButton>
                  <span v-else-if="isSecretariat && !locked && reportFor(app) && !reportFor(app).submitted_at" class="flex flex-wrap items-center justify-center gap-1.5">
                    <span class="flex basis-full justify-center"><BaseBadge variant="warning" class="rounded-full">Awaiting submission</BaseBadge></span>
                    <BaseButton size="sm"
                      @click="resendLink(reportFor(app))"
                      :disabled="!!(resending[reportFor(app).id] || locked)">{{ resending[reportFor(app).id] ? 'Sending' : 'Resend' }}</BaseButton>
                    <BaseButton variant="danger" size="sm"
                      @click="revokeLink(reportFor(app))"
                      :disabled="!!(revoking[reportFor(app).id] || locked)">{{ revoking[reportFor(app).id] ? 'Revoking' : 'Revoke' }}</BaseButton>
                  </span>
                  <BaseBadge v-else-if="reportFor(app) && !reportFor(app).submitted_at" variant="warning" class="rounded-full">
                    Awaiting submission
                  </BaseBadge>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Full text of a report section -->
      <BaseModal :show="!!reading" :title="reading?.title" max-width="max-w-2xl" @close="reading = null">
        <template v-if="reading">
          <h3 class="text-lg font-semibold text-gray-800">{{ reading.title }}</h3>
          <p class="font-mono text-xs text-gray-500">{{ reading.reference }}</p>
          <div class="mt-4 max-h-[60vh] overflow-y-auto whitespace-pre-wrap break-words text-sm leading-relaxed text-gray-700">{{ reading.text }}</div>
          <div class="mt-6 flex justify-end">
            <BaseButton variant="secondary" @click="reading = null">Close</BaseButton>
          </div>
        </template>
      </BaseModal>

      <!-- Generate Link Modal -->
      <BaseModal :show="showModal" title="Generate Upload Link" @close="closeModal">
          <h3 class="text-lg font-semibold text-gray-800 mb-4">Generate Upload Link</h3>
          <p class="text-sm text-gray-500 mb-4">
            For: <span class="font-medium text-gray-700">{{ modalApplicantName }}</span>
          </p>
          <div class="space-y-4">
            <div>
              <label for="investigator-name" class="block text-sm font-medium text-gray-700 mb-1">Investigator Name</label>
              <PersonCombobox id="investigator-name" v-model="investigatorName" :people="employees"
                placeholder="Search an employee, or type another name"
                @update:model-value="clearFilledEmail" @pick="fillEmail" />
              <p class="mt-1 text-xs text-gray-500">Picking a CSC RO VIII employee fills in the email. For anyone else, type both.</p>
            </div>
            <div>
              <label for="investigator-email" class="block text-sm font-medium text-gray-700 mb-1">Investigator Email</label>
              <input
                id="investigator-email"
                v-model="investigatorEmail"
                type="email"
                class="w-full border border-gray-200 rounded-md px-3 py-2 text-sm focus:border-indigo-500"
                placeholder="email@example.com"
              />
            </div>
          </div>
          <p v-if="modalError" class="text-xs text-red-500 mt-3">{{ modalError }}</p>
          <div class="flex justify-end gap-3 mt-6">
            <BaseButton variant="secondary" @click="closeModal">Cancel</BaseButton>
            <BaseButton @click="generateLink" :disabled="!!(generating)">
              {{ generating ? 'Sending' : 'Send Link' }}
            </BaseButton>
          </div>
      </BaseModal>

      <!-- Lock confirmation modal -->
      <BaseModal :show="showLockConfirm" title="Lock Background Investigation" max-width="max-w-sm"
        @close="showLockConfirm = false">
          <h3 class="text-base font-semibold text-gray-900 mb-2">Lock Background Investigation?</h3>
          <p class="text-sm text-gray-500 mb-6">
            This will permanently lock the background investigation stage and update applicant statuses. This action <strong>cannot be undone</strong>.
          </p>
          <p v-if="lockError" class="mb-3 text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">
            {{ lockError }}
          </p>
          <div class="flex justify-end gap-3">
            <BaseButton variant="secondary" @click="showLockConfirm = false">Cancel</BaseButton>
            <BaseButton variant="warning" @click="doLock" :disabled="!!(locking)">
              {{ locking ? 'Locking' : 'Confirm Lock' }}
            </BaseButton>
          </div>
      </BaseModal>

      <div class="flex justify-between pt-2">
        <BaseButton :href="`/hrmpsb/eopt/${vacancyId}`" variant="secondary">← EOPT Assessment</BaseButton>
        <BaseButton :href="`/hrmpsb/deliberation/${vacancyId}`">Deliberation →</BaseButton>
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
import BaseBadge from '@/Components/UI/BaseBadge.vue'
import { useDocumentViewer } from '@/composables/useDocumentViewer'
import PersonCombobox from '@/Components/UI/PersonCombobox.vue'
import { ref, reactive, onMounted } from 'vue'
import BaseModal from '@/Components/UI/BaseModal.vue'
import HrmpsbLayout from '@/Layouts/HrmpsbLayout.vue'
import VacancyBanner from '@/Components/Hrmpsb/VacancyBanner.vue'
import ApplicantContextDrawer from '@/Components/Hrmpsb/ApplicantContextDrawer.vue'
import { useToast } from '@/composables/useToast'
import { useConfirm } from '@/composables/useConfirm'
import api from '@/services/api'

const { confirm } = useConfirm()

const props = defineProps({ vacancyId: Number })

const toast = useToast()

const loading = ref(true)
const error = ref(null)
const vacancy = ref(null)
const applications = ref([])
const isSecretariat = ref(false)
const locked = ref(false)
const locking = ref(false)
const showLockConfirm = ref(false)
const lockError = ref(null)


const showModal = ref(false)
const modalApplicationId = ref(null)
const modalApplicantName = ref('')
const investigatorName = ref('')
const documentViewer = useDocumentViewer()
const reading = ref(null)
const investigatorEmail = ref('')
const employees = ref([])
let filledEmail = ''

function fillEmail(person) {
  investigatorEmail.value = filledEmail = person.email
}

// Don't send an outsider's link to the employee picked before.
function clearFilledEmail(name) {
  const stillThem = employees.value.some(e => e.name === name && e.email === filledEmail)
  if (!stillThem && investigatorEmail.value === filledEmail) investigatorEmail.value = ''
}

// Loaded when first needed; a failure just means typing the details.
async function loadEmployees() {
  if (employees.value.length) return
  try {
    employees.value = (await api.get('/background-investigation/investigators')).data.data
  } catch { /* manual entry still works */ }
}
const generating = ref(false)
const modalError = ref('')
const resending = reactive({})
const revoking = reactive({})

// Drawer state
const drawerOpen       = ref(false)
const drawerAppId      = ref(null)
const drawerDisplayCode = ref('')

function openDrawer(app) {
  drawerAppId.value = app.id
  drawerDisplayCode.value = app.applicant_token ?? ''
  drawerOpen.value = true
}

function middleInitial(applicant) {
  return applicant?.middle_name ? ' ' + applicant.middle_name.charAt(0) + '.' : ''
}

function reportFor(app) {
  return app.background_investigation_reports?.[0] ?? null
}

function pdfUrl(reportId) {
  const token = window.localStorage.getItem('auth_token') || ''
  return `/background-investigation/pdf/${reportId}?token=${encodeURIComponent(token)}`
}

function openGenerateModal(app) {
  const p = app.applicant
  const mi = p?.middle_name ? ' ' + p.middle_name.charAt(0) + '.' : ''
  modalApplicantName.value = `${p?.last_name}, ${p?.first_name}${mi}`
  modalApplicationId.value = app.id
  investigatorName.value = ''
  investigatorEmail.value = ''
  modalError.value = ''
  showModal.value = true
  loadEmployees()
}

function closeModal() {
  showModal.value = false
  modalApplicationId.value = null
}

async function resendLink(report) {
  resending[report.id] = true
  error.value = null
  try {
    const { data } = await api.post(`/background-investigation/resend-link/${report.id}`)
    toast.success(data.message ?? 'Link resent to the investigator.')
    await load()
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Failed to resend link.'
    toast.error(e.response?.data?.message ?? 'Failed to resend link.')
  } finally {
    resending[report.id] = false
  }
}

async function revokeLink(report) {
  const ok = await confirm('Revoke this upload link? The investigator will no longer be able to submit. You can generate a new link afterward.')
  if (!ok) return
  revoking[report.id] = true
  error.value = null
  try {
    const { data } = await api.delete(`/background-investigation/revoke-link/${report.id}`)
    toast.success(data.message ?? 'Link revoked.')
    await load()
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Failed to revoke link.'
    toast.error(e.response?.data?.message ?? 'Failed to revoke link.')
  } finally {
    revoking[report.id] = false
  }
}

async function generateLink() {
  if (!investigatorName.value.trim() || !investigatorEmail.value.trim()) {
    modalError.value = 'Please fill in both fields.'
    return
  }
  generating.value = true
  modalError.value = ''
  try {
    const { data } = await api.post('/background-investigation/generate-link', {
      application_id: modalApplicationId.value,
      investigator_name: investigatorName.value.trim(),
      investigator_email: investigatorEmail.value.trim(),
    })
    closeModal()
    toast.success(data.message ?? 'Upload link sent to the investigator.')
    await load()
  } catch (e) {
    modalError.value = e.response?.data?.message ?? 'Failed to generate link.'
    toast.error(e.response?.data?.message ?? 'Failed to generate link.')
  } finally {
    generating.value = false
  }
}

async function load() {
  loading.value = true
  error.value = null
  try {
    const { data } = await api.get(`/background-investigation/${props.vacancyId}`)
    vacancy.value = data.vacancy
    applications.value = data.applications
    isSecretariat.value = data.is_secretariat
    locked.value = data.locked ?? false
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Failed to load data.'
  } finally {
    loading.value = false
  }
}

function confirmLock() {
  lockError.value = null
  showLockConfirm.value = true
}

async function doLock() {
  locking.value = true
  lockError.value = null
  try {
    await api.patch(`/background-checks/${props.vacancyId}/lock`)
    showLockConfirm.value = false
    toast.success('Background investigation locked successfully.')
    await load()
  } catch (e) {
    const msg = e.response?.data?.message ?? 'Failed to lock background investigation. Please try again.'
    lockError.value = msg
    toast.error(msg)
  } finally {
    locking.value = false
  }
}

onMounted(load)
</script>

