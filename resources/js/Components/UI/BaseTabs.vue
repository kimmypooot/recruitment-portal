<template>
  <TabsRoot :model-value="key(modelValue)" @update:model-value="$emit('update:modelValue', fromKey($event))">
    <TabsList :aria-label="label" class="gap-1 rounded-lg bg-gray-100 p-1" :class="[fill ? 'flex w-full' : 'inline-flex flex-wrap', listClass]">
      <TabsTrigger v-for="tab in tabs" :key="tab.value" :value="key(tab.value)"
        class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium text-gray-600 outline-none transition-colors hover:text-gray-900 focus-visible:ring-[3px] focus-visible:ring-primary/30 data-[state=active]:bg-white data-[state=active]:text-gray-900 data-[state=active]:shadow-xs"
        :class="fill ? 'min-w-0 flex-1 justify-center' : ''">
        <slot name="tab" :tab="tab">
          {{ tab.label }}
          <span v-if="tab.count !== undefined" class="text-xs text-gray-500">{{ tab.count }}</span>
        </slot>
      </TabsTrigger>
    </TabsList>
    <slot />
  </TabsRoot>
</template>

<script setup>
/**
 * Shared tabs, built on reka-ui's Tabs (shadcn-vue's base). `tabs` is
 * [{ value, label, count? }]. As a filter or view switch it needs no panels;
 * for real panels put reka-ui's TabsContent (value matching a tab) in the
 * default slot. `fill` stretches the tabs across the width, the `tab` slot
 * replaces a tab's content (icons, marks), `listClass` adds classes to the bar.
 */
import { TabsList, TabsRoot, TabsTrigger } from 'reka-ui'

defineProps({
  modelValue: { type: [String, Number], default: '' },
  tabs: { type: Array, required: true },
  label: { type: String, default: '' },
  fill: { type: Boolean, default: false },
  listClass: { type: String, default: '' },
})
defineEmits(['update:modelValue'])

// A tab whose value is '' (such as "All") needs a non-empty key.
const ALL = '__all__'
const key = (value) => (value === '' ? ALL : String(value))
const fromKey = (value) => (value === ALL ? '' : value)
</script>
