<!-- The topic body comes from this product, served by help.page; docs/adr/0033-help-text-ships-with-the-product.md rules why. -->
<template>
  <div v-if="visible" class="ab-help-dock">
    <section
      ref="panel"
      id="ab-help-panel"
      class="ab-help-panel"
      role="region"
      :aria-label="heading"
      :style="{ '--ab-help-panel-max': room, top: top || null }"
    >
      <header class="ab-help-panel__head">
        <AbIcon name="help" class="ab-help-panel__icon" />
        <h3 class="ab-help-panel__title">{{ heading }}</h3>
        <a
          class="ab-btn ab-btn--ghost ab-btn--sm"
          :href="pageUrl" target="_blank" rel="noopener noreferrer"
        >{{ abT('COM_AIBOOST_HELP_OPEN_ON_SITE') }}</a>
      </header>

      <div class="ab-help-panel__body">
        <BusyState
          v-if="busy"
          inline
          :label="abT('COM_AIBOOST_HELP_LOADING')"
        />

        <!-- eslint-disable-next-line vue/no-v-html -->
        <div
          v-else-if="entry.state === 'ok'"
          class="ab-help-doc"
          v-html="entry.html"
        ></div>

        <div v-else class="ab-alert ab-alert--info ab-alert--block">
          <strong>{{ failTitle }}</strong>
          <span class="ab-help-panel__failbody">{{ failBody }}</span>

          <div class="ab-help-panel__url">
            <input
              ref="urlField"
              class="ab-input"
              type="text"
              readonly
              :value="pageUrl"
              :aria-label="abT('COM_AIBOOST_HELP_URL_LABEL')"
              @focus="selectUrl"
            >
            <button type="button" class="ab-btn ab-btn--default" @click="copyUrl">
              {{ copied ? abT('COM_AIBOOST_COPIED') : abT('COM_AIBOOST_HELP_COPY_URL') }}
            </button>
            <button type="button" class="ab-btn ab-btn--ghost" @click="retry">
              {{ abT('COM_AIBOOST_HELP_RETRY') }}
            </button>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script>
import AbIcon from './AbIcon.vue'
import BusyState from './BusyState.vue'
import { useHelpPanel, anOutsideClickCloses, panelTopBelowTheTabRow } from '../composables/useHelpPanel.js'
import { helpTopicLabelKey, helpTopicPageUrl, isHelpTopic } from '../helpTopics.js'
import { t as abT } from '../i18n.js'

const EMPTY = { state: '', title: '', html: '' }

const PANEL_GAP = 16

const PANEL_FLOOR = 160

export default {
  name: 'HelpPanel',
  components: { AbIcon, BusyState },

  props: {
    /** A `helpTopics.js` id — the screen this panel explains. */
    topic: { type: String, required: true },
    standalone: { type: Boolean, default: false },
  },

  setup() {
    const { open, cache, loading, setOpen, load, refresh } = useHelpPanel()
    return { open, cache, loading, setOpen, load, refresh }
  },

  data() {
    return { copied: false, startedInside: false, room: '', top: '' }
  },

  computed: {
    visible() {
      if (!isHelpTopic(this.topic)) return false
      return this.standalone || this.open
    },

    entry() {
      return this.cache[this.topic] || EMPTY
    },

    busy() {
      return !!this.loading[this.topic]
    },

    heading() {
      if (this.entry.title) return this.entry.title
      const key = helpTopicLabelKey(this.topic)
      return key ? abT(key, '') || this.topic : this.topic
    },

    pageUrl() {
      return helpTopicPageUrl(this.topic)
    },

    failTitle() {
      return this.entry.state === 'unavailable'
        ? abT('COM_AIBOOST_HELP_UNAVAILABLE')
        : abT('COM_AIBOOST_HELP_UNREACHABLE')
    },

    failBody() {
      if (this.entry.state === 'unavailable') return abT('COM_AIBOOST_HELP_UNAVAILABLE_BODY')
      return this.entry.message || abT('COM_AIBOOST_HELP_UNREACHABLE_BODY')
    },
  },

  watch: {
    visible: {
      immediate: true,
      handler(on) {
        if (!on) return
        this.fetch()
        this.$nextTick(() => this.place())
      },
    },
    topic() { if (this.visible) this.fetch() },
  },

  methods: {
    fetch() {
      if (isHelpTopic(this.topic)) this.load(this.topic)
    },

    place() {
      const dock = this.$el
      if (!this.$refs.panel || !dock || !dock.getBoundingClientRect) return
      const row = this.tabRowAfter(dock)
      const below = panelTopBelowTheTabRow(
        dock.getBoundingClientRect().top,
        row ? row.getBoundingClientRect().bottom : null,
        PANEL_GAP
      )
      this.top = below === null ? '' : below + 'px'
      this.$nextTick(() => this.fit())
    },

    tabRowAfter(dock) {
      const screen = dock.parentElement
      if (!screen) return null
      for (const row of screen.querySelectorAll('.ab-subtab-nav')) {
        const after = dock.compareDocumentPosition(row) & Node.DOCUMENT_POSITION_FOLLOWING
        if (after && row.getBoundingClientRect().height > 0) return row
      }
      return null
    },

    fit() {
      const panel = this.$refs.panel
      if (!panel) return
      const top = panel.getBoundingClientRect().top
      const room = Math.round(window.innerHeight - top - PANEL_GAP)
      this.room = Math.min(window.innerHeight - PANEL_GAP, Math.max(PANEL_FLOOR, room)) + 'px'
    },

    isInsideThePanel(node) {
      const panel = this.$refs.panel
      return !!(panel && node && panel.contains(node))
    },

    onDocDown(e) {
      this.startedInside = this.isInsideThePanel(e.target)
    },

    onDocClick(e) {
      const startedInside = this.startedInside
      this.startedInside = false
      if (!this.open) return
      const target = e.target
      const shut = anOutsideClickCloses({
        startedInside,
        endedInside: this.isInsideThePanel(target),
        onTheButton: !!(target && target.closest && target.closest('.ab-help-btn')),
      })
      if (shut) this.setOpen(false)
    },

    onKey(e) {
      if (e.key !== 'Escape' || !this.open) return
      this.setOpen(false)
      const btn = document.querySelector('.ab-help-btn')
      if (btn) btn.focus()
    },

    retry() {
      this.refresh(this.topic)
    },

    selectUrl(e) {
      e.target.select()
    },

    async copyUrl() {
      const text = this.pageUrl
      if (navigator.clipboard && navigator.clipboard.writeText) {
        await navigator.clipboard.writeText(text)
      } else {
        const field = this.$refs.urlField
        if (field) { field.select(); document.execCommand('copy') }
      }
      this.copied = true
      window.setTimeout(() => { this.copied = false }, 1800)
    },
  },

  mounted() {
    document.addEventListener('pointerdown', this.onDocDown, true)
    document.addEventListener('click', this.onDocClick)
    document.addEventListener('keydown', this.onKey)
    window.addEventListener('resize', this.place)
  },

  beforeUnmount() {
    document.removeEventListener('pointerdown', this.onDocDown, true)
    document.removeEventListener('click', this.onDocClick)
    document.removeEventListener('keydown', this.onKey)
    window.removeEventListener('resize', this.place)
  },
}
</script>
