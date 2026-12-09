<template>
  <AdminLayout title="Vacancies">

    <!-- Status tabs -->
    <BaseTabs class="mb-4" :model-value="filters.status" :tabs="statusTabs" label="Filter by status" @update:model-value="setFilter('status', $event)" />

    <!-- Toolbar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
      <div class="flex gap-2 flex-wrap">
        <input v-model="filters.search" @input="onSearch" type="text"
          placeholder="Search position"
          aria-label="Search position" class="h-9 w-52 rounded-md border border-gray-200 bg-white px-3 text-sm" />
        <BaseSelect size="sm" class="w-52" aria-label="Salary grade" :options="salaryGradeOptions" :model-value="filters.salary_grade" @update:model-value="setFilter('salary_grade', $event)" />
        <BaseSelect size="sm" class="w-56" aria-label="Sort" :options="sortOptions" :model-value="filters.sort" @update:model-value="setFilter('sort', $event)" />
      </div>
      <BaseButton @click="openCreate">
        <Icon name="plus" size="4" />
        New Vacancy
      </BaseButton>
    </div>

    <!-- Bulk action bar -->
    <div v-if="selectedIds.length" class="flex items-center gap-3 flex-wrap px-5 py-3 bg-primary/5 border border-primary/20 rounded-lg mb-4">
      <span class="text-sm font-medium text-gray-700">{{ selectedIds.length }} selected</span>
      <div class="flex-1"></div>
      <BaseSelect size="sm" class="w-48" aria-label="New status" placeholder="Change status to" :options="bulkOptions" v-model="bulkStatus" />
      <BaseButton @click="bulkApply" :disabled="!!(!bulkStatus || bulkLoading)">
        <span v-if="bulkLoading" class="flex items-center gap-1.5">
          <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
          </svg>
          Applying
        </span>
        <span v-else>Apply</span>
      </BaseButton>
      <button @click="selectedIds = []"
        class="px-3 py-1.5 text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">
        Clear
      </button>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-xs overflow-hidden">
      <SkeletonLoader v-if="loading" variant="table-row" :count="5" wrapper-class="p-8 space-y-3" />

      <div v-else class="overflow-x-auto">
      <table class="w-full min-w-[860px] text-sm">
        <thead class="bg-table-head border-b border-gray-200">
          <tr class="text-left text-gray-600">
            <th class="px-4 py-2.5 font-medium w-10">
              <BaseCheckbox :model-value="selectAll" @update:model-value="() => toggleSelectAll()" />
            </th>
            <th class="px-4 py-2.5 font-medium">Position</th>
            <th class="px-4 py-2.5 font-medium">SG</th>
            <th class="px-4 py-2.5 font-medium">Office</th>
            <th class="px-4 py-2.5 font-medium">Applicants</th>
            <th class="px-4 py-2.5 font-medium">Phase</th>
            <th class="px-4 py-2.5 font-medium">Status</th>
            <th class="px-4 py-2.5 font-medium">Published</th>
            <th class="px-4 py-2.5 font-medium">Deadline</th>
            <th class="px-4 py-2.5 font-medium text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-for="v in vacancies" :key="v.id" class="hover:bg-gray-50 transition-colors"
            :class="selectedIds.includes(v.id) ? 'bg-primary/5' : ''">
            <td class="px-4 py-3">
              <BaseCheckbox :model-value="selectedIds.includes(v.id)" @update:model-value="toggleSelect(v.id)" />
            </td>
            <td class="px-4 py-3">
              <p class="font-medium text-gray-900">{{ v.position_title }}</p>
              <p class="text-xs text-gray-500 font-mono">{{ v.plantilla_no || 'No plantilla item' }}</p>
            </td>
            <td class="px-4 py-3 text-gray-600">SG-{{ v.salary_grade }}</td>
            <td class="px-4 py-3 text-gray-600 max-w-[200px]">{{ v.place_of_assignment }}</td>
            <td class="px-4 py-3 text-gray-600">
              <BaseTooltip v-if="v.applications_count && v.user_conflict" text="You applied for this vacancy, so you can't open its pipeline or evaluate it.">
                <span class="inline-flex items-center gap-1 font-medium text-gray-500" tabindex="0">
                  {{ v.applications_count }}<Icon name="lock" :size="3" class="text-amber-600" />
                </span>
              </BaseTooltip>
              <a v-else-if="v.applications_count" :href="`/hrmpsb/pipeline/${v.id}`" class="font-medium text-primary hover:underline"
                :aria-label="`Open the pipeline of ${v.position_title}`">{{ v.applications_count }}</a>
              <span v-else>0</span>
            </td>
            <td class="px-4 py-3">
              <span v-if="v.phase" class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ v.phase }}</span>
              <span v-else class="text-gray-400">—</span>
            </td>
            <td class="px-4 py-3"><StatusBadge :status="v.status" /></td>
            <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ formatDate(v.published_at) }}</td>
            <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ formatDate(v.deadline_at) }}</td>
            <td class="px-4 py-3">
              <div class="flex items-center justify-end">
                <RowMenu :label="`Actions for ${v.position_title}`" :items="moreActions(v)" />
              </div>
            </td>
          </tr>
          <tr v-if="!vacancies.length">
            <td colspan="10" class="px-5 py-16 text-center">
              <div class="flex flex-col items-center gap-2">
                <Icon name="briefcase" size="10" class="text-gray-200" />
                <p class="text-sm font-medium text-gray-500">No vacancies found</p>
                <button v-if="hasActiveFilters" @click="clearFilters"
                  class="text-xs text-primary hover:underline">Clear filters</button>
                <button v-else @click="openCreate"
                  class="text-xs text-primary hover:underline">Create your first vacancy</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
      </div>

      <!-- Pagination -->
      <div v-if="meta.last_page > 1" class="px-5 py-3 border-t border-gray-100 flex items-center justify-between text-sm text-gray-500">
        <span class="text-xs">
          Showing <strong class="text-gray-700">{{ meta.from }}</strong>–<strong class="text-gray-700">{{ meta.to }}</strong>
          of <strong class="text-gray-700">{{ meta.total }}</strong>
        </span>
        <div class="flex items-center gap-1">
          <BaseButton variant="secondary" size="sm" aria-label="Previous page" :disabled="meta.current_page === 1" @click="goPage(meta.current_page - 1)">
            <Icon name="chevronLeft" size="4" />
          </BaseButton>
          <template v-for="(p, i) in visibleVacancyPages" :key="i">
            <span v-if="p === 'gap'" class="px-2" aria-hidden="true"></span>
            <BaseButton v-else size="sm" :variant="p === meta.current_page ? 'primary' : 'secondary'"
              :aria-current="p === meta.current_page ? 'page' : undefined" @click="goPage(p)">{{ p }}</BaseButton>
          </template>
          <BaseButton variant="secondary" size="sm" aria-label="Next page" :disabled="meta.current_page === meta.last_page" @click="goPage(meta.current_page + 1)">
            <Icon name="chevronRight" size="4" />
          </BaseButton>
        </div>
      </div>
    </div>

    <VacancyFormModal
      :open="showModal"
      :vacancy="editingVacancy"
      @close="showModal = false"
      @saved="onSaved"
    />

    <DeleteVacancyModal
      :vacancy="deleteTarget"
      @close="deleteTarget = null"
      @deleted="onDeleted"
    />

    <RecusalsModal :vacancy="recusalTarget" @close="recusalTarget = null" />

    <VacancyDetailModal
      v-if="showPreview && previewVacancyData"
      :vacancy="previewVacancyData"
      :applied-ids="[]"
      preview
      @close="showPreview = false"
    />
  </AdminLayout>
