<template>
  <AdminLayout title="User Management">

    <div class="space-y-6">
      <!-- Stats -->
      <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div v-for="stat in statCards" :key="stat.label" :title="stat.tooltip" class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
          <div class="flex items-center justify-between gap-2">
            <p class="text-sm font-medium text-gray-600">{{ stat.label }}</p>
            <Icon :name="stat.icon" size="4" class="text-gray-400" />
          </div>
          <p class="mt-2 text-2xl font-semibold text-gray-900">
            <span v-if="loading" class="inline-block h-6 w-8 animate-pulse rounded-md bg-gray-200"></span>
            <span v-else>{{ stat.value }}</span>
          </p>
        </div>
      </div>

      <!-- Staff in IMIS: Admin and HRMPSB access is granted there -->
      <section v-if="imis.enabled" class="rounded-xl border border-gray-200 bg-white shadow-xs">
        <header class="flex flex-wrap items-start justify-between gap-3 p-6">
          <div>
            <div class="flex items-center gap-2">
              <h2 class="text-base font-semibold text-gray-900">Staff in IMIS</h2>
              <BaseBadge variant="outline">{{ imis.rows.length }}</BaseBadge>
            </div>
            <p class="mt-1 text-sm text-gray-500">Admin and HRMPSB access is granted in IMIS. These people sign in from IMIS and their name, email and role update here each time.</p>
          </div>
          <BaseButton variant="secondary" size="sm" :aria-expanded="showImis" @click="showImis = !showImis">{{ showImis ? 'Hide' : 'Show' }}</BaseButton>
        </header>

        <div v-if="showImis" class="px-6 pb-6">
          <p v-if="imis.error" role="alert" class="text-sm text-red-600">{{ imis.error }}</p>
          <p v-else-if="!imis.rows.length" class="py-6 text-center text-sm text-gray-500">IMIS lists nobody with an Admin or HRMPSB role here yet.</p>
          <div v-else class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead class="bg-gray-50">
                <tr class="text-left text-gray-600">
                  <th class="px-4 py-2.5 font-medium">Employee</th>
                  <th class="hidden px-4 py-2.5 font-medium md:table-cell">Position / Office</th>
                  <th class="px-4 py-2.5 font-medium">IMIS role</th>
                  <th class="px-4 py-2.5 font-medium">In this portal</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="p in imis.rows" :key="p.imis_id" class="transition-colors hover:bg-gray-50">
                  <td class="px-4 py-3"><PersonCell :user="p" :name="p.name" /></td>
                  <td class="hidden px-4 py-3 md:table-cell">
                    <p class="text-gray-800">{{ p.position || '—' }}</p>
                    <p class="text-xs text-gray-500">{{ p.office || '—' }}</p>
                  </td>
                  <td class="px-4 py-3"><BaseBadge :variant="roleVariant(p.role_code)">{{ roleLabel(p.role_code) }}</BaseBadge></td>
                  <td class="px-4 py-3">
                    <div class="flex flex-wrap gap-1">
                      <BaseBadge v-if="p.status === 'linked'" variant="success">Signed in</BaseBadge>
                      <BaseBadge v-else-if="p.status === 'unlinked_account'" variant="warning" title="A portal account with this email exists but is not linked to IMIS. It links when they sign in from IMIS.">Account not linked</BaseBadge>
                      <BaseBadge v-else>Not signed in yet</BaseBadge>
                      <BaseBadge v-if="p.role_in_sync === false" variant="warning" title="The portal role differs from IMIS. It is corrected the next time they sign in.">Role differs</BaseBadge>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <p v-if="imis.localOnly.length" class="rounded-b-xl border-t border-amber-200 bg-amber-50 px-6 py-3 text-xs text-amber-800">
          {{ imis.localOnly.length }} admin / HRMPSB account{{ imis.localOnly.length === 1 ? '' : 's' }} below exist only in this portal and are not in IMIS
          (marked <strong>Local</strong>). Review them: remove any that are test or seeded data.
        </p>
      </section>

      <!-- Accounts -->
      <section class="rounded-xl border border-gray-200 bg-white shadow-xs">
        <header class="flex flex-wrap items-center justify-between gap-3 p-6">
          <div class="flex flex-wrap items-center gap-2">
            <h2 class="mr-2 text-base font-semibold text-gray-900">Accounts</h2>
            <div class="relative">
              <Icon name="search" size="4" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
              <input v-model="search" type="text" placeholder="Search name or email" aria-label="Search name or email"
                class="h-9 w-60 rounded-md border border-gray-200 bg-white pl-9 pr-3 text-sm" />
            </div>
            <select v-model="roleFilter" @change="onRoleChange" aria-label="Filter by role" class="h-9 rounded-md border border-gray-200 bg-white pl-3 pr-8 text-sm">
              <option value="">All Roles</option>
              <option value="applicant">Applicant</option>
              <option value="hrmpsb">HRMPSB</option>
              <option value="admin">Admin</option>
            </select>
            <span v-if="!loading" class="text-xs text-gray-500">{{ users.length }} total</span>
          </div>
          <BaseButton @click="openCreate">
            <Icon name="plus" size="4" />
            New User
          </BaseButton>
        </header>

        <div class="px-6 pb-6">
          <SkeletonLoader v-if="loading" variant="table-row" :count="6" wrapper-class="space-y-3" />
          <div v-else class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead class="bg-gray-50">
                <tr class="text-left text-gray-600">
                  <th class="w-12 px-4 py-2.5 font-medium">#</th>
                  <th class="px-4 py-2.5 font-medium">User</th>
                  <th class="px-4 py-2.5 font-medium">Role</th>
                  <th class="hidden px-4 py-2.5 font-medium md:table-cell">Joined</th>
                  <th class="px-4 py-2.5 text-right font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(user, idx) in paginatedUsers" :key="user.id" class="transition-colors hover:bg-gray-50">
                  <td class="px-4 py-3 text-xs text-gray-500">{{ (currentPage - 1) * perPage + idx + 1 }}</td>
                  <td class="px-4 py-3"><PersonCell :user="user" :name="listName(user)" /></td>
                  <td class="px-4 py-3">
                    <div class="flex flex-wrap gap-1">
                      <BaseBadge :variant="roleVariant(user.role)">{{ roleLabel(user.role) }}</BaseBadge>
                      <BaseBadge v-if="user.imis_user_id" variant="outline">IMIS</BaseBadge>
                      <BaseBadge v-else-if="imis.localOnly.includes(user.id)" variant="warning" title="Not in IMIS">Local</BaseBadge>
                    </div>
                  </td>
                  <td class="hidden whitespace-nowrap px-4 py-3 text-xs text-gray-500 md:table-cell">{{ formatDate(user.created_at) }}</td>
                  <td class="px-4 py-3 text-right">
                    <span v-if="user.imis_user_id" class="text-xs text-gray-500" title="Change this in IMIS">Managed in IMIS</span>
                    <RowMenu v-else :label="`Actions for ${listName(user)}`" :items="userActions(user)" />
                  </td>
                </tr>
                <tr v-if="!filteredUsers.length">
                  <td colspan="5" class="px-4 py-16 text-center">
                    <p class="text-sm text-gray-500">No users match your filters</p>
                    <button type="button" @click="search = ''; roleFilter = ''; fetchUsers()" class="mt-2 text-xs text-primary hover:underline">Clear filters</button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <nav v-if="!loading && totalPages > 1" aria-label="Pages" class="mt-4 flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs text-gray-500">
              Showing {{ (currentPage - 1) * perPage + 1 }}–{{ Math.min(currentPage * perPage, filteredUsers.length) }} of {{ filteredUsers.length }}
            </span>
            <div class="flex items-center gap-1">
              <BaseButton variant="secondary" size="sm" aria-label="Previous page" :disabled="currentPage === 1" @click="currentPage--">
                <Icon name="chevronLeft" size="4" />
              </BaseButton>
              <template v-for="(p, i) in visiblePages" :key="i">
                <span v-if="p === 'gap'" class="px-2" aria-hidden="true"></span>
                <BaseButton v-else size="sm" :variant="p === currentPage ? 'primary' : 'secondary'"
                  :aria-current="p === currentPage ? 'page' : undefined" @click="currentPage = p">{{ p }}</BaseButton>
              </template>
              <BaseButton variant="secondary" size="sm" aria-label="Next page" :disabled="currentPage === totalPages" @click="currentPage++">
                <Icon name="chevronRight" size="4" />
              </BaseButton>
            </div>
          </nav>
        </div>
      </section>
    </div>

    <!-- ── Create / Edit Modal ─────────────────────────────────────────────────── -->
    <BaseModal :show="showModal" :title="editTarget ? 'Edit User' : 'Create User'" max-width="max-w-md"
      panel-class="max-h-[90vh] flex flex-col" @close="showModal = false">

        <!-- Header -->
        <div class="flex items-start gap-4 px-6 pt-6 pb-4">
          <div v-if="editTarget" class="relative w-12 h-12 rounded-full flex-shrink-0 group">
            <div class="w-full h-full rounded-full overflow-hidden">
              <img v-if="editTarget.photo_url" :src="editTarget.photo_url"
                class="w-full h-full object-cover rounded-full"
                @error="e => { e.target.style.display = 'none'; e.target.nextElementSibling.style.display = 'flex' }"
                alt="" />
              <div :class="[avatarBg(form.role), editTarget.photo_url ? 'hidden' : '']"
                class="w-full h-full rounded-full flex items-center justify-center text-sm font-bold">
                {{ initials({ first_name: form.first_name, last_name: form.last_name }) || initials(editTarget) }}
              </div>
            </div>
            <label
              class="absolute inset-0 rounded-full flex items-center justify-center bg-black/0 group-hover:bg-black/40 cursor-pointer transition-colors"
              title="Change photo">
              <Icon name="photo" size="4" class="text-white opacity-0 group-hover:opacity-100 transition-opacity" />
              <input type="file" accept="image/jpeg,image/png,image/jpg" class="sr-only" @change="onPhotoSelect" />
            </label>
          </div>
          <div v-else class="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0">
            <Icon name="user" size="6" class="text-primary" />
          </div>
          <div class="flex-1 min-w-0">
            <h3 class="text-base font-semibold text-gray-900">
              {{ editTarget ? 'Edit User' : 'New User' }}
            </h3>
            <p v-if="editTarget" class="text-xs text-gray-500 truncate mt-0.5">{{ editTarget.email }}</p>
            <p v-else class="text-xs text-gray-500 mt-0.5">Fill in the details to create a new system user.</p>
          </div>
          <button type="button" aria-label="Close" @click="showModal = false" class="flex-shrink-0 rounded-md p-1.5 text-gray-500 hover:bg-gray-100">
            <Icon name="xmark" size="5" />
          </button>
        </div>

        <!-- Tab bar (edit only — shows Security tab) -->
        <div v-if="editTarget" class="mx-6 grid grid-cols-2 gap-1 rounded-lg bg-gray-100 p-1">
          <button v-for="tab in ['Account', 'Security']" :key="tab" @click="modalTab = tab"
            type="button" :aria-pressed="modalTab === tab" class="rounded-md py-1.5 text-sm font-medium transition-colors"
            :class="modalTab === tab ? 'bg-white text-gray-900 shadow-xs' : 'text-gray-600 hover:text-gray-900'">
            {{ tab }}
          </button>
        </div>

        <!-- Body (scrollable) -->
        <form @submit.prevent="submitUser" class="flex flex-col flex-1 overflow-hidden">
          <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">

            <!-- Account tab -->
            <template v-if="modalTab === 'Account'">
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-900">First Name <span class="text-red-500">*</span></label>
                  <input v-model="form.first_name" required type="text" autocomplete="off"
                    class="h-9 w-full rounded-md border border-gray-200 bg-white px-3 text-sm" />
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-900">Last Name <span class="text-red-500">*</span></label>
                  <input v-model="form.last_name" required type="text" autocomplete="off"
                    class="h-9 w-full rounded-md border border-gray-200 bg-white px-3 text-sm" />
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-900">Middle Name</label>
                  <input v-model="form.middle_name" type="text" autocomplete="off" placeholder="Optional"
                    class="h-9 w-full rounded-md border border-gray-200 bg-white px-3 text-sm" />
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-900">Suffix</label>
                  <select v-model="form.suffix"
                    class="h-9 w-full rounded-md border border-gray-200 bg-white px-3 text-sm">
                    <option value="">None</option>
                    <option>Jr.</option>
                    <option>Sr.</option>
                    <option>II</option>
                    <option>III</option>
                    <option>IV</option>
                  </select>
                </div>
              </div>
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-900">Email Address <span class="text-red-500">*</span></label>
                <input v-model="form.email" required type="email" autocomplete="off"
                  class="h-9 w-full rounded-md border border-gray-200 bg-white px-3 text-sm" />
              </div>
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-900">System Role <span class="text-red-500">*</span></label>
                <select v-model="form.role" required
                  class="h-9 w-full rounded-md border border-gray-200 bg-white px-3 text-sm">
                  <option value="applicant">Applicant</option>
                  <option v-if="!imis.enabled || editTarget?.role === 'hrmpsb'" value="hrmpsb">HRMPSB</option>
                  <option value="admin">Admin</option>
                </select>
                <!-- Role description -->
                <p class="mt-1.5 text-xs text-gray-500">{{ roleDescription(form.role) }}</p>
              </div>
              <!-- Password only on create -->
              <div v-if="!editTarget">
                <label class="mb-1.5 block text-sm font-medium text-gray-900">Password <span class="text-red-500">*</span></label>
                <input v-model="form.password" required type="password" placeholder="Minimum 8 characters" autocomplete="new-password"
                  class="h-9 w-full rounded-md border border-gray-200 bg-white px-3 text-sm" />
              </div>
            </template>

            <!-- Security tab (edit only) -->
            <template v-else-if="modalTab === 'Security'">
              <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 flex gap-2.5 text-xs text-amber-700">
                <Icon name="alert" size="4" class="flex-shrink-0 mt-0.5 text-amber-500" />
                Leave blank to keep the current password. The user will be required to use the new password on their next login.
              </div>
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-900">New Password</label>
                <input v-model="form.password" type="password" placeholder="Enter new password" autocomplete="new-password"
                  class="h-9 w-full rounded-md border border-gray-200 bg-white px-3 text-sm" />
              </div>
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-900">Confirm Password</label>
                <input v-model="form.password_confirmation" type="password" placeholder="Re-enter new password"
                  class="h-9 w-full rounded-md border border-gray-200 bg-white px-3 text-sm" />
                <p v-if="form.password && form.password_confirmation && form.password !== form.password_confirmation"
                  class="mt-1 text-xs text-red-500">Passwords do not match.</p>
              </div>
            </template>

          </div>

          <!-- Footer -->
          <div class="flex flex-shrink-0 justify-end gap-2 px-6 py-4">
            <BaseButton variant="secondary" type="button" @click="showModal = false">
              Cancel
            </BaseButton>
            <BaseButton type="submit"
              :disabled="!!(saving || (modalTab === 'Security' && form.password && form.password !== form.password_confirmation))">
              <span v-if="saving" class="flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                </svg>
                Saving
              </span>
              <span v-else>{{ editTarget ? 'Save Changes' : 'Create User' }}</span>
            </BaseButton>
          </div>
        </form>
    </BaseModal>

    <!-- ── Delete Confirm ─────────────────────────────────────────────────────── -->
    <BaseModal :show="!!deleteTarget" title="Delete User" max-width="max-w-sm" @close="deleteTarget = null">
      <template v-if="deleteTarget">
        <div class="flex items-center gap-4 mb-4">
          <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center flex-shrink-0">
            <Icon name="alert" size="6" class="text-red-600" />
          </div>
          <div>
            <h3 class="text-base font-semibold text-gray-900">Delete User?</h3>
            <p class="text-xs text-gray-500 mt-0.5">This action cannot be undone.</p>
          </div>
        </div>
        <div class="bg-gray-50 rounded-lg p-3 mb-5">
          <p class="text-sm font-medium text-gray-900">{{ deleteTarget.full_name }}</p>
          <p class="text-xs text-gray-500 mt-0.5">{{ deleteTarget.email }}</p>
          <BaseBadge :variant="roleVariant(deleteTarget.role)" class="mt-2">{{ roleLabel(deleteTarget.role) }}</BaseBadge>
        </div>
        <p class="text-sm text-gray-500 mb-5">
          Deleting this user will permanently remove their account and all associated data including applications and profile information.
        </p>
        <div class="flex justify-end gap-3">
          <BaseButton variant="secondary" @click="deleteTarget = null">
            Cancel
          </BaseButton>
          <BaseButton variant="danger" @click="doDelete" :disabled="!!(saving)">
            {{ saving ? 'Deleting' : 'Yes, Delete User' }}
          </BaseButton>
        </div>
      </template>
    </BaseModal>

    <!-- ── Crop Photo Modal ────────────────────────────────────────────────────── -->
    <BaseModal :show="photoModal.open" title="Crop Photo" max-width="max-w-lg"
      panel-class="max-h-[90vh] flex flex-col" @close="closePhotoModal">
        <div class="flex items-center justify-between px-7 py-5 border-b border-gray-100 flex-shrink-0">
          <div>
            <h3 class="text-base font-semibold text-gray-900">Crop Photo</h3>
            <p class="text-xs text-gray-500 mt-0.5">Drag to move · Handles to resize</p>
          </div>
          <button type="button" aria-label="Close" @click="closePhotoModal"
            class="rounded-md p-1.5 text-gray-500 hover:bg-gray-100">
            <Icon name="xmark" size="5" />
          </button>
        </div>
        <div class="overflow-y-auto flex-1 px-7 py-5">
          <div class="rounded-xl overflow-hidden bg-gray-900 min-h-[200px] max-h-[55vh]" style="height: 55vw;">
            <img ref="cropperImgRef" :src="photoModal.imgSrc" class="block w-full h-full object-contain" alt="Crop preview" />
          </div>
          <p v-if="photoModal.error" class="mt-3 text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{{ photoModal.error }}</p>
        </div>
        <div class="flex items-center justify-end gap-3 px-7 py-4 border-t border-gray-100 flex-shrink-0">
          <BaseButton variant="secondary" @click="closePhotoModal">Cancel</BaseButton>
          <BaseButton @click="saveCroppedPhoto" :disabled="!!(photoModal.saving)">
            <svg v-if="photoModal.saving" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
            </svg>
            {{ photoModal.saving ? 'Saving' : 'Save Photo' }}
          </BaseButton>
        </div>
    </BaseModal>

  </AdminLayout>
