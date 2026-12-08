<template>
  <div class="relative inline-block">
    <button @click="show = !show"
      class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors bg-gray-100 text-gray-700 hover:bg-gray-200"
      :aria-expanded="show"
      :aria-haspopup="true">
      <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
      </svg>
      Export
      <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
      </svg>
    </button>

    <Transition
      enter-active-class="transition ease-out duration-100"
      enter-from-class="opacity-0 scale-95"
      enter-to-class="opacity-100 scale-100"
      leave-active-class="transition ease-in duration-75"
      leave-from-class="opacity-100 scale-100"
      leave-to-class="opacity-0 scale-95">
      <div v-if="show"
        class="absolute right-0 top-full mt-1 w-48 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-50"
        role="menu">
        <div class="px-3 py-2 border-b border-gray-100">
          <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Format</p>
        </div>
        <button v-for="fmt in formats" :key="fmt.value"
          @click="exportData(fmt.value)"
          :disabled="exporting"
          class="w-full flex items-center gap-2.5 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors disabled:opacity-50"
          role="menuitem">
          <component :is="fmt.icon" class="w-4 h-4 flex-shrink-0" />
          <span>{{ fmt.label }}</span>
          <span v-if="exporting && currentFormat === fmt.value" class="ml-auto">
            <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
          </span>
        </button>
        <div class="border-t border-gray-100 px-3 py-2">
          <button @click="exportAll"
            :disabled="exporting"
            class="w-full flex items-center gap-2.5 px-3 py-2 text-sm text-blue-600 hover:bg-blue-50 transition-colors disabled:opacity-50"
            role="menuitem">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
            </svg>
            All Formats (ZIP)
          </button>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  vacancyId: { type: Number, required: true },
  stage: { type: String, required: true },
  // Optional: custom filters to include in export
  filters: { type: Object, default: () => ({}) },
})

const emit = defineEmits(['export-start', 'export-complete', 'export-error'])

const show = ref(false)
const exporting = ref(false)
const currentFormat = ref(null)

const formats = [
  { value: 'csv', label: 'CSV', icon: 'FileText' },
  { value: 'xlsx', label: 'Excel (.xlsx)', icon: 'FileSpreadsheet' },
  { value: 'pdf', label: 'PDF', icon: 'FilePdf' },
]

// Close dropdown when clicking outside
function handleClickOutside(e) {
  if (show.value && !e.target.closest('.relative')) {
    show.value = false
  }
}

// Export data in specified format
async function exportData(format) {
  if (exporting.value) return

  exporting.value = true
  currentFormat.value = format
  show.value = false
  emit('export-start', format)

  try {
    const params = new URLSearchParams()
    params.set('format', format)
    Object.entries(props.filters).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        params.set(key, value)
      }
    })

    const response = await fetch(`/api/hrmpsb/vacancies/${props.vacancyId}/export/${props.stage}?${params}`, {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${localStorage.getItem('auth_token')}`,
        'Accept': 'application/json',
      },
    })

    if (!response.ok) {
      const error = await response.json().catch(() => ({ message: 'Export failed' }))
      throw new Error(error.message)
    }

    const blob = await response.blob()
    const disposition = response.headers.get('content-disposition')
    let filename = `export-${props.stage}-${new Date().toISOString().split('T')[0]}.${format}`

    if (disposition) {
      const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/)
      if (match) {
        filename = match[1].replace(/['"]/g, '')
      }
    }

    const url = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = filename
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
    window.URL.revokeObjectURL(url)

    emit('export-complete', { format, filename })
  } catch (e) {
    emit('export-error', e.message)
    console.error('Export failed:', e)
  } finally {
    exporting.value = false
    currentFormat.value = null
  }
}

// Export all formats as ZIP
async function exportAll() {
  if (exporting.value) return

  exporting.value = true
  show.value = false
  emit('export-start', 'zip')

  try {
    const params = new URLSearchParams()
    params.set('format', 'zip')
    Object.entries(props.filters).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        params.set(key, value)
      }
    })

    const response = await fetch(`/api/hrmpsb/vacancies/${props.vacancyId}/export/${props.stage}?${params}`, {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${localStorage.getItem('auth_token')}`,
        'Accept': 'application/zip',
      },
    })

    if (!response.ok) {
      throw new Error('Export failed')
    }

    const blob = await response.blob()
    const disposition = response.headers.get('content-disposition')
    let filename = `export-${props.stage}-all-${new Date().toISOString().split('T')[0]}.zip`

    if (disposition) {
      const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/)
      if (match) {
        filename = match[1].replace(/['"]/g, '')
      }
    }

    const url = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = filename
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
    window.URL.revokeObjectURL(url)

    emit('export-complete', { format: 'zip', filename })
  } catch (e) {
    emit('export-error', e.message)
    console.error('Export all failed:', e)
  } finally {
    exporting.value = false
  }
}

// Close on escape
function handleKeydown(e) {
  if (e.key === 'Escape') {
    show.value = false
  }
}
</script>

<style scoped>
@reference "../../../css/app.css";

/* Focus styles for accessibility */
button:focus-visible {
  @apply outline-none ring-2 ring-primary ring-offset-2;
}

/* Reduced motion */
@media (prefers-reduced-motion: reduce) {
  .absolute.right-0.top-full {
    @apply transition-none;
  }
}
</style>