export const RESET_WORD_OPERATOR = 'DELETE-ALL-SETTINGS'

export const RESET_WORD_OWNER = 'reset-all'

export const RESET_SCOPE_OPERATOR = 'operator'

export const RESET_SCOPE_OWNER = 'owner'

/**
 * @param {string} typed what is in the box
 * @param {string} word the word this door asks for
 * @returns {boolean}
 */
export function armsReset(typed, word) {
  return typeof typed === 'string' && typeof word === 'string' && word !== '' && typed === word
}

/**
 * @param {string} word
 * @returns {string} the scope this door's word runs — the server derives the same answer
 */
export function scopeOfWord(word) {
  return word === RESET_WORD_OPERATOR ? RESET_SCOPE_OPERATOR : RESET_SCOPE_OWNER
}
