<template>
  <div class="responsive-table bg-white rounded-xl border border-gray-200 shadow-xs overflow-hidden">
    <!-- Toolbar with view toggle -->
    <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <h3 class="text-sm font-semibold text-gray-900">{{ title }}</h3>
        <span v-if="items.length !== undefined" class="text-xs text-gray-500">{{ items.length }} item{{ items.length !== 1 ? 's' : '' }}</span>
      </div>

      <div class="flex items-center gap-2">
        <label v-if="showToggle" class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-medium rounded-lg transition-colors"
          :class="isCardView ? 'bg-primary text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'">
          <input type="checkbox" v-model="isCardView" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary" />
          <span>{{ isCardView ? 'Cards' : 'Table' }}</span>
        </label>
      </div>
    </div>

    <!-- Table View -->
    <div v-if="!isCardView" class="overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th v-for="col in columns" :key="col.key"
              class="px-4 py-3 text-left text-[10px] font-bold text-gray-500 uppercase tracking-wider"
              :class="col.align ? `text-${col.align}` : ''"
              :style="col.width ? { width: col.width, minWidth: col.width } : {}">
              {{ col.label }}
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-for="item in items" :key="getKey(item)"
            class="hover:bg-gray-50 transition-colors"
            :class="rowClass ? rowClass(item) : ''">
            <td v-for="col in columns" :key="col.key"
              class="px-4 py-3 text-sm"
              :class="col.align ? `text-${col.align}` : ''">
              <slot :name="col.key" :item="item" :index="items.indexOf(item)">
                <span v-if="col.render">{{ col.render(item) }}</span>
                <span v-else>{{ item[col.key] }}</span>
              </slot>
            </td>
          </tr>
          <tr v-if="!items.length">
            <td :colspan="columns.length" class="px-4 py-12 text-center text-gray-500">
              {{ emptyMessage }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Card View -->
    <div v-else class="p-4 space-y-3">
      <div v-for="item in items" :key="getKey(item)" class="card-view bg-white border border-gray-200 rounded-lg p-4 shadow-xs hover:shadow-md transition-shadow"
        :class="rowClass ? rowClass(item) : ''">
        <slot name="card" :item="item" :index="items.indexOf(item)">
          <div class="grid gap-3 sm:grid-cols-2">
            <template v-for="col in columns" :key="col.key">
              <div class="flex flex-col gap-0.5">
                <span class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">{{ col.label }}</span>
                <span v-if="col.render">{{ col.render(item) }}</span>
                <span v-else>{{ item[col.key] }}</span>
              </div>
            </template>
          </div>
        </slot>
      </div>

      <div v-if="!items.length" class="text-center py-12 text-gray-500">
        {{ emptyMessage }}
      </div>
    </div>

    <!-- Footer -->
    <div v-if="showFooter && items.length" class="px-4 py-3 border-t border-gray-100 bg-gray-50/50 flex items-center justify-between text-xs text-gray-500">
      <slot name="footer">
        <span>{{ items.length }} item{{ items.length !== 1 ? 's' : '' }}</span>
      </slot>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  items: { type: Array, default: () => [] },
  columns: { type: Array, default: () => [] },
  title: { type: String, default: '' },
  isCardView: { type: Boolean, default: false },
  showToggle: { type: Boolean, default: true },
  showFooter: { type: Boolean, default: true },
  emptyMessage: { type: String, default: 'No data available' },
  rowKey: { type: [String, Function], default: 'id' },
  rowClass: { type: Function, default: null },
})

const emit = defineEmits(['update:isCardView'])

const localIsCardView = computed({
  get: () => props.isCardView,
  set: (val) => emit('update:isCardView', val),
})

function getKey(item) {
  if (typeof props.rowKey === 'function') {
    return props.rowKey(item)
  }
  return item[props.rowKey]
}
</script>

<style scoped>
@reference "../../../css/app.css";

.card-view {
  @apply animate-fade-in;
}

@keyframes fade-in {
  from { opacity: 0; transform: translateY(4px); }
  to { opacity: 1; transform: translateY(0); }
}

/* Table styles */
.responsive-table table {
  @apply border-collapse;
}

.responsive-table th,
.responsive-table td {
  @apply whitespace-nowrap;
}

/* Card view responsive grid */
@media (max-width: 640px) {
  .card-view .grid {
    @apply grid-cols-1;
  }
}

/* Focus styles for accessibility */
.responsive-table input[type="checkbox"]:focus-visible {
  @apply outline-none ring-2 ring-primary ring-offset-2;
}

/* Reduced motion */
@media (prefers-reduced-motion: reduce) {
  .card-view,
  .responsive-table tbody tr {
    @apply transition-none;
  }
}
</style>