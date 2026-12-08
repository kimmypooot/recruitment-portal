<template>
  <HrmpsbLayout title="Applicants &amp; Documents" :vacancyId="props.vacancyId">
    <div v-if="loading" class="space-y-4 pb-20 sm:pb-6">
      <div v-for="n in 5" :key="n" class="h-14 bg-white rounded-xl border border-gray-200 animate-pulse"></div>
    </div>

    <template v-else-if="error">
      <div class="bg-red-50 border border-red-200 rounded-xl p-5 text-center">
        <p class="text-sm font-semibold text-red-700">{{ error }}</p>
      </div>
    </template>

    <template v-else>
      <div class="pb-20 sm:pb-6">
      <a :href="`/hrmpsb/dashboard`"
        class="inline-flex items-center gap-1.5 text-xs text-gray-500 hover:text-primary mb-4 transition-colors">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Dashboard
      </a>

      <!-- Vacancy header -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-lg bg-primary flex items-center justify-center text-white font-bold text-sm flex-shrink-0">
            SG-{{ vacancy.salary_grade }}
          </div>
          <div class="min-w-0">
            <h2 class="text-sm font-semibold text-gray-900">{{ vacancy.position_title }}</h2>
            <p class="text-xs text-gray-500 mt-0.5">{{ vacancy.plantilla_no }} &middot; {{ vacancy.place_of_assignment }}</p>
          </div>
          <span class="ml-auto text-xs text-gray-500 font-medium">{{ applicants.length }} applicant{{ applicants.length !== 1 ? 's' : '' }}</span>
        </div>
      </div>

      <!-- Bulk Actions Toolbar -->
      <BulkActionsToolbar
        :vacancy-id="props.vacancyId"
        :user="user"
        :stage-flags="stageFlags" />

      <!-- View Toggle -->
      <div class="flex items-center justify-between mb-3">
        <div class="flex items-center gap-2">
          <span class="text-xs text-gray-500">{{ applicants.length }} applicant{{ applicants.length !== 1 ? 's' : '' }}</span>
        </div>
        <button @click="toggleView"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-lg transition-colors"
          :class="isCardView ? 'bg-primary text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'">
          <svg :class="viewIcon" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path v-if="isCardView" stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
            <path v-else stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
          <span>{{ viewLabel }}</span>
        </button>
      </div>

      <!-- Applicants table (Desktop) -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden hidden sm:block">
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr class="text-left text-xs text-gray-500 font-semibold uppercase tracking-wider">
              <th class="px-5 py-3 w-10">
                <input type="checkbox" :checked="selectAll" @change="toggleSelectAll"
                  class="w-4 h-4 rounded border-gray-300 text-primary focus:ring-primary" />
              </th>
              <th class="px-5 py-3">#</th>
              <th class="px-5 py-3">Applicant ID</th>
              <th class="px-5 py-3">Status</th>
              <th class="px-5 py-3 text-center" v-for="doc in docTypes" :key="doc.key">{{ doc.label }}</th>
              <th class="px-5 py-3 text-right">Submitted</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-for="(app, i) in applicants" :key="app.id"
              class="hover:bg-gray-50 transition-colors"
              :class="selectedIds.includes(app.id) ? 'bg-primary/5' : ''">
              <td class="px-5 py-3.5">
                <input type="checkbox" :checked="selectedIds.includes(app.id)" @change="toggleSelect(app.id)"
                  class="w-4 h-4 rounded border-gray-300 text-primary focus:ring-primary" />
              </td>
              <td class="px-5 py-3.5 text-gray-500 text-xs">{{ i + 1 }}</td>
              <td class="px-5 py-3.5 font-medium text-gray-900">{{ app.anonymized_name }}</td>
              <td class="px-5 py-3.5"><StatusBadge :status="app.status" /></td>
              <td class="px-5 py-3.5 text-center" v-for="doc in docTypes" :key="doc.key">
                <button v-if="app.document_links[doc.key]"
                  @click="openDoc(app.document_links[doc.key])"
                  class="inline-flex items-center justify-center w-7 h-7 rounded-full transition-colors"
                  :class="docBtnClass(doc.key)"
                  :title="'Open ' + doc.label">
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                  </svg>
                </button>
                <span v-else-if="doc.key === 'interest_reply' && !app.is_internal" class="text-gray-300" title="Not required: external applicant">—</span>
                <span v-else class="inline-flex items-center justify-center w-7 h-7 rounded-full text-gray-300 bg-gray-50">
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                  </svg>
                </span>
              </td>
              <td class="px-5 py-3.5 text-right text-xs text-gray-500 whitespace-nowrap">{{ formatDate(app.submitted_at) }}</td>
            </tr>
            <tr v-if="!applicants.length">
              <td :colspan="4 + docTypes.length + 1" class="px-5 py-16 text-center">
                <div class="flex flex-col items-center gap-3">
                  <div class="w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center">
                    <svg class="w-7 h-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
                    </svg>
                  </div>
                  <div>
                    <p class="text-sm font-semibold text-gray-700">No applicants yet</p>
                    <p class="text-xs text-gray-500 mt-0.5">No applications have been submitted for this position.</p>
                  </div>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        </div>
      </div>

      <!-- Applicants cards (Mobile) -->
      <div v-if="isCardView" class="sm:hidden space-y-3 pb-4">
        <div v-for="(app, i) in applicants" :key="app.id"
          class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 hover:shadow-md transition-shadow"
          :class="selectedIds.includes(app.id) ? 'bg-primary/5 ring-2 ring-primary' : ''">
          <div class="flex items-start justify-between gap-3 mb-3">
            <div class="flex items-center gap-3 min-w-0">
              <input type="checkbox" :checked="selectedIds.includes(app.id)" @change="toggleSelect(app.id)"
                class="w-4 h-4 rounded border-gray-300 text-primary focus:ring-primary" />
              <div>
                <p class="font-medium text-gray-900">{{ app.anonymized_name }}</p>
                <p class="text-xs text-gray-500">#{{ i + 1 }}</p>
              </div>
            </div>
            <StatusBadge :status="app.status" size="sm" />
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 mb-3">
            <template v-for="doc in docTypes" :key="doc.key">
              <div class="flex items-center justify-center gap-2 p-2 rounded-lg border"
                :class="app.document_links[doc.key] ? 'bg-green-50 border-green-200' : 'bg-gray-50 border-gray-200'">
                <span class="w-2 h-2 rounded-full" :class="doc.color"></span>
                <span class="text-xs font-medium" :class="app.document_links[doc.key] ? 'text-green-700' : 'text-gray-400'">
                  {{ doc.label }}
                </span>
              </div>
            </template>
          </div>

          <div class="flex items-center justify-between pt-3 border-t border-gray-100">
            <span class="text-xs text-gray-500">{{ formatDate(app.submitted_at) }}</span>
            <button v-if="app.document_links[docTypes[0].key]"
              @click="openDoc(app.document_links[docTypes[0].key])"
              class="text-xs text-primary hover:underline">View Documents</button>
          </div>
        </div>
        <div v-if="!applicants.length" class="text-center py-12 text-gray-500">
          <p class="text-sm font-semibold text-gray-700">No applicants yet</p>
          <p class="text-xs text-gray-500 mt-0.5">No applications have been submitted for this position.</p>
        </div>
      </div>

      <!-- Doc legend -->
      <div class="mt-4 flex flex-wrap gap-4 text-xs text-gray-500">
        <span v-for="doc in docTypes" :key="doc.key" class="inline-flex items-center gap-1.5">
          <span class="w-2.5 h-2.5 rounded-full" :class="doc.color"></span>
          {{ doc.label }}
        </span>
      </div>
      </div>
    </template>

    <!-- Download Requirements Modal -->
    <BaseModal :show="showDownloadModal" title="Download Requirements" @close="showDownloadModal = false">
          <h3 class="text-base font-semibold text-gray-900 mb-1">Download Requirements</h3>
          <p class="text-sm text-gray-500 mb-5">
            {{ selectedIds.length }} applicant{{ selectedIds.length !== 1 ? 's' : '' }} selected.
            Choose the document type to download.
          </p>

          <div class="mb-5">
            <label class="block text-sm font-medium text-gray-700 mb-2">Document Type <span class="text-red-500">*</span></label>
            <div class="space-y-2.5">
              <label v-for="opt in downloadOptions" :key="opt.value"
                class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg border cursor-pointer transition-colors"
                :class="downloadType === opt.value ? 'border-primary bg-primary/5' : 'border-gray-200 hover:border-gray-300'">
                <input type="radio" v-model="downloadType" :value="opt.value"
                  class="w-4 h-4 text-primary border-gray-300 focus:ring-primary" />
                <div>
                  <p class="text-sm font-medium text-gray-800">{{ opt.label }}</p>
                  <p v-if="opt.hint" class="text-xs text-gray-500 mt-0.5">{{ opt.hint }}</p>
                </div>
              </label>
            </div>
          </div>

          <div v-if="downloadError" class="mb-4 rounded-lg bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs text-red-700">
            {{ downloadError }}
          </div>

          <div class="flex items-center justify-end gap-3">
            <BaseButton variant="secondary" @click="showDownloadModal = false">
              Cancel
            </BaseButton>
            <button @click="doDownload" :disabled="!downloadType || downloading"
              class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
              :class="downloadType ? 'bg-primary hover:bg-primary-dark' : 'bg-gray-300'">
              <svg v-if="downloading" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
              </svg>
              <svg v-else class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
              </svg>
              {{ downloading ? 'Downloading…' : 'Download' }}
            </button>
          </div>
    </BaseModal>
  </HrmpsbLayout>
