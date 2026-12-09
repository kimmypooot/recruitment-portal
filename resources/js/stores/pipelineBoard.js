import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'

export const usePipelineBoardStore = defineStore('pipelineBoard', () => {
  /* ── State ───────────────────────────────────────────────────────────────── */
  const vacancyId = ref(null)
  const vacancy = ref(null)
  const stages = ref([])
  const stageFlags = ref({})
  const applicants = ref([])
  const user = ref(null)
  const loading = ref(false)
  const error = ref(null)
  const filters = ref({
    search: '',
    status: '',
    stage: '',
    hasConflict: false,
  })
  const columnOrder = ref([])
  const selectedApplicantIds = ref([])

  /* ── Persistence ─────────────────────────────────────────────────────────── */
  function loadPersistedColumnOrder() {
    try {
      const stored = localStorage.getItem('pipelineBoard:columnOrder')
      if (stored) {
        columnOrder.value = JSON.parse(stored)
      }
    } catch {
      columnOrder.value = []
    }
  }

  function persistColumnOrder() {
    localStorage.setItem('pipelineBoard:columnOrder', JSON.stringify(columnOrder.value))
  }

  /* ── Computed ────────────────────────────────────────────────────────────── */
  const columns = computed(() => {
    const baseColumns = stages.value.map((stage, idx) => ({
      key: stage.key,
      label: stage.label,
      short: stage.short,
      order: columnOrder.value.includes(stage.key)
        ? columnOrder.value.indexOf(stage.key)
        : idx,
      flagKey: stage.key.replace('-', '_'),
      isAccessible: isStageAccessible(stage.key),
    }))

    // Sort by persisted order
    return [...baseColumns].sort((a, b) => a.order - b.order)
  })

  const applicantsByStage = computed(() => {
    const grouped = {}
    columns.value.forEach(col => {
      grouped[col.key] = []
    })

    applicants.value.forEach(app => {
      // Determine current stage for this applicant
      const currentStage = determineApplicantStage(app)
      if (grouped[currentStage]) {
        grouped[currentStage].push(app)
      } else if (grouped[columns.value[0]?.key]) {
        grouped[columns.value[0].key].push(app)
      }
    })

    return grouped
  })

  const filteredApplicants = computed(() => {
    let result = applicants.value

    if (filters.value.search) {
      const search = filters.value.search.toLowerCase()
      result = result.filter(app =>
        app.anonymized_name?.toLowerCase().includes(search) ||
        app.name?.toLowerCase().includes(search) ||
        app.token?.toLowerCase().includes(search)
      )
    }

    if (filters.value.status) {
      result = result.filter(app => app.status === filters.value.status)
    }

    if (filters.value.hasConflict) {
      result = result.filter(app => app.conflict_of_interest)
    }

    return result
  })

  const filteredApplicantsByStage = computed(() => {
    const grouped = {}
    columns.value.forEach(col => {
      grouped[col.key] = []
    })

    filteredApplicants.value.forEach(app => {
      const currentStage = determineApplicantStage(app)
      if (grouped[currentStage]) {
        grouped[currentStage].push(app)
      } else if (grouped[columns.value[0]?.key]) {
        grouped[columns.value[0].key].push(app)
      }
    })

    return grouped
  })

  const stageStats = computed(() => {
    const stats = {}
    columns.value.forEach(col => {
      const apps = filteredApplicantsByStage.value[col.key] || []
      stats[col.key] = {
        total: apps.length,
        passed: apps.filter(a => isStagePassed(col.key, a)).length,
        failed: apps.filter(a => isStageFailed(col.key, a)).length,
        pending: apps.filter(a => isStagePending(col.key, a)).length,
      }
    })
    return stats
  })

  /* ── Helpers ─────────────────────────────────────────────────────────────── */
  function determineApplicantStage(app) {
    const scores = app.scores || {}

    // Check from latest stage backwards
    const stageOrder = [
      'appointing-authority',
      'deliberation',
      'background',
      'eopt',
      'bei',
      'cbwe',
      'twe',
      'qs',
      'pre-assessment',
    ]

    for (const stageKey of stageOrder) {
      const stageData = scores[stageKey.replace('-', '_')]
      if (stageData && (stageData.exists || stageData.completed || stageData.locked || stageData.result)) {
        return stageKey
      }
    }

    // If no stage data, they're at pre-assessment
    return 'pre-assessment'
  }

  function isStageAccessible(stageKey) {
    const flags = stageFlags.value
    if (!flags) return true

    const prerequisites = {
      'pre-assessment': null,
      'qs': 'pre_assessment_exists',
      'twe': 'qs_locked',
      'cbwe': 'twe_exists',
      'bei': 'cbwe_locked',
      'eopt': 'bei_locked',
      'background': 'eopt_exists',
      'deliberation': 'background_check_locked',
      'appointing-authority': 'deliberation_exists',
    }

    const prereq = prerequisites[stageKey]
    if (!prereq) return true
    return !!flags[prereq]
  }

  function isStagePassed(stageKey, app) {
    const scores = app.scores || {}
    const stageData = scores[stageKey.replace('-', '_')]
    if (!stageData) return false

    switch (stageKey) {
      case 'qs':
        return stageData.my_evaluation?.overall_qualified === true || stageData.summary?.qualified_count > stageData.summary?.total_count / 2
      case 'twe':
        return stageData.result?.passed === true
      case 'cbwe':
        return stageData.my_rating?.average_score !== undefined || stageData.average_score !== undefined
      case 'bei':
        return stageData.my_rating?.total_rating !== undefined || stageData.average_rating !== undefined
      case 'eopt':
        return stageData.completed === true
      case 'background':
        return stageData.locked === true
      case 'deliberation':
        return stageData.result?.action === 'endorsed'
      case 'appointing-authority':
        return stageData.decision?.action === 'appointed'
      default:
        return stageData.completed === true
    }
  }

  function isStageFailed(stageKey, app) {
    const scores = app.scores || {}
    const stageData = scores[stageKey.replace('-', '_')]
    if (!stageData) return false

    switch (stageKey) {
      case 'qs':
        return stageData.my_evaluation?.overall_qualified === false && stageData.summary?.qualified_count <= stageData.summary?.total_count / 2
      case 'twe':
        return stageData.result?.passed === false
      case 'deliberation':
        return stageData.result?.action === 'not_recommended'
      case 'appointing-authority':
        return stageData.decision?.action === 'not_appointed'
      default:
        return false
    }
  }

  function isStagePending(stageKey, app) {
    const scores = app.scores || {}
    const stageData = scores[stageKey.replace('-', '_')]
    if (!stageData) return true

    // Has data but not passed/failed
    return !isStagePassed(stageKey, app) && !isStageFailed(stageKey, app)
  }

  /* ── Actions ─────────────────────────────────────────────────────────────── */
  async function load(vId) {
    if (!vId) return
    loading.value = true
    error.value = null
    vacancyId.value = vId

    try {
      const { data } = await api.get(`/hrmpsb/vacancies/${vId}/pipeline-full`)

      vacancy.value = data.vacancy
      stages.value = data.stages
      stageFlags.value = data.stage_flags
      applicants.value = data.applicants
      user.value = data.user

      // Initialize column order from stages if not persisted
      if (columnOrder.value.length === 0) {
        columnOrder.value = stages.value.map(s => s.key)
      }

      loadPersistedColumnOrder()
    } catch (e) {
      error.value = e.response?.data?.message ?? 'Failed to load pipeline data.'
      throw e
    } finally {
      loading.value = false
    }
  }

  async function moveApplicant(applicantId, fromStageKey, toStageKey) {
    // Optimistic update
    const applicant = applicants.value.find(a => a.id === applicantId)
    if (!applicant) return false

    try {
      // Call API to update applicant stage (new endpoint needed)
      await api.patch(`/hrmpsb/applications/${applicantId}/stage`, {
        from_stage: fromStageKey,
        to_stage: toStageKey,
      })

      // Refresh data
      await load(vacancyId.value)
      return true
    } catch (e) {
      error.value = e.response?.data?.message ?? 'Failed to move applicant.'
      // Revert optimistic update by reloading
      await load(vacancyId.value)
      return false
    }
  }

  function setFilters(newFilters) {
    filters.value = { ...filters.value, ...newFilters }
  }

  function clearFilters() {
    filters.value = {
      search: '',
      status: '',
      stage: '',
      hasConflict: false,
    }
  }

  function setColumnOrder(newOrder) {
    columnOrder.value = newOrder
    persistColumnOrder()
  }

  function reorderColumn(fromIndex, toIndex) {
    const newOrder = [...columnOrder.value]
    const [removed] = newOrder.splice(fromIndex, 1)
    newOrder.splice(toIndex, 0, removed)
    setColumnOrder(newOrder)
  }

  function toggleApplicantSelection(applicantId) {
    const idx = selectedApplicantIds.value.indexOf(applicantId)
    if (idx === -1) {
      selectedApplicantIds.value.push(applicantId)
    } else {
      selectedApplicantIds.value.splice(idx, 1)
    }
  }

  function selectAllApplicants(stageKey) {
    const apps = filteredApplicantsByStage.value[stageKey] || []
    selectedApplicantIds.value = apps.map(a => a.id)
  }

  function clearSelection() {
    selectedApplicantIds.value = []
  }

  function refresh() {
    if (vacancyId.value) {
      return load(vacancyId.value)
    }
  }

  /* ── Initialize ──────────────────────────────────────────────────────────── */
  loadPersistedColumnOrder()

  return {
    // State
    vacancyId,
    vacancy,
    stages,
    stageFlags,
    applicants,
    user,
    loading,
    error,
    filters,
    columnOrder,
    selectedApplicantIds,

    // Computed
    columns,
    applicantsByStage,
    filteredApplicants,
    filteredApplicantsByStage,
    stageStats,

    // Actions
    load,
    moveApplicant,
    setFilters,
    clearFilters,
    setColumnOrder,
    reorderColumn,
    toggleApplicantSelection,
    selectAllApplicants,
    clearSelection,
    refresh,
    determineApplicantStage,
    isStageAccessible,
    isStagePassed,
    isStageFailed,
    isStagePending,
  }
})