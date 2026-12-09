<template>
  <TimeFieldRoot v-slot="{ segments }" :model-value="value" granularity="minute" hour-cycle="12" locale="en-PH"
    :disabled="disabled" :aria-label="label || 'Time'" :id="id"
    class="flex w-full items-center gap-0.5 rounded-md border bg-white px-3.5 py-2.5 text-sm text-gray-900 transition focus-within:border-primary focus-within:ring-[3px] focus-within:ring-primary/30 data-[disabled]:cursor-not-allowed data-[disabled]:bg-gray-50 data-[disabled]:text-gray-400"
    :class="invalid ? 'border-red-300' : 'border-gray-200'"
    @update:model-value="onUpdate">
    <template v-for="item in segments" :key="item.part">
      <TimeFieldInput v-if="item.part === 'literal'" :part="item.part" class="text-gray-400">{{ item.value }}</TimeFieldInput>
      <TimeFieldInput v-else :part="item.part"
        class="rounded px-0.5 outline-none focus:bg-primary focus:text-white data-[placeholder]:text-gray-400">{{ item.value }}</TimeFieldInput>
    </template>
  </TimeFieldRoot>
</template>

<script setup>
/**
 * Shared time field, built on reka-ui's TimeField (shadcn-vue's time input):
 * type or use the arrow keys on each part. v-model is 'HH:mm' (24-hour),
 * '' when empty, the same value a native time input gave.
 */
import { computed } from 'vue'
import { Time } from '@internationalized/date'
import { TimeFieldInput, TimeFieldRoot } from 'reka-ui'

const props = defineProps({
  modelValue: { type: String, default: '' },
  label: { type: String, default: '' },
  id: { type: String, default: null },
  disabled: { type: Boolean, default: false },
  invalid: { type: Boolean, default: false },
})
const emit = defineEmits(['update:modelValue'])

const value = computed(() => {
  const m = /^(\d{1,2}):(\d{2})/.exec(props.modelValue || '')
  return m ? new Time(Number(m[1]), Number(m[2])) : undefined
})

const pad = (n) => String(n).padStart(2, '0')
function onUpdate(t) {
  emit('update:modelValue', t ? `${pad(t.hour)}:${pad(t.minute)}` : '')
}
</script>
