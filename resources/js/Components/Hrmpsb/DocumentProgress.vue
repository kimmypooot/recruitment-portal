<template>
  <div class="flex items-center gap-1" title="Document completeness">
    <template v-for="(doc, key) in docTypes" :key="key">
      <span v-if="documents[key]"
        class="w-2 h-2 rounded-full bg-green-500 flex-shrink-0"
        :title="doc.full" />
      <span v-else
        class="w-2 h-2 rounded-full bg-gray-200 flex-shrink-0 border border-gray-300"
        :title="doc.full" />
    </template>
    <span class="text-[10px] font-semibold text-gray-600 ml-1">{{ completedCount }}/{{ totalCount }}</span>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  documents: { type: Object, default: () => ({}) },
})

const docTypes = {
  pds: { label: 'PDS', full: 'Personal Data Sheet x Work Experience Sheet' },
  tor: { label: 'TOR', full: 'Transcript of Records' },
  app_letter: { label: 'App Letter', full: 'Application Letter' },
  ipcr: { label: 'IPCR', full: 'Individual Performance Commitment Review' },
  coe: { label: 'COE', full: 'Certificate of Eligibility' },
}

const completedCount = computed(() => {
  let count = 0
  for (const key of Object.keys(docTypes)) {
    if (props.documents[key]) count++
  }
  return count
})

const totalCount = computed(() => {
  return Object.keys(docTypes).length
})
</script>

