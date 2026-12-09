<template>
  <div v-if="authorized">
    <a href="#main-content"
      class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[9999] focus:px-4 focus:py-2 focus:bg-primary focus:text-white focus:rounded-lg focus:text-sm focus:font-semibold focus:outline-none">
      Skip to content
    </a>

  <div class="min-h-screen bg-gray-100 transition-all duration-500" :class="sidebarCollapsed ? '' : 'lg:pl-64'">

    <!-- Sidebar — always fixed (never scrolls with content) -->
    <aside
      :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', sidebarCollapsed ? 'lg:-translate-x-full' : 'lg:translate-x-0']"
      class="fixed inset-y-0 left-0 z-50 w-64 text-white flex flex-col transition-transform duration-200 bg-primary">

      <!-- Logo -->
      <div class="flex items-center gap-3 px-5 py-5 border-b border-white/10">
        <div class="w-9 h-9 rounded-xl bg-white keep-white flex items-center justify-center flex-shrink-0 p-1">
          <img src="/images/csc-logo.png" alt="CSC Logo" class="h-full w-full object-contain"
            onerror="this.style.display='none';this.nextElementSibling.style.display='flex'" />
          <svg class="w-5 h-5 text-primary hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
          </svg>
        </div>
        <div class="leading-tight">
          <p class="text-sm font-bold text-white">CSC RO VIII</p>
          <p class="text-xs text-white/60">HRMPSB Portal</p>
        </div>
      </div>

      <!-- Navigation -->
      <nav class="sidebar-nav flex-1 px-3 py-4 overflow-y-auto space-y-4">
        <div v-for="group in navGroups" :key="group.label">
          <p class="text-[10px] font-bold text-white/40 uppercase tracking-widest px-3 mb-1.5">
            {{ group.label }}
          </p>
          <div class="space-y-0.5">
            <template v-for="item in group.items" :key="item.href">
              <Link
                v-if="!itemLockInfo(item.href).locked"
                :href="item.href"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors"
                :class="isActive(item.href)
                  ? 'bg-white/15 text-white'
                  : 'text-white/75 hover:bg-white/10 hover:text-white'">
                <Icon :name="item.icon" size="4" class="flex-shrink-0" />
                {{ item.label }}
                <span v-if="item.badge" class="ml-auto min-w-5 rounded-full bg-accent px-1.5 py-0.5 text-center text-[10px] font-bold leading-none text-white keep-white"
                  :aria-label="`${item.badge} new`">{{ item.badge }}</span>
              </Link>
              <span v-else
                class="group relative flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-white/25 cursor-not-allowed select-none"
                @mouseenter="showTooltip($event, itemLockInfo(item.href).reason)"
                @mouseleave="hideTooltip">
                <Icon :name="item.icon" size="4" class="flex-shrink-0" />
                <span class="flex-1 truncate">{{ item.label }}</span>
                <Icon name="lock" size="3" class="text-white/20 shrink-0" />
              </span>
            </template>
          </div>
        </div>
      </nav>

      <!-- Footer -->
      <div class="px-3 py-4 border-t border-white/10">
        <button @click="showApplicantSwitch = true" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-white/80 hover:bg-white/10 hover:text-white transition-colors mb-1">
          <Icon name="document" size="4" class="flex-shrink-0" />
          My Applications
        </button>
        <button v-if="canSwitchToAdmin" @click="showWorkspaceSwitch = true" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-white/80 hover:bg-white/10 hover:text-white transition-colors mb-1">
          <Icon name="shield" size="4" class="flex-shrink-0" />
          Switch to Admin
        </button>
        <button @click="logout" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-white/80 hover:bg-white/10 hover:text-white transition-colors">
          <Icon name="logout" size="4" class="flex-shrink-0" />
          Sign out
        </button>
      </div>
    </aside>

    <!-- Backdrop (mobile) -->
    <div
      v-if="sidebarOpen"
      @click="sidebarOpen = false"
      class="fixed inset-0 z-40 bg-black/50 lg:hidden" />

    <!-- Main content -->
    <div class="flex flex-col min-w-0 min-h-screen">

      <!-- Top bar — sticky so it stays visible while scrolling -->
      <header class="sticky top-0 z-40 bg-white border-b border-gray-200 px-4 sm:px-6 h-16 flex items-center justify-between flex-shrink-0">
        <div class="flex min-w-0 items-center gap-3">
          <button @click="toggleSidebar" aria-label="Toggle sidebar" class="p-2 rounded-lg text-gray-500 hover:bg-gray-100">
            <Icon name="menu" class="w-5 h-5" />
          </button>
          <h1 class="truncate text-base font-semibold text-gray-900" :title="props2.title">{{ props2.title }}</h1>
        </div>

        <div class="flex items-center gap-2">
        <SearchTrigger />
        <ThemeToggle />
        <div class="relative" ref="dropdownRef">
          <button @click="dropdownOpen = !dropdownOpen" aria-label="User menu"
            class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-gray-100 transition-colors">
            <div class="relative w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 overflow-hidden bg-primary">
              <div v-if="avatarLoading" class="absolute inset-0 flex items-center justify-center">
                <div class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>
              </div>
              <span v-if="avatarError">{{ auth.userInitial }}</span>
              <img v-if="auth.token" :src="`/profile/photo?token=${auth.token}&_=${avatarVersion}`"
                class="absolute inset-0 w-full h-full object-cover transition-opacity duration-300"
                :class="avatarLoaded ? 'opacity-100' : 'opacity-0'"
                @load="e => { if (e.target.naturalWidth === 1 && e.target.naturalHeight === 1) { avatarLoading = false; avatarError = true } else { avatarLoaded = true; avatarLoading = false; avatarError = false } }"
                @error="e => { e.target.style.display = 'none'; avatarLoading = false; avatarError = true }"
                alt="" />
            </div>
            <div class="hidden sm:block text-left">
              <p class="text-sm font-semibold text-gray-800 leading-none">{{ auth.fullName }}</p>
              <p class="text-xs text-gray-500 mt-0.5">HRMPSB</p>
            </div>
            <Icon name="chevronDown" class="w-4 h-4 text-gray-400 hidden sm:block transition-transform flex-shrink-0"
              :class="dropdownOpen ? 'rotate-180' : ''" />
          </button>

          <Transition
            enter-active-class="transition ease-out duration-100"
            enter-from-class="opacity-0 scale-95"
            enter-to-class="opacity-100 scale-100"
            leave-active-class="transition ease-in duration-75"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95">
            <div v-if="dropdownOpen"
              class="absolute right-0 mt-1 w-48 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-50">
              <div v-if="auth.imisUrl" class="py-1 border-b border-gray-100">
                <a :href="auth.imisUrl"
                  class="flex items-center gap-2.5 w-full px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                  <Icon name="arrowLeft" size="4" class="flex-shrink-0" />
                  Back to IMIS
                </a>
              </div>
              <div class="py-1">
                <button @click="logout"
                  class="flex items-center gap-2.5 w-full px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
                  <Icon name="logout" size="4" class="flex-shrink-0" />
                  Sign out
                </button>
              </div>
            </div>
          </Transition>
        </div>
        </div>
      </header>

      <main id="main-content" class="table-grid flex-1 p-4 sm:p-6" tabindex="-1">
        <div class="mx-auto w-full max-w-7xl rise-in">
          <Breadcrumbs :items="breadcrumbs" />
          <slot />
        </div>
      </main>

      <AppFooter />

    </div>

    <!-- Logout confirmation modal -->
    <BaseModal :show="showLogoutModal" title="Sign out" max-width="max-w-sm" @close="showLogoutModal = false">
      <div class="text-center">
          <div class="w-12 h-12 rounded-full bg-red-50 flex items-center justify-center mx-auto mb-4">
            <Icon name="logout" class="w-6 h-6 text-red-500" />
          </div>
          <h3 class="text-base font-semibold text-gray-900 mb-1">Sign out</h3>
          <p class="text-sm text-gray-500 mb-6">Are you sure you want to sign out of your account?</p>
          <div class="flex gap-3">
            <BaseButton variant="secondary" @click="showLogoutModal = false"
              class="flex-1">
              Cancel
            </BaseButton>
            <BaseButton variant="danger" @click="confirmLogout"
              class="flex-1">
              Sign out
            </BaseButton>
          </div>
      </div>
    </BaseModal>

    <WorkspaceSwitcher :show="showWorkspaceSwitch" target="admin" />
    <WorkspaceSwitcher :show="showApplicantSwitch" target="applicant" />

    <!-- Sign-out preload overlay -->
    <AuthSplashOverlay :visible="showSignOutPreload" title="Signing Out" subtitle="See you next time!" />

    <Teleport to="body">
      <div v-if="tooltip.visible"
        class="fixed z-[9999] px-2.5 py-1.5 bg-gray-900 text-white text-[10px] leading-tight rounded-lg shadow-xl pointer-events-none whitespace-nowrap"
        :style="{ top: tooltip.y + 'px', left: tooltip.x + 'px', transform: 'translateY(-50%)' }">
        {{ tooltip.text }}
      </div>
    </Teleport>

  </div>
  </div>

  <div v-else class="min-h-screen flex items-center justify-center bg-gray-100">
    <div class="w-10 h-10 border-4 border-gray-200 border-t-primary rounded-full animate-spin"></div>
  </div>
