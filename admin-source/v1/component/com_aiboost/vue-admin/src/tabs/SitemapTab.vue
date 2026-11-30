<template>
  <div class="ab-settings-tab ab-screen">

    <FeatureOffStrip v-if="s.enable_sitemap !== '1'" field="enable_sitemap" text-key="COM_AIBOOST_FEATURE_OFF_SITEMAP"
      :where="abT('COM_AIBOOST_SITEMAP_HEAD')" anchor="ab-sec-sitemap" />

    <div class="ab-section" id="ab-sec-sitemap">
      <SectionHeader :number="1" :title="abT('COM_AIBOOST_SITEMAP_HEAD')">
        <template #actions>
          <SitemapFileButton v-model:open="previewOpen" />
        </template>
      </SectionHeader>
      <div class="ab-section__body">
        <SiteReachNotice :notice="reachNotice" />
        <ToggleRow v-model="s.enable_sitemap" field="enable_sitemap"
          :label="abT('COM_AIBOOST_SITEMAP_ENABLE')">
          <template #help>
            <TransText :text="abT('COM_AIBOOST_SITEMAP_INTRO')">
              <template #file><code>/sitemap.xml</code></template>
            </TransText>
          </template>
        </ToggleRow>
      </div>
    </div>

    <div class="ab-section" id="ab-sec-sitemap-include">
      <SectionHeader :number="2" :title="abT('COM_AIBOOST_SITEMAP_INCLUDE_HEAD')" />
      <div class="ab-section__body">
        <div class="ab-toggle-grid ab-toggle-grid--4">
          <ToggleRow v-model="s.sitemap_articles" field="sitemap_articles"
            class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
            :label="abT('COM_AIBOOST_SITEMAP_INCLUDE_ARTICLES')"
            :help="abT('COM_AIBOOST_SITEMAP_INCLUDE_ARTICLES_HELP')" />
          <ToggleRow v-model="s.sitemap_categories" field="sitemap_categories"
            class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
            :label="abT('COM_AIBOOST_SITEMAP_INCLUDE_CATEGORIES')"
            :help="abT('COM_AIBOOST_SITEMAP_INCLUDE_CATEGORIES_HELP')" />
          <ToggleRow v-model="s.sitemap_menu_items" field="sitemap_menu_items"
            class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
            :label="abT('COM_AIBOOST_SITEMAP_INCLUDE_MENUS')"
            :help="abT('COM_AIBOOST_SITEMAP_INCLUDE_MENUS_HELP')" />
          <ToggleRow v-model="s.sitemap_tags" field="sitemap_tags"
            class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
            :label="abT('COM_AIBOOST_SITEMAP_INCLUDE_TAGS')"
            :help="abT('COM_AIBOOST_SITEMAP_INCLUDE_TAGS_HELP')" />
        </div>
      </div>
    </div>

    <div class="ab-section" id="ab-sec-sitemap-split">
      <SectionHeader :number="3">
        {{ abT('COM_AIBOOST_SITEMAP_SPLIT_HEAD') }}
        <SectionTagPart class="ab-ml-1" />
      </SectionHeader>
      <div class="ab-section__body">
        <SitemapSplitPart>
          <div v-if="serves('sitemap_limit')" class="ab-sitemap-limit">
            <ManifestField
              :field="manifestField('sitemap_limit')"
              :active="isActive('sitemap_limit')"
              :model-value="limitShown"
              @update:model-value="v => { s.sitemap_limit = v }"
            />
          </div>
        </SitemapSplitPart>
      </div>
    </div>

    <div class="ab-section" id="ab-sec-sitemap-submit">
      <SectionHeader :number="4" :title="abT('COM_AIBOOST_SITEMAP_SUBMIT_HEAD')" />
      <div class="ab-section__body">
        <div class="ab-alert ab-alert--info">
          <span class="ab-alert__icon" aria-hidden="true"><AbIcon name="info" /></span>
          <div>
            <p><strong>{{ abT('COM_AIBOOST_SITEMAP_SUBMIT_GSC_LEAD') }}</strong>
            {{ abT('COM_AIBOOST_SITEMAP_SUBMIT_GSC_REST') }}</p>
          </div>
        </div>

        <div class="ab-eyebrow">{{ abT('COM_AIBOOST_SITEMAP_QUICK_ACTIONS') }}</div>
        <div class="ab-action-grid">
          <a class="ab-btn ab-btn--ghost" :href="gscSubmitUrl" target="_blank" rel="noopener">
            {{ abT('COM_AIBOOST_SITEMAP_OPEN_GSC') }}
          </a>
          <a class="ab-btn ab-btn--ghost" href="https://www.bing.com/webmasters/sitemaps" target="_blank" rel="noopener">
            {{ abT('COM_AIBOOST_SITEMAP_OPEN_BING') }}
          </a>
          <button type="button" class="ab-btn ab-btn--ghost" @click="copyUrl">
            {{ copied ? abT('COM_AIBOOST_SITEMAP_COPIED') : abT('COM_AIBOOST_SITEMAP_COPY_SITEMAP_URL') }}
          </button>
        </div>
      </div>
    </div>

    <SitemapNewsPart :s="s" />


    <SitemapImagesPart :s="s" />

  </div>
