<template>
  <div v-if="read && !read.running" id="ab-site-analysis">
  <h3 class="ab-fw-bold ab-mb-1">{{ siteHeadline }}</h3>
  <div v-if="read.stopped" class="ab-alert ab-alert--warning ab-alert--block ab-mb-2">
    <div class="ab-alert__body">
      {{ abT('COM_AIBOOST_ANALYZER_STOPPED', { done: read.pages.attempted, total: read.total }) }}
    </div>
  </div>
  <div v-else-if="capped" class="ab-alert ab-alert--warning ab-alert--block ab-mb-2">
    <div class="ab-alert__body">{{ abT(capped.key, capped.params) }}</div>
  </div>
  <p class="ab-help ab-mb-2">{{ abT('COM_AIBOOST_ANALYZER_READ_AT', { time: siteReadAt }) }}</p>
  <p v-if="reading" class="ab-help ab-mb-1">{{ abT(reading.key, reading.params) }}</p>

  <template v-if="badges.length">
    <div class="ab-cluster ab-mt-3">
      <span v-for="one in badges" :key="one.at" class="ab-badge" :class="one.tone">
        {{ abT(one.key, { count: one.count }) }}
      </span>
    </div>
  </template>

  <template v-if="rows.length">
    <h3 class="ab-fw-bold ab-mt-4 ab-mb-2">{{ abT('COM_AIBOOST_ANALYZER_LIST_HEAD') }}</h3>
    <ResultsFilter v-model="filter" :chips="chips" />
    <p v-if="!visible.length" class="ab-help">{{ abT('COM_AIBOOST_ANALYZER_FILTER_EMPTY') }}</p>

    <div v-else class="ab-table-scope">
      <table class="ab-table ab-table--stack ab-table--openable ab-table--disclose ab-site-read">
        <thead>
          <tr>
            <th>{{ colVerdict }}</th>
            <th>{{ colCheck }}</th>
            <th>{{ colPages }}</th>
            <th>{{ colDetail }}</th>
          </tr>
        </thead>
        <tbody>
          <template v-for="row in visible" :key="row.check">
            <tr v-bind="rowBind(row)">
              <td :data-label="colVerdict">
                <span class="ab-badge" :class="tone(row.level)">{{ levelWord(row.level) }}</span>
              </td>
              <td class="ab-fw-semibold" :data-label="colCheck">{{ checkLabel(row) }}</td>
              <td :data-label="colPages">{{ ratio(row) }}</td>
              <td class="ab-table__open" :data-label="colDetail">
                <span v-if="opens(row)" class="ab-table__open-say">
                  <span class="ab-table__open-word">{{ abT(discloseSay(isOpen(row))) }}</span>
                  <AbIcon name="chevron" />
                </span>
                <span v-else class="ab-text-muted">{{ abT(discloseNone()) }}</span>
              </td>
            </tr>
            <tr v-if="isOpen(row) && row.check === LOADS_CHECK" class="is-detail">
              <td colspan="4">
                <p class="ab-help ab-fw-medium">{{ abT(unread.key, unread.params) }}</p>
                <div id="ab-loads-list">
                  <template v-for="group in unreadGroups" :key="group.kind">
                    <p class="ab-help ab-mt-3">{{ abT(group.key) }}</p>
                    <ul class="ab-help ab-linklist">
                      <li v-for="one in group.entries" :key="one.url">
                        <a class="ab-link" :href="one.url" target="_blank" rel="noopener">{{ readableAddress(one.url) }}</a>
                        <span v-if="one.said" class="ab-d-block">{{ one.said }}</span>
                        <span v-if="one.menu || one.edit" class="ab-cluster ab-mt-1">
                          <SiteAnalysisMenuLinkPart :one="one" />
                          <a v-if="one.edit" class="ab-link" :href="one.edit" target="_blank" rel="noopener">{{ abT('COM_AIBOOST_ANALYZER_EDIT_ARTICLE') }}</a>
                        </span>
                      </li>
                    </ul>
                  </template>
                </div>
              </td>
            </tr>
            <tr v-else-if="isOpen(row)" class="is-detail">
              <td colspan="4">
                <p v-if="row.level !== 'info'" class="ab-help">{{ sentence(row) }}</p>
                <p class="ab-help ab-mt-1">
                  <span class="ab-fw-medium">{{ abT('COM_AIBOOST_ANALYZER_ADVICE_HEAD') }}: </span>{{ advice(row) }}
                </p>
                <p class="ab-help ab-mt-1">
                  <span class="ab-fw-medium">{{ abT('COM_AIBOOST_ANALYZER_WHY_HEAD') }}: </span>{{ checkWhy(row) }}
                </p>
                <p v-if="row.urls.length" class="ab-help ab-mt-1 ab-fw-medium">{{ abT('COM_AIBOOST_ANALYZER_AFFECTED_HEAD') }}</p>
                <ul v-if="row.urls.length" class="ab-help ab-linklist">
                  <li v-for="one in row.urls.slice(0, 10)" :key="one">
                    <a class="ab-link" :href="one" target="_blank" rel="noopener">{{ readableAddress(one) }}</a>
                  </li>
                </ul>
                <p v-if="findingHref(row)" class="ab-mt-1">
                  <a class="ab-btn ab-btn--subtle ab-btn--sm" :href="findingHref(row)"
                     target="_blank" rel="noopener">
                    {{ abT('COM_AIBOOST_ANALYZER_OPEN_SETTINGS') }}
                  </a>
                </p>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
  </template>
  </div>
