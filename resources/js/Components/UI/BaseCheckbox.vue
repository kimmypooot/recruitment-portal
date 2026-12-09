<template>
  <CheckboxRoot v-bind="$attrs" :model-value="modelValue" :disabled="disabled" @update:model-value="$emit('update:modelValue', $event)"
    class="inline-flex h-4 w-4 shrink-0 cursor-pointer items-center justify-center rounded border border-gray-300 bg-white text-white outline-none transition-colors focus-visible:ring-[3px] focus-visible:ring-primary/30 disabled:cursor-not-allowed disabled:opacity-50 data-[state=checked]:border-primary data-[state=checked]:bg-primary data-[state=indeterminate]:border-primary data-[state=indeterminate]:bg-primary">
    <CheckboxIndicator class="flex items-center justify-center">
      <Icon :name="modelValue === 'indeterminate' ? 'minus' : 'check'" :size="3" />
    </CheckboxIndicator>
  </CheckboxRoot>
</template>

<script setup>
/**
 * Shared checkbox, built on reka-ui's Checkbox (shadcn-vue's base). v-model is
 * true or false; pass 'indeterminate' as the value for a partly selected
 * "select all". Attributes (id, aria-label, @click) go to the box itself.
 */
import { CheckboxIndicator, CheckboxRoot } from 'reka-ui'
import Icon from './Icon.vue'

defineProps({
  modelValue: { type: [Boolean, String], default: false },
  disabled: { type: Boolean, default: false },
})
defineEmits(['update:modelValue'])
// The box may render beside a hidden form input, so pass attributes on by hand.
defineOptions({ inheritAttrs: false })
</script>
