/**
 * @param {{id?:number|string, severity?:string, source?:string, message?:string, createdAt?:string}} row
 * @returns {string}
 */
export function groupKeyOf(row) {
  const r = row || {}
  const parts = [String(r.severity || ''), String(r.source || ''), String(r.message || '')]
  return parts.map((v) => v.length + ':' + v).join('|')
}

/**
 * @param {Array<object>} rows
 * @returns {Array<{key:string,severity:string,source:string,message:string,count:number,lastAt:string,rows:Array<object>}>}
 */
export function groupLogRows(rows) {
  const list = Array.isArray(rows) ? rows : []
  const byKey = new Map()
  const out = []

  for (const row of list) {
    const key = groupKeyOf(row)
    let group = byKey.get(key)
    if (!group) {
      group = {
        key,
        severity: String((row && row.severity) || ''),
        source: (row && row.source) || '',
        message: (row && row.message) || '',
        count: 0,
        lastAt: '',
        rows: [],
      }
      byKey.set(key, group)
      out.push(group)
    }
    group.count += 1
    group.rows.push(row)
    const at = String((row && row.createdAt) || '')
    if (at > group.lastAt) group.lastAt = at
  }

  return out
}

/**
 * @param {Array<object>} rows
 * @param {Array<object>} groups
 * @returns {number}
 */
export function collapsedCount(rows, groups) {
  const r = Array.isArray(rows) ? rows.length : 0
  const g = Array.isArray(groups) ? groups.length : 0
  return Math.max(0, r - g)
}
