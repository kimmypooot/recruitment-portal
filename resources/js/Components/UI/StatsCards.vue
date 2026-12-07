<template>
  <div class="grid grid-cols-2 md:grid-cols-4 gap-4 w-full">
    <StatCard title="Total" :value="stats?.total || 0" icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" color="blue" />
    <StatCard title="Success" :value="stats?.by_status?.success || 0" icon="M5 13l4 4L19 7" color="green" />
    <StatCard title="Failed" :value="stats?.by_status?.failed || 0" icon="M6 18L18 6M6 6l12 12" color="red" />
    <StatCard title="Skipped" :value="stats?.by_status?.skipped || 0" icon="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" color="amber" />
  </div>
</template>

<script setup>
import StatCard from './StatCard.vue'
defineProps({
  stats: { type: Object, default: () => ({}) },
})
</script>