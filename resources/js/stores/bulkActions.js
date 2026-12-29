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

  async function bulkDownloadRequirements(vacancyId, applicationIds, documentType) {
    operationInProgress.value = true
    operationProgress.value = 0
    operationStatus.value = 'Preparing download'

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
    bulkDownloadRequirements,

    // Computed
    hasSelection,
    selectionCount,
  }
})