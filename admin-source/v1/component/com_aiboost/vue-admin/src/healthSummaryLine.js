import { fillCount } from './healthHeaderView.js'

function count (value) {
  const n = Number(value)
  return Number.isFinite(n) && n > 0 ? n : 0
}

export function summaryOf (rows) {
  const list = Array.isArray(rows) ? rows : []
  return {
    total: list.length,
    fine: list.filter((r) => r.verdict === 'pass').length,
    off: list.filter((r) => r.verdict === 'off').length,
    blind: list.filter((r) => r.verdict === 'could-not-confirm').length,
  }
}

export function summaryCounts (input) {
  const src = input || {}
  return {
    total: count(src.total),
    fine: count(src.fine),
    off: count(src.off),
    blind: count(src.blind),
  }
}

export function summaryClauses (summary, forms) {
  const c = summaryCounts(summary)

  return {
    total: fillCount(c.total === 1 ? forms.totalOne : forms.totalMany, c.total),
    fine:  fillCount(c.fine === 1 ? forms.fineOne : forms.fineMany, c.fine),
    off:   fillCount(c.off === 1 ? forms.offOne : forms.offMany, c.off),
    blind: fillCount(c.blind === 1 ? forms.blindOne : forms.blindMany, c.blind),
  }
}
