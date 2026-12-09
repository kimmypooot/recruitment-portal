<template>
  <nav aria-label="Applicants" class="flex min-h-0 flex-col rounded-xl border border-gray-200 bg-white">
    <p class="border-b border-gray-200 px-3 py-2 text-xs font-medium text-gray-600">
      {{ progress ? `${items.filter((i) => i.done).length} of ${items.length} done` : `${items.length} applicant${items.length !== 1 ? 's' : ''}` }}
    </p>
    <ul class="max-h-48 overflow-y-auto p-1 lg:max-h-none lg:flex-1">
      <li v-for="item in items" :key="item.id">
        <button type="button" :aria-current="item.id === modelValue ? 'true' : undefined" @click="$emit('update:modelValue', item.id)"
          class="flex w-full items-start gap-2 rounded-md px-2 py-2 text-left"
          :class="item.id === modelValue ? 'bg-gray-100' : 'hover:bg-gray-50'">
          <span v-if="progress" class="mt-1 h-2 w-2 flex-shrink-0 rounded-full" :class="item.done ? 'bg-green-600' : 'bg-gray-300'">
            <span class="sr-only">{{ item.done ? 'Done' : 'Pending' }}</span>
          </span>
          <span class="min-w-0">
            <span class="block truncate text-sm font-medium text-gray-900">{{ item.title }}</span>
            <span v-if="item.subtitle" class="block truncate font-mono text-[11px] text-gray-500">{{ item.subtitle }}</span>
            <span v-if="item.dirty" class="text-[11px] font-medium text-amber-700">Unsaved</span>
          </span>
        </button>
      </li>
    </ul>
  </nav>
</template>

<script setup>
defineProps({
  items: { type: Array, required: true }, // { id, title, subtitle?, done?, dirty? }
  modelValue: { type: Number, default: null },
  progress: { type: Boolean, default: false },
})
defineEmits(['update:modelValue'])
</script>
