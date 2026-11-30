import { extensionsScreenDrawn } from '#edition/extensionsScreen.js'
import { planScreenDrawn } from '#edition/planScreen.js'
import { sidebarGroupFactories } from '#edition/sidebar.js'

export const PLAN_PATH = '/plan-and-updates'

/** @returns {string} the address a notice sends the owner to for Plan and updates, '' where the screen is not drawn */
export function planRoute() {
  return planScreenDrawn() ? PLAN_PATH : ''
}

export { extensionsScreenDrawn, planScreenDrawn }

/**
 * @param {string} path an address's path
 * @returns {boolean} false for a screen this build or this site does not draw; its address opens the Dashboard
 */
export function screenDrawn(path) {
  const p = String(path ?? '')
  if (p === PLAN_PATH) return planScreenDrawn()
  if (p === '/extensions' || p.startsWith('/extensions/')) return extensionsScreenDrawn()
  return true
}

function listedInTheSidebar(address) {
  const [path, search] = address.split('?')
  const tab = new URLSearchParams(search || '').get('tab') || ''
  return sidebarGroupFactories.flatMap((make) => make().items).some(({ to }) => (typeof to === 'string'
    ? path === to || path.startsWith(to + '/')
    : path === to.path && tab === String((to.query || {}).tab || '')))
}

/**
 * @param {{href:string}[]} links links the server words, such as a Site Health row's
 * @returns {{href:string}[]} those whose in-app address leads to a screen that is drawn
 */
export function linksDrawn(links) {
  return (links || []).filter((link) => {
    const href = String((link && link.href) || '')
    if (!href.startsWith('#/')) return true
    const address = href.slice(1)
    return screenDrawn(address.split('?')[0]) && listedInTheSidebar(address)
  })
}
