export const AUTOSAVE_QUIET_MS = 200

/**
 * @param {Record<string,unknown>} baseline what was stored when the screen was seeded
 * @param {Record<string,unknown>} values   what is on screen now
 * @param {string[]} ownedKeys              the keys this screen may write
 * @returns {string[]} the owned keys whose value differs, in `ownedKeys` order
 */
export function changedKeys(baseline, values, ownedKeys) {
  return ownedKeys.filter(
    (key) => JSON.stringify(values[key] ?? null) !== JSON.stringify((baseline || {})[key] ?? null)
  )
}

/**
 * @param {object} options
 * @param {(keys: string[]) => object} [options.payload] what to post, read ONCE at post time
 * @param {(keys: string[], sent: object) => Promise<{written: string[], owned: string[], values: object}>}
 *        options.write
 * @param {(result: {keys: string[], sent: object, written: string[], failed: string[],
 *                   stored: object, error: ?Error}) => void}
 *        [options.onResult] called after every attempt, successful or not
 * @param {number} [options.quietMs]
 * @param {(fn: Function, ms: number) => *} [options.schedule]
 * @param {(handle: *) => void} [options.cancel]
 * @returns {{note: Function, settled: Function, flushNow: Function, failedKeys: Function}}
 */
export function createAutosave({
  payload = () => ({}),
  write,
  onResult = null,
  quietMs = AUTOSAVE_QUIET_MS,
  schedule = (fn, ms) => setTimeout(fn, ms),
  cancel = (handle) => clearTimeout(handle),
}) {
  let timer = null
  let dirty = []
  let failed = []
  let inFlight = null

  function note(keys) {
    if (!keys || keys.length === 0) return
    dirty = dirty.concat(keys.filter((key) => !dirty.includes(key)))
    restart()
  }

  function restart() {
    if (timer !== null) cancel(timer)
    timer = schedule(() => { timer = null; run() }, quietMs)
  }

  function run() {
    if (inFlight !== null || dirty.length === 0) return
    const keys = dirty
    dirty = []
    inFlight = attempt(keys).finally(() => {
      inFlight = null
      if (dirty.length > 0) restart()
    })
  }

  async function attempt(keys) {
    let sent = {}
    let written = []
    let stored = {}
    let error = null
    try {
      sent = payload(keys) || {}
      const answer = await write(keys, sent)
      written = (answer && answer.written) || []
      stored = (answer && answer.values) || {}
    } catch (e) {
      error = e instanceof Error ? e : new Error(String(e))
    }

    const missed = keys.filter((key) => !written.includes(key))
    failed = failed.filter((key) => !written.includes(key)).concat(
      missed.filter((key) => !failed.includes(key))
    )

    if (onResult) onResult({ keys, sent, written, failed: missed, stored, error })
  }

  async function settled() {
    while (inFlight !== null) await inFlight
  }

  async function flushNow() {
    while (dirty.length > 0 || inFlight !== null) {
      if (timer !== null) { cancel(timer); timer = null }
      run()
      if (inFlight === null) break
      await inFlight
    }
  }

  return {
    note,
    settled,
    flushNow,

    failedKeys() { return [...failed] },
  }
}