</template>

<script setup>
import BaseButton from '@/Components/UI/BaseButton.vue'
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import BaseModal from '@/Components/UI/BaseModal.vue'
import HrmpsbLayout from '@/Layouts/HrmpsbLayout.vue'
import StatusBadge from '@/Components/UI/StatusBadge.vue'
import BulkActionsToolbar from '@/Components/Hrmpsb/BulkActionsToolbar.vue'
import { useBulkActionsStore } from '@/stores/bulkActions'
import { useTableCardToggle } from '@/composables/useTableCardToggle'

const props = defineProps({ vacancyId: Number })

const bulkStore = useBulkActionsStore()

const loading     = ref(true)
const error       = ref('')
const vacancy     = ref({})
const applicants  = ref([])
const user        = ref(null)
const stageFlags  = ref({})

// Sync local selectedIds with bulk store
const selectedIds = computed({
  get: () => bulkStore.selectedIds,
  set: (val) => { bulkStore.selectedIds = val },
})

// Table/Card view toggle
const { isCardView, toggleView, viewLabel, viewIcon } = useTableCardToggle({
  key: `applicants-${props.vacancyId}`,
  defaultCardOnMobile: true,
})

const selectAll = computed(() =>
  applicants.value.length > 0 && bulkStore.selectedIds.length === applicants.value.length
)

