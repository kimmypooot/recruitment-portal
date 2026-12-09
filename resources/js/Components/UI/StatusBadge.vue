<template>
  <BaseBadge :tone="tone" role="status" class="transition-all duration-300">{{ label }}</BaseBadge>
</template>

<script setup>
import { computed } from 'vue'
import BaseBadge from './BaseBadge.vue'
import { statusLabel, statusTone } from '@/config/statusConfig'

const props = defineProps({
  status: { type: String, default: 'draft' }
})

const label = computed(() => statusLabel(props.status))
const tone = computed(() => statusTone(props.status))
</script>
