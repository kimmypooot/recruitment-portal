<template>
  <Transition
    enter-active-class="transition-all duration-200"
    enter-from-class="opacity-0 translate-y-2"
    enter-to-class="opacity-100 translate-y-0"
    leave-active-class="transition-all duration-150"
    leave-from-class="opacity-100 translate-y-0"
    leave-to-class="opacity-0 translate-y-2">
    <div v-if="hasSelection" class="bulk-toolbar fixed bottom-4 left-1/2 -translate-x-1/2 z-50 w-full max-w-4xl px-4" style="animation: slide-up 0.3s ease-out;">
      <div class="bg-white rounded-xl shadow-xl border border-gray-200 overflow-hidden">
        <!-- Header -->
        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-200 bg-gray-50">
          <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-primary flex items-center justify-center">
              <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
              </svg>
            </div>
            <div>
              <p class="text-sm font-semibold text-gray-900">Bulk Actions</p>
              <p class="text-xs text-gray-500">{{ selectionCount }} applicant{{ selectionCount !== 1 ? 's' : '' }} selected</p>
            </div>
          </div>
          <button @click="clearSelection"
            class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-600 transition-colors"
            aria-label="Clear selection">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
          </button>
        </div>

        <!-- Action Buttons -->
        <div class="p-4 space-y-3">
          <!-- Row 1: Lock/Unlock actions -->
          <div class="flex flex-wrap gap-2">
            <button v-if="canLockQS" @click="handleBulkLockQS" :disabled="operationInProgress"
              class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium rounded-lg transition-colors"
              :class="operationInProgress ? 'bg-gray-300 text-gray-500 cursor-not-allowed' : 'bg-amber-600 text-white hover:bg-amber-700'">
              <svg v-if="operationInProgress" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
              </svg>
              <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
              </svg>
              Lock QS Evaluations
            </button>

            <BaseButton v-if="canScheduleTWE" @click="showScheduleTWE = true" :disabled="!!(operationInProgress)">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
              </svg>
              Schedule TWE
            </BaseButton>

            <BaseButton v-if="canScheduleBEI" @click="showScheduleBEI = true" :disabled="!!(operationInProgress)">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
              </svg>
              Schedule BEI
            </BaseButton>
          </div>

          <!-- Row 2: Remind/Export -->
          <div class="flex flex-wrap gap-2">
            <button @click="handleBulkRemind" :disabled="operationInProgress"
              class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium rounded-lg transition-colors bg-gray-600 text-white hover:bg-gray-700 disabled:opacity-50">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
              </svg>
              Send Reminders
            </button>

            <BaseButton variant="success" @click="showExportModal = true" :disabled="!!(operationInProgress)">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
              </svg>
              Export Data
            </BaseButton>

            <button @click="showDownloadModal = true" :disabled="operationInProgress"
              class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium rounded-lg transition-colors bg-violet-600 text-white hover:bg-violet-700 disabled:opacity-50">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
              </svg>
              Download Requirements
            </button>
          </div>

          <!-- Progress bar during operation -->
          <div v-if="operationInProgress" class="pt-2 border-t border-gray-100">
            <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
              <span>{{ operationStatus }}</span>
              <span>{{ Math.round(operationProgress) }}%</span>
            </div>
            <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
              <div class="h-full bg-primary rounded-full transition-all duration-300"
                :style="{ width: operationProgress + '%' }"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </Transition>

  <!-- Schedule TWE Modal -->
  <BaseModal v-if="showScheduleTWE" title="Schedule TWE for Selected Applicants" @close="showScheduleTWE = false" max-width="max-w-md">
    <div class="p-6 space-y-4">
      <p class="text-sm text-gray-500">{{ selectionCount }} applicants will be scheduled.</p>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Exam Date <span class="text-red-500">*</span></label>
        <BaseDatePicker v-model="scheduleForm.date" required />
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Start Time <span class="text-red-500">*</span></label>
          <input type="time" v-model="scheduleForm.start_time" class="input w-full" required />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">End Time <span class="text-red-500">*</span></label>
          <input type="time" v-model="scheduleForm.end_time" class="input w-full" required />
        </div>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Venue</label>
        <input type="text" v-model="scheduleForm.venue" class="input w-full" placeholder="e.g., CSC RO VIII Conference Room" />
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Instructions</label>
        <textarea v-model="scheduleForm.instructions" rows="3" class="input w-full" placeholder="Special instructions for applicants"></textarea>
      </div>
      <div class="flex justify-end gap-3 pt-3 border-t border-gray-200">
        <BaseButton variant="secondary" @click="showScheduleTWE = false">Cancel</BaseButton>
        <BaseButton @click="confirmScheduleTWE" :disabled="!!(operationInProgress)">
          {{ operationInProgress ? 'Scheduling' : 'Schedule TWE' }}
        </BaseButton>
      </div>
    </div>
  </BaseModal>

  <!-- Schedule BEI Modal -->
  <BaseModal v-if="showScheduleBEI" title="Schedule BEI for Selected Applicants" @close="showScheduleBEI = false" max-width="max-w-md">
    <div class="p-6 space-y-4">
      <p class="text-sm text-gray-500">{{ selectionCount }} applicants will be scheduled.</p>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Interview Date <span class="text-red-500">*</span></label>
        <BaseDatePicker v-model="scheduleForm.date" required />
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Start Time <span class="text-red-500">*</span></label>
          <input type="time" v-model="scheduleForm.start_time" class="input w-full" required />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">End Time <span class="text-red-500">*</span></label>
          <input type="time" v-model="scheduleForm.end_time" class="input w-full" required />
        </div>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Venue</label>
        <input type="text" v-model="scheduleForm.venue" class="input w-full" placeholder="e.g., CSC RO VIII Interview Room" />
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Panel Members (comma-separated)</label>
        <input type="text" v-model="scheduleForm.panel_members" class="input w-full" placeholder="e.g., Juan Dela Cruz, Maria Santos" />
      </div>
      <div class="flex justify-end gap-3 pt-3 border-t border-gray-200">
        <BaseButton variant="secondary" @click="showScheduleBEI = false">Cancel</BaseButton>
        <BaseButton @click="confirmScheduleBEI" :disabled="!!(operationInProgress)">
          {{ operationInProgress ? 'Scheduling' : 'Schedule BEI' }}
        </BaseButton>
      </div>
    </div>
  </BaseModal>

  <!-- Export Modal -->
  <BaseModal v-if="showExportModal" title="Export Applicant Data" @close="showExportModal = false" max-width="max-w-md">
    <div class="p-6 space-y-4">
      <p class="text-sm text-gray-500">Export data for {{ selectionCount }} selected applicants.</p>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">Stage to Export <span class="text-red-500">*</span></label>
        <BaseSelect size="sm" v-model="exportForm.stage">
          <option value="qs">QS Evaluation</option>
          <option value="twe">TWE Results</option>
          <option value="cbwe">CBWE Ratings</option>
          <option value="bei">BEI Ratings</option>
          <option value="eopt">EOPT Results</option>
          <option value="background">Background Check</option>
          <option value="deliberation">Deliberation</option>
        </BaseSelect>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">Format <span class="text-red-500">*</span></label>
        <div class="space-y-2">
          <label v-for="fmt in exportFormats" :key="fmt.value"
            class="flex items-center gap-3 px-3 py-2 rounded-lg border cursor-pointer transition-colors"
            :class="exportForm.format === fmt.value ? 'border-primary bg-primary/5' : 'border-gray-200 hover:border-gray-300'">
            <input type="radio" v-model="exportForm.format" :value="fmt.value"
              class="w-4 h-4 text-primary border-gray-300 focus:ring-primary" />
            <span class="font-medium text-gray-800">{{ fmt.label }}</span>
          </label>
        </div>
      </div>
      <div class="flex justify-end gap-3 pt-3 border-t border-gray-200">
        <BaseButton variant="secondary" @click="showExportModal = false">Cancel</BaseButton>
        <BaseButton @click="confirmExport" :disabled="!!(operationInProgress)">
          {{ operationInProgress ? 'Exporting' : 'Export' }}
        </BaseButton>
      </div>
    </div>
  </BaseModal>

  <!-- Download Requirements Modal -->
  <BaseModal v-if="showDownloadModal" title="Download Requirements" @close="showDownloadModal = false" max-width="max-w-md">
    <div class="p-6 space-y-4">
      <p class="text-sm text-gray-500">{{ selectionCount }} applicant{{ selectionCount !== 1 ? 's' : '' }} selected.</p>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">Document Type <span class="text-red-500">*</span></label>
        <div class="space-y-2">
          <label v-for="opt in downloadOptions" :key="opt.value"
            class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg border cursor-pointer transition-colors"
            :class="downloadForm.type === opt.value ? 'border-primary bg-primary/5' : 'border-gray-200 hover:border-gray-300'">
            <input type="radio" v-model="downloadForm.type" :value="opt.value"
              class="w-4 h-4 text-primary border-gray-300 focus:ring-primary" />
            <div>
              <p class="text-sm font-medium text-gray-800">{{ opt.label }}</p>
              <p v-if="opt.hint" class="text-xs text-gray-500 mt-0.5">{{ opt.hint }}</p>
            </div>
          </label>
        </div>
      </div>
      <div class="flex justify-end gap-3 pt-3 border-t border-gray-200">
        <BaseButton variant="secondary" @click="showDownloadModal = false">Cancel</BaseButton>
        <BaseButton @click="confirmDownload" :disabled="!!(operationInProgress || !downloadForm.type)">
          {{ operationInProgress ? 'Downloading' : 'Download' }}
        </BaseButton>
      </div>
    </div>
  </BaseModal>
