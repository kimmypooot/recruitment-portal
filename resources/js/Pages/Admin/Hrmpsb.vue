<template>
  <AdminLayout title="HRMPSB Management">

    <div class="space-y-6">
      <div v-if="syncSkipped.length" role="status" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        <p class="font-semibold">Not synced from IMIS:</p>
        <ul class="mt-1 list-disc pl-5">
          <li v-for="line in syncSkipped" :key="line">{{ line }}</li>
        </ul>
      </div>

      <!-- ── HRMPSB Board Composition ───────────────────────────────────── -->
      <section class="rounded-xl border border-gray-200 bg-white shadow-xs">
        <header class="flex flex-wrap items-start justify-between gap-3 p-6">
          <div>
            <div class="flex items-center gap-2">
              <h2 class="text-base font-semibold text-gray-900">Board Composition</h2>
              <BaseBadge v-if="compositions.length" variant="outline">{{ coveredRoles.size }} of {{ Object.keys(roles).length }} roles filled</BaseBadge>
            </div>
            <p class="mt-1 text-sm text-gray-500">Applies to all vacancies. {{ imisEnabled ? 'Members come from IMIS: change them there, then sync.' : 'Update members here.' }}</p>
          </div>
          <BaseButton v-if="imisEnabled" @click="syncImis" :loading="syncing">
            {{ syncing ? 'Syncing…' : 'Sync from IMIS' }}
          </BaseButton>
          <BaseButton v-else-if="imisEnabled === false" @click="openAssignModal">Add Member</BaseButton>
        </header>

        <div class="px-6 pb-6">
          <ul v-if="compositions.length" class="mb-4 flex flex-wrap gap-2" aria-label="Role coverage">
            <li v-for="(label, key) in roles" :key="key">
              <BaseBadge :variant="coveredRoles.has(key) ? 'success' : 'danger'">
                <span aria-hidden="true">{{ coveredRoles.has(key) ? '✓' : '✕' }}</span>
                {{ label }}<span class="sr-only">: {{ coveredRoles.has(key) ? 'assigned' : 'not assigned' }}</span>
              </BaseBadge>
            </li>
          </ul>

          <div v-if="loading" class="space-y-3">
            <div v-for="n in 5" :key="n" class="h-10 animate-pulse rounded-md bg-gray-100"></div>
          </div>
          <div v-else class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead class="bg-gray-50">
                <tr class="text-left text-gray-600">
                  <th class="px-4 py-2.5 font-medium">Member</th>
                  <th class="px-4 py-2.5 font-medium">HRMPSB Role</th>
                  <th class="px-4 py-2.5 font-medium">Type</th>
                  <th class="px-4 py-2.5 font-medium">Status</th>
                  <th class="px-4 py-2.5 font-medium">Assigned By</th>
                  <th class="px-4 py-2.5 text-right font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="c in compositions" :key="c.id" class="transition-colors hover:bg-gray-50" :class="{ 'opacity-60': !c.is_active }">
                  <td class="px-4 py-3"><PersonCell :user="c.user" /></td>
                  <td class="px-4 py-3 text-gray-800">{{ roles[c.hrmpsb_role] ?? c.hrmpsb_role }}</td>
                  <td class="px-4 py-3">
                    <BaseBadge :variant="c.member_type === 'principal' ? 'default' : 'secondary'" class="capitalize">{{ c.member_type }}</BaseBadge>
                  </td>
                  <td class="px-4 py-3">
                    <BaseBadge :variant="c.is_active ? 'success' : 'danger'">{{ c.is_active ? 'Active' : 'Inactive' }}</BaseBadge>
                  </td>
                  <td class="px-4 py-3 text-xs text-gray-500">{{ c.assigned_by?.full_name ?? '—' }}</td>
                  <td class="px-4 py-3 text-right">
                    <span v-if="fromImis(c)" class="text-xs text-gray-500">Managed in IMIS</span>
                    <RowMenu v-else :label="`Actions for ${c.user?.full_name}`" :items="memberActions(c)" />
                  </td>
                </tr>
                <tr v-if="!compositions.length">
                  <td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">
                    No HRMPSB members yet. {{ imisEnabled ? 'Click "Sync from IMIS" to set up the board.' : 'Click "Add Member" to set up the board.' }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- ── Place of Assignment Heads ──────────────────────────────────── -->
      <section class="rounded-xl border border-gray-200 bg-white shadow-xs">
        <header class="flex flex-wrap items-start justify-between gap-3 p-6">
          <div class="max-w-3xl">
            <h2 class="text-base font-semibold text-gray-900">Place of Assignment Heads</h2>
            <p class="mt-1 text-sm text-gray-500">The Head of Unit joins the board for vacancies in their office. HRD vacancies have none (the Chief of HR Division already sits on the board), and neither do ORD vacancies (its head is the Appointing Authority).</p>
          </div>
          <BaseButton v-if="imisEnabled === false" @click="openPoaHeadModal">Assign Head</BaseButton>
        </header>

        <div class="px-6 pb-6">
          <div v-if="loadingHeads" class="space-y-3">
            <div v-for="n in 3" :key="n" class="h-10 animate-pulse rounded-md bg-gray-100"></div>
          </div>
          <div v-else class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead class="bg-gray-50">
                <tr class="text-left text-gray-600">
                  <th class="px-4 py-2.5 font-medium">Place of Assignment</th>
                  <th class="px-4 py-2.5 font-medium">Head of Unit</th>
                  <th class="px-4 py-2.5 font-medium">Assigned By</th>
                  <th class="px-4 py-2.5 text-right font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="h in poaHeads" :key="h.id" class="transition-colors hover:bg-gray-50">
                  <td class="px-4 py-3 font-medium text-gray-900">{{ h.place_of_assignment }}</td>
                  <td class="px-4 py-3"><PersonCell :user="h.user" /></td>
                  <td class="px-4 py-3 text-xs text-gray-500">{{ h.assigned_by?.full_name ?? '—' }}</td>
                  <td class="px-4 py-3 text-right">
                    <span v-if="fromImis(h)" class="text-xs text-gray-500">Managed in IMIS</span>
                    <RowMenu v-else :label="`Actions for ${h.place_of_assignment}`" :items="headActions(h)" />
                  </td>
                </tr>
                <tr v-if="!poaHeads.length">
                  <td colspan="4" class="px-4 py-12 text-center text-sm text-gray-500">
                    No heads yet. {{ imisEnabled ? 'Click "Sync from IMIS" to bring in the office heads.' : 'Click "Assign Head" to designate a Head of Unit for each place of assignment.' }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </div>

    <!-- ── Assign Member Modal ──────────────────────────────────────────── -->
    <BaseModal :show="showModal" title="Add HRMPSB Member" panel-class="" @close="showModal = false">
        <div class="flex items-center justify-between px-6 pt-6">
          <h3 class="text-base font-semibold text-gray-900">Add HRMPSB Member</h3>
          <button @click="showModal = false" type="button" aria-label="Close" class="rounded-md p-1.5 text-gray-500 hover:bg-gray-100">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
          </button>
        </div>
        <form @submit.prevent="submitAssign" class="px-6 py-5 space-y-4">
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-900">User <span class="text-red-500">*</span></label>
            <select v-model="assignForm.user_id" required
              class="h-9 w-full rounded-md border border-gray-200 bg-white px-3 text-sm">
              <option value="">Select user…</option>
              <option v-for="u in eligibleUsers" :key="u.id" :value="u.id">{{ userLnameFirst(u) }}{{ u.imis_user_id ? ' · IMIS' : '' }}</option>
            </select>
            <p class="mt-1 text-xs text-gray-500">Only users with the HRMPSB system role are shown. Assign their system role first in Admin → Users.</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-900">HRMPSB Role <span class="text-red-500">*</span></label>
            <select v-model="assignForm.hrmpsb_role" required
              class="h-9 w-full rounded-md border border-gray-200 bg-white px-3 text-sm">
              <option value="">Select role…</option>
              <option v-for="(label, key) in roles" :key="key" :value="key">{{ label }}</option>
            </select>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-900">Member Type <span class="text-red-500">*</span></label>
            <div class="flex gap-4">
              <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                <input type="radio" v-model="assignForm.member_type" value="principal" class="text-primary" />
                Principal
              </label>
              <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                <input type="radio" v-model="assignForm.member_type" value="alternate" class="text-primary" />
                Alternate
              </label>
            </div>
          </div>
          <div v-if="assignError" class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2">{{ assignError }}</div>
          <div class="flex justify-end gap-3 pt-1">
            <BaseButton variant="secondary" type="button" @click="showModal = false">Cancel</BaseButton>
            <BaseButton type="submit" :disabled="!!(saving)">
              {{ saving ? 'Saving…' : 'Add to Board' }}
            </BaseButton>
          </div>
        </form>
    </BaseModal>

    <!-- ── Assign/Edit Place of Assignment Head Modal ───────────────────── -->
    <BaseModal :show="showPoaHeadModal" :title="editingPoaHead ? 'Change Head of Unit' : 'Assign Head of Unit'"
      panel-class="" @close="showPoaHeadModal = false">
        <div class="flex items-center justify-between px-6 pt-6">
          <h3 class="text-base font-semibold text-gray-900">{{ editingPoaHead ? 'Change Head of Unit' : 'Assign Head of Unit' }}</h3>
          <button @click="showPoaHeadModal = false" type="button" aria-label="Close" class="rounded-md p-1.5 text-gray-500 hover:bg-gray-100">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
          </button>
        </div>
        <form @submit.prevent="submitPoaHead" class="px-6 py-5 space-y-4">
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-900">Place of Assignment <span class="text-red-500">*</span></label>
            <select v-model="poaHeadForm.place_of_assignment" required :disabled="editingPoaHead"
              class="h-9 w-full rounded-md border border-gray-200 bg-white px-3 text-sm">
              <option value="">Select place of assignment…</option>
              <optgroup label="CSC Field Offices">
                <option v-for="loc in fieldOffices" :key="loc" :value="loc">{{ loc }}</option>
              </optgroup>
              <optgroup label="Regional Support Units">
                <option v-for="loc in rsuOffices" :key="loc" :value="loc">{{ loc }}</option>
              </optgroup>
            </select>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-900">Head of Unit <span class="text-red-500">*</span></label>
            <select v-model="poaHeadForm.user_id" required
              class="h-9 w-full rounded-md border border-gray-200 bg-white px-3 text-sm">
              <option value="">Select user…</option>
              <option v-for="u in eligibleUsers" :key="u.id" :value="u.id">{{ userLnameFirst(u) }}{{ u.imis_user_id ? ' · IMIS' : '' }}</option>
            </select>
            <p class="mt-1 text-xs text-gray-500">Only users with the HRMPSB system role can be designated as Head of Unit.</p>
          </div>
          <div v-if="poaHeadForm.place_of_assignment === HRD_PLACE" class="text-sm text-amber-700 bg-amber-50 rounded-lg px-3 py-2">
            Note: The HRD is the Human Resource Division. Since the Chief of HR Division is already a mandatory HRMPSB member, the Head of Unit role will be excluded from the HRMPSB composition for HRD vacancies.
          </div>
          <div v-if="poaHeadForm.place_of_assignment === ORD_PLACE" class="text-sm text-amber-700 bg-amber-50 rounded-lg px-3 py-2">
            Note: The ORD is the Office of the Regional Director. Since the head of this office is the Appointing Authority — who plays a separate role in the recruitment process — the Head of Unit role does not apply and will be excluded from the HRMPSB composition for ORD vacancies.
          </div>
          <div v-if="poaHeadError" class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2">{{ poaHeadError }}</div>
          <div class="flex justify-end gap-3 pt-1">
            <BaseButton variant="secondary" type="button" @click="showPoaHeadModal = false">Cancel</BaseButton>
            <BaseButton type="submit" :disabled="!!(savingPoaHead)">
              {{ savingPoaHead ? 'Saving…' : (editingPoaHead ? 'Update' : 'Assign') }}
            </BaseButton>
          </div>
        </form>
    </BaseModal>

  </AdminLayout>
</template>

<script setup>
import BaseButton from '@/Components/UI/BaseButton.vue'
import BaseBadge from '@/Components/UI/BaseBadge.vue'
import PersonCell from '@/Components/UI/PersonCell.vue'
import RowMenu from '@/Components/UI/RowMenu.vue'
import { ref, reactive, computed, onMounted } from 'vue'
import axios from 'axios'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import BaseModal from '@/Components/UI/BaseModal.vue'
import { useConfirm } from '@/composables/useConfirm'
import { useToast } from '@/composables/useToast'
import { CSC_FIELD_OFFICES, REGIONAL_SUPPORT_UNITS } from '@/constants/officesOfAssignment'

const HRD_PLACE = 'Human Resource Division (HRD)'
const ORD_PLACE = 'Office of the Regional Director (ORD)'

const toast = useToast()
const { confirm } = useConfirm()

// ── Global Composition ─────────────────────────────────────────────────
const compositions = ref([])
const roles        = ref({})
// null until loaded, so neither set of buttons flashes.
const imisEnabled  = ref(null)
const fromImis     = (row) => !!(imisEnabled.value && row.user?.imis_user_id)
const users        = ref([])
const loading      = ref(false)
const showModal    = ref(false)
const saving       = ref(false)
const assignError  = ref('')

const assignForm = reactive({ user_id: '', hrmpsb_role: '', member_type: 'principal' })

const eligibleUsers = computed(() =>
  users.value
    .filter(u => u.role !== 'applicant')
    .slice()
    .sort((a, b) => (a.last_name ?? '').localeCompare(b.last_name ?? ''))
)

function userLnameFirst(u) {
  const mi = u.middle_name ? ` ${u.middle_name.charAt(0).toUpperCase()}.` : ''
  return `${u.last_name}, ${u.first_name}${mi}`
}

const coveredRoles = computed(() => {
  const active = compositions.value.filter(c => c.is_active)
  return new Set(active.map(c => c.hrmpsb_role))
})

function authHeaders() {
  const token = localStorage.getItem('auth_token')
  return token ? { Authorization: `Bearer ${token}` } : {}
}

async function loadCompositions() {
  loading.value = true
  try {
    const { data } = await axios.get('/api/admin/hrmpsb/compositions', { headers: authHeaders() })
    compositions.value = data.compositions
    roles.value        = data.roles
    imisEnabled.value  = data.imis_enabled
  } finally {
    loading.value = false
  }
}

async function loadUsers() {
  const { data } = await axios.get('/api/admin/users?role=hrmpsb&per_page=100', { headers: authHeaders() })
  users.value = data.data ?? data
}

const syncing     = ref(false)
const syncSkipped = ref([])

async function syncImis() {
  const ok = await confirm('Board roles and heads of unit will be updated from IMIS. IMIS-linked members who are no longer in the HRMPSB committee will be set to Inactive.',
    { title: 'Sync from IMIS?', confirmText: 'Sync', variant: 'primary' })
  if (!ok) return
  syncing.value = true
  try {
    const { data } = await axios.post('/api/admin/hrmpsb/sync-imis', {}, { headers: authHeaders() })
    syncSkipped.value = data.skipped
    toast.success(`Synced from IMIS: ${data.members} board role(s), ${data.heads} head(s), ${data.deactivated} deactivated.`)
    loadCompositions()
    loadPoaHeads()
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Could not sync from IMIS.')
  } finally {
    syncing.value = false
  }
}

function openAssignModal() {
  assignForm.user_id     = ''
  assignForm.hrmpsb_role = ''
  assignForm.member_type = 'principal'
  assignError.value      = ''
  showModal.value        = true
}

async function submitAssign() {
  saving.value      = true
  assignError.value = ''
  try {
    await axios.post('/api/admin/hrmpsb/compositions', assignForm, { headers: authHeaders() })
    showModal.value = false
    toast.success('Member added to board.')
    loadCompositions()
  } catch (e) {
    assignError.value = e.response?.data?.message ?? 'Failed to add member.'
    toast.error(assignError.value)
  } finally {
    saving.value = false
  }
}

async function toggleType(c) {
  try {
    await axios.patch(`/api/admin/hrmpsb/compositions/${c.id}/toggle-type`, {}, { headers: authHeaders() })
    toast.success(`${c.user?.full_name} switched to ${c.member_type === 'principal' ? 'Alternate' : 'Principal'}.`)
    loadCompositions()
  } catch (e) {
    toast.error(e?.response?.data?.message ?? 'Failed to toggle type.')
  }
}

async function toggleActive(c) {
  try {
    await axios.patch(`/api/admin/hrmpsb/compositions/${c.id}/toggle-active`, {}, { headers: authHeaders() })
    toast.success(`${c.user?.full_name} ${c.is_active ? 'deactivated' : 'activated'}.`)
    loadCompositions()
  } catch (e) {
    toast.error(e?.response?.data?.message ?? 'Failed to toggle status.')
  }
}

async function removeMember(c) {
  const ok = await confirm(`Remove ${c.user?.full_name} from the HRMPSB?`)
  if (!ok) return
  try {
    await axios.delete(`/api/admin/hrmpsb/compositions/${c.id}`, { headers: authHeaders() })
    toast.error(`${c.user?.full_name} removed from board.`)
    loadCompositions()
  } catch (e) {
    toast.error(e?.response?.data?.message ?? 'Failed to remove member.')
  }
}

const memberActions = (c) => [
  { label: `Switch to ${c.member_type === 'principal' ? 'Alternate' : 'Principal'}`, action: () => toggleType(c) },
  { label: c.is_active ? 'Set inactive' : 'Set active', action: () => toggleActive(c) },
  { label: 'Remove', danger: true, action: () => removeMember(c) },
]

const headActions = (h) => [
  { label: 'Change', action: () => openPoaHeadEditModal(h) },
  { label: 'Remove', danger: true, action: () => removePoaHead(h) },
]

// ── Place of Assignment Heads ─────────────────────────────────────────
const poaHeads        = ref([])
const loadingHeads    = ref(false)
const showPoaHeadModal = ref(false)
const savingPoaHead   = ref(false)
const poaHeadError    = ref('')
const editingPoaHead  = ref(false)

const poaHeadForm = reactive({ place_of_assignment: '', user_id: '' })

const fieldOffices = CSC_FIELD_OFFICES
const rsuOffices   = REGIONAL_SUPPORT_UNITS

async function loadPoaHeads() {
  loadingHeads.value = true
  try {
    const { data } = await axios.get('/api/admin/place-of-assignment-heads', { headers: authHeaders() })
    poaHeads.value = data.heads
  } finally {
    loadingHeads.value = false
  }
}

function openPoaHeadModal() {
  editingPoaHead.value = false
  poaHeadForm.place_of_assignment = ''
  poaHeadForm.user_id = ''
  poaHeadError.value = ''
  showPoaHeadModal.value = true
}

function openPoaHeadEditModal(head) {
  editingPoaHead.value = true
  poaHeadForm.place_of_assignment = head.place_of_assignment
  poaHeadForm.user_id = head.user_id
  poaHeadError.value = ''
  showPoaHeadModal.value = true
}

async function submitPoaHead() {
  savingPoaHead.value = true
  poaHeadError.value = ''
  try {
    await axios.post('/api/admin/place-of-assignment-heads', poaHeadForm, { headers: authHeaders() })
    showPoaHeadModal.value = false
    toast.success(editingPoaHead.value ? 'Head of Unit updated.' : 'Head of Unit assigned.')
    loadPoaHeads()
  } catch (e) {
    poaHeadError.value = e.response?.data?.message ?? 'Failed to save.'
    toast.error(poaHeadError.value)
  } finally {
    savingPoaHead.value = false
  }
}

async function removePoaHead(head) {
  const ok = await confirm(`Remove ${head.user?.full_name} as Head of Unit for "${head.place_of_assignment}"?`)
  if (!ok) return
  try {
    await axios.delete(`/api/admin/place-of-assignment-heads/${head.id}`, { headers: authHeaders() })
    toast.error(`Head of Unit removed for ${head.place_of_assignment}.`)
    loadPoaHeads()
  } catch (e) {
    toast.error(e?.response?.data?.message ?? 'Failed to remove.')
  }
}

onMounted(() => { loadCompositions(); loadUsers(); loadPoaHeads() })
</script>