function toggleSelectAll() {
  if (selectAll.value) {
    bulkStore.clearSelection()
  } else {
    bulkStore.selectAll(applicants.value.map(a => a.id))
  }
}

function toggleSelect(id) {
  bulkStore.toggleSelection(id)
}

const docTypes = [
  { key: 'pds',        label: 'PDS',        color: 'bg-blue-500' },
  { key: 'app_letter', label: 'App Letter', color: 'bg-purple-500' },
  { key: 'tor',        label: 'TOR',        color: 'bg-orange-500' },
  { key: 'ipcr',       label: 'IPCR',       color: 'bg-teal-500' },
  { key: 'coe',        label: 'COE',        color: 'bg-green-500' },
  // Internal applicants only: their signed reply to the notice of vacancy.
  { key: 'interest_reply', label: 'Reply',  color: 'bg-rose-500' },
]

const downloadOptions = [
  { value: 'pds',        label: 'Personal Data Sheet x Work Experience', hint: 'PDS with attached work experience records' },
  { value: 'app_letter', label: 'Application Letter',                   hint: null },
  { value: 'ipcr',       label: 'IPCR',                                 hint: 'Individual Performance Commitment Rating' },
  { value: 'coe',        label: 'Certificate of Eligibility',          hint: null },
  { value: 'tor',        label: 'Transcript of Records (TOR)',         hint: null },
  { value: 'all',        label: 'All Requirements',                    hint: 'Download all available documents for each applicant' },
]

