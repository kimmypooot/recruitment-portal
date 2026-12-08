<template>
  <AdminLayout title="Vacancies">

    <!-- Status tabs -->
    <div class="mb-4 inline-flex flex-wrap gap-1 rounded-lg bg-gray-100 p-1">
      <button v-for="tab in statusTabs" :key="tab.value" type="button" :aria-pressed="filters.status === tab.value"
        @click="filters.status = tab.value; resetAndFetch()"
        class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
        :class="filters.status === tab.value ? 'bg-white text-gray-900 shadow-xs' : 'text-gray-600 hover:text-gray-900'">
        {{ tab.label }}
        <span class="text-xs text-gray-500">{{ tab.count }}</span>
      </button>
    </div>

    <!-- Toolbar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
      <div class="flex gap-2 flex-wrap">
        <input v-model="filters.search" @input="onSearch" type="text"
          placeholder="Search position..."
          aria-label="Search position" class="h-9 w-52 rounded-md border border-gray-200 bg-white px-3 text-sm" />
        <select v-model="filters.salary_grade" @change="resetAndFetch"
          class="h-9 rounded-md border border-gray-200 bg-white pl-3 pr-8 text-sm">
          <option value="">All Salary Grades</option>
          <option v-for="n in 33" :key="n" :value="n">SG-{{ n }}</option>
        </select>
        <select v-model="filters.sort" @change="resetAndFetch"
          class="h-9 rounded-md border border-gray-200 bg-white pl-3 pr-8 text-sm">
          <option value="">Newest Created</option>
          <option value="newest">Newest Published</option>
          <option value="deadline_desc">Deadline (Latest First)</option>
          <option value="sg_desc">Salary Grade (High → Low)</option>
          <option value="sg_asc">Salary Grade (Low → High)</option>
        </select>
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
      <select v-model="bulkStatus"
        class="px-3 py-1.5 text-sm border border-gray-200 rounded-md bg-white">
        <option value="">Change status to…</option>
        <option value="draft">Draft</option>
        <option value="published">Published</option>
        <option value="closed">Closed</option>
        <option value="filled">Filled</option>
        <option value="archived">Archived</option>
      </select>
      <BaseButton @click="bulkApply" :disabled="!!(!bulkStatus || bulkLoading)">
        <span v-if="bulkLoading" class="flex items-center gap-1.5">
          <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
          </svg>
          Applying…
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
      <table class="w-full min-w-[700px] text-sm">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr class="text-left text-gray-600">
            <th class="px-4 py-2.5 font-medium w-10">
              <input type="checkbox" :checked="selectAll" @change="toggleSelectAll"
                class="w-4 h-4 rounded border-gray-300 text-primary focus:ring-primary" />
            </th>
            <th class="px-4 py-2.5 font-medium">Position</th>
            <th class="px-4 py-2.5 font-medium">SG</th>
            <th class="px-4 py-2.5 font-medium">Office</th>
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
              <input type="checkbox" :checked="selectedIds.includes(v.id)" @change="toggleSelect(v.id)"
                class="w-4 h-4 rounded border-gray-300 text-primary focus:ring-primary" />
            </td>
            <td class="px-4 py-3 font-medium text-gray-900">{{ v.position_title }}</td>
            <td class="px-4 py-3 text-gray-600">SG-{{ v.salary_grade }}</td>
            <td class="px-4 py-3 text-gray-600 max-w-[160px] truncate">{{ v.place_of_assignment }}</td>
            <td class="px-4 py-3"><StatusBadge :status="v.status" /></td>
            <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ formatDate(v.published_at) }}</td>
            <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ formatDate(v.deadline_at) }}</td>
            <td class="px-4 py-3">
              <div class="flex items-center justify-end gap-2">
                <BaseButton variant="secondary" size="sm" @click="openEdit(v)">Edit</BaseButton>
                <BaseButton variant="secondary" size="sm" :loading="previewLoading === v.id" @click="previewVacancy(v)">Preview</BaseButton>
                <div class="relative">
                  <BaseButton variant="secondary" size="sm" :data-dropdown-btn="v.id" @click="toggleStatusDropdown(v.id, $event)"
                    :disabled="!!(statusLoading === v.id)">
                    <svg v-if="statusLoading === v.id" class="w-3 h-3 animate-spin text-primary" fill="none" viewBox="0 0 24 24">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                    </svg>
                    {{ statusLabel(v.status) }}
                    <svg class="w-3 h-3 text-gray-400 transition-transform duration-200" :class="openDropdownId === v.id ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                  </BaseButton>
                </div>
                <Teleport to="body">
                  <Transition
                    enter-active-class="transition ease-out duration-100"
                    enter-from-class="opacity-0 scale-95"
                    enter-to-class="opacity-100 scale-100"
                    leave-active-class="transition ease-in duration-75"
                    leave-from-class="opacity-100 scale-100"
                    leave-to-class="opacity-0 scale-95">
                    <div v-if="openDropdownId === v.id"
                      class="fixed z-[999] w-36 bg-white rounded-md border border-gray-200 shadow-md p-1"
                      :style="{ top: dropdownPos.top + 'px', right: dropdownPos.right + 'px' }">
                      <button v-for="opt in statusOptions" :key="opt.value"
                        @click="changeRowStatus(v, opt.value)"
                        class="w-full text-left px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 transition-colors flex items-center justify-between"
                        :class="v.status === opt.value ? 'text-primary font-semibold' : ''">
                        {{ opt.label }}
                        <svg v-if="v.status === opt.value" class="w-3 h-3 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                      </button>
                    </div>
                  </Transition>
                </Teleport>
                <RowMenu :label="`More actions for ${v.position_title}`" :items="moreActions(v)" />
              </div>
            </td>
          </tr>
          <tr v-if="!vacancies.length">
            <td colspan="8" class="px-5 py-16 text-center">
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
            <span v-if="p === '…'" class="px-2 text-xs">…</span>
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
import BaseButton from '@/Components/UI/BaseButton.vue'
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
import SkeletonLoader from '@/Components/UI/SkeletonLoader.vue'
import { formatDate } from '@/utils/dates'
import { statusLabel } from '@/config/statusConfig'

