<template>
  <span class="relative inline-flex shrink-0 select-none items-center justify-center overflow-hidden rounded-full font-semibold"
    :class="[sizes[size] ?? sizes.md, tones[tone] ?? tones.neutral]" :aria-busy="loading || undefined">
    <span v-if="showInitials" aria-hidden="true">{{ initials }}</span>
    <span v-if="loading" class="absolute inset-0 flex items-center justify-center" role="status" aria-label="Loading photo">
      <span class="h-1/2 w-1/2 animate-spin rounded-full border-2" :class="spinners[tone] ?? spinners.neutral"></span>
    </span>
    <img v-if="src && !failed" :src="src" alt="" class="absolute inset-0 h-full w-full object-cover transition-opacity duration-300"
      :class="loaded && !blank ? 'opacity-100' : 'opacity-0'" @load="onLoad" @error="failed = true" />
  </span>
</template>

<script setup>
/**
 * A profile picture: a spinner while the image loads, then the picture fades in;
 * the person's initials show when there is no photo, it fails to load, or the
 * server sent its one-pixel blank (the portal's way of saying "no photo").
 */
import { computed, ref, watch } from 'vue'

const props = defineProps({
  src: { type: String, default: '' },
  initials: { type: String, default: '' },
  size: { type: String, default: 'md' }, // xs | sm | md | lg
  tone: { type: String, default: 'neutral' }, // neutral | primary
})

const sizes = { xs: 'h-6 w-6 text-[10px]', sm: 'h-8 w-8 text-xs', md: 'h-9 w-9 text-xs', lg: 'h-12 w-12 text-base' }
const tones = { neutral: 'bg-gray-100 text-gray-600', primary: 'bg-primary text-white' }
const spinners = { neutral: 'border-gray-300 border-t-primary', primary: 'border-white/30 border-t-white' }

const loaded = ref(false)
const failed = ref(false)
const blank = ref(false)

watch(() => props.src, () => { loaded.value = false; failed.value = false; blank.value = false })

function onLoad(e) {
  blank.value = e.target.naturalWidth === 1 && e.target.naturalHeight === 1
  loaded.value = true
}

const loading = computed(() => !!props.src && !loaded.value && !failed.value)
const showInitials = computed(() => !props.src || failed.value || blank.value)
</script>
