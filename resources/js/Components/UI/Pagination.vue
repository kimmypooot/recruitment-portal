<template>
  <div
    v-if="lastPage > 1"
    class="mt-10 flex items-center justify-between flex-wrap gap-3"
  >
    <p class="text-sm text-gray-500">
      Showing
      <span class="font-medium text-gray-700">{{ from }}</span>–<span class="font-medium text-gray-700">{{ to }}</span>
      of <span class="font-medium text-gray-700">{{ total }}</span>
    </p>

    <PaginationRoot :page="currentPage" :total="lastPage" :items-per-page="1" :sibling-count="1" show-edges
      @update:page="$emit('page-change', $event)">
      <PaginationList v-slot="{ items }" class="flex items-center gap-1">
        <PaginationPrev aria-label="Previous page"
          class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
          <Icon name="chevronLeft" size="4" />
        </PaginationPrev>

        <template v-for="(item, i) in items" :key="i">
          <PaginationEllipsis v-if="item.type === 'ellipsis'" class="px-2 text-gray-500 text-sm" aria-hidden="true" />
          <PaginationListItem v-else :value="item.value" :aria-label="`Page ${item.value}`"
            class="w-9 h-9 rounded-lg text-sm font-medium transition-colors text-gray-700 hover:bg-gray-100 data-[selected]:bg-primary data-[selected]:text-white data-[selected]:shadow-xs">
            {{ item.value }}
          </PaginationListItem>
        </template>

        <PaginationNext aria-label="Next page"
          class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
          <Icon name="chevronRight" size="4" />
        </PaginationNext>
      </PaginationList>
    </PaginationRoot>
  </div>
</template>

<script setup>
import { PaginationEllipsis, PaginationList, PaginationListItem, PaginationNext, PaginationPrev, PaginationRoot } from 'reka-ui'
import Icon from './Icon.vue'

defineProps({
  currentPage: { type: Number, required: true },
  lastPage: { type: Number, required: true },
  total: { type: Number, default: 0 },
  from: { type: Number, default: 0 },
  to: { type: Number, default: 0 },
})

defineEmits(['page-change'])
</script>
