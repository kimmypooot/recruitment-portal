<template>
  <component :is="notification.url ? 'button' : 'div'" :type="notification.url ? 'button' : undefined"
    class="flex w-full items-start gap-3 p-3 text-left"
    :class="[notification.url ? 'cursor-pointer hover:bg-gray-50 focus-visible:bg-gray-50 focus-visible:outline-none' : '', !notification.read_at ? 'bg-primary/5' : '']"
    @click="notification.url && $emit('open', notification)">
    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="notification.read_at ? 'bg-transparent' : 'bg-primary'" :aria-label="notification.read_at ? undefined : 'Unread'"></span>
    <span class="min-w-0 flex-1">
      <span class="mb-1 flex items-center justify-between gap-2">
        <BaseBadge :tone="kinds[notification.kind]?.tone ?? 'gray'" class="!text-[9px]">{{ kinds[notification.kind]?.label ?? 'Notice' }}</BaseBadge>
        <span class="shrink-0 text-[10px] text-gray-500">{{ formatted }}</span>
      </span>
      <span class="block text-xs text-gray-800">{{ notification.data.message }}</span>
    </span>
  </component>
</template>

<script setup>
import { computed } from 'vue'
import BaseBadge from './BaseBadge.vue'

const props = defineProps({ notification: { type: Object, required: true } })
defineEmits(['open'])

const kinds = {
  status: { label: 'Status update', tone: 'primary' },
  schedule: { label: 'Schedule', tone: 'orange' },
  appointment: { label: 'Appointment', tone: 'green' },
  application: { label: 'Application', tone: 'sky' },
}

const formatted = computed(() => new Date(props.notification.created_at)
  .toLocaleString('en-PH', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }))
</script>