</template>

<script setup>
import BaseButton from '@/Components/UI/BaseButton.vue'
import BaseBadge from '@/Components/UI/BaseBadge.vue'
import PersonCell from '@/Components/UI/PersonCell.vue'
import RowMenu from '@/Components/UI/RowMenu.vue'
import { ref, reactive, computed, watch, onMounted, nextTick } from 'vue'
import Cropper from 'cropperjs'
import 'cropperjs/dist/cropper.css'
import axios from 'axios'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import BaseModal from '@/Components/UI/BaseModal.vue'
import { useToast } from '@/composables/useToast'
import Icon from '@/Components/UI/Icon.vue'
import SkeletonLoader from '@/Components/UI/SkeletonLoader.vue'
import { formatDate } from '@/utils/dates'

const toast = useToast()

// ── State ────────────────────────────────────────────────────────────────────────
const loading      = ref(true)
const saving       = ref(false)
const users        = ref([])
const search       = ref('')
const roleFilter   = ref('')
const showImis     = ref(true)
const imis         = reactive({ enabled: false, rows: [], localOnly: [], error: '' })
const showModal    = ref(false)
const editTarget   = ref(null)
const deleteTarget = ref(null)
const modalTab     = ref('Account')
const currentPage  = ref(1)
const perPage      = 15

