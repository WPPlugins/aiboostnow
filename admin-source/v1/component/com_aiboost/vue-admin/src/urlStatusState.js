import { reactive } from 'vue'
import {
  analyzeAddresses,
  urlStatusCancel,
  urlStatusCheck,
  urlStatusRead,
  urlStatusStart,
  urlStatusStep,
} from './api.js'

/**
 * @type {{loading: boolean, error: string, readAt: string, url: string, result: ?object}}
 */
export const singleState = reactive({
  loading: false,
  error: '',
  readAt: '',
  url: '',
  result: null,
})

/**
 * @type {{loading: boolean, stepping: boolean, error: string, blocked: string,
 *         readAt: string, job: ?object}}
 */
export const sweepState = reactive({
  loading: false,
  stepping: false,
  error: '',
  blocked: '',
  readAt: '',
  job: null,
})

let looping = false

function stamp() {
  return new Date().toISOString()
}

function record(e) {
  const code = (e && e.reason) || ''
  if (code === 'no-table' || code === 'table-foreign') {
    sweepState.blocked = code
    sweepState.error = ''
    return
  }
  const text = (e && e.message) || ''
  if (text !== '') sweepState.error = text
}

export function makeSingleState() {
  return reactive({ loading: false, error: '', readAt: '', url: '', result: null })
}

export async function checkOneInto(store, url) {
  store.loading = true
  store.error = ''
  try {
    const result = await urlStatusCheck(url)
    store.result = result
    store.url = (result && result.url) || url || ''
    store.readAt = stamp()
  } catch (e) {
    store.result = null
    store.readAt = ''
    store.error = (e && e.message) || ''
  } finally {
    store.loading = false
  }
}

export async function checkOne(url) {
  return checkOneInto(singleState, url)
}

export async function readSweep({ resume = true } = {}) {
  sweepState.loading = true
  sweepState.error = ''
  sweepState.blocked = ''
  try {
    const job = await urlStatusRead()
    sweepState.job = job
    sweepState.blocked = ''
    sweepState.readAt = stamp()
    if (resume && job && job.status === 'running') void runLoop(job.id)
  } catch (e) {
    sweepState.job = null
    record(e)
  } finally {
    sweepState.loading = false
  }
}

export async function startSweep() {
  sweepState.error = ''
  sweepState.blocked = ''
  sweepState.loading = true
  try {
    const job = await urlStatusStart()
    sweepState.job = job
    sweepState.readAt = stamp()
    if (job) void runLoop(job.id)
  } catch (e) {
    if (e && e.reason === 'already-running' && e.job) {
      sweepState.job = e.job
      sweepState.readAt = stamp()
    }
    record(e)
  } finally {
    sweepState.loading = false
  }
}

export async function stopSweep() {
  const id = sweepState.job ? sweepState.job.id : 0
  looping = false
  try {
    await urlStatusCancel(id)
    sweepState.job = await urlStatusRead()
    sweepState.readAt = stamp()
  } catch (e) {
    record(e)
  } finally {
    sweepState.stepping = false
  }
}

async function runLoop(id) {
  if (looping) return
  looping = true
  sweepState.stepping = true

  try {
    while (looping) {
      const job = await urlStatusStep(id)
      sweepState.job = job
      sweepState.readAt = stamp()
      if (!job || job.status !== 'running') {
        if (job) sweepState.job = await urlStatusRead()
        break
      }
    }
  } catch (e) {
    record(e)
  } finally {
    looping = false
    sweepState.stepping = false
  }
}

export async function readSweepOnce({ resume = true } = {}) {
  if (sweepState.job !== null || sweepState.loading || sweepState.readAt !== '') return
  await readSweep({ resume })
}

export function resumeIfRunning() {
  const job = sweepState.job
  if (job && job.status === 'running') void runLoop(job.id)
}

export const LIST_CAP = 50

/**
 * @type {{running: boolean, collecting: boolean, collectError: string,
 *         readAt: string, source: string, found: number, loaded: number, capped: boolean,
 *         skipped: number, done: number, total: number, entries: Array<object>}}
 */
export const listState = reactive({
  running: false,
  collecting: false,
  collectError: '',
  readAt: '',
  source: '',
  found: 0,
  loaded: 0,
  capped: false,
  skipped: 0,
  done: 0,
  total: 0,
  entries: [],
})

let listing = false

/**
 * @param {string} text one address per line
 * @returns {string[]}
 */
export function parseAddressList(text) {
  const seen = Object.create(null)
  const out = []

  for (const line of String(text || '').split('\n')) {
    const url = line.trim()
    if (url === '' || seen[url] === true) {
      continue
    }
    seen[url] = true
    out.push(url)
  }

  return out
}

/**
 * @returns {Promise<string>} the addresses, one per line, or '' when it failed
 */
export async function loadAdvertisedAddresses() {
  listState.collecting = true
  listState.collectError = ''
  try {
    const found = await analyzeAddresses()
    listState.source = found.source || ''
    listState.found = found.found || 0
    listState.capped = found.capped === true
    const urls = found.urls || []
    listState.loaded = urls.length

    return urls.join('\n')
  } catch (e) {
    listState.source = ''
    listState.found = 0
    listState.loaded = 0
    listState.capped = false
    listState.collectError = (e && e.message) || ''

    return ''
  } finally {
    listState.collecting = false
  }
}

/**
 * @param {string} text one address per line
 */
export async function checkList(text) {
  if (listing) {
    return
  }

  const asked = parseAddressList(text)
  const queue = asked.slice(0, LIST_CAP)

  listState.skipped = asked.length - queue.length
  listState.done = 0
  listState.total = queue.length
  listState.entries = []
  listState.readAt = ''

  if (queue.length === 0) {
    return
  }

  listing = true
  listState.running = true

  try {
    for (const url of queue) {
      if (!listing) {
        break
      }

      const entry = makeSingleState()
      entry.asked = url
      entry.url = url
      listState.entries.push(entry)

      await checkOneInto(entry, url)
      listState.done += 1
    }
  } finally {
    listing = false
    listState.running = false
    listState.readAt = stamp()
  }
}

export function stopList() {
  listing = false
}
