<template>
  <span class="inline-flex items-center gap-1 px-2 py-1 rounded text-[10px] font-semibold"
    :class="[
      met === true ? 'bg-green-100 text-green-700' :
      met === false ? 'bg-red-100 text-red-700' :
      'bg-gray-100 text-gray-500'
    ]">
    <span v-if="met === true" class="w-2.5 h-2.5 flex items-center justify-center">
      <svg class="w-2 h-2 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
      </svg>
    </span>
    <span v-else-if="met === false" class="w-2.5 h-2.5 flex items-center justify-center">
      <svg class="w-2 h-2 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
      </svg>
    </span>
    <span v-else class="w-2.5 h-2.5 flex items-center justify-center">
      <svg class="w-2 h-2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.5"/>
      </svg>
    </span>
    {{ label }}
  </span>
</template>

<script setup>
const props = defineProps({
  label: { type: String, required: true },
  met: { type: [Boolean, null], default: null },
})
</script>

