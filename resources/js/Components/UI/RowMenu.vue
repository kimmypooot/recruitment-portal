<template>
  <DropdownMenuRoot>
    <DropdownMenuTrigger :aria-label="label"
      class="inline-flex h-8 w-8 items-center justify-center rounded-md text-gray-600 outline-none hover:bg-gray-100 focus-visible:ring-[3px] focus-visible:ring-primary/50">
      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
        <circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" />
      </svg>
    </DropdownMenuTrigger>
    <DropdownMenuPortal>
      <DropdownMenuContent align="end" :side-offset="4" class="z-50 min-w-44 rounded-md border border-gray-200 bg-white p-1 shadow-md">
        <DropdownMenuItem v-for="item in items" :key="item.label" :disabled="item.disabled" :title="item.hint" @select="item.action()"
          class="cursor-pointer select-none rounded-sm px-2 py-1.5 text-sm outline-none data-[highlighted]:bg-gray-100 data-[disabled]:cursor-not-allowed data-[disabled]:opacity-40"
          :class="item.danger ? 'text-red-600' : 'text-gray-800'">
          {{ item.label }}
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenuPortal>
  </DropdownMenuRoot>
</template>

<script setup>
// shadcn-vue's DropdownMenu, for a table row's actions.
import { DropdownMenuContent, DropdownMenuItem, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui'

defineProps({
  label: { type: String, required: true },
  items: { type: Array, required: true }, // [{ label, action, danger?, disabled?, hint? }]
})
</script>
