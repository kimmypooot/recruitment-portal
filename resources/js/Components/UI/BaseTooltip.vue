<template>
  <TooltipProvider v-if="text" :delay-duration="delay">
    <TooltipRoot>
      <TooltipTrigger as-child v-bind="$attrs">
        <slot />
      </TooltipTrigger>
      <TooltipPortal>
        <TooltipContent :side="side" :side-offset="6" :collision-padding="8"
          class="z-[9999] max-w-64 rounded-lg bg-gray-900 px-2.5 py-1.5 text-xs leading-snug text-white shadow-xl data-[state=delayed-open]:animate-in data-[state=delayed-open]:fade-in-0 data-[state=delayed-open]:zoom-in-95">
          {{ text }}
        </TooltipContent>
      </TooltipPortal>
    </TooltipRoot>
  </TooltipProvider>
  <slot v-else />
</template>

<script setup>
/**
 * Shared tooltip, built on reka-ui's Tooltip (shadcn-vue's base). Wrap the one
 * element that should show it; with no text it renders the element untouched.
 * Shows on hover and keyboard focus. It does not open on touch and does not
 * fire on a disabled button: wrap the button in a span for that.
 */
import { TooltipContent, TooltipPortal, TooltipProvider, TooltipRoot, TooltipTrigger } from 'reka-ui'

defineOptions({ inheritAttrs: false })

defineProps({
  text: { type: String, default: '' },
  side: { type: String, default: 'top' },
  delay: { type: Number, default: 300 },
})
</script>
