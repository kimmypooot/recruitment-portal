<template>
  <Toaster position="top-right" offset="68px" :theme="isDark ? 'dark' : 'light'" :duration="4000" rich-colors close-button expand />
</template>

<script setup>
// Sonner, the toast component shadcn-vue ships; toasts are raised through useToast().
import { Toaster } from 'vue-sonner'
import 'vue-sonner/style.css'
import { useTheme } from '@/composables/useTheme'

const { isDark } = useTheme()
</script>

<style>
/* Sonner sets its own font stack; the portal's font is Poppins. */
[data-sonner-toaster] { font-family: var(--font-sans); }
</style>
