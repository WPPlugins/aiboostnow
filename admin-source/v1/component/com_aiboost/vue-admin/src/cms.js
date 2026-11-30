/* The build that sets __AB_CMS__, and why this file is its one reader: v1/component/com_aiboost/vue-admin/vite.config.mjs */
export const CMS = typeof __AB_CMS__ === 'string' ? __AB_CMS__ : 'joomla'

export function isWordPress() {
  return CMS === 'wordpress'
}
