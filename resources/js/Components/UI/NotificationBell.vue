<template>
  <PopoverRoot v-model:open="isOpen">
    <PopoverTrigger class="relative p-2 text-gray-400 hover:text-gray-600" :aria-label="unreadCount ? `Notifications, ${unreadCount} unread` : 'Notifications'">
      <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
      </svg>
      <span v-if="unreadCount > 0"
            class="absolute top-0.5 right-0.5 bg-red-500 text-white text-[10px] font-bold leading-none rounded-full w-4 h-4 flex items-center justify-center">
        {{ unreadCount > 9 ? '9+' : unreadCount }}
      </span>
    </PopoverTrigger>

    <PopoverPortal>
    <PopoverContent align="end" :side-offset="8" :collision-padding="8"
      class="z-50 w-80 max-w-[calc(100vw-1rem)] bg-white rounded-lg shadow-xl border border-gray-200 outline-none data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95">
      <div class="p-3 border-b border-gray-100 flex justify-between items-center">
        <h3 class="text-sm font-semibold text-gray-900">Notifications</h3>
        <button v-if="unreadCount" @click="markAllRead" class="text-[11px] text-primary hover:underline">Mark all read</button>
      </div>
      <ul class="divide-y divide-gray-100 max-h-96 overflow-y-auto">
        <li v-if="loading" class="p-4 text-center text-gray-500 text-sm">Loading…</li>
        <li v-else-if="failed && !notifications.length" class="p-4 text-center text-sm text-red-600">
          Couldn't load notifications. <button class="underline" @click="load()">Try again</button>
        </li>
        <li v-for="notif in notifications" :key="notif.id">
          <NotificationItem :notification="notif" @open="go" />
        </li>
        <li v-if="!loading && !failed && !notifications.length" class="p-4 text-center text-gray-500 text-sm">No notifications yet</li>
      </ul>
      <div class="border-t border-gray-100 p-2 text-center">
        <Link href="/applicant/notifications" class="text-[11px] font-medium text-primary hover:underline" @click="isOpen = false">View all notifications</Link>
      </div>
    </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui'
import NotificationItem from './NotificationItem.vue'
import { useNotifications } from '@/composables/useNotifications'

const isOpen = ref(false)
const { notifications, unreadCount, loading, failed, load, markAllRead, open, poll, stop } = useNotifications(8)

const go = (n) => { isOpen.value = false; open(n) }

onMounted(poll)
onBeforeUnmount(stop)
</script>