const photoModal = reactive({ open: false, saving: false, error: '', imgSrc: '' })
const cropperImgRef = ref(null)
let cropperInstance = null

const form = reactive({
  first_name: '', last_name: '', middle_name: '', suffix: '',
  email: '', role: 'applicant', password: '', password_confirmation: '',
})

// ── Computed ─────────────────────────────────────────────────────────────────────
const filteredUsers = computed(() => {
  let list = users.value

  const q = search.value.toLowerCase().trim()
  if (q) {
    list = list.filter(u =>
      (u.full_name ?? '').toLowerCase().includes(q) || u.email.toLowerCase().includes(q)
    )
  }

  return list
})

const totalPages = computed(() => Math.ceil(filteredUsers.value.length / perPage))

const paginatedUsers = computed(() => {
  const start = (currentPage.value - 1) * perPage
  return filteredUsers.value.slice(start, start + perPage)
})

const visiblePages = computed(() => {
  const total = totalPages.value
  const cur   = currentPage.value
  if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1)
  if (cur <= 4)   return [1, 2, 3, 4, 5, 'gap', total]
  if (cur >= total - 3) return [1, 'gap', total - 4, total - 3, total - 2, total - 1, total]
  return [1, 'gap', cur - 1, cur, cur + 1, 'gap', total]
})

