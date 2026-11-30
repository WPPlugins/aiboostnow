/**
 * @param {unknown} value
 * @returns {string[]}
 */
function entries(value) {
  return String(value === null || value === undefined ? '' : value)
    .split(/[\r\n,]+/)
    .map((entry) => entry.trim())
    .filter(Boolean)
}

/**
 * @param {unknown} value
 * @returns {string[]}
 */
export function toRows(value) {
  const rows = entries(value)
  return rows.length ? rows : ['']
}

/**
 * @param {string[]} rows
 * @returns {string}
 */
export function fromRows(rows) {
  return (rows || []).flatMap(entries).join('\n')
}

/**
 * @param {string[]} rows
 * @returns {string[]}
 */
export function addRow(rows) {
  return [...rows, '']
}

/**
 * @param {string[]} rows
 * @param {number} index
 * @returns {string[]}
 */
export function removeRow(rows, index) {
  return rows.length <= 1 ? [...rows] : rows.filter((_, i) => i !== index)
}
