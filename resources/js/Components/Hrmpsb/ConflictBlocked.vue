<template>
  <div class="mx-auto flex max-w-lg flex-col items-center rounded-xl border border-gray-200 bg-white px-8 py-12 text-center shadow-xs">
    <span class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-amber-600">
      <Icon name="lock" :size="6" />
    </span>
    <h2 class="text-lg font-semibold text-gray-900">You can't evaluate this vacancy</h2>
    <p class="mt-2 text-sm text-gray-600">{{ message || 'You applied for this vacancy, or you declared a conflict with it.' }}</p>
    <p class="mt-2 text-xs text-gray-500">
      Anyone who is a candidate takes no part in screening, examination, interview, deliberation or the decision, whatever their role.
      This is recorded to protect you and the process.
    </p>
    <div class="mt-6 flex flex-wrap justify-center gap-3">
      <BaseButton v-if="canAdmin" @click="go('/admin/vacancies')">Back to Vacancies</BaseButton>
      <BaseButton :variant="canAdmin ? 'secondary' : undefined" @click="go('/hrmpsb/dashboard')">HRMPSB Dashboard</BaseButton>
      <BaseButton variant="secondary" @click="go('/applicant/applications')">My Applications</BaseButton>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import BaseButton from '@/Components/UI/BaseButton.vue'
import Icon from '@/Components/UI/Icon.vue'
import { useAuthStore } from '@/stores/auth'
import { useConflictBlock } from '@/composables/useConflictBlock'

const { message } = useConflictBlock()
const auth = useAuthStore()
const canAdmin = computed(() => auth.user?.role === 'admin')

const go = (url) => router.visit(url)
</script>