const statCards = computed(() => [
  {
    label: 'Total Users', value: users.value.length,
    tooltip: 'All registered system accounts regardless of role.',
    icon: 'user',
    iconBg: 'bg-primary/10', iconColor: 'text-primary',
  },
  {
    label: 'Applicants', value: users.value.filter(u => u.role === 'applicant').length,
    tooltip: 'Users who can browse vacancies and submit applications.',
    icon: 'user',
    iconBg: 'bg-gray-100', iconColor: 'text-gray-500',
  },
  {
    label: 'Admins', value: users.value.filter(u => u.role === 'admin').length,
    tooltip: 'Full system access including user management and audit logs.',
    icon: 'briefcase',
    iconBg: 'bg-purple-50', iconColor: 'text-purple-600',
  },
  {
    label: 'HRMPSB', value: users.value.filter(u => u.role === 'hrmpsb').length,
    tooltip: 'HRMPSB members with access to evaluations, ratings, and deliberation. Designation assigned separately.',
    icon: 'shield',
    iconBg: 'bg-amber-50', iconColor: 'text-amber-600',
  },
])

// Reset to page 1 when search changes
watch(search, () => { currentPage.value = 1 })

// ── Auth ─────────────────────────────────────────────────────────────────────────
function authHeaders() {
  const token = localStorage.getItem('auth_token')
  return token ? { Authorization: `Bearer ${token}` } : {}
}

