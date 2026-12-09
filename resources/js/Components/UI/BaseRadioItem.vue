<template>
  <RadioGroupItem :value="value" :disabled="disabled"
    class="inline-flex h-4 w-4 shrink-0 cursor-pointer items-center justify-center rounded-full border border-gray-300 bg-white outline-none transition-colors focus-visible:ring-[3px] focus-visible:ring-primary/30 disabled:cursor-not-allowed disabled:opacity-50 data-[state=checked]:border-primary">
    <RadioGroupIndicator class="h-2 w-2 rounded-full bg-primary" />
  </RadioGroupItem>
</template>

<script setup>
/** One choice in a BaseRadioGroup. */
import { RadioGroupIndicator, RadioGroupItem } from 'reka-ui'

defineProps({
  value: { type: [String, Number, Boolean], required: true },
  disabled: { type: Boolean, default: false },
})
</script>
