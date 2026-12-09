<template>
  <div class="toggle-chip-group" :role="role" :aria-label="label">
    <label v-if="label" class="block text-sm font-medium text-gray-700 mb-1.5">
      {{ label }}
      <span v-if="required" class="text-red-500 ml-0.5" aria-hidden="true">*</span>
    </label>

    <div class="flex items-center gap-2" :role="role === 'radiogroup' ? 'radiogroup' : undefined" :aria-label="label">
      <button
        v-for="(option, index) in options"
        :key="option.value"
        type="button"
        @click="selectOption(option.value)"
        @keydown="handleKeydown($event, option.value)"
        class="toggle-chip px-4 py-2 text-sm font-semibold rounded-lg border-2 transition-all focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2"
        :class="[
          selectedValue === option.value
            ? 'bg-primary border-primary text-white shadow-md'
            : 'bg-white border-gray-300 text-gray-700 hover:border-primary hover:bg-primary-50',
          disabled ? 'opacity-50 cursor-not-allowed' : '',
        ]"
        :disabled="disabled"
        :aria-pressed="selectedValue === option.value"
        :aria-label="option.label"
        tabindex="0"
        role="radio"
        :aria-checked="selectedValue === option.value">
        {{ option.label }}
      </button>
    </div>

    <p v-if="errorMessage" class="mt-1.5 text-xs text-red-600" role="alert">{{ errorMessage }}</p>
    <p v-else-if="hint" class="mt-1.5 text-xs text-gray-500">{{ hint }}</p>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  label: { type: String, default: '' },
  options: {
    type: Array,
    required: true,
    validator: (arr) => arr.every(o => typeof o === 'object' && 'value' in o && 'label' in o),
  },
  modelValue: { required: true },
  required: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  hint: { type: String, default: '' },
  errorMessage: { type: String, default: '' },
  role: { type: String, default: 'radiogroup' },
})

const emit = defineEmits(['update:modelValue'])

const selectedValue = computed({
  get: () => props.modelValue,
  set: (val) => emit('update:modelValue', val),
})

function selectOption(value) {
  if (props.disabled) return
  selectedValue.value = value
}

function handleKeydown(event, value) {
  if (props.disabled) return
  const optionValues = props.options.map(o => o.value)
  const currentIndex = optionValues.indexOf(props.modelValue)

  if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
    event.preventDefault()
    const nextIndex = (currentIndex + 1) % optionValues.length
    selectedValue.value = optionValues[nextIndex]
  } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
    event.preventDefault()
    const prevIndex = (currentIndex - 1 + optionValues.length) % optionValues.length
    selectedValue.value = optionValues[prevIndex]
  } else if (event.key === 'Home') {
    event.preventDefault()
    selectedValue.value = optionValues[0]
  } else if (event.key === 'End') {
    event.preventDefault()
    selectedValue.value = optionValues[optionValues.length - 1]
  }
}
</script>

<style scoped>
@reference "../../../css/app.css";

.toggle-chip-group {
  @apply w-full;
}

.toggle-chip {
  @apply min-w-[100px] whitespace-nowrap;
}

/* Focus styles for accessibility */
.toggle-chip:focus-visible {
  @apply outline-none ring-2 ring-primary ring-offset-2;
}

/* Reduced motion */
@media (prefers-reduced-motion: reduce) {
  .toggle-chip {
    @apply transition-none;
  }
}
</style>