import { onBeforeUnmount, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'

/** Asks before leaving or refreshing the page while `hasUnsaved()` is true. */
export function useUnsavedGuard(hasUnsaved) {
  const beforeUnload = (event) => {
    if (hasUnsaved()) {
      event.preventDefault()
      event.returnValue = ''
    }
  }
  let stop = null

  onMounted(() => {
    window.addEventListener('beforeunload', beforeUnload)
    stop = router.on('before', () => !hasUnsaved() || window.confirm('You have unsaved ratings. Leave without saving?'))
  })
  onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', beforeUnload)
    stop?.()
  })
}