// ── CRUD ──────────────────────────────────────────────────────────────────────────
async function fetchUsers() {
  loading.value = true
  try {
    const { data } = await axios.get('/api/admin/users', {
      params: { role: roleFilter.value || undefined, per_page: 100 },
      headers: authHeaders(),
    })
    users.value = data.data ?? data
  } finally {
    loading.value = false
  }
}

// The staff IMIS gives an Admin / HRMPSB role here, matched to portal accounts.
async function fetchImisStaff() {
  try {
    const { data } = await axios.get('/api/admin/users/imis-staff', { headers: authHeaders() })
    imis.enabled = !!data.enabled
    imis.rows = data.data ?? []
    imis.localOnly = data.local_only ?? []
    imis.error = ''
  } catch (e) {
    imis.enabled = true
    imis.error = e.response?.data?.message ?? 'Could not load the staff list from IMIS.'
  }
}

function onRoleChange() { currentPage.value = 1; fetchUsers() }

function openCreate() {
  editTarget.value = null
  modalTab.value   = 'Account'
  Object.assign(form, { first_name: '', last_name: '', middle_name: '', suffix: '', email: '', role: 'applicant', password: '', password_confirmation: '' })
  showModal.value = true
}

function openEdit(user) {
  editTarget.value = user
  modalTab.value   = 'Account'
  Object.assign(form, {
    first_name: user.first_name ?? '',
    last_name: user.last_name ?? '',
    middle_name: user.middle_name ?? '',
    suffix: user.suffix ?? '',
    email: user.email,
    role: user.role ?? 'applicant',
    password: '',
    password_confirmation: '',
  })
  showModal.value = true
}

