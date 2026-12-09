import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'

/**
 * The signed-in person's notifications, shared by the bell and the full page.
 * `poll()` refreshes every minute and toasts anything new that arrives after the first load.
 */
export function useNotifications(perPage = 50) {
  const notifications = ref([])
  const unreadCount = ref(0)
  const loading = ref(true)
  const failed = ref(false)
  const page = ref(1)
  const lastPage = ref(1)
  let seen = null
  let timer = null

  async function load(toastNew = false) {
    try {
      const { data } = await api.get('/notifications', { params: { per_page: perPage, page: page.value } })
      if (toastNew && seen) {
        data.notifications.filter(n => !n.read_at && !seen.has(n.id)).forEach(n => useToast().info(n.data.message))
      }
      seen = new Set([...(seen ?? []), ...data.notifications.map(n => n.id)])
      notifications.value = data.notifications
      unreadCount.value = data.unread_count
      lastPage.value = data.last_page
      failed.value = false
    } catch {
      failed.value = true
    } finally {
      loading.value = false
    }
  }

  async function markAllRead() {
    await api.post('/notifications/mark-all-read')
    notifications.value.forEach(n => { n.read_at ??= new Date().toISOString() })
    unreadCount.value = 0
  }

  async function open(notification) {
    if (!notification.read_at) {
      try {
        await api.post(`/notifications/${notification.id}/read`)
        notification.read_at = new Date().toISOString()
        unreadCount.value = Math.max(0, unreadCount.value - 1)
      } catch {
        // Opening the page matters more than the read mark.
      }
    }
    router.visit(notification.url)
  }

  function poll() {
    load()
    timer = setInterval(() => load(true), 60000)
  }

  const stop = () => clearInterval(timer)

  return { notifications, unreadCount, loading, failed, page, lastPage, load, markAllRead, open, poll, stop }
}
