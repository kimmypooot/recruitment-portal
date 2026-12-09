import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'

export const usePresenceStore = defineStore('presence', () => {
  /* ── State ───────────────────────────────────────────────────────────────── */
  const vacancyId = ref(null)
  const currentUser = ref(null)
  const presenceData = ref({}) // { userId: { user, currentApplicant, currentStage, lastSeen, isEditing } }
  const connected = ref(false)
  const pollingInterval = ref(null)
  const pollingEnabled = ref(true)

  /* ── Computed ────────────────────────────────────────────────────────────── */
  const otherUsers = computed(() => {
    const me = currentUser.value?.id
    return Object.values(presenceData.value).filter(u => u.user.id !== me)
  })

  const usersViewingApplicant = computed(() => (applicantId) => {
    return Object.values(presenceData.value).filter(u =>
      u.currentApplicant === applicantId && u.user.id !== currentUser.value?.id
    )
  })

  const usersEditingApplicant = computed(() => (applicantId) => {
    return Object.values(presenceData.value).filter(u =>
      u.currentApplicant === applicantId && u.isEditing && u.user.id !== currentUser.value?.id
    )
  })

  const onlineCount = computed(() => otherUsers.value.length + 1)

  /* ── Actions ─────────────────────────────────────────────────────────────── */
  function setVacancy(vId, user) {
    vacancyId.value = vId
    currentUser.value = user
    presenceData.value = {}
  }

  function clear() {
    vacancyId.value = null
    currentUser.value = null
    presenceData.value = {}
    stopPolling()
  }

  function updatePresence(userId, data) {
    if (!presenceData.value[userId]) {
      presenceData.value[userId] = { user: data.user }
    }
    presenceData.value[userId] = {
      ...presenceData.value[userId],
      ...data,
      lastSeen: Date.now(),
    }
  }

  function removeUser(userId) {
    delete presenceData.value[userId]
  }

  function setConnected(status) {
    connected.value = status
  }

  /* ── Polling ─────────────────────────────────────────────────────────────── */
  async function fetchPresence() {
    if (!vacancyId.value || !pollingEnabled.value) return

    try {
      const { data } = await api.get(`/hrmpsb/vacancies/${vacancyId.value}/presence`)
      data.presence.forEach(p => {
        if (p.user_id !== currentUser.value?.id) {
          updatePresence(p.user_id, {
            user: p.user,
            currentApplicant: p.current_application_id,
            currentStage: p.current_stage,
            isEditing: p.is_editing,
          })
        }
      })
      setConnected(true)
    } catch (e) {
      console.error('Failed to fetch presence:', e)
      setConnected(false)
    }
  }

  async function sendPresence(updates) {
    if (!vacancyId.value) return

    try {
      await api.post(`/hrmpsb/vacancies/${vacancyId.value}/presence`, {
        current_application_id: updates.currentApplicant,
        current_stage: updates.currentStage,
        is_editing: updates.isEditing,
      })
    } catch (e) {
      console.error('Failed to send presence:', e)
    }
  }

  function startPolling(interval = 10000) {
    stopPolling()
    pollingEnabled.value = true
    fetchPresence() // Initial fetch
    pollingInterval.value = setInterval(fetchPresence, interval)
  }

  function stopPolling() {
    if (pollingInterval.value) {
      clearInterval(pollingInterval.value)
      pollingInterval.value = null
    }
    pollingEnabled.value = false
  }

  function enablePolling() {
    pollingEnabled.value = true
    if (vacancyId.value) startPolling()
  }

  function disablePolling() {
    pollingEnabled.value = false
    stopPolling()
  }

  /* ── Lifecycle ───────────────────────────────────────────────────────────── */
  onBeforeUnmount(() => {
    stopPolling()
  })

  return {
    // State
    vacancyId,
    currentUser,
    presenceData,
    connected,
    pollingInterval,
    pollingEnabled,

    // Computed
    otherUsers,
    usersViewingApplicant,
    usersEditingApplicant,
    onlineCount,

    // Actions
    setVacancy,
    clear,
    updatePresence,
    removeUser,
    setConnected,
    fetchPresence,
    sendPresence,
    startPolling,
    stopPolling,
    enablePolling,
    disablePolling,
  }
})