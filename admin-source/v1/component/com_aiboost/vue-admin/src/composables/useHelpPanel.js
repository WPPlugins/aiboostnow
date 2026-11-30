import { ref } from 'vue'
import { helpPage } from '../api.js'

const open = ref(false)

const cache = ref({})

const loading = ref({})

function refusal(topic, error) {
  const reason = (error && error.reason) || ''
  const bare = { topic, title: '', html: '' }
  if (reason === 'screen') return { ...bare, state: 'unavailable', message: '' }
  return { ...bare, state: 'unreachable', message: (reason && error.message) || '' }
}

export function useHelpPanel() {
  function setOpen(next) {
    open.value = !!next
  }

  function toggle() {
    setOpen(!open.value)
  }

  async function load(topic, { refresh = false } = {}) {
    if (!topic) return
    if (loading.value[topic]) return
    if (!refresh && cache.value[topic]) return

    loading.value = { ...loading.value, [topic]: true }
    try {
      const data = await helpPage(topic)
      cache.value = {
        ...cache.value,
        [topic]: data || { topic, state: 'unreachable', title: '', html: '' },
      }
    } catch (e) {
      cache.value = {
        ...cache.value,
        [topic]: refusal(topic, e),
      }
    } finally {
      const next = { ...loading.value }
      delete next[topic]
      loading.value = next
    }
  }

  function refresh(topic) {
    return load(topic, { refresh: true })
  }

  return { open, cache, loading, setOpen, toggle, load, refresh }
}

export function closesOnLeavingTheScreen(router) {
  router.afterEach(() => { open.value = false })
}

export function anOutsideClickCloses({ startedInside, endedInside, onTheButton }) {
  return !startedInside && !endedInside && !onTheButton
}

export function panelTopBelowTheTabRow(dockTop, rowBottom, gap) {
  if (rowBottom === null || rowBottom <= dockTop) return null
  return Math.round(rowBottom - dockTop + gap)
}