</template>

<script setup>
import BaseCheckbox from '@/Components/UI/BaseCheckbox.vue'
import BaseButton from '@/Components/UI/BaseButton.vue'
import BaseSelect from '@/Components/UI/BaseSelect.vue'
import BaseTabs from '@/Components/UI/BaseTabs.vue'
import RowMenu from '@/Components/UI/RowMenu.vue'
import { ref, reactive, computed, onMounted, onBeforeUnmount } from 'vue'
import { debounce } from 'lodash-es'
import axios from 'axios'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import StatusBadge from '@/Components/UI/StatusBadge.vue'
import VacancyDetailModal from '@/Components/Vacancy/VacancyDetailModal.vue'
import VacancyFormModal from './Vacancies/VacancyFormModal.vue'
import DeleteVacancyModal from './Vacancies/DeleteVacancyModal.vue'
import RecusalsModal from './Vacancies/RecusalsModal.vue'
import { useToast } from '@/composables/useToast'
import { useConfirm } from '@/composables/useConfirm'
import Icon from '@/Components/UI/Icon.vue'
import BaseTooltip from '@/Components/UI/BaseTooltip.vue'
import SkeletonLoader from '@/Components/UI/SkeletonLoader.vue'
import { formatDate } from '@/utils/dates'
import { statusLabel } from '@/config/statusConfig'