</template>

<script setup>
import BaseButton from '@/Components/UI/BaseButton.vue'
import { ref, computed, watch, provide, onMounted, onBeforeUnmount } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import BaseModal from '@/Components/UI/BaseModal.vue'
import Icon from '@/Components/UI/Icon.vue'
import SearchTrigger from '@/Components/UI/SearchTrigger.vue'
import ThemeToggle from '@/Components/UI/ThemeToggle.vue'
import AppFooter from '@/Components/UI/AppFooter.vue'
import WorkspaceSwitcher from '@/Components/UI/WorkspaceSwitcher.vue'
import AuthSplashOverlay from '@/Components/UI/AuthSplashOverlay.vue'
import Breadcrumbs from '@/Components/UI/Breadcrumbs.vue'
import { useAuthStore } from '@/stores/auth'
import { useIdleTimer } from '@/composables/useIdleTimer'
import { navigateTo } from '@/utils/navigate'

useIdleTimer()

const auth = useAuthStore()

const props2 = defineProps({
  title:     { type: String, default: 'HRMPSB' },
  vacancyId: { type: Number, default: null },
})

const sidebarOpen       = ref(false)
const sidebarCollapsed  = ref(localStorage.getItem('sidebar_collapsed') === 'true')
provide('sidebarCollapsed', sidebarCollapsed)
const dropdownOpen      = ref(false)
const dropdownRef       = ref(null)
const showLogoutModal     = ref(false)
const showWorkspaceSwitch = ref(false)
const showApplicantSwitch = ref(false)
const showSignOutPreload  = ref(false)
const stages           = ref(null)
const myRole           = ref(null)
const page             = usePage()
const avatarLoaded     = ref(false)
const avatarLoading    = ref(true)
const avatarError      = ref(false)
const avatarVersion    = ref(Date.now())
watch(() => auth.token, (token) => {
  if (token) { avatarLoading.value = true; avatarLoaded.value = false; avatarError.value = false }
})
function refreshAvatar() {
  avatarVersion.value = Date.now()
  avatarLoading.value = true
  avatarLoaded.value  = false
  avatarError.value   = false
}
const authorized       = ref(false)
const tooltip          = ref({ visible: false, x: 0, y: 0, text: '' })

