<template>
  <!-- Two table rows, with no wrapper: a <div> inside <tbody> hides them. -->
    <tr class="deliberation-row"
      @click="toggleExpand"
      @keydown.enter.space="toggleExpand"
      tabindex="0"
      :aria-expanded="isExpanded">
      <slot name="trigger" :application="application" :is-expanded="isExpanded" />
    </tr>

    <!-- Expansion panel row (shown when expanded) -->
    <tr v-show="isExpanded" class="expansion-row bg-white">
      <td :colspan="columns" class="p-0">
        <div class="expansion-content p-4 bg-gray-50 border-t border-gray-200 slide-down-enter"
          :id="`panel-${applicationId}`"
          role="region"
          :aria-label="`Details for ${application.token}`">
          <slot name="content" :application="application" />
        </div>
      </td>
    </tr>
</template>

<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  application: { type: Object, required: true },
  applicationId: { type: Number, required: true },
  columns: { type: Number, required: true },
  initiallyExpanded: { type: Boolean, default: false },
})

const isExpanded = ref(props.initiallyExpanded)

// Typing or clicking in the row's own controls must not open or close it.
function toggleExpand(event) {
  if (event.target.closest('button, input, select, textarea, a, label, [data-stop]')) return
  event.preventDefault()
  isExpanded.value = !isExpanded.value
}
</script>

<style scoped>
@reference "../../../css/app.css";

@keyframes slide-down {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
.slide-down-enter {
  animation: slide-down 0.2s ease-out;
}

@media (prefers-reduced-motion: reduce) {
  .slide-down-enter {
    animation: none;
  }
}

/* Focus styles for accessibility */
.deliberation-row:focus-visible {
  @apply outline-none ring-2 ring-primary ring-inset;
}

/* Hover effect for trigger row */
.deliberation-row:hover {
  @apply bg-gray-50;
}

.deliberation-row {
  @apply cursor-pointer transition-colors;
}

/* Expansion row styling */
.expansion-row {
  @apply bg-white;
}
</style>