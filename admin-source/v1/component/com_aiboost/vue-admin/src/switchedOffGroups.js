import { answered, configured } from './setupIncomplete.js'
import { editionOutputGroups } from '#edition/outputGroups.js'

// mirrors OutputGroups::all() — scripts/test-an-off-row-names-its-switch-and-whether-it-draws-a-strip.php

const GROUP_OFF_BODY = 'COM_AIBOOST_NOTICE_GROUP_OFF_BODY'

/**
 * @type {{ group: string, titleKey: string, tab: string, section: string, switch: string, bodyKey: string }[]}
 */
export const OUTPUT_GROUPS = [
  { group: 'titles', titleKey: 'COM_AIBOOST_NAV_TITLES', tab: 'titles', section: '', switch: 'enable_titles', bodyKey: 'COM_AIBOOST_NOTICE_PAGE_SEO_OFF_BODY' },
  { group: 'schema', titleKey: 'COM_AIBOOST_STRUCTURED_DATA', tab: 'org', section: 'business', switch: 'enable_schema' },
  { group: 'social', titleKey: 'COM_AIBOOST_NAV_SOCIAL', tab: 'social', section: '', switch: 'enable_opengraph' },
  { group: 'sitemap', titleKey: 'COM_AIBOOST_NAV_SITEMAP', tab: 'search-engines', section: '', switch: 'enable_sitemap' },
  { group: 'aeo', titleKey: 'COM_AIBOOST_NAV_AEO', tab: 'aeo', section: '', switch: 'enable_llms' },
  { group: 'crawlers', titleKey: 'COM_AIBOOST_NAV_ROBOTS', tab: 'robots', section: '', switch: 'enable_robots' },
  ...editionOutputGroups,
].map((g) => ({ bodyKey: GROUP_OFF_BODY, ...g }))

/**
 * @param {Record<string,*>} s the STORED settings, never the draft — a switch the owner has
 *   never saved is absent from it, and absent is not the answer "switched off"
 * @returns {{ group: string, titleKey: string, tab: string, section: string, switch: string, bodyKey: string }[]}
 */
export function switchedOffGroups(s) {
  const stored = s || {}
  return OUTPUT_GROUPS.filter((g) => answered(stored, g.switch) && !configured(stored[g.switch]))
}
