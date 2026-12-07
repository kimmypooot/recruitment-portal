<template>
  <AdminLayout>
    <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-2">

      <!-- Page header -->
      <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold tracking-tight text-gray-900">IMIS Sync Logs</h1>
          <p class="mt-1.5 text-sm text-gray-500 max-w-2xl">
            View and filter IMIS synchronization history. Trigger manual syncs for specific users.
          </p>
        </div>
        <div class="flex items-center gap-3">
          <StatsCards :stats="stats" />
        </div>
      </div>

      <!-- Stats summary bar -->
      <div v-if="stats" class="mb-6 grid grid-cols-2 md:grid-cols-4 gap-4">
        <StatCard title="Total Syncs" :value="stats.total" icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" color="blue" />
        <StatCard title="Successful" :value="stats.by_status?.success || 0" icon="M5 13l4 4L19 7" color="green" />
        <StatCard title="Failed" :value="stats.by_status?.failed || 0" icon="M6 18L18 6M6 6l12 12" color="red" />
        <StatCard title="Skipped" :value="stats.by_status?.skipped || 0" icon="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" color="amber" />
      </div>

      <!-- Filters -->
      <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 mb-6">
        <form @submit.prevent="applyFilters" class="space-y-4">
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Sync Type</label>
              <select v-model="filters.sync_type" class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm bg-white focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition">
                <option value="">All Types</option>
                <option v-for="t in filtersOptions.sync_types" :key="t" :value="t">{{ formatSyncType(t) }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Status</label>
              <select v-model="filters.status" class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm bg-white focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition">
                <option value="">All Statuses</option>
                <option v-for="s in filtersOptions.statuses" :key="s" :value="s">{{ s }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Triggered By</label>
              <select v-model="filters.triggered_by" class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm bg-white focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition">
                <option value="">All</option>
                <option v-for="t in filtersOptions.triggered_by" :key="t" :value="t">{{ t }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Date From</label>
              <input v-model="filters.date_from" type="date" class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition" />
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Date To</label>
              <input v-model="filters.date_to" type="date" class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition" />
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Search</label>
              <input v-model="filters.search" type="text" placeholder="User name, email, error..." class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition" />
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">User ID (optional)</label>
              <input v-model="filters.user_id" type="number" placeholder="User ID" class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition" />
            </div>
          </div>
          <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-gray-100">
            <button type="submit" :disabled="loading" class="px-4 py-2 text-sm font-semibold rounded-lg bg-primary text-white hover:bg-primary-dark transition-colors disabled:opacity-60">
              <svg v-if="loading" class="animate-spin h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
              Apply Filters
            </button>
            <button type="button" @click="resetFilters" class="px-4 py-2 text-sm font-semibold rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition-colors">Reset</button>
          </div>
        </form>
      </div>

      <!-- Sync logs table -->
      <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-200">
              <tr>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Date</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Type</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">User / Vacancy</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Trigger</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Details</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="log in logs.data" :key="log.id" :class="log.status === 'failed' ? 'bg-red-50' : ''">
                <td class="px-4 py-3 text-sm text-gray-900 whitespace-nowrap">
                  {{ formatDate(log.created_at) }}
                </td>
                <td class="px-4 py-3 text-sm">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                    :class="syncTypeClass(log.sync_type)">
                    {{ formatSyncType(log.sync_type) }}
                  </span>
                </td>
                <td class="px-4 py-3 text-sm">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                    :class="statusClass(log.status)">
                    {{ log.status }}
                  </span>
                </td>
                <td class="px-4 py-3 text-sm text-gray-900">
                  <div v-if="log.user" class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-full bg-primary/10 flex items-center justify-center">
                      <span class="text-xs font-semibold text-primary">{{ log.user.first_name?.[0] }}{{ log.user.last_name?.[0] }}</span>
                    </div>
                    <div>
                      <p class="font-medium">{{ log.user.full_name || log.user.first_name + ' ' + log.user.last_name }}</p>
                      <p class="text-xs text-gray-500">{{ log.user.email }}</p>
                    </div>
                  </div>
                  <div v-else-if="log.vacancy" class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-full bg-blue-100 flex items-center justify-center">
                      <svg class="w-4 h-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <div>
                      <p class="font-medium">{{ log.vacancy.position_title }}</p>
                      <p class="text-xs text-gray-500">Vacancy #{{ log.vacancy_id }}</p>
                    </div>
                  </div>
                  <span v-else class="text-gray-400 text-sm">—</span>
                </td>
                <td class="px-4 py-3 text-sm">
                  <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium"
                    :class="triggerClass(log.triggered_by)">
                    {{ log.triggered_by || '—' }}
                  </span>
                </td>
                <td class="px-4 py-3 text-sm text-gray-600 max-w-xs truncate">
                  <div v-if="log.error_message" class="text-red-600 font-medium">{{ log.error_message }}</div>
                  <div v-else-if="log.details" class="font-mono text-xs">
                    {{ formatDetails(log.details) }}
                  </div>
                  <span v-else class="text-gray-400">—</span>
                </td>
                <td class="px-4 py-3 text-sm">
                  <div class="flex items-center gap-2">
                    <button v-if="log.user && log.sync_type === 'profile_import'"
                      @click="triggerProfileImport(log.user)"
                      :disabled="triggerLoading === log.user.id"
                      class="px-3 py-1.5 text-xs font-medium rounded-lg bg-primary/10 text-primary hover:bg-primary/20 transition-colors disabled:opacity-60">
                      <svg v-if="triggerLoading === log.user.id" class="animate-spin h-3 w-3 mr-1" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/></svg>
                      Re-sync Profile
                    </button>
                    <button v-if="log.user && log.sync_type === 'employment_status'"
                      @click="triggerEmploymentCheck(log.user)"
                      :disabled="triggerLoading === log.user.id"
                      class="px-3 py-1.5 text-xs font-medium rounded-lg bg-blue-100 text-blue-700 hover:bg-blue-200 transition-colors disabled:opacity-60">
                      <svg v-if="triggerLoading === log.user.id" class="animate-spin h-3 w-3 mr-1" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/></svg>
                      Check Status
                    </button>
                    <button v-if="log.vacancy"
                      @click="viewVacancy(log.vacancy_id)"
                      class="px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition-colors">
                      View Vacancy
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="logs.data.length === 0">
                <td colspan="7" class="px-4 py-12 text-center text-gray-500">
                  <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                  </svg>
                  <p>No sync logs found matching your filters.</p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="logs.meta.last_page > 1" class="px-4 py-3 border-t border-gray-100">
          <Pagination :current-page="logs.meta.current_page" :last-page="logs.meta.last_page" @page-change="goToPage" />
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted, watch, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import api from '@/services/api'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { useToast } from '@/composables/useToast'

const toast = useToast()

const loading = ref(false)
const triggerLoading = ref(null)
const logs = ref({ data: [], meta: {} })
const stats = ref(null)
const filtersOptions = ref({ sync_types: [], statuses: [], triggered_by: [] })

const filters = ref({
  sync_type: '',
  status: '',
  triggered_by: '',
  date_from: '',
  date_to: '',
  search: '',
  user_id: '',
  page: 1,
  per_page: 25,
})

async function fetchLogs() {
  loading.value = true
  try {
    const { data } = await api.get('/admin/imis-sync-logs', { params: filters.value })
    logs.value = data.data
    filtersOptions.value = data.filters
  } catch (e) {
    toast.error('Failed to load sync logs.')
  } finally {
    loading.value = false
  }
}

async function fetchStats() {
  try {
    const { data } = await api.get('/admin/imis-sync-logs/stats')
    stats.value = data
  } catch {}
}

function applyFilters() {
  filters.value.page = 1
  fetchLogs()
}

function resetFilters() {
  Object.keys(filters.value).forEach(k => {
    filters.value[k] = ['page', 'per_page'].includes(k) ? filters.value[k] : ''
  })
  fetchLogs()
}

function goToPage(page) {
  filters.value.page = page
  fetchLogs()
}

async function triggerProfileImport(user) {
  triggerLoading.value = user.id
  try {
    const { data } = await api.post(`/admin/users/${user.id}/imis-sync/profile`)
    if (data.success) {
      toast.success(data.message)
      fetchLogs()
      fetchStats()
    } else {
      toast.error(data.message)
    }
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to trigger profile import.')
  } finally {
    triggerLoading.value = null
  }
}

async function triggerEmploymentCheck(user) {
  triggerLoading.value = user.id
  try {
    const { data } = await api.post(`/admin/users/${user.id}/imis-sync/employment`)
    if (data.success) {
      toast.success(data.message)
      fetchLogs()
      fetchStats()
    } else {
      toast.error(data.message)
    }
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to trigger employment check.')
  } finally {
    triggerLoading.value = null
  }
}

function viewVacancy(vacancyId) {
  router.visit(`/admin/vacancies/${vacancyId}`)
}

function formatDate(dateStr) {
  if (!dateStr) return '—'
  const d = new Date(dateStr)
  return d.toLocaleString('en-PH', {
    year: 'numeric', month: 'short', day: 'numeric',
    hour: '2-digit', minute: '2-digit',
  })
}

function formatSyncType(type) {
  const map = {
    profile_import: 'Profile Import',
    employment_status: 'Employment Status',
    vacancy_sync: 'Vacancy Sync',
    address_change: 'Address Change',
  }
  return map[type] || type
}

function formatDetails(details) {
  if (!details) return '—'
  if (typeof details === 'object') {
    const parts = []
    if (details.fields) parts.push(`${details.fields} fields`)
    if (details.education) parts.push(`${details.education} edu`)
    if (details.work_experience) parts.push(`${details.work_experience} exp`)
    if (details.trainings) parts.push(`${details.trainings} trn`)
    if (details.documents?.length) parts.push(`${details.documents.length} docs`)
    if (details.action) parts.push(details.action)
    if (details.reason) parts.push(details.reason)
    if (details.employment_status) parts.push(details.employment_status)
    return parts.join(', ') || JSON.stringify(details)
  }
  return String(details)
}

const syncTypeClass = (type) => {
  const map = {
    profile_import: 'bg-blue-100 text-blue-800',
    employment_status: 'bg-purple-100 text-purple-800',
    vacancy_sync: 'bg-indigo-100 text-indigo-800',
    address_change: 'bg-teal-100 text-teal-800',
  }
  return map[type] || 'bg-gray-100 text-gray-800'
}

const statusClass = (status) => {
  const map = {
    success: 'bg-green-100 text-green-800',
    failed: 'bg-red-100 text-red-800',
    skipped: 'bg-amber-100 text-amber-800',
  }
  return map[status] || 'bg-gray-100 text-gray-800'
}

const triggerClass = (trigger) => {
  const map = {
    scheduled: 'bg-gray-100 text-gray-800',
    manual: 'bg-primary/10 text-primary',
    webhook: 'bg-orange-100 text-orange-800',
    signin: 'bg-green-100 text-green-800',
  }
  return map[trigger] || 'bg-gray-100 text-gray-800'
}

onMounted(() => {
  fetchLogs()
  fetchStats()
})
</script>