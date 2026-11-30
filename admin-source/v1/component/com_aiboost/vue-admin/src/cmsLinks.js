import { isWordPress } from './cms.js'

/** @returns {string} where the site-wide robots answer is changed: Settings › Reading, or Joomla's Global Configuration */
export const siteRobotsHref = () => (isWordPress() ? 'options-reading.php' : 'index.php?option=com_config')

/**
 * @param   {number} id the page an Advice row names: a WordPress page's ID, or a Joomla menu item's
 * @returns {string} that page's editor
 */
export const pageEditorHref = (id) => (isWordPress() ? 'post.php?post=' + id + '&action=edit' : 'index.php?option=com_menus&view=item&layout=edit&id=' + id)

/** @returns {string} where the owner uninstalls AI Boost: the Plugins screen, or Joomla's Extensions › Manage */
export const extensionManagerHref = () => (isWordPress() ? 'plugins.php' : 'index.php?option=com_installer&view=manage')

/** @returns {string} the screen that adds a language, as the server names it: Joomla's Content Languages, or the active language plugin's own; '' with none */
export const languagesHref = () => String(((typeof window !== 'undefined' && window.aiBoostBootstrap) || {}).languagesScreen || '')

/**
 * @param   {string} url an address that was asked for
 * @returns {string} Joomla's editor for the article that address names, '' when it names none and on
 *   WordPress, whose editor the server names instead
 */
export function articleEditHref(url) {
  let asked
  try {
    asked = new URL(url)
  } catch (e) {
    return ''
  }
  const query = asked.searchParams
  if (query.get('option') !== 'com_content' || query.get('view') !== 'article') return ''
  const id = /^([1-9]\d*)(?::|$)/.exec(query.get('id') || '')

  return id && !isWordPress() ? 'index.php?option=com_content&task=article.edit&id=' + id[1] : ''
}

/**
 * @param   {number} id the menu item the server matched to where an address ended on 404, 0 for none
 * @returns {string} Joomla's editor for that menu item, '' when there is none and on WordPress
 */
export function menuItemEditHref(id) {
  const item = Number(id)

  return Number.isInteger(item) && item > 0 && !isWordPress() ? 'index.php?option=com_menus&task=item.edit&id=' + item : ''
}
