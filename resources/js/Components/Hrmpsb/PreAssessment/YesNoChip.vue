<template>
  <BaseBadge :variant="value === true ? 'success' : value === false ? 'danger' : 'secondary'">
    {{ value === true ? yes : value === false ? no : '—' }}
  </BaseBadge>
</template>

<script setup>
import BaseBadge from '@/Components/UI/BaseBadge.vue'

defineProps({
  // `null` must stay null: a plain Boolean prop would turn a missing value into false.
  value: { type: Boolean, default: null },
  yes: { type: String, required: true },
  no: { type: String, required: true },
})
</script>
