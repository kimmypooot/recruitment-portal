<template>
  <div class="flex flex-col gap-1.5" style="min-width:150px">
    <span class="inline-flex items-center gap-1 text-[10px] font-medium text-gray-500">
      <span class="inline-block h-1.5 w-1.5 rounded-full" :class="hasFile ? 'bg-green-500' : 'bg-gray-300'"></span>
      {{ hasFile ? 'Uploaded by applicant' : 'Not uploaded' }}
    </span>
    <select :value="status === null ? '' : String(status)" :disabled="readonly" aria-label="Submission status"
      @change="$emit('update:status', $event.target.value === '' ? null : $event.target.value === 'true')"
      class="w-full rounded-md border px-1.5 py-1 pr-7 text-xs disabled:cursor-not-allowed disabled:opacity-60"
      :class="status === true ? 'border-green-300 bg-green-50 text-green-700'
            : status === false ? 'border-red-300 bg-red-50 text-red-600'
            : 'border-gray-200 bg-white text-gray-500'">
      <option value="">— Status —</option>
      <option value="true">Submitted</option>
      <option value="false">Not Submitted</option>
    </select>
    <textarea :value="remarks" :readonly="readonly" rows="2" placeholder="Remarks…" aria-label="Remarks"
      @input="$emit('update:remarks', $event.target.value)"
      class="w-full resize-none rounded-md border border-gray-200 bg-white px-1.5 py-1 text-xs read-only:cursor-default read-only:opacity-60"></textarea>
  </div>
</template>

<script setup>
defineProps({
  hasFile: { type: Boolean, default: false },
  status: { type: Boolean, default: null },
  remarks: { type: String, default: '' },
  readonly: { type: Boolean, default: false },
})
defineEmits(['update:status', 'update:remarks'])
</script>
