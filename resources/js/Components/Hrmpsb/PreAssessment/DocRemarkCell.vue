<template>
  <div class="flex flex-col gap-1.5" style="min-width:150px">
    <span class="inline-flex items-center gap-1 text-[10px] font-medium text-gray-500">
      <span class="inline-block h-1.5 w-1.5 rounded-full" :class="hasFile ? 'bg-green-500' : 'bg-gray-300'"></span>
      {{ hasFile ? 'Uploaded by applicant' : 'Not uploaded' }}
    </span>
    <BaseSelect size="xs" :model-value="status === null ? '' : String(status)" :tone="status === true ? 'success' : status === false ? 'danger' : ''" :disabled="readonly" aria-label="Submission status" @update:model-value="$emit('update:status', $event === '' ? null : $event === 'true')">
      <option value="">— Status —</option>
      <option value="true">Submitted</option>
      <option value="false">Not Submitted</option>
    </BaseSelect>
    <textarea :value="remarks" :readonly="readonly" rows="2" placeholder="Remarks" aria-label="Remarks"
      @input="$emit('update:remarks', $event.target.value)"
      class="w-full resize-none rounded-md border border-gray-200 bg-white px-1.5 py-1 text-xs read-only:cursor-default read-only:opacity-60"></textarea>
  </div>
</template>

<script setup>
import BaseSelect from '@/Components/UI/BaseSelect.vue'
defineProps({
  hasFile: { type: Boolean, default: false },
  status: { type: Boolean, default: null },
  remarks: { type: String, default: '' },
  readonly: { type: Boolean, default: false },
})
defineEmits(['update:status', 'update:remarks'])
</script>