const toast = useToast()
const { confirm } = useConfirm()

// ── State ────────────────────────────────────────────────────────────────────────
const loading            = ref(true)
const vacancies           = ref([])
const meta                = ref({})
const showModal           = ref(false)
const editingVacancy      = ref(null)
const deleteTarget        = ref(null)
const recusalTarget       = ref(null)
const selectedIds         = ref([])
const bulkStatus          = ref('')
const bulkLoading         = ref(false)
const statusCounts        = ref({})

const STATUS_TAB_DEFS = [
  { value: '',          label: 'All' },
  { value: 'draft',     label: 'Draft' },
  { value: 'published', label: 'Published' },
  { value: 'closed',    label: 'Closed' },
  { value: 'filled',    label: 'Filled' },
  { value: 'archived',  label: 'Archived' },
]

const salaryGradeOptions = [{ value: '', label: 'All Salary Grades' }, ...Array.from({ length: 33 }, (_, i) => ({ value: i + 1, label: `SG-${i + 1}` }))]
const sortOptions = [
  { value: '', label: 'Newest Created' },
  { value: 'newest', label: 'Newest Published' },
  { value: 'deadline_desc', label: 'Deadline (Latest First)' },
  { value: 'sg_desc', label: 'Salary Grade (High to Low)' },
  { value: 'sg_asc', label: 'Salary Grade (Low to High)' },
]
const bulkOptions = [{ value: 'draft', label: 'Draft' }, { value: 'closed', label: 'Closed' }, { value: 'archived', label: 'Archived' }]

function setFilter(name, value) {
  filters[name] = value
  resetAndFetch()
}

const statusTabs = computed(() =>
  STATUS_TAB_DEFS.map(t => ({
    ...t,
    count: t.value === '' ? (statusCounts.value.all ?? 0) : (statusCounts.value[t.value] ?? 0),
  }))
)

const selectAll = computed(() =>
  vacancies.value.length > 0 && selectedIds.value.length === vacancies.value.length
)

const hasActiveFilters = computed(() =>
  !!(filters.search || filters.status || filters.salary_grade || filters.sort)
)

const visibleVacancyPages = computed(() => {
  const total = meta.value.last_page ?? 1
  const cur   = meta.value.current_page ?? 1
  if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1)
  if (cur <= 4)   return [1, 2, 3, 4, 5, 'gap', total]
  if (cur >= total - 3) return [1, 'gap', total - 4, total - 3, total - 2, total - 1, total]
  return [1, 'gap', cur - 1, cur, cur + 1, 'gap', total]
})

function toggleSelectAll() {
  if (selectAll.value) {
    selectedIds.value = []
  } else {
    selectedIds.value = vacancies.value.map(v => v.id)
  }
}

function toggleSelect(id) {
  const i = selectedIds.value.indexOf(id)
  if (i === -1) {
    selectedIds.value.push(id)
  } else {
    selectedIds.value.splice(i, 1)
  }
}

async function bulkApply() {
  if (!bulkStatus.value || !selectedIds.value.length) return
  if (!await confirm(`Change ${selectedIds.value.length} vacancy(ies) to ${statusLabel(bulkStatus.value)}?`)) return
  bulkLoading.value = true
  try {
    await axios.patch('/api/vacancies/bulk-status', {
      ids: selectedIds.value,
      status: bulkStatus.value,
    }, { headers: authHeaders() })
    toast.success(`Status updated to "${bulkStatus.value}" for ${selectedIds.value.length} vacancy(ies).`)
    selectedIds.value = []
    bulkStatus.value = ''
    fetchVacancies()
    fetchStatusCounts()
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Bulk update failed.')
  } finally {
    bulkLoading.value = false
  }
}

const showPreview        = ref(false)
const previewVacancyData = ref(null)
const previewLoading     = ref(null)

async function previewVacancy(v) {
  previewLoading.value = v.id
  try {
    const { data } = await axios.get(`/api/vacancies/${v.id}`, { headers: authHeaders() })
    previewVacancyData.value = data.data ?? data
    showPreview.value = true
  } catch {
    previewVacancyData.value = v
    showPreview.value = true
  } finally {
    previewLoading.value = null
  }
}

