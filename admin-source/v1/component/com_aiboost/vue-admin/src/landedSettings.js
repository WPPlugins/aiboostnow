import { reactive } from 'vue'

export const landed = reactive({})

/**
 * @param {string} key a setting the screen's save has just written and read back
 */
export function noteLanded(key) {
  landed[key] = (landed[key] || 0) + 1
}