const stageReasons = {
  pre_assessment_exists:   'Complete Pre-Assessment first',
  qs_exists:               'Complete QS Screening first',
  qs_locked:               'Lock QS Screening results first',
  twe_exists:              'Complete TWE first',
  cbwe_exists:             'Complete CBWE first',
  cbwe_locked:             'Lock CBWE ratings first',
  bei_scheduled:           'Schedule BEI first',
  bei_locked:              'Lock BEI ratings first',
  eopt_exists:             'Complete EOPT first',
  background_check_locked: 'Lock Background Check first',
  deliberation_done:       'Complete Deliberation first',
}

const requiredStage = {
  '/hrmpsb/pre-assessment/':        { flag: 'pre_assessment_exists',      reason: stageReasons.pre_assessment_exists },
  '/hrmpsb/qs-evaluation/':         { flag: 'pre_assessment_exists',      reason: stageReasons.pre_assessment_exists },
  '/hrmpsb/qs-results/':            { flag: 'pre_assessment_exists',      reason: stageReasons.pre_assessment_exists },
  '/hrmpsb/exam-schedule/':         { flag: 'qs_locked',                  reason: stageReasons.qs_locked },
  '/hrmpsb/exam-results/':          { flag: 'qs_locked',                  reason: stageReasons.qs_locked },
  '/hrmpsb/bei-schedule/':          { flag: 'cbwe_locked',                reason: stageReasons.cbwe_locked },
  '/hrmpsb/cbwe-rating/':           { flag: 'twe_exists',                 reason: stageReasons.twe_exists },
  '/hrmpsb/bei-rating/':            { flag: 'bei_scheduled',              reason: stageReasons.bei_scheduled },
  '/hrmpsb/eopt/':                  { flag: 'bei_locked',                 reason: stageReasons.bei_locked },
  '/hrmpsb/background-check/':      { flag: 'eopt_exists',                reason: stageReasons.eopt_exists },
  '/hrmpsb/deliberation/':          { flag: 'background_check_locked',    reason: stageReasons.background_check_locked },
  '/hrmpsb/applicants/':            { flag: null,                         reason: null },
}

