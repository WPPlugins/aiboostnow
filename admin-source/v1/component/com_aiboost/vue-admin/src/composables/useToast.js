import { reactive } from 'vue'

const state = reactive({
  toasts: [],
})

let nextId = 1

const DEFAULT_TIMEOUT_MS = 6000

function push (severity, message, opts = {}) {
  if (!message) return null
  const text = String(message).slice(0, 400)
  const id = nextId++
  const timeoutMs = Number(opts.timeoutMs ?? DEFAULT_TIMEOUT_MS)
  const toast = { id, severity, message: text, createdAt: Date.now() }
  state.toasts.push(toast)
  if (timeoutMs > 0) {
    setTimeout(() => dismiss(id), timeoutMs)
  }
  while (state.toasts.length > 6) state.toasts.shift()
  return id
}

function dismiss (id) {
  const idx = state.toasts.findIndex(t => t.id === id)
  if (idx >= 0) state.toasts.splice(idx, 1)
}

function clear () {
  state.toasts.splice(0, state.toasts.length)
}

const api = {
  toasts: state.toasts,
  dismiss,
  clear,
  info:    (m, o) => push('info', m, o),
  success: (m, o) => push('success', m, o),
  warning: (m, o) => push('warning', m, o),
  error:   (m, o) => push('error', m, o),
}

export function stackPlace ({ narrow, anchor, column, scrollY, viewportWidth }) {
  if (narrow || !anchor || !column) return null
  return {
    top: `${+(anchor.bottom + scrollY).toFixed(1)}px`,
    right: `${+(viewportWidth - column.right).toFixed(1)}px`,
  }
}

export function useToast () {
  return api
}

export const toast = api
