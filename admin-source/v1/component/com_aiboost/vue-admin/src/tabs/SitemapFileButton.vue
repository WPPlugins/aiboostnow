<template>
  <button type="button" class="ab-btn ab-btn--sm ab-btn--default" @click="$emit('update:open', true)">
    {{ abT('COM_AIBOOST_SITEMAP_PREVIEW_CTA') }}
  </button>
  <Teleport to=".ab-root">
    <SitemapFileModal v-if="open" @close="$emit('update:open', false)" />
  </Teleport>
</template>

<script>
import SitemapFileModal from './SitemapFileModal.vue'
import { t as abT } from '../i18n.js'

export default {
  name: 'SitemapFileButton',
  components: { SitemapFileModal },
  props: {
    open: { type: Boolean, default: false },
  },
  emits: ['update:open'],
  methods: { abT },
}
</script>

<!--
  ⚠️ **THE BOOLEAN IS THE SCREEN'S, unlike `RobotsFileButton.vue` which keeps its own.**
  `?tab=search-engines&section=preview` has to open this dialog, and that address is answered
  by `SitemapTab.vue`'s section watcher — so the one thing the button and the address both
  write to has to be reachable from the screen. Bojan, 2026-09-16: *"nema ancor samo modal"*.
  ⛔ **THE TELEPORT TARGET IS `.ab-root`, NEVER `body`.** Every design-system rule is scoped
  `:where(.ab-root)`, so a dialog in `body` loses the whole reset rather than one inherited rule.
-->
