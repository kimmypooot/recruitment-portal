import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'

/**
 * Composable for managing table ↔ card view toggle with responsive behavior
 * and user preference persistence.
 * 
 * @param {Object} options
 * @param {string} options.key - Unique key for localStorage persistence
 * @param {boolean} options.defaultCardOnMobile - Default to card view on mobile (default: true)
 * @param {number} options.mobileBreakpoint - Breakpoint in px for mobile (default: 768)
 * @returns {Object} { isCardView, toggleView, setView }
 */
export function useTableCardToggle(options = {}) {
  const {
    key,
    defaultCardOnMobile = true,
    mobileBreakpoint = 768,
  } = options

  const isCardView = ref(false)
  const windowWidth = ref(typeof window !== 'undefined' ? window.innerWidth : 1024)

  // Initialize from localStorage or responsive default
  function init() {
    if (key) {
      const stored = localStorage.getItem(`tableCard:${key}`)
      if (stored !== null) {
        isCardView.value = JSON.parse(stored)
        return
      }
    }
    // Responsive default
    isCardView.value = defaultCardOnMobile && windowWidth.value < mobileBreakpoint
  }

  // Watch for window resize
  function handleResize() {
    windowWidth.value = window.innerWidth
    if (!key) {
      // Auto-switch based on screen size if no persistence key
      isCardView.value = defaultCardOnMobile && windowWidth.value < mobileBreakpoint
    }
  }

  // Toggle view
  function toggleView() {
    isCardView.value = !isCardView.value
    if (key) {
      localStorage.setItem(`tableCard:${key}`, JSON.stringify(isCardView.value))
    }
  }

  // Set view explicitly
  function setView(value) {
    isCardView.value = value
    if (key) {
      localStorage.setItem(`tableCard:${key}`, JSON.stringify(isCardView.value))
    }
  }

  // Lifecycle
  onMounted(() => {
    init()
    window.addEventListener('resize', handleResize)
  })

  onBeforeUnmount(() => {
    window.removeEventListener('resize', handleResize)
  })

  // Computed
  const isMobile = computed(() => windowWidth.value < mobileBreakpoint)
  const viewLabel = computed(() => isCardView.value ? 'Table View' : 'Card View')
  const viewIcon = computed(() => isCardView.value ? 'table' : 'grid')

  return {
    // State
    isCardView,
    windowWidth,
    isMobile,

    // Computed
    viewLabel,
    viewIcon,

    // Methods
    toggleView,
    setView,
    init,
  }
}

/**
 * Component wrapper for responsive table with card fallback
 * Usage:
 * <ResponsiveTable :items="items" :card-view="isCardView" :columns="columns">
 *   <template #card="{ item }">...</template>
 *   <template #table="{ item }">...</template>
 * </ResponsiveTable>
 */
export function createResponsiveTable() {
  // This is a placeholder for the component - the actual component
  // should be created as a .vue file
}