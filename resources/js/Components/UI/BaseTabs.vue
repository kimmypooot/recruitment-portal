<template>
  <TabsRoot :model-value="key(modelValue)" @update:model-value="$emit('update:modelValue', fromKey($event))">
    <TabsList :aria-label="label" class="inline-flex flex-wrap gap-1 rounded-lg bg-gray-100 p-1">
      <TabsTrigger v-for="tab in tabs" :key="tab.value" :value="key(tab.value)"
        class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium text-gray-600 outline-none transition-colors hover:text-gray-900 focus-visible:ring-[3px] focus-visible:ring-primary/30 data-[state=active]:bg-white data-[state=active]:text-gray-900 data-[state=active]:shadow-xs">
        {{ tab.label }}
        <span v-if="tab.count !== undefined" class="text-xs text-gray-500">{{ tab.count }}</span>
      </TabsTrigger>
    </TabsList>
    <slot />
  </TabsRoot>
</template>

<script setup>
/**
 * Shared tabs, built on reka-ui's Tabs (shadcn-vue's base). `tabs` is
 * [{ value, label, count? }]. Used as a filter it needs no panels; put
 * TabsContent in the default slot for real panels.
 */
import { TabsList, TabsRoot, TabsTrigger } from 'reka-ui'

defineProps({
  modelValue: { type: [String, Number], default: '' },
  tabs: { type: Array, required: true },
  label: { type: String, default: '' },
})
defineEmits(['update:modelValue'])

// A tab whose value is '' (such as "All") needs a non-empty key.
const ALL = '__all__'
const key = (value) => (value === '' ? ALL : String(value))
const fromKey = (value) => (value === ALL ? '' : value)
</script>
