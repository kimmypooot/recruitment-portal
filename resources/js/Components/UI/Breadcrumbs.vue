<template>
  <nav v-if="items.length > 1" class="mb-4 text-sm" aria-label="Breadcrumb">
    <ol class="flex flex-wrap items-center gap-x-1.5 gap-y-1">
      <li v-for="(crumb, index) in items" :key="index" class="flex items-center gap-1.5">
        <Icon v-if="index > 0" name="chevronRight" class="w-4 h-4 text-gray-300" aria-hidden="true" />
        <Link v-if="index < items.length - 1" :href="crumb.path"
          class="rounded text-gray-500 hover:text-primary transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
          {{ crumb.label }}
        </Link>
        <span v-else class="font-medium text-gray-900" aria-current="page">{{ crumb.label }}</span>
      </li>
    </ol>
  </nav>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import Icon from './Icon.vue'

defineProps({
  items: { type: Array, default: () => [] },
})
</script>
