<template>
  <DialogRoot :open="show" @update:open="(open) => !open && emit('close')">
    <DialogPortal>
      <DialogOverlay class="dialog-overlay fixed inset-0 z-50 bg-black/50" :class="mobileOnly ? 'lg:hidden' : ''" />
      <DialogContent :aria-describedby="undefined" v-bind="$attrs"
        class="sheet-content fixed inset-y-0 z-50 flex w-full flex-col overflow-hidden shadow-lg"
        :class="[side === 'left' ? 'sheet-left left-0' : 'right-0', panelClass || (side === 'left' ? 'border-r border-gray-200 bg-white' : 'border-l border-gray-200 bg-white'), maxWidth, mobileOnly ? 'lg:hidden' : '']">
        <DialogTitle class="sr-only">{{ title }}</DialogTitle>
        <slot />
      </DialogContent>
    </DialogPortal>
  </DialogRoot>
</template>

<script setup>
// shadcn-vue's Sheet: a dialog that slides in from the right, or from the left (a menu on small screens).
import { DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui'

defineOptions({ inheritAttrs: false })
defineProps({
  show:       { type: Boolean, required: true },
  title:      { type: String, required: true },
  maxWidth:   { type: String, default: 'max-w-md' },
  side:       { type: String, default: 'right' }, // right | left
  panelClass: { type: String, default: '' }, // replaces the white panel colours and border
  mobileOnly: { type: Boolean, default: false }, // hidden from the lg breakpoint up
})
const emit = defineEmits(['close'])
</script>