async function submitUser() {
  if (modalTab.value === 'Security' && form.password && form.password !== form.password_confirmation) return

  saving.value = true
  try {
    if (editTarget.value) {
      const payload = {
        first_name: form.first_name,
        last_name: form.last_name,
        middle_name: form.middle_name || null,
        suffix: form.suffix || null,
        email: form.email,
        role: form.role,
      }
      if (form.password) { payload.password = form.password; payload.password_confirmation = form.password_confirmation }
      await axios.put(`/api/admin/users/${editTarget.value.id}`, payload, { headers: authHeaders() })
      toast.success('User updated successfully.')
    } else {
      await axios.post('/api/admin/users', {
        first_name: form.first_name,
        last_name: form.last_name,
        middle_name: form.middle_name || null,
        suffix: form.suffix || null,
        email: form.email,
        role: form.role,
        password: form.password,
        password_confirmation: form.password_confirmation,
      }, { headers: authHeaders() })
      toast.success('User created successfully.')
    }
    showModal.value = false
    fetchUsers()
  } catch (e) {
    const msg = e.response?.data?.message ?? 'Something went wrong. Please try again.'
    toast.error(msg)
  } finally {
    saving.value = false
  }
}

function destroyCropper() {
  if (cropperInstance) { cropperInstance.destroy(); cropperInstance = null }
}

function closePhotoModal() {
  photoModal.open = false
  destroyCropper()
}

