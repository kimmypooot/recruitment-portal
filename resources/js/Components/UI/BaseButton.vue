<template>
  <component
    :is="tag"
    v-bind="linkProps"
    :type="tag === 'button' ? type : undefined"
    :disabled="tag === 'button' ? (disabled || loading) : undefined"
    :aria-disabled="disabled || loading ? 'true' : undefined"
    :class="classes"
  >
    <svg v-if="loading" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
    </svg>
    <slot v-else name="icon" />
    <slot />
  </component>
</template>

<script setup>
/**
 * Shared button primitive covering the variant/size combinations already
 * hand-rolled across Auth, Applicant, Admin and Hrmpsb pages (see
 * Login.vue / CompleteProfile.vue / Error.vue for the source patterns).
 *
 * Renders as an Inertia <Link> when `href` is given (for navigation that
 * should feel like a button), otherwise a native <button>.
 */
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
  variant: { type: String, default: 'primary' }, // primary | secondary | danger | success | warning | ghost
  size: { type: String, default: 'md' }, // sm | md | lg
  type: { type: String, default: 'button' }, // button | submit | reset (ignored when href is set)
  href: { type: String, default: null },
  disabled: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  block: { type: Boolean, default: false },
})

// Inertia's <Link> has no native disabled state — a disabled/loading link
// button renders as a plain <span> instead so it can't still be navigated.
const tag = computed(() => {
  if (!props.href) return 'button'
  return props.disabled || props.loading ? 'span' : Link
})
const linkProps = computed(() => (tag.value === Link ? { href: props.href } : {}))

// shadcn-vue's button styles, with this portal's colours.
const sizeClasses = {
  sm: 'h-8 px-3 text-xs gap-1.5',
  md: 'h-9 px-4 text-sm gap-2',
  lg: 'h-11 px-8 text-sm gap-2',
}

const variantClasses = {
  primary: 'bg-primary text-white shadow-xs hover:bg-primary/90 focus-visible:ring-primary/50',
  secondary: 'border border-gray-200 bg-white text-gray-900 shadow-xs hover:bg-gray-100 focus-visible:ring-gray-400/50',
  danger: 'bg-accent text-white shadow-xs hover:bg-accent/90 focus-visible:ring-accent/40',
  success: 'bg-green-700 text-white shadow-xs hover:bg-green-700/90 focus-visible:ring-green-700/40',
  warning: 'bg-amber-700 text-white shadow-xs hover:bg-amber-700/90 focus-visible:ring-amber-700/40',
  ghost: 'text-primary hover:bg-primary-light focus-visible:ring-primary/50',
}

const classes = computed(() => [
  'inline-flex items-center justify-center whitespace-nowrap rounded-md font-medium transition-all',
  'outline-none focus-visible:ring-[3px]',
  'disabled:pointer-events-none disabled:opacity-50 aria-disabled:opacity-50',
  sizeClasses[props.size] ?? sizeClasses.md,
  variantClasses[props.variant] ?? variantClasses.primary,
  props.block ? 'w-full' : '',
])
</script>
