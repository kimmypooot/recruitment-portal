<template>
  <div class="flex items-center gap-3">
    <BaseAvatar :src="user?.photo_url ?? ''" :initials="initials" />
    <div>
      <div class="font-medium text-gray-900">{{ name ?? user?.full_name }}</div>
      <div class="text-xs text-gray-500">{{ user?.email }}</div>
    </div>
  </div>
</template>

<script setup>
import BaseAvatar from '@/Components/UI/BaseAvatar.vue'
import { computed } from 'vue'

// `name` overrides how it is written, e.g. surname first.
const props = defineProps({ user: { type: Object, default: null }, name: { type: String, default: null } })
const initials = computed(() => (`${props.user?.first_name?.[0] ?? ''}${props.user?.last_name?.[0] ?? ''}` || (props.name?.[0] ?? '')).toUpperCase())
</script>