async function onPhotoSelect(e) {
  const file = e.target.files[0]
  e.target.value = ''
  if (!file || !editTarget.value) return

  if (!file.type.startsWith('image/')) { toast.error('Please select a JPG or PNG image.'); return }
  if (file.size > 3 * 1024 * 1024) { toast.error('Image must be under 3 MB.'); return }

  const reader = new FileReader()
  reader.onload = async (ev) => {
    photoModal.imgSrc = ev.target.result
    photoModal.error  = ''
    photoModal.open   = true
    destroyCropper()
    await nextTick()
    if (cropperImgRef.value) {
      cropperInstance = new Cropper(cropperImgRef.value, {
        viewMode: 1, dragMode: 'move', aspectRatio: 1, autoCropArea: 0.85,
        guides: true, center: true, highlight: false, background: true,
        cropBoxMovable: true, cropBoxResizable: true, toggleDragModeOnDblclick: false,
      })
    }
  }
  reader.readAsDataURL(file)
}

async function saveCroppedPhoto() {
  if (!cropperInstance || !editTarget.value) return
  photoModal.saving = true
  photoModal.error  = ''
  try {
    const canvas = cropperInstance.getCroppedCanvas({ maxWidth: 800, maxHeight: 800, imageSmoothingEnabled: true, imageSmoothingQuality: 'high' })
    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.92))
    const fd = new FormData()
    fd.append('photo', blob, 'profile-photo.jpg')
    const { data } = await axios.post(`/api/admin/users/${editTarget.value.id}/photo`, fd, { headers: authHeaders() })
    editTarget.value.photo_url = data.photo_url
    const listed = users.value.find(u => u.id === editTarget.value.id)
    if (listed) listed.photo_url = data.photo_url
    const currentUser = JSON.parse(localStorage.getItem('auth_user') ?? '{}')
    if (currentUser.id === editTarget.value.id) {
      window.dispatchEvent(new CustomEvent('auth-avatar-updated'))
    }
    toast.success('Photo updated.')
    closePhotoModal()
  } catch (e) {
    photoModal.error = e.response?.data?.message ?? 'Failed to upload photo.'
  } finally {
    photoModal.saving = false
  }
}

function confirmDelete(u) { deleteTarget.value = u }

async function doDelete() {
  saving.value = true
  try {
    await axios.delete(`/api/admin/users/${deleteTarget.value.id}`, { headers: authHeaders() })
    deleteTarget.value = null
    toast.success('User deleted.')
    fetchUsers()
  } catch (e) {
    const msg = e.response?.data?.message ?? 'Failed to delete user.'
    toast.error(msg)
  } finally {
    saving.value = false
  }
}

// ── Helpers ───────────────────────────────────────────────────────────────────────
function initials(user) {
  if (typeof user === 'object' && user) {
    return ((user.first_name?.[0] ?? '') + (user.last_name?.[0] ?? '')).toUpperCase() || '?'
  }
  return String(user ?? '').split(' ').map(p => p[0]).slice(0, 2).join('').toUpperCase() || '?'
}

function avatarBg(role) {
  return {
    admin:      'bg-purple-100 text-purple-700',
    hrmpsb:     'bg-amber-100 text-amber-700',
    applicant:  'bg-gray-100 text-gray-600',
  }[role] ?? 'bg-gray-100 text-gray-600'
}

const roleVariant = (role) => ({ admin: 'default', hrmpsb: 'warning' })[role] ?? 'secondary'

const listName = (u) => `${u.last_name}, ${u.first_name}${u.middle_name ? ` ${u.middle_name.charAt(0).toUpperCase()}.` : ''}${u.suffix ? `, ${u.suffix}` : ''}`

const userActions = (u) => [
  { label: 'Edit', action: () => openEdit(u) },
  { label: 'Delete', danger: true, action: () => confirmDelete(u) },
]

function roleLabel(role) {
  return {
    applicant:  'Applicant',
    hrmpsb:     'HRMPSB',
    admin:      'Admin',
  }[role] ?? role
}

function roleDescription(role) {
  return {
    applicant:  'Can browse vacancies and submit applications.',
    hrmpsb:     'Access to the HRMPSB portal for evaluations and ratings. Designation assigned separately.',
    admin:      'Full system access including user management and audit logs.',
  }[role] ?? ''
}

onMounted(() => { fetchUsers(); fetchImisStaff() })
</script>
