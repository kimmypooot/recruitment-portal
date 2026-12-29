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
          <div class="flex flex-wrap gap-2">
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

  <!-- Download Requirements Modal -->
  <BaseModal v-if="showDownloadModal" title="Download Requirements" @close="showDownloadModal = false" max-width="max-w-md">
    <div class="p-6 space-y-4">
      <p class="text-sm text-gray-500">{{ selectionCount }} applicant{{ selectionCount !== 1 ? 's' : '' }} selected.</p>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">Document Type <span class="text-red-500">*</span></label>
        <BaseRadioGroup v-model="downloadForm.type" class="space-y-2">
          <label v-for="opt in downloadOptions" :key="opt.value"
            class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg border cursor-pointer transition-colors"
            :class="downloadForm.type === opt.value ? 'border-primary bg-primary/5' : 'border-gray-200 hover:border-gray-300'">
            <BaseRadioItem :value="opt.value" />
            <div>
              <p class="text-sm font-medium text-gray-800">{{ opt.label }}</p>
              <p v-if="opt.hint" class="text-xs text-gray-500 mt-0.5">{{ opt.hint }}</p>
            </div>
          </label>
        </BaseRadioGroup>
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
import BaseRadioGroup from '@/Components/UI/BaseRadioGroup.vue'
import BaseRadioItem from '@/Components/UI/BaseRadioItem.vue'
import BaseButton from '@/Components/UI/BaseButton.vue'
import { computed, ref } from 'vue'
import BaseModal from '@/Components/UI/BaseModal.vue'
import { useBulkActionsStore } from '@/stores/bulkActions'

const store = useBulkActionsStore()

const props = defineProps({
  vacancyId: { type: Number, required: true },
})

const showDownloadModal = ref(false)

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

function clearSelection() {
  store.clearSelection()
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