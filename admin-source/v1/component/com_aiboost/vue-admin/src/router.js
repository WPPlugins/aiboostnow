import { createRouter, createWebHashHistory } from 'vue-router'
import DashboardPage from './DashboardPage.vue'
import HealthPage from './HealthPage.vue'
import ImportPage from './ImportPage.vue'
import DebugPage from './DebugPage.vue'
import PagesPage from './PagesPage.vue'
import AiAccessPage from './AiAccessPage.vue'
import CarriedScreen, { hasCarriedScreen } from './screens/CarriedScreen.vue'
import { ITEM_SCREEN, declaredGroups } from './navigation.js'
import { screenDrawn } from './drawnScreens.js'
import { closesOnLeavingTheScreen } from './composables/useHelpPanel.js'
import { RETIRED_PAGES_TABS } from './pagesTabs.js'
import { editionRoutes } from '#edition/routes.js'
import { devRoutes } from '#edition/devRoutes.js'

const ABSORBED_SETTINGS_TABS = {
  schema: { tab: '', section: 'business' },
  crawlers: { tab: 'robots', section: 'file' },
}

const MOVED_SETTINGS_SECTIONS = {
  'search-engines': {
    robots:    { tab: 'robots', section: 'file' },
    seo_tools: { tab: 'robots', section: 'seo_tools' },
    scraper:   { tab: 'robots', section: 'seo_tools' },
  },
  aeo: {
    crawler_rules:   { tab: 'robots', section: 'crawler_rules' },
    usage_signals:   { tab: 'robots', section: 'usage_signals' },
    content_signals: { tab: 'robots', section: 'usage_signals' },
  },
}

const RENAMED_SETTINGS_TABS = {
  sitemap: 'search-engines',
}

const RETIRED_AUDIT_TABS = {
  analyzer: 'run',
  indexing: 'advice',
  'output-preview': 'list',
  'url-status': 'list',
}

function settingsItems() {
  return declaredGroups()
    .flatMap((group) => group.items)
    .filter((item) => item.tab && Object.prototype.hasOwnProperty.call(ITEM_SCREEN, item.id))
}

function carriedItem(tab) {
  const item = settingsItems().find((i) => i.tab === (tab || 'org'))
  return item && hasCarriedScreen(item.id) ? item : null
}

export function createSpaRouter() {
  const router = createRouter({
    history: createWebHashHistory(),
    routes: [
      { path: '/', redirect: '/dashboard' },
      ...devRoutes(),
      { path: '/dashboard', name: 'dashboard', component: DashboardPage },
      { path: '/health', name: 'health', component: HealthPage },
      ...editionRoutes,
      {
        path: '/ai-access',
        name: 'ai-access',
        component: AiAccessPage,
      },
      {
        path: '/site-audit',
        name: 'site-audit-legacy',
        component: AiAccessPage,
        beforeEnter: (to) => ({ path: '/ai-access', query: to.query }),
      },
      // drawn by ab-components.css
      { path: '/pages', name: 'pages', component: PagesPage, meta: { wide: true } },
      { path: '/analyzers', redirect: { path: '/pages', query: { tab: RETIRED_AUDIT_TABS.analyzer } } },
      { path: '/urlchecker', redirect: { path: '/pages', query: { tab: RETIRED_AUDIT_TABS['url-status'] } } },
      { path: '/indexing-advisor', redirect: { path: '/pages', query: { tab: RETIRED_AUDIT_TABS.indexing } } },
      { path: '/import', name: 'import', component: ImportPage },
      { path: '/debug', name: 'debug', component: DebugPage },
      { path: '/diagnostics', redirect: '/debug' },
      { path: '/errors', redirect: '/debug' },
      { path: '/health/errors', redirect: '/debug' },
      {
        path: '/settings',
        name: 'settings',
        component: CarriedScreen,
        props: (route) => {
          const item = carriedItem(route.query.tab)
          return { screen: item ? item.id : '', titleKey: item ? item.key : '' }
        },
      },
      { path: '/:pathMatch(.*)*', redirect: '/dashboard' },
    ],
  })

  router.beforeEach((to) => {
    if (!screenDrawn(to.path)) return { path: '/dashboard' }
    if (to.path === '/settings') {
      const asked = String(to.query.tab || '')
      if (Object.prototype.hasOwnProperty.call(ABSORBED_SETTINGS_TABS, asked)) {
        const now = ABSORBED_SETTINGS_TABS[asked]
        const query = {}
        if (now.tab !== '') query.tab = now.tab
        if (now.section) query.section = now.section
        return { path: '/settings', query }
      }
      if (Object.prototype.hasOwnProperty.call(RENAMED_SETTINGS_TABS, asked)) {
        return { path: '/settings', query: { ...to.query, tab: RENAMED_SETTINGS_TABS[asked] } }
      }
      const moved = Object.prototype.hasOwnProperty.call(MOVED_SETTINGS_SECTIONS, asked)
        ? MOVED_SETTINGS_SECTIONS[asked]
        : null
      const section = String(to.query.section || '')
      if (moved && Object.prototype.hasOwnProperty.call(moved, section)) {
        return { path: '/settings', query: { ...to.query, tab: moved[section].tab, section: moved[section].section } }
      }
      if (!carriedItem(to.query.tab)) return { path: '/dashboard' }
    }
    if (to.path === '/pages') {
      const onPages = String(to.query.tab || '')
      if (!Object.prototype.hasOwnProperty.call(RETIRED_PAGES_TABS, onPages)) return true
      return { path: '/pages', query: { ...to.query, tab: RETIRED_PAGES_TABS[onPages] } }
    }
    if (to.path !== '/site-audit') return true
    const asked = String(to.query.tab || '')
    if (!Object.prototype.hasOwnProperty.call(RETIRED_AUDIT_TABS, asked)) return true
    return { path: '/pages', query: { tab: RETIRED_AUDIT_TABS[asked] } }
  })

  closesOnLeavingTheScreen(router)

  return router
}
