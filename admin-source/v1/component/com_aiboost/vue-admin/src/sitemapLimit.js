export function offeredLimit(field, stored) {
  const options = (field && field.options) || {}
  const value = stored === undefined || stored === null ? '' : String(stored)
  return Object.prototype.hasOwnProperty.call(options, value) ? value : String((field && field.default) ?? '0')
}
