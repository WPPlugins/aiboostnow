import { reactive } from 'vue'
import { debugSaveFlags } from './api.js'
import { health, invalidateHealth } from './healthState.js'

export const MASTER_KEY = 'master_output_disabled'
export const COMMENTS_KEY = 'hide_comments'

/**
 * @type {{master: boolean|null, comments: boolean|null, saving: string, robotsStuck: boolean}}
 *       `master` and `comments` are null until a save on the Publishing card lands.
 *       `robotsStuck`: the last save of the master switch landed and robots.txt could not follow it.
 */
export const publishing = reactive({
  master: null,
  comments: null,
  saving: '',
  robotsStuck: false,
})

/**
 * @param {{saved: boolean|null, fromHealth: boolean|null, fromBoot: boolean}} reading
 * @returns {boolean} the freshest of the three that has an answer
 */
export function flagNow({ saved, fromHealth, fromBoot }) {
  if (saved === true || saved === false) return saved
  if (fromHealth === true || fromHealth === false) return fromHealth
  return fromBoot === true
}

function boot() {
  return (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
}

/** @returns {boolean} whether AI Boost is publishing nothing at all */
export function masterSilent() {
  return flagNow({
    saved: publishing.master,
    fromHealth: health.masterOff,
    fromBoot: boot().outputSilenced === true,
  })
}

/** @returns {boolean} whether the AI Boost name is kept out of the page source */
export function commentsHidden() {
  return flagNow({
    saved: publishing.comments,
    fromHealth: health.hideComments,
    fromBoot: String((boot().settings || {})[COMMENTS_KEY] ?? '0') === '1',
  })
}

/**
 * @param {'master_output_disabled'|'hide_comments'} key
 * @param {boolean} on
 * @param {''|'no-file'|'joomla-default'} [whenEmpty] what becomes of a robots.txt the switch empties
 * @returns {Promise<boolean>} whether it landed
 */
export async function savePublishing(key, on, whenEmpty = '') {
  if (publishing.saving) return false

  publishing.saving = key
  try {
    const values = { [key]: on ? '1' : '0' }
    if (whenEmpty) values.robots_when_empty = whenEmpty
    const saved = await debugSaveFlags(values)

    const b = boot()
    b.settings = b.settings || {}
    b.settings[key] = on ? '1' : '0'

    if (key === MASTER_KEY) {
      b.outputSilenced = on
      publishing.master = on
      publishing.robotsStuck = saved.robots === false
    }
    if (key === COMMENTS_KEY) {
      publishing.comments = on
    }

    invalidateHealth()

    return true
  } finally {
    publishing.saving = ''
  }
}
