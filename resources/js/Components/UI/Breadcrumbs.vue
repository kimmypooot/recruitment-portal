<template>
  <nav v-if="crumbs.length > 1" class="breadcrumbs flex items-center gap-1.5 text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-1.5" role="list">
      <li v-for="(crumb, index) in crumbs" :key="crumb.path || index" class="flex items-center gap-1.5">
        <!-- Separator -->
        <span v-if="index > 0" class="text-gray-300" aria-hidden="true">
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
          </svg>
        </span>

        <!-- Breadcrumb item -->
        <template v-if="crumb.path && index < crumbs.length - 1">
          <a :href="crumb.path"
            class="flex items-center gap-1.5 text-gray-500 hover:text-primary transition-colors"
            :aria-label="crumb.label">
            <component v-if="crumb.icon" :is="crumb.icon" class="w-3.5 h-3.5" />
            <span class="truncate max-w-[120px]">{{ crumb.label }}</span>
          </a>
        </template>

        <!-- Current page (last item) -->
        <template v-else>
          <span class="flex items-center gap-1.5 text-gray-900 font-medium"
            aria-current="page">
            <component v-if="crumb.icon" :is="crumb.icon" class="w-3.5 h-3.5 text-gray-400" />
            <span class="truncate max-w-[160px]">{{ crumb.label }}</span>
          </span>
        </template>
      </li>
    </ol>
  </nav>
</template>

<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import Icon from './Icon.vue'

const props = defineProps({
  items: {
    type: Array,
    default: () => [],
  },
  // Optional: custom home path
  homePath: { type: String, default: '/' },
  homeLabel: { type: String, default: 'Home' },
  homeIcon: { type: String, default: 'home' },
})

const crumbs = computed(() => {
  const base = [{
    label: props.homeLabel,
    path: props.homePath,
    icon: props.homeIcon,
  }]

  return base.concat(props.items.map(item => ({
    label: item.label,
    path: item.path,
    icon: item.icon,
  })))
})
</script>

<style scoped>
@reference "../../../css/app.css";

.breadcrumbs {
  @apply flex-wrap gap-1;
}

.breadcrumbs a {
  @apply whitespace-nowrap;
}

.breadcrumbs span[aria-current="page"] {
  @apply whitespace-nowrap;
}

/* Responsive truncation */
@media (max-width: 640px) {
  .breadcrumbs span.truncate {
    @apply max-w-[80px];
  }
}

/* Focus styles for accessibility */
.breadcrumbs a:focus-visible {
  @apply outline-none ring-2 ring-primary ring-offset-2 rounded;
}
</style>