import { toast } from 'vue-sonner'

// Same calls as before (toast.success(message, duration)); Sonner draws them.
// A duration of 0 keeps the toast until it is closed.
const show = (kind) => (message, duration) =>
  toast[kind](message, duration === undefined ? {} : { duration: duration === 0 ? Infinity : duration })

export function useToast() {
  return {
    success: show('success'),
    error: show('error'),
    warning: show('warning'),
    info: show('info'),
    removeToast: (id) => toast.dismiss(id),
  }
}
