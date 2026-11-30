export const LEVEL_RANK = { fail: 3, warn: 2, info: 1, pass: 0 }

export function worst(a, b) {
  return (LEVEL_RANK[a] ?? 0) >= (LEVEL_RANK[b] ?? 0) ? a : b
}

/**
 * @param {Array<{url:string, checks:Array<object>}>} pages the ones that were READ
 * @returns {{rows:Array<object>, pages:{fail:number,warn:number,clean:number,total:number}}}
 */
export function foldPages(pages, attempted) {
  const rows = new Map()
  const tally = {
    fail: 0,
    warn: 0,
    clean: 0,
    total: pages.length,
    attempted: attempted === undefined ? pages.length : attempted,
  }

  for (const page of pages) {
    let pageWorst = 'pass'

    for (const finding of page.checks || []) {
      const key = finding.check
      if (!rows.has(key)) {
        rows.set(key, {
          check: finding.check,
          id: finding.id,
          level: 'pass',
          values: finding.values || {},
          checkKey: finding.checkKey,
          whyKey: finding.whyKey,
          textKey: finding.textKey,
          adviceKey: finding.adviceKey,
          failing: 0,
          total: 0,
          urls: [],
          ids: [],
        })
      }

      const row = rows.get(key)
      row.total += 1

      if (finding.level !== 'pass' && finding.level !== 'info') {
        row.failing += 1
        if (page.url && row.urls.indexOf(page.url) === -1) row.urls.push(page.url)
        if (row.ids.indexOf(finding.id) === -1) row.ids.push(finding.id)
      }

      if ((LEVEL_RANK[finding.level] ?? 0) > (LEVEL_RANK[row.level] ?? 0)) {
        row.level = finding.level
        row.id = finding.id
        row.values = finding.values || {}
        row.textKey = finding.textKey
        row.adviceKey = finding.adviceKey
      }

      pageWorst = worst(pageWorst, finding.level)
    }

    if (pageWorst === 'fail') tally.fail += 1
    else if (pageWorst === 'warn') tally.warn += 1
    else tally.clean += 1
  }

  const ordered = Array.from(rows.values()).sort((a, b) => {
    const byLevel = (LEVEL_RANK[b.level] ?? 0) - (LEVEL_RANK[a.level] ?? 0)
    return byLevel !== 0 ? byLevel : b.failing - a.failing
  })

  return { rows: ordered, pages: tally }
}

export const LOADS_CHECK = 'page_loads'

/**
 * @param   {Array<{url:string}>} unreadable the addresses that were asked and not read
 * @param   {number} asked every address the read asked for
 * @returns {?object} one What was checked row standing for all of them, null when every one loaded;
 *   its sentences come from `loadsGroups`, one for each thing that happened
 */
export function loadsRow(unreadable, asked) {
  const failing = (unreadable || []).length
  if (failing === 0) return null

  return {
    check: LOADS_CHECK,
    level: 'fail',
    values: {},
    checkKey: 'COM_AIBOOST_ANALYZER_CHECK_LOADS',
    whyKey: '',
    textKey: '',
    adviceKey: '',
    failing,
    total: Math.max(Number(asked || 0), failing),
    urls: unreadable.map((one) => one.url),
  }
}
