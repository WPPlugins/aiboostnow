const GAP = 10

const EDGE_MARGIN = 12

const MIN_READABLE = 240

const SHARE_OF_COLUMN = 0.75

export function placeHint(label, column, view, tip) {
  const bound = Math.min(column.right, view.width)
  const room = bound - label.left - EDGE_MARGIN
  const cap = Math.round(column.width * SHARE_OF_COLUMN)
  let max = Math.min(cap, room)
  let x = Math.round(label.left)

  if (max < MIN_READABLE) {
    max = Math.min(cap, bound - Math.max(column.left, 0) - (EDGE_MARGIN * 2))
    x = Math.max(Math.round(column.left) + EDGE_MARGIN, Math.round(bound - EDGE_MARGIN - max))
    if (tip.width) x = Math.max(x, Math.min(Math.round(label.left), Math.round(bound - EDGE_MARGIN - tip.width)))
  }

  const placed = { x: x + 'px', max: max + 'px', top: Math.round(label.bottom + GAP) + 'px', bottom: '' }
  const fitsUnder = label.bottom + GAP + tip.height <= view.height - EDGE_MARGIN
  const fitsOver = label.top - GAP - tip.height >= EDGE_MARGIN
  if (fitsUnder || !fitsOver) return placed

  return { ...placed, top: '', bottom: Math.round(view.height - label.top + GAP) + 'px' }
}
