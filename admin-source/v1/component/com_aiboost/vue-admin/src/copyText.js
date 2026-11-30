/**
 * @param {string} text what to put on the clipboard
 * @returns {Promise<boolean>} true only when the browser reported the copy happened, having
 *          asked `window.isSecureContext` first: scripts/test-v1-clipboard-has-a-fallback.php
 */
export async function copyText(text) {
  if (typeof window !== 'undefined' && window.isSecureContext
    && navigator.clipboard && navigator.clipboard.writeText) {
    try {
      await navigator.clipboard.writeText(text)

      return true
    } catch (e) { }
  }

  return copyByCommand(text)
}

/**
 * @param {string} text
 * @returns {boolean} whether the plain-HTTP route reported the copy happened
 */
function copyByCommand(text) {
  if (typeof document === 'undefined') return false

  const ta = document.createElement('textarea')
  ta.value = text
  ta.setAttribute('readonly', '')
  ta.style.position = 'fixed'
  ta.style.opacity = '0'
  document.body.appendChild(ta)
  ta.select()

  let done = false
  try { done = document.execCommand('copy') } catch (e) { done = false }
  document.body.removeChild(ta)

  return done
}

export const COPIED_FOR_MS = 1800

/**
 * @returns {Object} a Vue mixin giving a copy button its `copied` flag and one act:
 *          `confirmCopy(text)` confirms only a copy the browser reported, and the timer
 *          is cleared when the component goes, dialog or screen
 */
export const copiedLabelMixin = {
  data() {
    return { copied: false, _copiedTimer: null }
  },
  methods: {
    async confirmCopy(text) {
      if (!await copyText(text)) return false

      this.copied = true
      clearTimeout(this._copiedTimer)
      this._copiedTimer = setTimeout(() => { this.copied = false }, COPIED_FOR_MS)

      return true
    },
  },
  beforeUnmount() {
    clearTimeout(this._copiedTimer)
  },
}
