<template>
  <div class="ab-spa-shell ab-spa-shell--sidebar">
    <div class="ab-drawer-bar">
      <button
        type="button"
        ref="hamburger"
        class="ab-drawer-toggle"
        :aria-expanded="drawerOpen ? 'true' : 'false'"
        aria-controls="ab-sidebar-drawer"
        :aria-label="drawerOpen
          ? abT('COM_AIBOOST_CHROME_NAV_CLOSE')
          : abT('COM_AIBOOST_CHROME_NAV_OPEN')"
        @click="toggleDrawer"
      >
        <AbIcon name="menu" />
      </button>
      <span class="ab-drawer-bar__brand">{{ abT('COM_AIBOOST_BRAND') }}</span>
    </div>

    <transition name="ab-scrim">
      <div
        v-if="isMobile && drawerOpen"
        class="ab-drawer-scrim"
        aria-hidden="true"
        @click="closeDrawer"
      ></div>
    </transition>

    <Sidebar />

    <div class="ab-spa-main">
      <div class="ab-page" :data-ab-wide="route.meta.wide || null">
        <div v-if="offline" class="ab-alert ab-alert--warning ab-mb-2" role="status">
          <span class="ab-alert__icon" aria-hidden="true"><AbIcon name="warn" /></span>
          <div class="ab-alert__body">
            <div class="ab-alert__title">{{ abT('COM_AIBOOST_CHROME_OFFLINE_TITLE') }}</div>
            <p>{{ abT('COM_AIBOOST_CHROME_OFFLINE_BODY') }}</p>
          </div>
        </div>

        <router-view v-slot="{ Component }">
          <component :is="Component" />
        </router-view>
        <AppFooter />
      </div>
    </div>

    <ToastStack />
  </div>
</template>

<script>
import { ref, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { useRoute } from 'vue-router'
import Sidebar from './Sidebar.vue'
import AppFooter from './components/AppFooter.vue'
import ToastStack from './components/ToastStack.vue'
import { useMobileDrawer } from './composables/useMobileDrawer.js'

export default {
  name: 'AppShell',
  components: { Sidebar, AppFooter, ToastStack },

  setup() {
    const route = useRoute()
    const { open: drawerOpen, isMobile, toggleDrawer, closeDrawer } = useMobileDrawer()
    const hamburger = ref(null)
    let savedOverflow = null

    const offline = ref(typeof navigator !== 'undefined' && navigator.onLine === false)
    function markOnline() { offline.value = false }
    function markOffline() { offline.value = true }

    function drawerEl() {
      return document.getElementById('ab-sidebar-drawer')
    }
    function focusableInDrawer() {
      const drawer = drawerEl()
      if (!drawer) return []
      const sel = 'a[href],button:not([disabled]),input:not([disabled]),'
        + 'select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])'
      return Array.from(drawer.querySelectorAll(sel))
        .filter((el) => el.offsetWidth > 0 && el.offsetHeight > 0)
    }
    function onDrawerKeydown(e) {
      if (e.key === 'Escape') {
        e.preventDefault()
        closeDrawer()
        return
      }
      if (e.key !== 'Tab') return
      const items = focusableInDrawer()
      if (!items.length) return
      const first = items[0]
      const last = items[items.length - 1]
      const drawer = drawerEl()
      const active = document.activeElement
      const inside = drawer && drawer.contains(active)
      if (e.shiftKey) {
        if (!inside || active === first) { e.preventDefault(); last.focus() }
      } else if (!inside || active === last) {
        e.preventDefault()
        first.focus()
      }
    }
    function lockScroll() {
      const html = document.documentElement
      savedOverflow = { html: html.style.overflow, body: document.body.style.overflow }
      html.style.overflow = 'hidden'
      document.body.style.overflow = 'hidden'
    }
    function releaseScroll() {
      if (!savedOverflow) return
      document.documentElement.style.overflow = savedOverflow.html
      document.body.style.overflow = savedOverflow.body
      savedOverflow = null
    }
    watch(drawerOpen, async (open) => {
      if (open && isMobile.value) {
        lockScroll()
        document.addEventListener('keydown', onDrawerKeydown, true)
        await nextTick()
        const items = focusableInDrawer()
        if (items.length) items[0].focus()
      } else {
        document.removeEventListener('keydown', onDrawerKeydown, true)
        releaseScroll()
        if (isMobile.value && hamburger.value) hamburger.value.focus()
      }
    })
    onBeforeUnmount(() => {
      document.removeEventListener('keydown', onDrawerKeydown, true)
      releaseScroll()
    })

    onMounted(() => {
      window.addEventListener('online', markOnline)
      window.addEventListener('offline', markOffline)
      if (typeof navigator !== 'undefined') offline.value = navigator.onLine === false
    })
    onBeforeUnmount(() => {
      window.removeEventListener('online', markOnline)
      window.removeEventListener('offline', markOffline)
    })

    onMounted(() => {
      const root = document.getElementById('ab-app')
      if (!root) return

      root.classList.add('ab-is-paid')
    })

    watch(() => route.fullPath, () => {
      if (drawerOpen.value) closeDrawer()
    })

    return { route, drawerOpen, isMobile, toggleDrawer, closeDrawer, hamburger, offline }
  },
}
</script>
