<template>
  <aside
    id="ab-sidebar-drawer"
    class="ab-sidebar"
    :class="{ 'ab-sidebar--open': isMobile && drawerOpen }"
    :role="isMobile ? 'dialog' : null"
    :aria-modal="isMobile && drawerOpen ? 'true' : null"
    :aria-label="isMobile ? abT('COM_AIBOOST_CHROME_SIDEBAR_ARIA') : null"
    :aria-hidden="isMobile && !drawerOpen ? 'true' : null"
    :inert="(isMobile && !drawerOpen) || null"
  >
    <div class="ab-sidebar__brand">
      <span class="ab-sidebar__brand-name">{{ abT('COM_AIBOOST_BRAND') }}</span>
      <SidebarEditionPart />
      <button
        type="button"
        class="ab-sidebar__close"
        :aria-label="abT('COM_AIBOOST_CHROME_NAV_CLOSE')"
        @click="closeDrawer"
      >
        <AbIcon name="close" />
      </button>
    </div>

    <div class="ab-sidebar__search">
      <AbIcon name="search" class="ab-sidebar__search-icon" />
      <input
        v-model="search"
        type="search"
        class="ab-sidebar__search-input"
        :placeholder="abT('COM_AIBOOST_CHROME_FILTER_PLACEHOLDER')"
        :aria-label="abT('COM_AIBOOST_CHROME_FILTER_ARIA')"
      />
      <button
        v-if="search"
        type="button"
        class="ab-sidebar__search-clear"
        :aria-label="abT('COM_AIBOOST_CHROME_FILTER_CLEAR')"
        @click="search = ''"
      >×</button>
    </div>

    <nav class="ab-sidebar__nav" :aria-label="abT('COM_AIBOOST_CHROME_NAV_ARIA')">
      <template v-for="group in filteredGroups" :key="group.id">
        <div v-if="group.items.length" class="ab-sidebar__group" :class="{ 'is-open': isGroupOpen(group) }">
          <button
            type="button"
            class="ab-sidebar__group-header"
            :aria-expanded="isGroupOpen(group) ? 'true' : 'false'"
            @click="toggleGroup(group.id)"
          >
            <span class="ab-sidebar__group-title">{{ group.title }}</span>
            <svg class="ab-sidebar__caret" viewBox="0 0 16 16" width="13" height="13"
                 fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
              <path d="M4 6l4 4 4-4" />
            </svg>
          </button>
          <ul v-show="isGroupOpen(group)" class="ab-sidebar__list">
            <li v-for="item in group.items" :key="item.id">
              <router-link
                class="ab-sidebar__item"
                :class="{ active: isItemActive(item) }"
                :to="item.to"
                @click="closeDrawer"
              >
                <span class="ab-sidebar__label">{{ item.label }}</span>
                <span
                  v-if="badgeFor(item) !== null"
                  class="ab-badge"
                  :class="badgeFor(item) > 0 ? 'ab-badge--danger' : 'ab-badge--success'"
                >{{ badgeFor(item) }}</span>
              </router-link>
            </li>
          </ul>
        </div>
      </template>
      <div v-if="search && !hasResults" class="ab-sidebar__no-results">
        {{ abT('COM_AIBOOST_CHROME_NO_RESULTS', { term: search }) }}
      </div>

      <div v-if="filteredServiceItems.length" class="ab-sidebar__service">
        <ul class="ab-sidebar__list">
          <li v-for="item in filteredServiceItems" :key="item.id">
            <router-link
              class="ab-sidebar__item"
              :class="{ active: isItemActive(item) }"
              :to="item.to"
              @click="closeDrawer"
            >
              <span class="ab-sidebar__label">{{ item.label }}</span>
            </router-link>
          </li>
        </ul>
      </div>
    </nav>
  </aside>
</template>

<script>
import { useRoute } from 'vue-router'
import { createSidebarGroups, createSidebarServiceItems, openSettingsTab } from './navigation.js'
import { useMobileDrawer } from './composables/useMobileDrawer.js'
import { health, badgeCount } from './healthState.js'
import { seedOpenGroups, storeToggle } from './navGroupState.js'
import SidebarEditionPart from '#edition/parts/SidebarEditionPart.vue'

const GROUPS_KEY = 'aiboost_v1_nav_groups_2'

function loadStoredGroups() {
  try {
    const parsed = JSON.parse(localStorage.getItem(GROUPS_KEY) || '{}')
    return parsed && typeof parsed === 'object' ? parsed : {}
  } catch {
    return {}
  }
}

export default {
  name: 'Sidebar',
  components: { SidebarEditionPart },

  setup() {
    const route = useRoute()
    const { open: drawerOpen, isMobile, closeDrawer } = useMobileDrawer()

    const groups = createSidebarGroups()
    const serviceItems = createSidebarServiceItems()

    const isItemActive = (item) => {
      if (item.tab) {
        return route.name === 'settings' && openSettingsTab(route.path, route.query) === item.tab
      }
      if (route.name === item.id) return true
      const to = typeof item.to === 'string' ? item.to : ''
      return !!to && to !== '/' && (route.path === to || route.path.startsWith(to + '/'))
    }

    const badgeFor = (item) => {
      if (item.badge !== 'health') return null
      return health.state === 'done' ? badgeCount() : null
    }

    return { groups, serviceItems, isItemActive, drawerOpen, isMobile, closeDrawer, badgeFor }
  },

  data() {
    return { search: '', openGroups: seedOpenGroups(this.groups, loadStoredGroups()) }
  },

  created() {
    if (this.activeGroupId) this.openGroups[this.activeGroupId] = true
  },

  computed: {
    filteredGroups() {
      const q = this.search.trim().toLowerCase()
      if (!q) return this.groups
      return this.groups.map(group => ({
        ...group,
        items: group.items.filter(item => item.label.toLowerCase().includes(q)),
      }))
    },
    filteredServiceItems() {
      const q = this.search.trim().toLowerCase()
      if (!q) return this.serviceItems
      return this.serviceItems.filter(item => item.label.toLowerCase().includes(q))
    },
    hasResults() {
      return this.filteredGroups.some(g => g.items.length > 0) || this.filteredServiceItems.length > 0
    },
    activeGroupId() {
      const g = this.groups.find(group => group.items.some(it => this.isItemActive(it)))
      return g ? g.id : null
    },
  },

  watch: {
    activeGroupId(id) {
      if (id) this.openGroups[id] = true
    },
  },

  methods: {
    isGroupOpen(group) {
      if (this.search.trim()) return true
      return !!this.openGroups[group.id]
    },
    toggleGroup(id) {
      this.openGroups[id] = !this.openGroups[id]
      try {
        localStorage.setItem(
          GROUPS_KEY,
          JSON.stringify(storeToggle(loadStoredGroups(), id, this.openGroups[id]))
        )
      } catch { }
    },
  },
}
</script>
