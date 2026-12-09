<template>
  <!-- Search a person, or keep whatever is typed (someone not on the list). -->
  <ComboboxRoot ignore-filter open-on-focus open-on-click :reset-search-term-on-blur="false" :reset-search-term-on-select="false"
    by="email" @update:model-value="pick">
    <ComboboxAnchor class="flex w-full items-center rounded-md border border-gray-200 bg-white focus-within:border-indigo-500">
      <ComboboxInput :id="id" :model-value="modelValue" :placeholder="placeholder" autocomplete="off"
        class="w-full rounded-md border-0 bg-transparent px-3 py-2 text-sm text-gray-900 !shadow-none !outline-none !ring-0"
        @update:model-value="$emit('update:modelValue', $event)" />
      <ComboboxTrigger class="px-2 text-gray-400" aria-label="Show employees">▾</ComboboxTrigger>
    </ComboboxAnchor>

    <ComboboxContent position="popper" :side-offset="4"
      class="z-[60] w-[var(--reka-combobox-trigger-width)] rounded-md border border-gray-200 bg-white shadow-lg">
      <ComboboxViewport class="max-h-64 overflow-y-auto p-1">
        <p v-if="!matches.length" class="px-3 py-2 text-xs text-gray-500">No employee found. The name you typed will be used.</p>
        <ComboboxItem v-for="person in matches" :key="person.email" :value="person" :text-value="person.name"
          class="cursor-pointer rounded-md px-2 py-1.5 text-sm data-[highlighted]:bg-gray-100">
          <PersonCell :user="person" :name="person.name" />
        </ComboboxItem>
      </ComboboxViewport>
    </ComboboxContent>
  </ComboboxRoot>
</template>

<script setup>
import { computed } from 'vue'
import { ComboboxAnchor, ComboboxContent, ComboboxInput, ComboboxItem, ComboboxRoot, ComboboxTrigger, ComboboxViewport } from 'reka-ui'
import PersonCell from '@/Components/UI/PersonCell.vue'

const props = defineProps({
  modelValue: { type: String, default: '' },
  people: { type: Array, default: () => [] },
  id: { type: String, default: undefined },
  placeholder: { type: String, default: '' },
})
const emit = defineEmits(['update:modelValue', 'pick'])

const matches = computed(() => {
  const term = props.modelValue.trim().toLowerCase()
  // A full name already chosen shows everyone again, to allow changing it.
  if (!term || props.people.some((p) => p.name.toLowerCase() === term)) return props.people
  return props.people.filter((p) => `${p.name} ${p.email}`.toLowerCase().includes(term))
})

function pick(person) {
  if (!person) return
  emit('update:modelValue', person.name)
  emit('pick', person)
}
</script>