const btnClasses = {
  pds:        'text-blue-600 bg-blue-50 hover:bg-blue-100',
  app_letter: 'text-purple-600 bg-purple-50 hover:bg-purple-100',
  tor:        'text-orange-600 bg-orange-50 hover:bg-orange-100',
  ipcr:       'text-teal-600 bg-teal-50 hover:bg-teal-100',
  coe:        'text-green-600 bg-green-50 hover:bg-green-100',
  interest_reply: 'text-rose-600 bg-rose-50 hover:bg-rose-100',
}

function docBtnClass(key) {
  return btnClasses[key] ?? 'text-green-600 bg-green-50 hover:bg-green-100'
}

function authHeaders() {
  const token = localStorage.getItem('auth_token')
  return token ? { Authorization: `Bearer ${token}` } : {}
}

function formatDate(str) {
  if (!str) return '—'
  return new Date(str).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' })
}

async function openDoc(url) {
  try {
    const { data, headers } = await axios.get(url, { headers: authHeaders(), responseType: 'blob' })
    const blob = new Blob([data], { type: headers['content-type'] })
    const blobUrl = URL.createObjectURL(blob)
    window.open(blobUrl, '_blank')
    setTimeout(() => URL.revokeObjectURL(blobUrl), 60000)
  } catch {
    // silently fail
  }
}

// ── Download modal ───────────────────────────────────────────────────────────
const showDownloadModal = ref(false)
const downloadType      = ref('')
const downloading       = ref(false)
const downloadError     = ref('')

function openDownloadModal() {
  downloadType.value = ''
  downloadError.value = ''
  showDownloadModal.value = true
}

async function doDownload() {
  if (!downloadType.value || !selectedIds.value.length) return

  downloading.value = true
  downloadError.value = ''

  try {
    const response = await axios.post(
      `/api/hrmpsb/vacancies/${props.vacancyId}/download-requirements`,
      { application_ids: selectedIds.value, document_type: downloadType.value },
      { headers: { ...authHeaders() }, responseType: 'blob' }
    )

    const disposition = response.headers['content-disposition'] ?? ''
    const match = disposition.match(/filename=(.+)/)
    const filename = match ? match[1] : 'requirements.zip'

    const blob = new Blob([response.data], { type: 'application/zip' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = filename
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
    URL.revokeObjectURL(url)

    showDownloadModal.value = false
  } catch (e) {
    if (e.response?.data instanceof Blob) {
      try {
        const text = await e.response.data.text()
        const json = JSON.parse(text)
        downloadError.value = json.message ?? 'Download failed.'
      } catch {
        downloadError.value = 'Download failed. Please try again.'
      }
    } else {
      downloadError.value = e.response?.data?.message ?? 'Download failed. Please try again.'
    }
  } finally {
    downloading.value = false
  }
}

onMounted(async () => {
  try {
    const [applicantsRes, pipelineRes] = await Promise.all([
      axios.get(`/api/hrmpsb/vacancies/${props.vacancyId}/applicants`, { headers: authHeaders() }),
      axios.get(`/api/hrmpsb/pipeline-stages`, {
        headers: authHeaders(),
        params: { vacancy_ids: [props.vacancyId] },
      }),
    ])

    vacancy.value   = applicantsRes.data.vacancy
    applicants.value = applicantsRes.data.applicants
    stageFlags.value = pipelineRes.data[props.vacancyId] ?? {}

    // Load user info for bulk actions
    const { data: roleRes } = await axios.get('/api/hrmpsb/my-role', { headers: authHeaders() })
    user.value = roleRes.data.user ?? {}
    user.value.can_access_admin = roleRes.data.composition?.hrmpsb_role === 'secretariat' || roleRes.data.composition?.hrmpsb_role === 'hr-chief'
    user.value.is_secretariat = roleRes.data.composition?.hrmpsb_role === 'secretariat'
    user.value['hr-chief'] = roleRes.data.composition?.hrmpsb_role === 'hr-chief'
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Failed to load applicants.'
  } finally {
    loading.value = false
  }
})
</script>
