<template>
  <div class="ab-sitemap-preview">
    <div class="ab-sitemap-figures">
      <div class="ab-stats">
        <div class="ab-stat">
          <div class="ab-stat-num">{{ (preview.stats.urls || 0).toLocaleString() }}</div>
          <div class="ab-stat-lbl">{{ preview.stats.isIndex ? abT('COM_AIBOOST_SITEMAP_STAT_FILES') : abT('COM_AIBOOST_SITEMAP_STAT_URLS') }}</div>
        </div>
        <SitemapPreviewImagesPart :preview="preview" />
        <SitemapPreviewHreflangPart :preview="preview" :language-count="languageCount" />
        <div class="ab-stat">
          <div class="ab-stat-num">{{ sizeKb }} KB</div>
          <div class="ab-stat-lbl">{{ abT('COM_AIBOOST_SITEMAP_STAT_SIZE') }}</div>
        </div>
      </div>
      <p class="ab-sitemap-dates">
        <span>{{ abT('COM_AIBOOST_SITEMAP_LASTMOD_LINE', { when: preview.stats.latest || '—' }) }}</span>
        <span>{{ abT('COM_AIBOOST_SITEMAP_READ_LINE', { when: readAt }) }}</span>
      </p>
    </div>

    <div v-if="preview.stats.isSitemap" class="ab-alert ab-alert--success">
      {{ preview.stats.isIndex ? abT('COM_AIBOOST_SITEMAP_VALID_INDEX') : abT('COM_AIBOOST_SITEMAP_VALID') }}
    </div>
    <div v-else class="ab-alert ab-alert--warning ab-alert--block">
      <strong>{{ abT('COM_AIBOOST_SITEMAP_NOT_A_SITEMAP_TITLE') }}</strong>
      <div class="ab-alert__body">{{ preview.stats.parsed ? abT('COM_AIBOOST_SITEMAP_NOT_A_SITEMAP_BODY') : abT('COM_AIBOOST_SITEMAP_MALFORMED_BODY') }}</div>
    </div>

    <div v-if="parts.length" class="ab-sitemap-files">
      <div class="ab-eyebrow">{{ abT('COM_AIBOOST_SITEMAP_FILES_HEAD') }}</div>
      <table class="ab-mini-table">
        <tr v-for="part in parts" :key="part.url">
          <td>
            <a v-if="part.opens" class="ab-link" :href="part.url" @click="openPart($event, part.url)">{{ readableAddress(partPath(part.url)) }}</a>
            <span v-else>{{ readableAddress(part.url) }}</span>
          </td>
          <td class="ab-text-end">{{ part.lastmod }}</td>
        </tr>
      </table>
    </div>

    <div class="ab-grid-2" v-if="pathCount || languageCount">
      <div v-if="pathCount">
        <div class="ab-eyebrow">{{ abT('COM_AIBOOST_SITEMAP_TOP_PATHS') }}</div>
        <table class="ab-mini-table">
          <tr v-for="(c, p) in preview.stats.paths" :key="p">
            <td><code>{{ readableAddress(p) }}</code></td>
            <td class="ab-text-end">{{ c.toLocaleString() }}</td>
          </tr>
        </table>
      </div>
      <SitemapPreviewLanguagesPart :preview="preview" :language-count="languageCount" />
    </div>

    <div class="ab-eyebrow">
      {{ abT('COM_AIBOOST_SITEMAP_XML_OUTPUT') }}
      <span class="ab-sec-meta">{{ abT('COM_AIBOOST_SITEMAP_XML_LINES', { shown: Math.min(lines, totalXmlLines), total: totalXmlLines }) }}</span>
    </div>
    <pre class="ab-xml"><code v-html="highlightedXml"></code></pre>
    <div v-if="totalXmlLines > lines" class="ab-text-center ab-mt-2">
      <button type="button" class="ab-btn ab-btn--ghost" @click="$emit('more')">
        {{ abT('COM_AIBOOST_SITEMAP_SHOW_MORE') }}
      </button>
    </div>
    <div v-if="preview.truncated" class="ab-help">{{ abT('COM_AIBOOST_SITEMAP_TRUNCATED') }}</div>
  </div>
</template>

<script>
import { t as abT } from '../i18n.js'
import { readableAddress } from '../readableAddress.js'
import { readAtLabel, escapeHtml } from '../previewState.js'
import SitemapPreviewImagesPart from '#edition/parts/SitemapPreviewImagesPart.vue'
import SitemapPreviewHreflangPart from '#edition/parts/SitemapPreviewHreflangPart.vue'
import SitemapPreviewLanguagesPart from '#edition/parts/SitemapPreviewLanguagesPart.vue'

const BYTES_PER_KB = 1024

export default {
  name: 'SitemapPreviewResult',
  components: { SitemapPreviewImagesPart, SitemapPreviewHreflangPart, SitemapPreviewLanguagesPart },
  props: {
    preview: { type: Object, required: true },
    lines:   { type: Number, default: 200 },
  },
  emits: ['more', 'open'],
  computed: {
    readAt() { return readAtLabel(this.preview.readAt) },
    pathCount() { return Object.keys(this.preview.stats.paths || {}).length },
    parts() { return Array.isArray(this.preview.stats.parts) ? this.preview.stats.parts : [] },
    languageCount() { return Object.keys(this.preview.stats.languages || {}).length },
    sizeKb() { return Math.round((this.preview.bytes || 0) / BYTES_PER_KB * 10) / 10 },
    totalXmlLines() {
      return this.preview.xml ? this.preview.xml.split('\n').length : 0
    },
    highlightedXml() {
      if (!this.preview.xml) return ''
      return this.preview.xml.split('\n').slice(0, this.lines).map((line) => {
        const [, indent, text] = line.replace(/\r$/, '').match(/^([ \t]*)(.*)$/)
        const coloured = escapeHtml(readableAddress(text))
          .replace(/(&lt;\/?)([a-zA-Z][\w:-]*)/g, '$1<span class="ab-xml-tag">$2</span>')
          .replace(/\s([a-zA-Z][\w:-]*)=&quot;/g, ' <span class="ab-xml-attr">$1</span>=&quot;')
        return '<span class="ab-xml-line"><span class="ab-xml-indent">' + indent.replace(/\t/g, '  ')
          + '</span><span class="ab-xml-text">' + coloured + '</span></span>'
      }).join('')
    },
  },
  methods: {
    abT,
    readableAddress,

    partPath(url) {
      try {
        const at = new URL(url)
        return at.pathname + at.search
      } catch (e) {
        return url
      }
    },

    openPart(event, url) {
      if (event && (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey)) return
      if (event) event.preventDefault()
      this.$emit('open', url)
    },
  },
}
</script>

<!--
  ⛔ **NO `<style scoped>` BLOCK, AND THAT IS DELIBERATE.** Every private name this
  component draws — `.ab-sitemap-preview`, `.ab-sitemap-figures`, `.ab-sitemap-dates`,
  `.ab-stat-num`, `.ab-stat-lbl`, `.ab-xml`, `.ab-mini-table`, `.ab-sec-meta` — lives in
  `v1/component/com_aiboost/media/css/ab-components.css`, under the heading that names the
  XML Sitemap screen. Ticket 11 moved them out of `SitemapTab.vue` and this markup arrived
  here from that same file: a rule added back here re-opens what that pass closed.
  ⚠️ **THE XML BOX MUST NOT CAP ITSELF.** It draws inside the dialog's own scrolling body,
  which is held to 88vh by the dialog family. Its `max-height: 460px; overflow: auto` was
  deleted from the sheet in the same change, because inside a dialog it is a second
  scrollbar inside the first.
-->