</template>

<script>
import ResultsFilter from './ResultsFilter.vue'
import SiteAnalysisMenuLinkPart from '#edition/parts/SiteAnalysisMenuLinkPart.vue'
import { computed, ref } from 'vue'
import { readAtLabel } from '../previewState.js'
import { siteReadOf } from '../siteRead.js'
import { sweepState } from '../urlStatusState.js'
import {
  LOADS_CHECK,
  UNREADABLE_SHOWN,
  affected,
  cappedSay,
  checkDisclosure,
  checkLabel,
  checkWhy,
  chipsFor,
  discloseNone,
  discloseSay,
  findingAdvice,
  findingHref,
  findingSentence,
  levelWord,
  loadsGroups,
  loadsLine,
  pageBadges,
  readingSay,
  tone,
  unreadableSay,
  visibleRows,
} from '../analyzerView.js'
import { articleEditHref, menuItemEditHref } from '../cmsLinks.js'
import { t as abT } from '../i18n.js'
import { readableAddress } from '../readableAddress.js'

export default {
  name: 'SiteAnalysisResult',
  components: { ResultsFilter, SiteAnalysisMenuLinkPart },

  setup() {
    const read = computed(() => siteReadOf(sweepState.job))
    const filter = ref('all')
    const rows = computed(() => (read.value ? read.value.rows : []))
    const pages = computed(() => (read.value ? read.value.pages : { fail: 0, warn: 0, clean: 0, total: 0 }))
    const unreadable = computed(() => (read.value ? read.value.unreadable : []))
    const disclosure = checkDisclosure()

    const siteHeadline = computed(() => {
      if (!pages.value.total) return abT('COM_AIBOOST_ANALYZER_SITE_NONE')
      return abT(pages.value.fail + pages.value.warn === 0
        ? 'COM_AIBOOST_ANALYZER_SITE_CLEAN'
        : 'COM_AIBOOST_ANALYZER_SITE_ATTENTION')
    })

    return {
      abT,
      readableAddress,
      read,
      filter,
      rows,
      siteHeadline,
      siteReadAt: computed(() => (read.value ? readAtLabel(read.value.readAt) : '')),
      chips: computed(() => chipsFor(rows.value)),
      visible: computed(() => visibleRows(rows.value, filter.value)),

      badges: computed(() => pageBadges(pages.value)),
      capped: computed(() => (read.value
        ? cappedSay({ truncated: read.value.truncated, cap: read.value.total, read: pages.value.total })
        : null)),
      reading: computed(() => readingSay({
        read: pages.value.total,
        missed: unreadable.value.length,
      })),
      unread: computed(() => unreadableSay({
        missed: unreadable.value.length,
        shown: UNREADABLE_SHOWN,
      })),
      LOADS_CHECK,
      unreadGroups: computed(() => loadsGroups(unreadable.value.slice(0, UNREADABLE_SHOWN))
        .map((group) => ({
          ...group,
          entries: group.entries.map((bad) => ({
            url: bad.url, said: loadsLine(bad), menu: menuItemEditHref(bad.menuItem), edit: articleEditHref(bad.url),
          })),
        }))),

      colCheck: computed(() => abT('COM_AIBOOST_ANALYZER_COL_CHECK')),
      colVerdict: computed(() => abT('COM_AIBOOST_ANALYZER_COL_VERDICT')),
      colPages: computed(() => abT('COM_AIBOOST_ANALYZER_COL_PAGES')),
      colDetail: computed(() => abT('COM_AIBOOST_ANALYZER_COL_DETAIL')),
      ratio: (row) => { const said = affected(row); return abT(said.key, said.params) },

      opens: (row) => disclosure.opens(row),
      isOpen: (row) => disclosure.isOpen(row),
      rowBind: (row) => disclosure.bind(row),
      discloseSay,
      discloseNone,

      checkLabel,
      checkWhy,
      sentence: findingSentence,
      advice: findingAdvice,
      tone,
      levelWord,
      findingHref,
    }
  },
}
</script>
