import { ref } from 'vue'

const MOBILE_QUERY = '(max-width: 1024px)'

const open = ref(false)
const isMobile = ref(false)

let mql = null

function syncViewport() {
  if (!mql) return
  isMobile.value = mql.matches
  if (!mql.matches && open.value) open.value = false
}

function initMatchMedia() {
  if (mql || typeof window === 'undefined' || typeof window.matchMedia !== 'function') return
  mql = window.matchMedia(MOBILE_QUERY)
  isMobile.value = mql.matches
  mql.addEventListener('change', syncViewport)
}

export function useMobileDrawer() {
  initMatchMedia()

  return {
    open,
    isMobile,
    openDrawer() { open.value = true },
    closeDrawer() { open.value = false },
    toggleDrawer() { open.value = !open.value },
  }
}