const canSchedule = computed(() => {
  const role = auth.user?.role
  if (role === 'admin') return true
  if (myRole.value && ['secretariat', 'hr-chief'].includes(myRole.value.hrmpsb_role)) return true
  return false
})

const canSwitchToAdmin = computed(() => {
  const role = auth.user?.role
  if (role === 'admin') return true
  return canSchedule.value
})

const canViewAaDecisions = computed(() => {
  const role = auth.user?.role
  if (role === 'admin') return true
  return ['secretariat', 'hr-chief'].includes(myRole.value?.hrmpsb_role)
})

const canViewEopt = computed(() => {
  const role = auth.user?.role
  if (role === 'admin') return true
  if (myRole.value) return true
  return false
})

function toggleSidebar() {
  if (window.innerWidth >= 1024) {
    sidebarCollapsed.value = !sidebarCollapsed.value
    localStorage.setItem('sidebar_collapsed', sidebarCollapsed.value)
  } else {
    sidebarOpen.value = !sidebarOpen.value
  }
}

function handleClickOutside(e) {
  if (dropdownRef.value && !dropdownRef.value.contains(e.target)) {
    dropdownOpen.value = false
  }
}

function handleKeydown(e) {
  if (e.key === 'Escape') {
    dropdownOpen.value = false
    showLogoutModal.value = false
    showWorkspaceSwitch.value = false
  }
}

// HRMPSB pages are open to 'admin' and any 'hrmpsb' user (unlike /admin,
// which additionally requires a secretariat/hr-chief designation). Everyone
// else — including applicants — is redirected before any content renders.
onMounted(async () => {
  auth.refreshFromStorage()
  auth.syncImisUrl()
  document.addEventListener('click', handleClickOutside)
  document.addEventListener('keydown', handleKeydown)
  window.addEventListener('auth-avatar-updated', refreshAvatar)

  if (!auth.token) {
    navigateTo('/login')
    return
  }

  const role = auth.user?.role

  if (role !== 'admin' && role !== 'hrmpsb') {
    navigateTo(role === 'applicant' ? '/applicant/dashboard' : '/login')
    return
  }

  authorized.value = true
  loadNewAppointments()

  try {
    const { data } = await axios.get('/api/hrmpsb/my-role', {
      headers: { Authorization: `Bearer ${auth.token}` }
    })
    myRole.value = data.composition
  } catch {
    // Board role not available — proceed with system role only
  }

  if (props2.vacancyId) {
    loadStages()
  }
})

