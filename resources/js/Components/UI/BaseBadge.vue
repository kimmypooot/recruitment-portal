<template>
  <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-md border px-2 py-0.5 text-xs font-medium" :class="tone ? tones[tone] ?? tones.gray : variants[variant]">
    <slot />
  </span>
</template>

<script setup>
// shadcn-vue's Badge. `variant` is the general set; `tone` is a colour for data-driven labels (statuses).
defineProps({
  variant: { type: String, default: 'secondary' }, // default | secondary | outline | success | warning | danger
  tone: { type: String, default: '' }, // gray | primary | green | teal | yellow | purple | sky | red | orange | indigo | violet | cyan | lime
})

const variants = {
  default: 'border-transparent bg-primary text-white',
  secondary: 'border-transparent bg-gray-100 text-gray-800',
  outline: 'border-gray-200 text-gray-700',
  success: 'border-green-200 bg-green-50 text-green-700',
  warning: 'border-amber-200 bg-amber-50 text-amber-700',
  danger: 'border-red-200 bg-red-50 text-red-700',
}

// Full class strings, so Tailwind sees them; dark.css remaps the shades.
const tones = {
  gray: 'border-gray-200 bg-gray-100 text-gray-600',
  primary: 'border-primary/20 bg-primary/10 text-primary',
  green: 'border-green-200 bg-green-100 text-green-700',
  teal: 'border-teal-200 bg-teal-100 text-teal-700',
  yellow: 'border-yellow-200 bg-yellow-100 text-yellow-700',
  purple: 'border-purple-200 bg-purple-100 text-purple-700',
  sky: 'border-sky-200 bg-sky-100 text-sky-700',
  red: 'border-red-200 bg-red-100 text-red-700',
  orange: 'border-orange-200 bg-orange-100 text-orange-700',
  indigo: 'border-indigo-200 bg-indigo-100 text-indigo-700',
  violet: 'border-violet-200 bg-violet-100 text-violet-700',
  cyan: 'border-cyan-200 bg-cyan-100 text-cyan-700',
  lime: 'border-lime-200 bg-lime-100 text-lime-700',
}
</script>