</template>

<script setup>
import BaseDatePicker from '@/Components/UI/BaseDatePicker.vue'
import BaseSelect from '@/Components/UI/BaseSelect.vue'
import BaseButton from '@/Components/UI/BaseButton.vue'
import { computed, ref } from 'vue'
import BaseModal from '@/Components/UI/BaseModal.vue'
import { useBulkActionsStore } from '@/stores/bulkActions'
import { useToast } from '@/composables/useToast'

const toast = useToast()
const store = useBulkActionsStore()

const props = defineProps({
  vacancyId: { type: Number, required: true },
  user: { type: Object, default: null },
  stageFlags: { type: Object, default: () => ({}) },
})

const showScheduleTWE = ref(false)
const showScheduleBEI = ref(false)
const showExportModal = ref(false)
const showDownloadModal = ref(false)

const scheduleForm = ref({
  date: '',
  start_time: '',
  end_time: '',
  venue: '',
  instructions: '',
  panel_members: '',
})

const exportForm = ref({
  stage: 'qs',
  format: 'csv',
})

const exportFormats = [
  { value: 'csv', label: 'CSV' },
  { value: 'xlsx', label: 'Excel (.xlsx)' },
  { value: 'pdf', label: 'PDF' },
]

const downloadForm = ref({
  type: '',
})

