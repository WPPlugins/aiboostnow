export function pagerHasSomewhereToGo({ offset, rows, total }) {
  return offset > 0 || offset + rows < total
}
