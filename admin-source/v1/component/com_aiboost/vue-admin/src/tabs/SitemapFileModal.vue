<template>
  <AbDialog
    wide :title="abT('COM_AIBOOST_SITEMAP_PREVIEW_HEAD')"
    :close-label="abT('COM_AIBOOST_CLOSE')" @close="$emit('close')"
  >
    <template #body>
      <button v-if="part.open" type="button" class="ab-link-btn ab-link ab-sitemap-back" ref="backBtn" @click="back">
        {{ abT('COM_AIBOOST_SITEMAP_BACK_TO_INDEX') }}
      </button>

      <div class="ab-sitemap-urlbar" ref="urlbar">
        <div class="ab-sitemap-url">{{ readableAddress(sitemapUrl) }}</div>
        <button type="button" class="ab-btn ab-btn--ghost" @click="copyUrl"
          :title="copied ? abT('COM_AIBOOST_SITEMAP_COPIED_TITLE') : abT('COM_AIBOOST_SITEMAP_COPY_URL')">
          {{ copied ? abT('COM_AIBOOST_SITEMAP_COPIED') : abT('COM_AIBOOST_SITEMAP_COPY_URL') }}
        </button>
        <a class="ab-btn ab-btn--ghost" :href="sitemapUrl" target="_blank" rel="noopener">{{ abT('COM_AIBOOST_SITEMAP_OPEN') }}</a>
      </div>

      <div class="ab-help">{{ abT('COM_AIBOOST_SITEMAP_PREVIEW_HINT') }}</div>

      <div class="ab-help">
        <TransText :text="abT('COM_AIBOOST_SITEMAP_NO_WEIGHTING')">
          <template #priority><code>priority</code></template>
          <template #changefreq><code>changefreq</code></template>
        </TransText>
      </div>

      <div v-if="preview.error" class="ab-alert ab-alert--danger">
        {{ preview.error }}
      </div>

      <div v-else-if="preview.readAt && !preview.reachable" class="ab-alert ab-alert--warning ab-alert--block">
        <template v-if="part.open">
          <strong>{{ abT('COM_AIBOOST_SITEMAP_FILE_UNREACHABLE_TITLE') }}</strong>
          <div>{{ abLine(unreachableLine(preview, readableAddress(part.open))) }}</div>
        </template>
        <template v-else>
          <strong>{{ abT('COM_AIBOOST_SITEMAP_UNREACHABLE_TITLE') }}</strong>
          <div>{{ abLine(unreachableLine(preview)) }}</div>
        </template>
      </div>

      <SitemapPreviewResult
        v-else-if="preview.readAt"
        :preview="preview"
        :lines="xmlPreviewLines"
        @more="xmlPreviewLines += XML_LINES_STEP"
        @open="openPart"
      />

      <BusyState v-if="preview.loading && !preview.readAt"
        :label="abT('COM_AIBOOST_SITEMAP_BUSY_LABEL')"
        :note="abT('COM_AIBOOST_SITEMAP_BUSY_NOTE')" />

    </template>

    <template #foot>
      <button type="button" class="ab-btn ab-btn--default push"
        :disabled="preview.loading" :aria-busy="preview.loading" @click="load">
        {{ abT('COM_AIBOOST_REFRESH') }}
      </button>
      <button type="button" class="ab-btn ab-btn--primary" ref="closeBtn" @click="$emit('close')">{{ abT('COM_AIBOOST_CLOSE') }}</button>
    </template>
  </AbDialog>
</template>

<script>
import AbDialog from '../components/AbDialog.vue'
import SitemapPreviewResult from './SitemapPreviewResult.vue'
import { t as abT } from '../i18n.js'
import { readableAddress } from '../readableAddress.js'
import { unreachableLine } from '../sitemapUnreachableLine.js'
import { previewSitemap } from '../api.js'
import {
  sitemapState, readSitemap, siteRootUrl, sitemapPartState, openSitemapPart, closeSitemapPart,
} from '../previewState.js'
import { copiedLabelMixin } from '../copyText.js'

const XML_LINES_FIRST = 200
const XML_LINES_STEP = 300

export default {
  name: 'SitemapFileModal',
  components: { AbDialog, SitemapPreviewResult },
  mixins: [copiedLabelMixin],
  emits: ['close'],
  data() {
    return {
      index: sitemapState,
      part: sitemapPartState,
      xmlPreviewLines: XML_LINES_FIRST,
      XML_LINES_STEP,
    }
  },
  computed: {
    preview() { return this.part && this.part.open ? this.part : this.index },
    sitemapUrl() { return this.part && this.part.open ? this.part.open : siteRootUrl('sitemap.xml') },
  },
  methods: {
    abT,
    readableAddress,
    unreachableLine,
    abLine(line) { return abT(line.key, line.params) },

    load() {
      if (this.part && this.part.open) return this.readPart(this.part.open)
      return readSitemap(previewSitemap)
    },

    readPart(url) {
      return openSitemapPart(previewSitemap, url)
    },

    openPart(url) {
      this.xmlPreviewLines = XML_LINES_FIRST
      const read = this.readPart(url)
      this.$nextTick(() => { try { this.$refs.backBtn && this.$refs.backBtn.focus() } catch (e) { } })
      return read
    },

    back() {
      closeSitemapPart()
      this.xmlPreviewLines = XML_LINES_FIRST
      this.$nextTick(() => {
        try {
          if (this.$refs.urlbar) this.$refs.urlbar.scrollIntoView({ block: 'nearest' })
          if (this.$refs.closeBtn) this.$refs.closeBtn.focus({ preventScroll: true })
        } catch (e) { }
      })
    },
  },
  mounted() {
    closeSitemapPart()
    this.load()
    this.$nextTick(() => { try { this.$refs.closeBtn && this.$refs.closeBtn.focus() } catch (e) { } })
  },
}
</script>

<!--
  ⚠️ **THE FETCH IS THIS COMPONENT'S, NOT THE BUTTON'S.** The dialog reads the served
  sitemap in its own `mounted()`, exactly as `RobotsFileModal.vue` does, so the standing
  rule holds — the preview fetches on a click and never on a screen's render. Opening the
  dialog IS the click.
  ⛔ **`AbDialog` TAKES NO FOCUS RULE OF ITS OWN**, because the admin's dialogs focus three
  different controls. This one names Close, so a keyboard reader can dismiss it without
  reaching for the mouse.
  ⚠️ **THE COPY LABEL CONFIRMS A COPY THAT HAPPENED, not one that was attempted.** Both
  routes in `src/copyText.js` report back, and on an admin where neither works the address
  stays selectable above the button.
  ⛔ **THE TWO GREY PARAGRAPHS SIT ABOVE THE RESULT, NOT UNDER IT.** They were last in section
  07 and the move carried them there unchanged — which put both under a 479-line XML box inside a
  body that scrolls, so an opus read of the frames could not find either of them on the bed. In a
  dialog, everything after the XML box is off-screen on open.
  ⛔ **THE ADDRESS IS TEXT, NOT AN `<input>`, AND THAT IS BOJAN'S RULING OF 2026-09-16.**
  MEASURED on `j6pro` at 0.273.1: uncapped, the field reads the whole address at 1280 and 1900
  (689px of field for a 689px value) and is 47px short at 390, where no single line can hold it
  — a phone dialog is 390px wide whatever the field is told. Shown the three answers, he chose
  wrapping over a smaller face on the phone, because a longer address cuts again at 11px and
  never cuts when it wraps. `user-select: all` keeps the one-click select the field gave.
-->
