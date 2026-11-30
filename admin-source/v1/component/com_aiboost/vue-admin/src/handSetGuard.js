import { pagesHandSetReach, pagesInventory } from './api.js'
import { EDITION_NOINDEX_RULES } from '#edition/noindexRules.js'

export const NOINDEX_RULES = ['noindex_search', 'noindex_tag', 'noindex_author', 'noindex_date', ...EDITION_NOINDEX_RULES]

export const HAND_SET_RULES = [
  ...NOINDEX_RULES,
  'sitemap_articles', 'sitemap_categories', 'sitemap_menu_items',
]

/**
 * @param {object} values  what is on screen now
 * @param {string} seeded  JSON of what was stored when the screen was seeded
 * @param {(key: string) => boolean} owns  does this screen carry that key at all?
 * @returns {string[]}
 */
export function changedGroupRules(values, seeded, owns) {
  let before = null
  try {
    before = JSON.parse(seeded)
  } catch (e) {
    before = null
  }

  return HAND_SET_RULES.filter((key) => {
    if (!owns(key)) return false
    if (before === null) return true
    return JSON.stringify(values[key]) !== JSON.stringify(before[key])
  })
}

/**
 * @param {object} values what is on screen now
 * @param {string[]} keys the changed rule keys
 * @returns {Record<string, unknown>}
 */
export function proposedRules(values, keys) {
  const out = {}
  for (const key of keys) out[key] = values[key]
  return out
}

/**
 * @param {Record<string, unknown>} changed the guarded rule keys being changed, with their new values
 * @returns {Promise<{count: number, appliesTo: ?Record<string, unknown>}>}
 */
export async function handSetQuestion(changed) {
  const noindex = proposedRules(changed, Object.keys(changed).filter((key) => NOINDEX_RULES.includes(key)))
  try {
    if (Object.keys(noindex).length > 0) {
      return { count: await pagesHandSetReach(noindex), appliesTo: noindex }
    }
    return { count: (await pagesInventory({ limit: 1, handSet: true })).handSet || 0, appliesTo: null }
  } catch (e) {
    return { count: 0, appliesTo: null }
  }
}