</template>

<script>
import ManifestField from '../components/ManifestField.vue'
import AbIcon from '../components/AbIcon.vue'
import FeatureOffStrip from '../components/FeatureOffStrip.vue'
import SitemapFileButton from './SitemapFileButton.vue'
import SiteReachNotice from '../components/SiteReachNotice.vue'
import SitemapSplitPart from '#edition/parts/SitemapSplitPart.vue'
import SitemapNewsPart from '#edition/parts/SitemapNewsPart.vue'
import SitemapImagesPart from '#edition/parts/SitemapImagesPart.vue'
import SectionTagPart from '#edition/parts/SectionTagPart.vue'
import { contentNotice, siteReach } from '../siteReach.js'
import { siteRootUrl } from '../previewState.js'
import { copiedLabelMixin } from '../copyText.js'
import { screenManifestMixin } from '../screenManifest.js'
import { offeredLimit } from '../sitemapLimit.js'
import { scrollToSection } from '../sectionAnchors.js'

export default {
  name: 'SitemapTab',
  components: { ManifestField, AbIcon, FeatureOffStrip, SitemapFileButton, SiteReachNotice, SitemapSplitPart, SitemapNewsPart, SitemapImagesPart, SectionTagPart },
  mixins: [
    screenManifestMixin('search-engines'),
    copiedLabelMixin,
  ],
  props: {
    s: { type: Object, required: true },
  },

  data() {
    return {
      previewOpen: false,
    }
  },

  computed: {
    reachNotice() {
      return contentNotice(siteReach())
    },
    limitShown() {
      return offeredLimit(this.manifestField('sitemap_limit'), this.s.sitemap_limit)
    },

    sitemapUrl() { return siteRootUrl('sitemap.xml') },
    gscSubmitUrl() {
      try {
        const u    = new URL(this.sitemapUrl)
        const host = u.hostname.replace(/^www\./, '')
        return `https://search.google.com/search-console/sitemaps?resource_id=${encodeURIComponent('sc-domain:' + host)}`
      } catch (e) {
        return 'https://search.google.com/search-console/sitemaps'
      }
    },
  },

  watch: {
    '$route.query.section': {
      immediate: true,
      handler(section) {
        this.openSection(String(section || ''))
      },
    },
  },

  methods: {
    /* ⛔ `preview` HAS NO ANCHOR TO SCROLL TO — Bojan, 2026-09-16: "nema ancor samo modal".
       The preview stopped being section 07 and became a dialog, so the address opens it.
       The other five ids are still sections on this screen and still scroll. */
    openSection(id) {
      this.previewOpen = id === 'preview'
      if (this.previewOpen) return

      this.$nextTick(() => scrollToSection('search-engines', id))
    },

    copyUrl() { return this.confirmCopy(this.sitemapUrl) },
  },
}
</script>

<!--
  ⛔ **THIS SCREEN HAS NO `<style scoped>` BLOCK, AND THAT IS TICKET 11'S DOING.** Its
  private names — the prose list, the action row, the compact alert and the hreflang
  status — live in `v1/component/com_aiboost/media/css/ab-components.css`, at the end of
  the file, under a heading that names this screen. Nothing was restyled on the way: every
  name was already private here, and each was checked against that sheet before it moved.
  ⚠️ **SIX OF THAT HEADING'S RULES NOW DRESS THE DIALOG, NOT THIS SCREEN** — the address
  bar, the stat tile's two text rows, the XML box, the mini tables, the section meta and the
  preview column went with section 07 into `SitemapFileModal.vue` and
  `SitemapPreviewResult.vue`. They stay in that one sheet, beside the rules they were
  written with, because the screen and its dialog are one thing to a reader.
  ⛔ **`.ab-priority-grid` IS NOT THERE — IT IS DELETED**, and so are the two per-type runs
  that wore it (ticket 06). This screen draws no three-column grid. Do not restore either.
  ⚠️ **Adding a rule back here re-opens the thing the pass closed.** A rule this screen
  needs belongs in the sheet, beside the ones that went before it.
-->
