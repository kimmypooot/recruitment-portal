<template>
  <RadioGroupRoot :model-value="modelValue" :orientation="orientation" @update:model-value="$emit('update:modelValue', $event)">
    <slot />
  </RadioGroupRoot>
</template>

<script setup>
/**
 * Shared radio group, built on reka-ui's RadioGroup (shadcn-vue's base): arrow
 * keys move between choices. Put BaseRadioItem inside, usually within a
 * <label> so the text is clickable too.
 */
import { RadioGroupRoot } from 'reka-ui'

defineProps({
  modelValue: { type: [String, Number, Boolean], default: '' },
  orientation: { type: String, default: undefined },
})
defineEmits(['update:modelValue'])
</script>
