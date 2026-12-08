<template>
  <DialogRoot :open="state.show" @update:open="(value) => !value && close()">
    <DialogPortal>
      <DialogOverlay class="dialog-overlay fixed inset-0 z-[9990] flex items-center justify-center bg-black/60" :class="full ? 'p-0' : 'p-4'">
        <DialogContent :aria-describedby="undefined"
          class="dialog-content flex w-full flex-col overflow-hidden border border-gray-200 bg-white shadow-lg"
          :class="full ? 'h-full max-w-none' : 'h-[90vh] max-w-4xl rounded-xl'">
          <header class="flex items-center gap-2 border-b border-gray-200 px-4 py-3">
            <DialogTitle class="min-w-0 flex-1 truncate text-sm font-semibold text-gray-900">{{ state.title }}</DialogTitle>
            <BaseButton variant="secondary" size="sm" :aria-pressed="full" @click="full = !full">
              {{ full ? 'Exit full screen' : 'Full screen' }}
            </BaseButton>
            <BaseButton variant="secondary" size="sm" @click="close">Close</BaseButton>
          </header>
          <div class="flex min-h-0 flex-1 items-center justify-center bg-gray-100">
            <p v-if="state.loading" role="status" class="text-sm text-gray-600">Loading document…</p>
            <p v-else-if="state.error" role="alert" class="px-6 text-center text-sm text-red-600">{{ state.error }}</p>
            <img v-else-if="state.isImage" :src="state.src" :alt="state.title" class="max-h-full max-w-full object-contain" />
            <iframe v-else-if="state.src" :src="state.src" :title="state.title" class="h-full w-full border-0"></iframe>
          </div>
        </DialogContent>
      </DialogOverlay>
    </DialogPortal>
  </DialogRoot>
</template>

<script setup>
import { ref, watch } from 'vue'
import { DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui'
import BaseButton from '@/Components/UI/BaseButton.vue'
import { useDocumentViewer } from '@/composables/useDocumentViewer'

const { state, close } = useDocumentViewer()
const full = ref(false)
watch(() => state.show, (show) => { if (!show) full.value = false })
</script>
