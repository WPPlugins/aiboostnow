<template>
  <div class="ab-mt-4">
    <p class="ab-help ab-mb-2">{{ abT('COM_AIBOOST_CRAWLERS_ROBOTS_PREVIEW_WHEN_WRITTEN') }}</p>

    <div class="ab-chip-row">
      <span class="ab-stat-pill">{{ abT(chipKey('LINES', robots.lines), { n: robots.lines }) }}</span>
      <span class="ab-stat-pill">{{ abT(chipKey('BYTES', robots.bytes), { n: robots.bytes }) }}</span>
      <span class="ab-stat-pill">{{ abT(chipKey('AGENTS', robots.agents.length), { n: robots.agents.length }) }}</span>
      <span class="ab-stat-pill">{{ abT(chipKey('SITEMAPS', robots.sitemaps.length), { n: robots.sitemaps.length }) }}</span>
      <span class="ab-stat-pill">{{ abT('COM_AIBOOST_PREVIEW_COMPUTED_AT', { when: readAt }) }}</span>
    </div>

    <pre v-if="robots.body" class="ab-codeview ab-mt-4" v-html="highlightedRobots"></pre>

    <SiteReachNotice v-if="reachNotice" class="ab-mt-4" :notice="reachNotice" />
    <div v-if="robots.issues.length" class="ab-mt-4">
      <div v-for="issue in robots.issues" :key="issue.id" class="ab-alert ab-alert--block" :class="issueClass(issue)">
        <strong>{{ abT(titleKey(issue)) }}</strong>
        <div>{{ abT(detailKey(issue), issueParams(issue)) }}</div>
      </div>
    </div>
    <div v-else-if="!reachNotice" class="ab-alert ab-alert--success ab-mt-4">{{ abT('COM_AIBOOST_CRAWLERS_ROBOTS_NO_ISSUES') }}</div>
  </div>
</template>

<script>
import { t as abT } from '../i18n.js'
import SiteReachNotice from '../components/SiteReachNotice.vue'
import { robotsNotice, siteReach } from '../siteReach.js'
import { readableAddress } from '../readableAddress.js'
import { readAtLabel, escapeHtml } from '../previewState.js'

const CHIP_KEYS = {
  LINES: ['COM_AIBOOST_CRAWLERS_ROBOTS_CHIP_LINES', 'COM_AIBOOST_CRAWLERS_ROBOTS_CHIP_LINES_ONE'],
  BYTES: ['COM_AIBOOST_CRAWLERS_ROBOTS_CHIP_BYTES', 'COM_AIBOOST_CRAWLERS_ROBOTS_CHIP_BYTES_ONE'],
  AGENTS: ['COM_AIBOOST_CRAWLERS_ROBOTS_CHIP_AGENTS', 'COM_AIBOOST_CRAWLERS_ROBOTS_CHIP_AGENTS_ONE'],
  SITEMAPS: ['COM_AIBOOST_CRAWLERS_ROBOTS_CHIP_SITEMAPS', 'COM_AIBOOST_CRAWLERS_ROBOTS_CHIP_SITEMAPS_ONE'],
}

const COMMENT = /^\s*#/
const DIRECTIVE = /^(\s*)([A-Za-z][A-Za-z0-9-]*\s*:)(\s|$)/

const ISSUE_KEYS = {
  absent: {
    title: 'COM_AIBOOST_ROBOTS_ISSUE_ABSENT_TITLE',
    detail: 'COM_AIBOOST_ROBOTS_ISSUE_ABSENT_DETAIL',
  },
  star_blocks_all: {
    title: 'COM_AIBOOST_ROBOTS_ISSUE_STAR_BLOCKS_ALL_TITLE',
    detail: 'COM_AIBOOST_ROBOTS_ISSUE_STAR_BLOCKS_ALL_DETAIL',
  },
  no_sitemap_line: {
    title: 'COM_AIBOOST_ROBOTS_ISSUE_NO_SITEMAP_LINE_TITLE',
    detail: 'COM_AIBOOST_ROBOTS_ISSUE_NO_SITEMAP_LINE_DETAIL',
  },
  disagrees: {
    title: 'COM_AIBOOST_ROBOTS_ISSUE_DISAGREES_TITLE',
    detail: 'COM_AIBOOST_ROBOTS_ISSUE_DISAGREES_DETAIL',
    detailOne: 'COM_AIBOOST_ROBOTS_ISSUE_DISAGREES_DETAIL_ONE',
  },
}

export default {
  name: 'RobotsPreviewResult',
  components: { SiteReachNotice },
  props: {
    robots: { type: Object, required: true },
  },
  computed: {
    reachNotice() {
      return robotsNotice(siteReach(this.robots.reach), this.robots.managed === true)
    },
    readAt() { return readAtLabel(this.robots.readAt) },
    highlightedRobots() {
      if (!this.robots.body) return ''

      return escapeHtml(readableAddress(this.robots.body)).split('\n').map((line) => {
        if (COMMENT.test(line)) return '<span class="c">' + line + '</span>'

        return line.replace(DIRECTIVE, '$1<span class="k">$2</span>$3')
      }).join('\n')
    },
  },
  methods: {
    abT,
    chipKey(base, n) {
      return CHIP_KEYS[base][n === 1 ? 1 : 0]
    },
    titleKey(issue) { return (ISSUE_KEYS[issue.id] || {}).title || String(issue.id) },
    detailKey(issue) {
      const said = ISSUE_KEYS[issue.id] || {}
      if (Number(issue.count) === 1 && said.detailOne) return said.detailOne

      return said.detail || String(issue.id)
    },
    issueParams(issue) {
      return { n: issue.count || 0, names: (issue.names || []).join(', ') }
    },
    issueClass(issue) {
      const level = issue.level === 'danger' ? 'danger' : issue.level === 'warn' ? 'warning' : 'info'
      return 'ab-alert--' + level
    },
  },
}
</script>

<style scoped>
.ab-chip-row { display: flex; flex-wrap: wrap; gap: 6px; }
.ab-stat-pill {
  background: var(--ab-bg-muted); color: var(--ab-text-muted);
  border: 1px solid var(--ab-border);
  font-size: 11.5px; padding: 3px 9px; border-radius: 10px; font-weight: 500;
}
</style>
