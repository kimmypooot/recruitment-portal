<template>
  <DropdownMenuRoot v-model:open="open">
    <DropdownMenuTrigger as-child>
      <slot name="trigger" :open="open" />
    </DropdownMenuTrigger>
    <DropdownMenuPortal>
      <DropdownMenuContent :align="align" :side-offset="4" :collision-padding="8"
        class="z-50 max-h-[var(--reka-dropdown-menu-content-available-height)] overflow-y-auto rounded-xl border border-gray-200 bg-white py-1 shadow-lg outline-none data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95"
        :class="width">
        <slot />
      </DropdownMenuContent>
    </DropdownMenuPortal>
  </DropdownMenuRoot>
</template>

<script setup>
/**
 * Shared dropdown menu, built on reka-ui's DropdownMenu (shadcn-vue's base):
 * arrow-key navigation, Escape and outside click to close, and it flips to
 * stay on screen. Put the button in the #trigger slot and BaseMenuItem rows
 * in the default slot.
 */
import { ref } from 'vue'
import { DropdownMenuContent, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui'

defineProps({
  align: { type: String, default: 'end' },
  width: { type: String, default: 'w-48' },
})

const open = ref(false)
</script>