// Appointments this person has not opened yet; opening AA Decisions clears them.
const newAppointments = ref(0)
async function loadNewAppointments() {
  const config = { headers: { Authorization: `Bearer ${auth.token}` } }
  try {
    if (window.location.pathname === '/hrmpsb/aa-decisions') {
      await axios.post('/api/notifications/mark-all-read', { appointments: true }, config)
      return
    }
    const { data } = await axios.get('/api/notifications', config)
    newAppointments.value = data.notifications.filter(n => !n.read_at && n.data.action === 'appointed').length
  } catch {
    // The badge is a hint only.
  }
}

async function loadStages() {
  try {
    const { data } = await axios.get('/api/hrmpsb/pipeline-stages', {
      params: { vacancy_ids: [props2.vacancyId] },
      headers: { Authorization: `Bearer ${auth.token}` },
    })
    stages.value = data[props2.vacancyId] ?? null
  } catch {
    stages.value = null
  }
}

function showTooltip(e, text) {
  const rect = e.currentTarget.getBoundingClientRect()
  tooltip.value = {
    visible: true,
    x: rect.right + 10,
    y: rect.top + rect.height / 2,
    text,
  }
}

function hideTooltip() {
  tooltip.value.visible = false
}

function itemLockInfo(href) {
  if (!stages.value) return { locked: false, reason: null }
  for (const [path, rule] of Object.entries(requiredStage)) {
    if (href.startsWith(path)) {
      if (rule.flag && !stages.value[rule.flag]) {
        return { locked: true, reason: rule.reason }
      }
      return { locked: false, reason: null }
    }
  }
  return { locked: false, reason: null }
}

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside)
  document.removeEventListener('keydown', handleKeydown)
  window.removeEventListener('auth-avatar-updated', refreshAvatar)
})

const navGroups = computed(() => {
  const groups = [
    {
      label: 'Overview',
      items: [
        {
          label: 'My Assignments',
          href:  '/hrmpsb/dashboard',
          icon:  'grid',
        },
        ...(canViewAaDecisions.value
          ? [{
              label: 'AA Decisions',
              href:  '/hrmpsb/aa-decisions',
              icon:  'check',
              badge: newAppointments.value,
            }]
          : []),
      ],
    },
  ]

  if (props2.vacancyId) {
    const v = props2.vacancyId
    groups[0].items.unshift({
      label: 'Pipeline Board',
      href:  `/hrmpsb/pipeline/${v}`,
      icon:  'grid',
    })
    groups[0].items.push({
      label: 'Applicants & Documents',
      href:  `/hrmpsb/applicants/${v}`,
      icon:  'document',
    })
    groups.push(
      {
        label: 'Screening',
        items: [
          {
            label: 'Pre-Assessment',
            href:  `/hrmpsb/pre-assessment/${v}`,
            icon:  'document',
          },
          {
            label: 'QS Evaluation',
            href:  `/hrmpsb/qs-evaluation/${v}`,
            icon:  'check',
          },
          {
            label: 'QS Results',
            href:  `/hrmpsb/qs-results/${v}`,
            icon:  'grid',
          },
        ],
      },
      {
        label: 'TWE (Written Exam)',
        items: (() => {
          const tweItems = []
          if (canSchedule.value) {
            tweItems.push({
              label: 'TWE Scheduler',
              href:  `/hrmpsb/exam-schedule/${v}?exam_type=TWE`,
              icon:  'calendar',
            })
          }
          tweItems.push(          {
            label: 'TWE Results',
            href:  `/hrmpsb/exam-results/${v}?exam_type=TWE`,
            icon:  'document',
          })
          return tweItems
        })(),
      },
      {
        label: 'CBWE',
        items: [
          {
            label: 'CBWE Rating',
            href:  `/hrmpsb/cbwe-rating/${v}`,
            icon:  'star',
          },
        ],
      },
      {
        label: 'Interview',
        items: (() => {
          const interviewItems = []
          if (canSchedule.value) {
            interviewItems.push({
              label: 'BEI Scheduler',
              href:  `/hrmpsb/bei-schedule/${v}`,
              icon:  'calendar',
            })
          }
          interviewItems.push(          {
            label: 'BEI Rating',
            href:  `/hrmpsb/bei-rating/${v}`,
            icon:  'star',
          })
          if (canViewEopt.value) {
            interviewItems.push({
              label: 'EOPT Assessment',
              href:  `/hrmpsb/eopt/${v}`,
              icon:  'shield',
            })
          }
          return interviewItems
        })(),
      },
      {
        label: 'Background Check',
        items: [
          {
            label: 'Background Investigation',
            href:  `/hrmpsb/background-check/${v}`,
            icon:  'shield',
          },
        ],
      },
      {
        label: 'Decision',
        items: [
          {
            label: 'Deliberation',
            href:  `/hrmpsb/deliberation/${v}`,
            icon:  'user',
          },
        ],
      }
    )
  }

  return groups
})

