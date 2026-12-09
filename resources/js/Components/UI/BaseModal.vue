<template>
  <DialogRoot :open="show" @update:open="(open) => !open && emit('close')">
    <DialogPortal>
      <DialogOverlay class="dialog-overlay fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
        <DialogContent :aria-describedby="undefined"
          class="dialog-content relative bg-white border border-gray-200 rounded-xl shadow-lg w-full"
          :class="[maxWidth, panelClass]"
          @interact-outside="(event) => !closeOnBackdrop && event.preventDefault()">
          <DialogTitle class="sr-only">{{ title || 'Dialog' }}</DialogTitle>
          <slot />
        </DialogContent>
      </DialogOverlay>
    </DialogPortal>
  </DialogRoot>
</template>

<script setup>
// shadcn-vue's Dialog: Reka handles focus trap, Escape, scroll lock and stacking.
import { DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui'

defineProps({
  show:            { type: Boolean, required: true },
  title:           { type: String, default: '' },
  maxWidth:        { type: String, default: 'max-w-md' },
  panelClass:      { type: String, default: 'p-6' },
  closeOnBackdrop: { type: Boolean, default: true },
})

const emit = defineEmits(['close'])
</script>