const toast = useToast()
const { confirm } = useConfirm()

// ── State ────────────────────────────────────────────────────────────────────────
const loading            = ref(true)
const statusLoading       = ref(null)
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
const openDropdownId      = ref(null)
const dropdownPos         = ref({ top: 0, right: 0 })

const statusOptions = computed(() =>
  STATUS_TAB_DEFS.filter(t => t.value !== '')
)

const STATUS_TAB_DEFS = [
  { value: '',          label: 'All' },
  { value: 'draft',     label: 'Draft' },
  { value: 'published', label: 'Published' },
  { value: 'closed',    label: 'Closed' },
  { value: 'filled',    label: 'Filled' },
  { value: 'archived',  label: 'Archived' },
]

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
  if (cur <= 4)   return [1, 2, 3, 4, 5, '…', total]
  if (cur >= total - 3) return [1, '…', total - 4, total - 3, total - 2, total - 1, total]
  return [1, '…', cur - 1, cur, cur + 1, '…', total]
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

function toggleStatusDropdown(id, e) {
  if (openDropdownId.value === id) {
    openDropdownId.value = null
    return
  }
  const rect = e.currentTarget.getBoundingClientRect()
  dropdownPos.value = {
    top: rect.bottom + 4,
    right: window.innerWidth - rect.right,
  }
  openDropdownId.value = id
}

function handleOutsideClick(e) {
  if (!openDropdownId.value) return
  const btn = e.target.closest('[data-dropdown-btn]')
  if (!btn || +btn.dataset.dropdownBtn !== openDropdownId.value) {
    openDropdownId.value = null
  }
}

const moreActions = (v) => [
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

  const label = STATUS_TAB_DEFS.find(t => t.value === newStatus)?.label ?? newStatus
  const ok = await confirm(`Change "${vacancy.position_title}" status to ${label}?`)
  if (!ok) return
  openDropdownId.value = null

  statusLoading.value = vacancy.id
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
  } finally {
    statusLoading.value = null
  }
}

// ── Escape handler ─────────────────────────────────────────────────────────────────
function handleKeydown(e) {
  if (e.key === 'Escape') {
    showModal.value = false
    deleteTarget.value = null
    openDropdownId.value = null
  }
}

onMounted(() => {
  document.addEventListener('keydown', handleKeydown)
  document.addEventListener('click', handleOutsideClick)
  fetchVacancies()
  fetchStatusCounts()
})

onBeforeUnmount(() => {
  document.removeEventListener('keydown', handleKeydown)
  document.removeEventListener('click', handleOutsideClick)
})
</script>
