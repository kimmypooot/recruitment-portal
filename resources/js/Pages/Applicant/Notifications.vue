<template>
  <ApplicantLayout>
    <div class="mx-auto w-full max-w-3xl px-4 py-2 sm:px-6">
      <div class="mb-4 flex items-center justify-between">
        <h2 class="text-xl font-semibold text-gray-900">Notifications</h2>
        <BaseButton v-if="unreadCount" variant="secondary" @click="markAllRead">Mark all read</BaseButton>
      </div>

      <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <p v-if="loading" class="p-6 text-center text-sm text-gray-500">Loading…</p>
        <p v-else-if="failed" class="p-6 text-center text-sm text-red-600">
          Couldn't load notifications. <button class="underline" @click="load()">Try again</button>
        </p>
        <p v-else-if="!notifications.length" class="p-6 text-center text-sm text-gray-500">No notifications yet</p>
        <ul v-else class="divide-y divide-gray-100">
          <li v-for="n in notifications" :key="n.id"><NotificationItem :notification="n" @open="open" /></li>
        </ul>
      </div>

      <div v-if="lastPage > 1" class="mt-4 flex items-center justify-center gap-3 text-sm">
        <BaseButton variant="secondary" :disabled="page <= 1" @click="go(page - 1)">Previous</BaseButton>
        <span class="text-gray-600">Page {{ page }} of {{ lastPage }}</span>
        <BaseButton variant="secondary" :disabled="page >= lastPage" @click="go(page + 1)">Next</BaseButton>
      </div>
    </div>
  </ApplicantLayout>
</template>

<script setup>
import { onMounted } from 'vue'
import ApplicantLayout from '@/Layouts/ApplicantLayout.vue'
import BaseButton from '@/Components/UI/BaseButton.vue'
import NotificationItem from '@/Components/UI/NotificationItem.vue'
import { useNotifications } from '@/composables/useNotifications'

const { notifications, unreadCount, loading, failed, page, lastPage, load, markAllRead, open } = useNotifications(15)

const go = (n) => { page.value = n; load() }
onMounted(load)
</script>
