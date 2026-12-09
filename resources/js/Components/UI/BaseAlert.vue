<template>
  <div :role="variant === 'danger' ? 'alert' : 'status'" class="border" :class="[variants[variant], sizes[size]]">
    <slot />
  </div>
</template>

<script setup>
/**
 * shadcn-vue's Alert: an inline message box. Danger is announced at once
 * (role alert), the rest politely (role status). Put your own icon and layout
 * classes (flex, gap) on the element; colour, border, padding and corners
 * come from here so every message looks the same.
 */
defineProps({
  variant: { type: String, default: 'info' }, // danger | warning | success | info
  size: { type: String, default: 'md' }, // md | sm
})

const variants = {
  danger: 'border-red-200 bg-red-50 text-red-700',
  warning: 'border-amber-200 bg-amber-50 text-amber-800',
  success: 'border-green-200 bg-green-50 text-green-700',
  info: 'border-blue-200 bg-blue-50 text-blue-700',
}
const sizes = {
  md: 'rounded-xl px-4 py-3 text-sm',
  sm: 'rounded-lg px-3 py-2.5 text-xs',
}
</script>
