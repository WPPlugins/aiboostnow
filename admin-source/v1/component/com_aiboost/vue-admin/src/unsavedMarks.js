const SAFE_KEY = /^[A-Za-z0-9_-]+$/

const FIELD_WRAPPER = '.ab-field, .ab-toggle-row'

const NOT_THE_LABEL = 'button, .ab-hint, .ab-help, .ab-tag, .ab-muted, [role="note"], .ab-visually-hidden'

/**
 * @param {?Element} root the screen's own element
 * @param {string[]} keys the settings whose last write was refused
 * @returns {number} how many elements now carry the mark
 */
export function markUnsaved(root, keys) {
  if (!root || !root.querySelectorAll) return 0

  for (const el of root.querySelectorAll('[data-ab-unsaved]')) {
    el.removeAttribute('data-ab-unsaved')
    el.removeAttribute('aria-invalid')
  }

  let marked = 0
  for (const key of (keys || []).filter((k) => SAFE_KEY.test(k))) {
    for (const el of root.querySelectorAll('[data-ab-field="' + key + '"]')) {
      el.setAttribute('data-ab-unsaved', '')
      el.setAttribute('aria-invalid', 'true')
      const wrapper = el.closest ? el.closest(FIELD_WRAPPER) : null
      if (wrapper) wrapper.setAttribute('data-ab-unsaved', '')
      marked += 1
    }
  }
  return marked
}

/**
 * @param {?Element} root the screen's own element
 * @param {string} key
 * @returns {string} the words printed above the control, or '' when it draws none
 */
export function labelOnScreen(root, key) {
  if (!root || !root.querySelector || !SAFE_KEY.test(key)) return ''
  const control = root.querySelector('[data-ab-field="' + key + '"]')
  const wrapper = control && control.closest ? control.closest(FIELD_WRAPPER) : null
  const label = wrapper ? wrapper.querySelector('.ab-label') : null
  if (!label) return ''

  const copy = label.cloneNode(true)
  for (const extra of copy.querySelectorAll(NOT_THE_LABEL)) extra.remove()
  return copy.textContent.replace(/\s+/g, ' ').trim().replace(/[:*]$/, '')
}

export const STRIPPED_FROM_A_LABEL = NOT_THE_LABEL

/**
 * @param {?Element} root the screen's own element
 * @param {string} key
 * @returns {boolean} whether a control was found and brought into view
 */
export function revealUnsaved(root, key) {
  if (!root || !root.querySelector || !SAFE_KEY.test(key)) return false
  const control = root.querySelector('[data-ab-field="' + key + '"]')
  if (!control) return false

  const wrapper = control.closest ? control.closest(FIELD_WRAPPER) : null
  const target = wrapper || control
  if (target.scrollIntoView) target.scrollIntoView({ block: 'center', behavior: 'smooth' })
  if (control.focus) {
    try { control.focus({ preventScroll: true }) } catch { control.focus() }
  }
  return true
}
