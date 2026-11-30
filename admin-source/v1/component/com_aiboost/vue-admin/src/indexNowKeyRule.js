const PHP_TRIM = /^[ \t\n\r\0\x0B]+|[ \t\n\r\0\x0B]+$/g

const RULE = /^[A-Za-z0-9-]{8,128}$/

export function indexNowKeyReads(value) {
  const key = String(value ?? '').replace(PHP_TRIM, '')
  if (key === '') return 'empty'
  return RULE.test(key) ? 'valid' : 'invalid'
}