// Breadcrumbs based on current route
const breadcrumbs = computed(() => {
  const url = page.url
  const items = []

  // HRMPSB Dashboard
  if (url === '/hrmpsb/dashboard') {
    return []
  }

  // Vacancy-specific pages
  const vacancyMatch = url.match(/\/hrmpsb\/([^/]+)\/(\d+)/)
  if (vacancyMatch) {
    const [, stage, vacancyId] = vacancyMatch
    const stageLabels = {
      'pipeline': 'Pipeline Board',
      'pre-assessment': 'Pre-Assessment',
      'qs-evaluation': 'QS Evaluation',
      'qs-results': 'QS Results',
      'exam-schedule': 'Exam Scheduler',
      'exam-results': 'Exam Results',
      'cbwe-rating': 'CBWE Rating',
      'bei-schedule': 'BEI Scheduler',
      'bei-rating': 'BEI Rating',
      'eopt': 'EOPT Assessment',
      'background-check': 'Background Check',
      'deliberation': 'Deliberation',
      'applicants': 'Applicants & Documents',
    }
    const stageLabel = stageLabels[stage] || stage

    items.push(
      { label: 'Dashboard', path: '/hrmpsb/dashboard' },
      { label: [stages.value?.position_title ?? 'Vacancy', stages.value?.plantilla_no].filter(Boolean).join(' · '), path: `/hrmpsb/applicants/${vacancyId}` },
      { label: stageLabel, path: url }
    )
    return items
  }

  // AA Decisions
  if (url === '/hrmpsb/aa-decisions') {
    items.push({ label: 'Dashboard', path: '/hrmpsb/dashboard' })
    items.push({ label: 'AA Decisions', path: url })
    return items
  }

  return items
})

function isActive(href) {
  return page.url.startsWith(href)
}

function logout() {
  sidebarOpen.value = false
  dropdownOpen.value = false
  showLogoutModal.value = true
}

async function confirmLogout() {
  showLogoutModal.value    = false
  showSignOutPreload.value = true

  await Promise.allSettled([
    axios.post('/api/logout', {}, { headers: { Authorization: `Bearer ${auth.token}` } }),
    new Promise(r => setTimeout(r, 900)),
  ])

  auth.clear()
  navigateTo('/login')
}
</script>

<style scoped>
.sidebar-nav::-webkit-scrollbar { width: 5px; }
.sidebar-nav::-webkit-scrollbar-track { background: transparent; }
.sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.15); border-radius: 3px; }
.sidebar-nav::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.25); }
.sidebar-nav { scrollbar-width: thin; scrollbar-color: rgba(255,255,255,0.15) transparent; }
</style>
