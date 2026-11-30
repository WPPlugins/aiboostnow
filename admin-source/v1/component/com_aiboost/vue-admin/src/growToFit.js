const living = new Map()
const observers = new Map()
let watchingWindow = false

export function growToFit(el) {
  if (!el || !el.style || typeof el.scrollHeight !== 'number') return 0

  el.style.height = 'auto'
  const content = borrowTheSuggestionToMeasure(el)
  if (content <= 0) return 0

  const height = content + borderHeight(el)
  el.style.height = height + 'px'

  return height
}

function borrowTheSuggestionToMeasure(el) {
  const suggestion = el.placeholder || ''
  if (el.value !== '' || suggestion === '') return el.scrollHeight

  const caret = [el.selectionStart, el.selectionEnd]
  el.value = suggestion
  const drawn = el.scrollHeight
  el.value = ''
  if (typeof el.setSelectionRange === 'function' && caret[0] !== null) {
    el.setSelectionRange(caret[0], caret[1])
  }

  return drawn
}

function borderHeight(el) {
  const view = el.ownerDocument && el.ownerDocument.defaultView
  if (!view || typeof view.getComputedStyle !== 'function') return 0

  const box = view.getComputedStyle(el)
  if (!box || box.boxSizing !== 'border-box') return 0

  return (parseFloat(box.borderTopWidth) || 0) + (parseFloat(box.borderBottomWidth) || 0)
}

function measureEveryLivingBox() {
  for (const el of living.keys()) growToFit(el)
}

function watchWindow() {
  if (watchingWindow || typeof window === 'undefined') return
  window.addEventListener('resize', measureEveryLivingBox)
  watchingWindow = true
}

function watchOwnWidth(el) {
  if (typeof ResizeObserver !== 'function') return

  const observer = new ResizeObserver(() => growToFit(el))
  observer.observe(el)
  observers.set(el, observer)
}

function unwatchWindowWhenEmpty() {
  if (!watchingWindow || living.size > 0 || typeof window === 'undefined') return
  window.removeEventListener('resize', measureEveryLivingBox)
  watchingWindow = false
}

export const abGrow = {
  mounted(el) {
    const onInput = () => growToFit(el)
    el.addEventListener('input', onInput)
    living.set(el, onInput)
    watchWindow()
    watchOwnWidth(el)
    growToFit(el)
  },

  updated(el) {
    growToFit(el)
  },

  unmounted(el) {
    const onInput = living.get(el)
    if (onInput) el.removeEventListener('input', onInput)
    living.delete(el)

    const observer = observers.get(el)
    if (observer) {
      observer.disconnect()
      observers.delete(el)
    }
    unwatchWindowWhenEmpty()
  },
}
