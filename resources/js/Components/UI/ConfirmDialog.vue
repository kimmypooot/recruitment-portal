<template>
  <AlertDialogRoot :open="state.show">
    <AlertDialogPortal>
      <AlertDialogOverlay class="dialog-overlay fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/50">
        <AlertDialogContent class="dialog-content relative w-full max-w-md rounded-xl border border-gray-200 bg-white p-6 shadow-lg"
          @escape-key-down.prevent="state.alert ? onConfirm() : onCancel()">
          <div class="flex gap-4">
            <div :class="iconBgClass" class="w-10 h-10 shrink-0 rounded-full flex items-center justify-center">
              <svg class="w-5 h-5" :class="iconColorClass" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" :d="iconPath"/>
              </svg>
            </div>
            <div>
              <AlertDialogTitle class="text-base font-semibold text-gray-900">{{ state.title }}</AlertDialogTitle>
              <AlertDialogDescription class="mt-1 text-sm text-gray-500">{{ state.message }}</AlertDialogDescription>
            </div>
          </div>
          <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <BaseButton v-if="!state.alert" variant="secondary" @click="onCancel">{{ state.cancelText }}</BaseButton>
            <BaseButton :variant="state.variant === 'danger' ? 'danger' : 'primary'" :loading="state.loading" @click="onConfirm">
              {{ state.confirmText }}
            </BaseButton>
          </div>
        </AlertDialogContent>
      </AlertDialogOverlay>
    </AlertDialogPortal>
  </AlertDialogRoot>
</template>

<script setup>
import BaseButton from '@/Components/UI/BaseButton.vue'
import { computed } from 'vue'
import { AlertDialogContent, AlertDialogDescription, AlertDialogOverlay, AlertDialogPortal, AlertDialogRoot, AlertDialogTitle } from 'reka-ui'
import { useConfirm } from '@/composables/useConfirm'
const { state, onConfirm, onCancel } = useConfirm()

const iconMap = {
  warning: { path: 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z', bg: 'bg-red-50', color: 'text-red-500' },
  danger: { path: 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z', bg: 'bg-red-50', color: 'text-red-500' },
  info: { path: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z', bg: 'bg-blue-50', color: 'text-blue-500' },
  logout: { path: 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1', bg: 'bg-red-50', color: 'text-red-500' },
  success: { path: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', bg: 'bg-green-50', color: 'text-green-600' },
  delete: { path: 'M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16', bg: 'bg-red-50', color: 'text-red-500' },
}

const iconPath = computed(() => iconMap[state.iconType]?.path ?? iconMap.warning.path)
const iconBgClass = computed(() => iconMap[state.iconType]?.bg ?? 'bg-red-50')
const iconColorClass = computed(() => iconMap[state.iconType]?.color ?? 'text-red-500')
</script>
