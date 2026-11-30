/**
 * @param {*} value what the control now holds
 * @returns {string} the same value with every run of line breaks as one space:
 *          scripts/test-v1-a-suggestion-is-not-worse-than-nothing.php
 */
export function oneLine(value) {
  if (value === null || value === undefined) {
    return ''
  }

  return String(value).replace(/[\r\n\u2028\u2029]+/g, ' ')
}
