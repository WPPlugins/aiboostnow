import { settingsTo } from '../../settingsAddress.js'

export const sidebarGroupFactories = [
  () => ({ id: 'overview', key: 'COM_AIBOOST_NAVGROUP_OVERVIEW', defaultOpen: true, items: [
    { id: 'dashboard', to: '/dashboard', icon: 'dash', key: 'COM_AIBOOST_NAV_DASHBOARD', page: 'dashboard' },
    { id: 'health', to: '/health', icon: 'heart', key: 'COM_AIBOOST_NAV_HEALTH', badge: 'health', page: 'health' },
  ] }),
  () => ({ id: 'seo', key: 'COM_AIBOOST_NAVGROUP_SEO', defaultOpen: true, items: [
    { id: 'org', to: settingsTo('org'), tab: 'org', icon: 'id', key: 'COM_AIBOOST_NAV_ORG' },
    { id: 'titles', to: settingsTo('titles'), tab: 'titles', icon: 'tag', key: 'COM_AIBOOST_NAV_TITLES' },
    { id: 'social', to: settingsTo('social'), tab: 'social', icon: 'share', key: 'COM_AIBOOST_NAV_SOCIAL' },
    { id: 'search-engines', to: settingsTo('search-engines'), tab: 'search-engines', icon: 'map', key: 'COM_AIBOOST_NAV_SITEMAP' },
    { id: 'robots', to: settingsTo('robots'), tab: 'robots', icon: 'robot', key: 'COM_AIBOOST_NAV_ROBOTS' },
  ] }),
  () => ({ id: 'ai-visibility', key: 'COM_AIBOOST_NAVGROUP_AI_VISIBILITY', defaultOpen: true, items: [
    { id: 'aeo', to: settingsTo('aeo'), tab: 'aeo', icon: 'ai', key: 'COM_AIBOOST_NAV_AEO' },
    { id: 'ai-access', to: '/ai-access', icon: 'search', key: 'COM_AIBOOST_NAV_AI_ACCESS', page: 'ai-access' },
  ] }),
  () => ({ id: 'tools', key: 'COM_AIBOOST_NAVGROUP_TOOLS', defaultOpen: true, items: [
    { id: 'pages', to: '/pages', icon: 'search', key: 'COM_AIBOOST_NAV_PAGES', page: 'pages' },
    { id: 'import', to: '/import', icon: 'upload', key: 'COM_AIBOOST_NAV_IMPORT', page: 'import' },
    { id: 'analytics', to: settingsTo('analytics'), tab: 'analytics', icon: 'chart', key: 'COM_AIBOOST_NAV_VERIFICATION' },
  ] }),
  () => ({ id: 'advanced', key: 'COM_AIBOOST_NAVGROUP_ADVANCED', defaultOpen: true, items: [
    { id: 'debug', to: '/debug', icon: 'bug', key: 'COM_AIBOOST_NAV_DEBUG', page: 'debug' },
    { id: 'paid-plugin', to: '/paid-plugin', icon: 'plug', key: 'COM_AIBOOST_NAV_PAID_PLUGIN', page: 'paid-plugin' },
  ] }),
]
