<template>
  <DialogRoot :open="show" @update:open="(open) => !open && emit('close')">
    <DialogPortal>
      <DialogOverlay class="dialog-overlay fixed inset-0 z-50 bg-black/50" />
      <DialogContent :aria-describedby="undefined" v-bind="$attrs"
        class="sheet-content fixed inset-y-0 right-0 z-50 flex w-full flex-col overflow-hidden border-l border-gray-200 bg-white shadow-lg"
        :class="maxWidth">
        <DialogTitle class="sr-only">{{ title }}</DialogTitle>
        <slot />
      </DialogContent>
    </DialogPortal>
  </DialogRoot>
</template>

<script setup>
// shadcn-vue's Sheet: a dialog that slides in from the right.
import { DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui'

defineOptions({ inheritAttrs: false })
defineProps({
  show:     { type: Boolean, required: true },
  title:    { type: String, required: true },
  maxWidth: { type: String, default: 'max-w-md' },
})
const emit = defineEmits(['close'])
</script>