const downloadOptions = [
  { value: 'pds', label: 'Personal Data Sheet x Work Experience', hint: 'PDS with attached work experience records' },
  { value: 'app_letter', label: 'Application Letter', hint: null },
  { value: 'ipcr', label: 'IPCR', hint: 'Individual Performance Commitment Rating' },
  { value: 'coe', label: 'Certificate of Eligibility', hint: null },
  { value: 'tor', label: 'Transcript of Records (TOR)', hint: null },
  { value: 'all', label: 'All Requirements', hint: 'Download all available documents for each applicant' },
]

const operationInProgress = computed(() => store.operationInProgress)
const operationProgress = computed(() => store.operationProgress)
const operationStatus = computed(() => store.operationStatus)
const selectionCount = computed(() => store.selectionCount)
const hasSelection = computed(() => store.hasSelection)

const canLockQS = computed(() => {
  if (!props.user?.can_access_admin && !props.user?.is_secretariat) return false
  return props.stageFlags?.qs_exists && !props.stageFlags?.qs_locked
})

const canScheduleTWE = computed(() => {
  if (!props.user?.can_access_admin && !props.user?.is_secretariat && !props.user?.['hr-chief']) return false
  return props.stageFlags?.qs_locked
})

const canScheduleBEI = computed(() => {
  if (!props.user?.can_access_admin && !props.user?.is_secretariat && !props.user?.['hr-chief']) return false
  return props.stageFlags?.cbwe_locked
})

function clearSelection() {
  store.clearSelection()
}

async function handleBulkLockQS() {
  if (!store.hasSelection) return
  await store.bulkLockQS(props.vacancyId, store.selectedIds)
}

async function confirmScheduleTWE() {
  if (!store.hasSelection) return
  await store.bulkScheduleExam(props.vacancyId, store.selectedIds, 'TWE', scheduleForm.value)
  showScheduleTWE.value = false
}

async function confirmScheduleBEI() {
  if (!store.hasSelection) return
  await store.bulkScheduleExam(props.vacancyId, store.selectedIds, 'BEI', scheduleForm.value)
  showScheduleBEI.value = false
}

async function handleBulkRemind() {
  if (!store.hasSelection) return
  // Determine current stage from flags
  const stage = determineRemindStage()
  await store.bulkRemindEvaluators(props.vacancyId, store.selectedIds, stage)
}

function determineRemindStage() {
  const flags = props.stageFlags
  if (!flags?.qs_locked) return 'qs'
  if (!flags?.twe_exists) return 'twe'
  if (!flags?.cbwe_locked) return 'cbwe'
  if (!flags?.bei_locked) return 'bei'
  if (!flags?.eopt_exists) return 'eopt'
  if (!flags?.background_check_locked) return 'background'
  return 'deliberation'
}

async function confirmExport() {
  if (!store.hasSelection) return
  await store.bulkExport(props.vacancyId, store.selectedIds, exportForm.value.stage, exportForm.value.format)
  showExportModal.value = false
}

async function confirmDownload() {
  if (!store.hasSelection || !downloadForm.value.type) return
  await store.bulkDownloadRequirements(props.vacancyId, store.selectedIds, downloadForm.value.type)
  showDownloadModal.value = false
}
</script>

<style scoped>
@reference "../../../css/app.css";

.bulk-toolbar {
  animation: slide-up 0.3s ease-out;
}

@keyframes slide-up {
  from { opacity: 0; transform: translateX(-50%) translateY(20px); }
  to { opacity: 1; transform: translateX(-50%) translateY(0); }
}

/* Focus styles for accessibility */
button:focus-visible {
  @apply outline-none ring-2 ring-primary ring-offset-2;
}
</style>