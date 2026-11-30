import { nextTick } from 'vue'
import { t as abT } from './i18n.js'
import { useToast } from './composables/useToast.js'
import { markUnsaved, labelOnScreen, revealUnsaved } from './unsavedMarks.js'
import { reportSaveFailures } from './saveFailures.js'

/**
 * @param {unknown} value
 * @returns {unknown} a copy nothing on screen can still move
 */
export function snapshot(value) {
  return value === undefined ? null : JSON.parse(JSON.stringify(value))
}

/**
 * @param {unknown} a
 * @param {unknown} b
 * @returns {boolean} whether the two hold the same content, list or not
 */
export function same(a, b) {
  return JSON.stringify(a ?? null) === JSON.stringify(b ?? null)
}

/**
 * @param {object} screen what a screen lends the shared report/mark/announce path
 * @param {{failedKeys: () => string[]}} screen.autosave
 * @param {() => ?Element} screen.root the screen's own element, read fresh every time
 * @param {() => Record<string,unknown>} screen.values what is drawn in front of the owner
 * @param {() => Record<string,unknown>} screen.stored what the site is believed to hold
 * @param {() => Record<string,unknown>} screen.queue what has been typed and not yet acknowledged
 * @param {(key: string) => string} screen.nameFor
 * @param {(key: string, text: string) => unknown} [screen.coerce] the screen's reading of a stored string
 * @param {(key: string, landed: {value: unknown, text: ?string, readBack: boolean}) => void} [screen.alsoKeep]
 * @param {() => string[]} [screen.heldBack] keys the screen refuses to post at all
 * @param {() => string} [screen.heldBackReason]
 * @param {() => boolean} [screen.reachable] false once the screen is gone
 * @returns {{report: Function, tellTheBar: Function, paintMarks: Function, unsavedKeys: Function}}
 */
export function createSaveReport({
  autosave,
  root,
  values,
  stored,
  queue,
  nameFor,
  coerce = (key, text) => text,
  alsoKeep = null,
  heldBack = () => [],
  heldBackReason = () => '',
  reachable = () => true,
}) {
  const failedNames = {}
  let marked = false
  let savedToast = null
  let lastError = null

  function nameOnce(key) {
    if (!failedNames[key]) failedNames[key] = nameFor(key)
  }

  function report({ keys, sent, written, failed, stored: fromSite, error }) {
    const posted = sent || {}
    for (const key of keys) {
      if (same(queue()[key], posted[key])) delete queue()[key]
    }

    let agreed = true
    for (const key of written) {
      const readBack = fromSite && Object.prototype.hasOwnProperty.call(fromSite, key)
      const value = readBack ? coerce(key, fromSite[key]) : posted[key]
      stored()[key] = snapshot(value)
      if (alsoKeep) alsoKeep(key, { value, text: readBack ? fromSite[key] : null, readBack })
      const madeBySite = readBack && !Object.prototype.hasOwnProperty.call(posted, key)
        && !Object.prototype.hasOwnProperty.call(queue(), key)
      if ((madeBySite || same(values()[key], posted[key])) && !same(values()[key], value)) {
        values()[key] = snapshot(value)
      }
      if (!same(values()[key], value)) agreed = false
    }

    for (const key of failed) nameOnce(key)

    if (written.length > 0 && failed.length === 0 && agreed) saySaved()
    tellTheBar(error)
    nextTick(paintMarks)
  }

  function saySaved() {
    const toast = useToast()
    if (savedToast !== null) toast.dismiss(savedToast)
    savedToast = toast.success(abT('COM_AIBOOST_AUTOSAVE_SAVED'), { timeoutMs: 2000 })
  }

  function unsavedKeys() {
    const refused = autosave.failedKeys()

    return refused.concat(heldBack().filter((key) => !refused.includes(key)))
  }

  function tellTheBar(error = lastError) {
    lastError = error
    const refused = autosave.failedKeys()
    for (const key of unsavedKeys()) nameOnce(key)

    let reason = ''
    if (refused.length > 0) reason = error ? error.message : ''
    else if (heldBack().length > 0) reason = heldBackReason()

    const keys = unsavedKeys()
    const here = reachable()
      ? keys.filter((key) => labelOnScreen(root(), key) !== '')
      : []

    reportSaveFailures(
      keys.map((key) => ({ key, label: failedNames[key] || key })),
      reason,
      here.length > 0 ? () => revealUnsaved(root(), here[0]) : null
    )
  }

  function paintMarks() {
    const keys = unsavedKeys()
    if (keys.length === 0 && !marked) return
    marked = markUnsaved(root(), keys) > 0
  }

  return { report, tellTheBar, paintMarks }
}
