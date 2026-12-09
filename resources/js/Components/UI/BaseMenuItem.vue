<template>
  <DropdownMenuItem :as="as" :disabled="disabled"
    class="flex w-full cursor-pointer select-none items-center gap-2.5 px-4 py-2 text-left text-sm outline-none transition-colors data-[disabled]:cursor-not-allowed data-[disabled]:opacity-40"
    :class="danger ? 'text-red-600 data-[highlighted]:bg-red-50' : 'text-gray-700 data-[highlighted]:bg-gray-50'">
    <slot />
  </DropdownMenuItem>
</template>

<script setup>
/** A row in BaseMenu. Use as="a" with an href for links; listen to @select for actions. */
import { DropdownMenuItem } from 'reka-ui'

defineProps({
  as: { type: String, default: 'button' },
  disabled: { type: Boolean, default: false },
  danger: { type: Boolean, default: false },
})
</script>
