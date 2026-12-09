<template>
  <!-- Large screens: a fixed sidebar that the menu button collapses. -->
  <aside
    class="fixed inset-y-0 left-0 z-50 hidden w-64 flex-col bg-primary text-white transition-transform duration-200 lg:flex"
    :class="collapsed ? 'lg:-translate-x-full' : 'lg:translate-x-0'">
    <slot />
  </aside>

  <!-- Small screens: the same content in a sheet that slides in from the left. -->
  <BaseSheet :show="open" side="left" mobile-only title="Navigation" max-width="max-w-[16rem]"
    panel-class="bg-primary text-white" class="z-[70]" @close="$emit('close')">
    <slot />
  </BaseSheet>
</template>

<script setup>
/**
 * The portal's navigation sidebar. The layout puts its logo, links and footer
 * in the slot once; this shows it as a fixed sidebar on large screens and as a
 * BaseSheet on small ones, and closes the sheet if the window grows past the
 * breakpoint so it never traps focus behind the desktop layout.
 */
import { onBeforeUnmount, onMounted } from 'vue'
import BaseSheet from './BaseSheet.vue'

defineProps({
  open: { type: Boolean, default: false },
  collapsed: { type: Boolean, default: false },
})
const emit = defineEmits(['close'])

const wide = typeof window !== 'undefined' ? window.matchMedia('(min-width: 1024px)') : null
const onChange = (e) => { if (e.matches) emit('close') }
onMounted(() => wide?.addEventListener('change', onChange))
onBeforeUnmount(() => wide?.removeEventListener('change', onChange))
</script>
