import { ref } from 'vue'

// Set when the server refuses a page because the signed-in person applied for (or is recused from)
// the vacancy. Layouts show a "you can't evaluate this" page instead of an empty one.
const message = ref('')

export function useConflictBlock() {
  return { message, clear: () => { message.value = '' } }
}
