import { ref, onMounted, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { useQueryParams } from '@vueuse/core'

/**
 * Composable for handling deep links with query parameters.
 * Supports opening drawers, tabs, scrolling to elements, etc.
 * 
 * Supported query parameters:
 * - applicant: Application ID to open in drawer
 * - stage: Pipeline stage to navigate to
 * - tab: Tab name to activate
 * - scroll: Element ID to scroll to
 * 
 * Usage:
 * const { initDeepLink, openApplicant, openStage, activateTab } = useDeepLink()
 * onMounted(initDeepLink)
 */
export function useDeepLink(options = {}) {
  const {
    applicantDrawerRef = null, // Ref to applicant drawer component
    stageRoutes = {}, // Map of stage keys to route paths
    tabRef = null, // Ref to tab state
  } = options

  const queryParams = useQueryParams()
  const pendingActions = ref([])

  // Initialize deep link handling
  function initDeepLink() {
    // Handle applicant deep link
    if (queryParams.applicant) {
      const applicantId = parseInt(queryParams.applicant)
      if (!isNaN(applicantId)) {
        pendingActions.value.push({ type: 'openApplicant', applicantId })
      }
    }

    // Handle stage deep link
    if (queryParams.stage && stageRoutes[queryParams.stage]) {
      pendingActions.value.push({ type: 'openStage', stage: queryParams.stage })
    }

    // Handle tab deep link
    if (queryParams.tab && tabRef) {
      pendingActions.value.push({ type: 'activateTab', tab: queryParams.tab })
    }

    // Handle scroll deep link
    if (queryParams.scroll) {
      pendingActions.value.push({ type: 'scrollTo', elementId: queryParams.scroll })
    }

    processPendingActions()
  }

  // Process pending actions sequentially
  async function processPendingActions() {
    for (const action of pendingActions.value) {
      try {
        switch (action.type) {
          case 'openApplicant':
            if (applicantDrawerRef) {
              applicantDrawerRef.value.open(action.applicantId)
            }
            break
          case 'openStage':
            const route = stageRoutes[action.stage]
            if (route) {
              router.visit(route)
            }
            break
          case 'activateTab':
            if (tabRef) {
              tabRef.value = action.tab
            }
            break
          case 'scrollTo':
            scrollToElement(action.elementId)
            break
        }
      } catch (e) {
        console.warn('Deep link action failed:', action, e)
      }
    }
    pendingActions.value = []
  }

  // Scroll to element with smooth animation
  function scrollToElement(elementId) {
    const element = document.getElementById(elementId)
    if (element) {
      element.scrollIntoView({ behavior: 'smooth', block: 'start' })
      // Focus for accessibility
      element.focus({ preventScroll: true })
    }
  }

  // Generate deep link URL
  function generateUrl(params) {
    const searchParams = new URLSearchParams()
    Object.entries(params).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        searchParams.set(key, value)
      }
    })
    const base = window.location.pathname
    return searchParams.toString() ? `${base}?${searchParams.toString()}` : base
  }

  // Navigate with deep link params
  function navigateWithParams(params) {
    const url = generateUrl(params)
    router.visit(url, { preserveScroll: true, preserveState: true })
  }

  // Convenience methods
  function openApplicant(applicantId) {
    navigateWithParams({ applicant: applicantId })
  }

  function openStage(stage) {
    if (stageRoutes[stage]) {
      navigateWithParams({ stage })
    }
  }

  function activateTab(tab) {
    navigateWithParams({ tab })
  }

  function scrollTo(elementId) {
    navigateWithParams({ scroll: elementId })
  }

  // Watch for query param changes (e.g., browser back/forward)
  watch(() => queryParams.applicant, (newVal) => {
    if (newVal) initDeepLink()
  })

  watch(() => queryParams.stage, (newVal) => {
    if (newVal) initDeepLink()
  })

  watch(() => queryParams.tab, (newVal) => {
    if (newVal) initDeepLink()
  })

  // Initialize on mount
  onMounted(initDeepLink)

  return {
    // State
    pendingActions,

    // Methods
    initDeepLink,
    processPendingActions,
    generateUrl,
    navigateWithParams,
    openApplicant,
    openStage,
    activateTab,
    scrollTo,
  }
}