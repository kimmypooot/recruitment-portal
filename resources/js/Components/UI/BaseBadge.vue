<template>
  <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-md border px-2 py-0.5 text-xs font-medium" :class="variants[variant]">
    <slot />
  </span>
</template>

<script setup>
// shadcn-vue's Badge.
defineProps({ variant: { type: String, default: 'secondary' } }) // default | secondary | outline | success | warning | danger

const variants = {
  default: 'border-transparent bg-primary text-white',
  secondary: 'border-transparent bg-gray-100 text-gray-800',
  outline: 'border-gray-200 text-gray-700',
  success: 'border-green-200 bg-green-50 text-green-700',
  warning: 'border-amber-200 bg-amber-50 text-amber-700',
  danger: 'border-red-200 bg-red-50 text-red-700',
}
</script>