const filters = reactive({ search: '', status: '', salary_grade: '', sort: '', page: 1 })

// ── Auth ─────────────────────────────────────────────────────────────────────────
function authHeaders() {
  const token = localStorage.getItem('auth_token')
  return token ? { Authorization: `Bearer ${token}` } : {}
}

// ── Vacancies CRUD ────────────────────────────────────────────────────────────────
async function fetchVacancies() {
  loading.value = true
  try {
    const { data } = await axios.get('/api/vacancies', {
      params: {
        search: filters.search || undefined,
        status: filters.status || undefined,
        salary_grade: filters.salary_grade || undefined,
        sort: filters.sort || undefined,
        page: filters.page,
      },
      headers: authHeaders(),
    })
    vacancies.value = data.data ?? data
    meta.value      = data.meta ?? {}
  } finally {
    loading.value = false
  }
}

async function fetchStatusCounts() {
  try {
    const { data } = await axios.get('/api/vacancies/status-counts', {
      params: {
        search: filters.search || undefined,
        salary_grade: filters.salary_grade || undefined,
      },
      headers: authHeaders(),
    })
    statusCounts.value = data
  } catch {
    statusCounts.value = {}
  }
}

const onSearch = debounce(() => { resetAndFetch(); fetchStatusCounts() }, 350)

function resetAndFetch() { filters.page = 1; fetchVacancies() }
function goPage(p)       { filters.page = p; fetchVacancies() }
function clearFilters()  {
  filters.search = ''; filters.status = ''; filters.salary_grade = ''; filters.sort = ''
  resetAndFetch()
  fetchStatusCounts()
}

// Filled is never set by hand: the appointment does it.
const SETTABLE = ['draft', 'published', 'closed', 'archived']

const moreActions = (v) => [
  { label: 'Edit', action: () => openEdit(v) },
  { label: 'Preview', action: () => previewVacancy(v) },
  ...(v.applications_count ? [v.user_conflict
    ? { label: 'Open pipeline', disabled: true, hint: 'You applied for this vacancy, so you cannot evaluate it.', action: () => {} }
    : { label: 'Open pipeline', action: () => { window.location.href = `/hrmpsb/pipeline/${v.id}` } }] : []),
  ...SETTABLE.filter(s => s !== v.status).map(s => ({ label: `Set as ${statusLabel(s)}`, action: () => changeRowStatus(v, s) })),
  { label: 'Recusals', action: () => { recusalTarget.value = v } },
  { label: 'Delete', danger: true, action: () => { deleteTarget.value = v } },
]

function openCreate() {
  editingVacancy.value = null
  showModal.value = true
}

function openEdit(vacancy) {
  editingVacancy.value = vacancy
  showModal.value = true
}

function onSaved() {
  showModal.value = false
  fetchVacancies()
  fetchStatusCounts()
}

function onDeleted() {
  deleteTarget.value = null
  fetchVacancies()
  fetchStatusCounts()
}

async function changeRowStatus(vacancy, newStatus) {
  const oldStatus = vacancy.status
  if (newStatus === oldStatus) return

  const label = statusLabel(newStatus)
  const ok = await confirm(`Change "${vacancy.position_title}" status to ${label}?`)
  if (!ok) return

  vacancy.status = newStatus

  try {
    if (newStatus === 'published') {
      await axios.patch(`/api/vacancies/${vacancy.id}/publish`, {}, { headers: authHeaders() })
    } else if (newStatus === 'archived') {
      await axios.patch(`/api/vacancies/${vacancy.id}/archive`, {}, { headers: authHeaders() })
    } else {
      await axios.patch('/api/vacancies/bulk-status', { ids: [vacancy.id], status: newStatus }, { headers: authHeaders() })
    }
    toast.success(`Vacancy "${vacancy.position_title}" status changed to ${label}.`)
    fetchStatusCounts()
  } catch (e) {
    vacancy.status = oldStatus
    toast.error(e.response?.data?.message ?? 'Status change failed.')
  }
}

// ── Escape handler ─────────────────────────────────────────────────────────────────
function handleKeydown(e) {
  if (e.key === 'Escape') {
    showModal.value = false
    deleteTarget.value = null
  }
}

onMounted(() => {
  document.addEventListener('keydown', handleKeydown)
  fetchVacancies()
  fetchStatusCounts()
})

onBeforeUnmount(() => {
  document.removeEventListener('keydown', handleKeydown)
})
</script>
