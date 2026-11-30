const ESCAPED = new Set(['%', '<', '>', '&'])

const unicode = (character) => '\\u' + character.charCodeAt(0).toString(16).padStart(4, '0')

export function backupAsSent(text) {
  const file = String(text)
  let sent = ''
  let inString = false
  let afterBackslash = false
  for (let at = 0; at < file.length; at++) {
    const character = file[at]
    if (inString && afterBackslash) {
      afterBackslash = false
      sent += character
    } else if (ESCAPED.has(character)) {
      sent += unicode(character)
    } else if (!inString) {
      inString = character === '"'
      sent += character
    } else if (character === '\\') {
      afterBackslash = true
      sent += character
    } else if (character === '"') {
      inString = false
      sent += character
    } else if (character === ' ' && (file[at - 1] === ' ' || file[at + 1] === ' ')) {
      sent += unicode(character)
    } else {
      sent += character
    }
  }
  return sent
}
