<template>
  <div v-if="visibleUsers.length > 0" class="presence-indicators inline-flex items-center gap-1" role="group" aria-label="Collaborators viewing this applicant">
    <template v-for="(user, idx) in visibleUsers" :key="user.user.id">
      <div class="relative"
        :class="idx >= maxVisible ? 'ml-2' : '-ml-2'"
        :style="{ zIndex: maxVisible - idx }">
        <BaseTooltip :text="tooltip(user)">
          <div class="w-8 h-8 rounded-full border-2 border-white flex items-center justify-center transition-all duration-200"
            :class="[
              'bg-gray-100',
              user.isEditing ? 'ring-2 ring-amber-400' : 'ring-2 ring-green-400',
              idx >= maxVisible ? 'opacity-60' : '',
            ]"
            >
            <span v-if="user.user.avatar_url"
              class="w-full h-full rounded-full bg-cover bg-center"
              :style="{ backgroundImage: 'url(' + user.user.avatar_url + ')' }" />
            <span v-else class="text-xs font-bold text-gray-600">
              {{ user.user.first_name?.[0] }}{{ user.user.last_name?.[0] }}
            </span>

            <!-- Editing indicator -->
            <BaseTooltip v-if="user.isEditing" text="Currently editing"><span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-amber-400 border-2 border-white animate-pulse" /></BaseTooltip>
          </div>
        </BaseTooltip>
      </div>
    </template>

    <!-- Overflow count -->
    <BaseTooltip v-if="overflowCount > 0" :text="'+' + overflowCount + ' more'"><div class="relative ml-2 w-8 h-8 rounded-full border-2 border-white bg-gray-200 flex items-center justify-center text-xs font-semibold text-gray-600">
      +{{ overflowCount }}
    </div></BaseTooltip>
  </div>
</template>

<script setup>
import BaseTooltip from '@/Components/UI/BaseTooltip.vue'
import { computed } from 'vue'
import { usePresenceStore } from '@/stores/presence'

const props = defineProps({
  applicantId: { type: Number, required: true },
  maxVisible: { type: Number, default: 5 },
  showEditingOnly: { type: Boolean, default: false },
})

const store = usePresenceStore()

const users = computed(() => {
  let users = store.usersViewingApplicant(props.applicantId)
  if (props.showEditingOnly) {
    users = users.filter(u => u.isEditing)
  }
  return users
})

const visibleUsers = computed(() => users.value.slice(0, props.maxVisible))
const overflowCount = computed(() => Math.max(0, users.value.length - props.maxVisible))

function tooltip(user) {
  const parts = []
  parts.push(user.user.full_name ?? `${user.user.first_name} ${user.user.last_name}`)
  if (user.currentStage) parts.push(`Stage: ${user.currentStage}`)
  if (user.isEditing) parts.push('✏️ Editing')
  else parts.push('👁 Viewing')
  return parts.join('\n')
}
</script>

<style scoped>
@reference "../../../css/app.css";

.presence-indicators > div:first-child {
  z-index: 10;
}

.presence-indicators > div:nth-child(2) {
  z-index: 9;
}

.presence-indicators > div:nth-child(3) {
  z-index: 8;
}

.presence-indicators > div:nth-child(4) {
  z-index: 7;
}

.presence-indicators > div:nth-child(5) {
  z-index: 6;
}

/* Reduced motion */
@media (prefers-reduced-motion: reduce) {
  .animate-pulse {
    animation: none;
  }
}
</style>