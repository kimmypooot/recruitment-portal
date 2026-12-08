<template>
  <div class="flex items-center gap-3">
    <img v-if="user?.photo_url && !failed" :src="user.photo_url" alt="" @error="failed = true"
      class="h-9 w-9 shrink-0 rounded-full object-cover" />
    <span v-else aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-600">
      {{ initials }}
    </span>
    <div>
      <div class="font-medium text-gray-900">{{ name ?? user?.full_name }}</div>
      <div class="text-xs text-gray-500">{{ user?.email }}</div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'

// `name` overrides how it is written, e.g. surname first.
const props = defineProps({ user: { type: Object, default: null }, name: { type: String, default: null } })
const failed = ref(false)
watch(() => props.user?.photo_url, () => { failed.value = false })
const initials = computed(() => (`${props.user?.first_name?.[0] ?? ''}${props.user?.last_name?.[0] ?? ''}` || (props.name?.[0] ?? '')).toUpperCase())
</script>
