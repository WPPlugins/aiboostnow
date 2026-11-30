import { foldPages, loadsRow } from './analyzerFold.js'
import { utcStamp } from './previewState.js'

/**
 * @param {?object} job the scan record `urlstatus.status` returns
 * @returns {?object} that scan read by problem, or null when no scan has recorded any
 */
export function siteReadOf(job) {
  if (!job) return null
  const total = Number(job.total || 0)
  if (job.status === 'running') {
    return {
      running: true, done: Number(job.done || 0), total, stopped: false, truncated: job.truncated === true,
      readAt: '', rows: [], pages: { fail: 0, warn: 0, clean: 0, total: 0, attempted: 0 }, unreadable: [], flagged: 0,
    }
  }

  const results = Array.isArray(job.results) ? job.results : null
  if (results === null) return null
  if (results.length > 0 && !results.some((one) => Array.isArray(one.checks))) return null

  const read = []
  const unreadable = []
  for (const one of results) {
    if (Array.isArray(one.checks) && one.checks.length > 0) read.push({ url: one.url, checks: one.checks })
    else {
      unreadable.push({
        url: one.url, http: one.http ?? null, reason: one.reason || '', chain: Array.isArray(one.chain) ? one.chain : [],
        menuItem: Number(one.menuItem || 0),
      })
    }
  }

  const folded = foldPages(read, results.length)
  const loads = loadsRow(unreadable, results.length)

  return {
    running: false,
    done: results.length,
    total,
    stopped: job.status === 'cancelled' && results.length < total,
    truncated: job.truncated === true,
    readAt: utcStamp(job.finishedAt || job.updatedAt),
    rows: loads ? [loads, ...folded.rows] : folded.rows,
    pages: folded.pages,
    unreadable,
    flagged: Number(job.flaggedAddresses || 0),
  }
}
