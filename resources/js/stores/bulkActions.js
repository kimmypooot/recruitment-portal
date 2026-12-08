import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'

const toast = useToast()

export const useBulkActionsStore = defineStore('bulkActions', () => {
  /* ── State ───────────────────────────────────────────────────────────────── */
  const selectedIds = ref([])
  const operationInProgress = ref(false)
  const operationProgress = ref(0)
  const operationStatus = ref('')
  const lastOperation = ref(null)

  /* ── Actions ─────────────────────────────────────────────────────────────── */
  function toggleSelection(id) {
    const idx = selectedIds.value.indexOf(id)
    if (idx === -1) {
      selectedIds.value.push(id)
    } else {
      selectedIds.value.splice(idx, 1)
    }
  }

  function selectAll(ids) {
    selectedIds.value = [...ids]
  }

  function clearSelection() {
    selectedIds.value = []
  }

  function isSelected(id) {
    return selectedIds.value.includes(id)
  }

  async function bulkLockQS(vacancyId, applicationIds) {
    operationInProgress.value = true
    operationProgress.value = 0
    operationStatus.value = 'Locking QS evaluations...'

    try {
      const { data } = await api.post('/hrmpsb/bulk/lock-qs', {
        vacancy_id: vacancyId,
        application_ids: applicationIds,
      })

      operationProgress.value = 100
      operationStatus.value = 'Complete'
      lastOperation.value = { type: 'lock-qs', timestamp: Date.now(), result: data }

      toast.success(`${data.locked_count} QS evaluations locked successfully.`)
      return data
    } catch (e) {
      const msg = e.response?.data?.message ?? 'Failed to lock QS evaluations.'
      operationStatus.value = `Error: ${msg}`
      toast.error(msg)
      throw e
    } finally {
      operationInProgress.value = false
    }
  }

  async function bulkScheduleExam(vacancyId, applicationIds, examType, scheduleData) {
    operationInProgress.value = true
    operationProgress.value = 0
    operationStatus.value = `Scheduling ${examType}...`

    try {
      const { data } = await api.post('/hrmpsb/bulk/schedule-exam', {
        vacancy_id: vacancyId,
        application_ids: applicationIds,
        exam_type: examType,
        ...scheduleData,
      })

      operationProgress.value = 100
      operationStatus.value = 'Complete'
      lastOperation.value = { type: 'schedule-exam', timestamp: Date.now(), result: data }

      toast.success(`${data.scheduled_count} ${examType} schedules created.`)
      return data
    } catch (e) {
      const msg = e.response?.data?.message ?? `Failed to schedule ${examType}.`
      operationStatus.value = `Error: ${msg}`
      toast.error(msg)
      throw e
    } finally {
      operationInProgress.value = false
    }
  }

  async function bulkRemindEvaluators(vacancyId, applicationIds, stage) {
    operationInProgress.value = true
    operationProgress.value = 0
    operationStatus.value = 'Sending reminders...'

    try {
      const { data } = await api.post('/hrmpsb/bulk/remind', {
        vacancy_id: vacancyId,
        application_ids: applicationIds,
        stage,
      })

      operationProgress.value = 100
      operationStatus.value = 'Complete'
      lastOperation.value = { type: 'remind', timestamp: Date.now(), result: data }

      toast.success(`${data.sent_count} reminders sent.`)
      return data
    } catch (e) {
      const msg = e.response?.data?.message ?? 'Failed to send reminders.'
      operationStatus.value = `Error: ${msg}`
      toast.error(msg)
      throw e
    } finally {
      operationInProgress.value = false
    }
  }

  async function bulkExport(vacancyId, applicationIds, stage, format = 'csv') {
    operationInProgress.value = true
    operationProgress.value = 0
    operationStatus.value = `Exporting ${format.toUpperCase()}...`

    try {
      const response = await api.post(`/hrmpsb/bulk/export`, {
        vacancy_id: vacancyId,
        application_ids: applicationIds,
        stage,
        format,
      }, { responseType: 'blob' })

      operationProgress.value = 100
      operationStatus.value = 'Complete'

      // Download the file
      const disposition = response.headers['content-disposition'] ?? ''
      const match = disposition.match(/filename=(.+)/)
      const filename = match ? match[1] : `export-${stage}-${Date.now()}.${format}`

      const blob = new Blob([response.data], { type: getMimeType(format) })
      const url = URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = filename
      document.body.appendChild(a)
      a.click()
      document.body.removeChild(a)
      URL.revokeObjectURL(url)

      lastOperation.value = { type: 'export', timestamp: Date.now(), result: { filename } }
      toast.success('Export downloaded successfully.')

      return { filename }
    } catch (e) {
      const msg = e.response?.data?.message ?? 'Failed to export.'
      operationStatus.value = `Error: ${msg}`
      toast.error(msg)
      throw e
    } finally {
      operationInProgress.value = false
    }
  }

  async function bulkDownloadRequirements(vacancyId, applicationIds, documentType) {
    operationInProgress.value = true
    operationProgress.value = 0
    operationStatus.value = 'Preparing download...'

    try {
      const response = await api.post(`/hrmpsb/vacancies/${vacancyId}/download-requirements`, {
        application_ids: applicationIds,
        document_type: documentType,
      }, { responseType: 'blob' })

      operationProgress.value = 100
      operationStatus.value = 'Complete'

      const disposition = response.headers['content-disposition'] ?? ''
      const match = disposition.match(/filename=(.+)/)
      const filename = match ? match[1] : `requirements-${Date.now()}.zip`

      const blob = new Blob([response.data], { type: 'application/zip' })
      const url = URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = filename
      document.body.appendChild(a)
      a.click()
      document.body.removeChild(a)
      URL.revokeObjectURL(url)

      lastOperation.value = { type: 'download-requirements', timestamp: Date.now(), result: { filename } }
      toast.success('Requirements downloaded successfully.')

      return { filename }
    } catch (e) {
      const msg = e.response?.data?.message ?? 'Failed to download requirements.'
      operationStatus.value = `Error: ${msg}`
      toast.error(msg)
      throw e
    } finally {
      operationInProgress.value = false
    }
  }

  function getMimeType(format) {
    const types = {
      csv: 'text/csv',
      xlsx: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
      pdf: 'application/pdf',
    }
    return types[format] || 'application/octet-stream'
  }

  /* ── Computed ────────────────────────────────────────────────────────────── */
  const hasSelection = computed(() => selectedIds.value.length > 0)
  const selectionCount = computed(() => selectedIds.value.length)

  return {
    // State
    selectedIds,
    operationInProgress,
    operationProgress,
    operationStatus,
    lastOperation,

    // Actions
    toggleSelection,
    selectAll,
    clearSelection,
    isSelected,
    bulkLockQS,
    bulkScheduleExam,
    bulkRemindEvaluators,
    bulkExport,
    bulkDownloadRequirements,

    // Computed
    hasSelection,
    selectionCount,
  }
})