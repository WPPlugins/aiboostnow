<template>
  <div ref="root" class="ab-screen">
    <PageHeader :title="abT('COM_AIBOOST_NAV_PAGES')">
      <HelpButton :topic="helpTopic" />
    </PageHeader>

    <HelpPanel :topic="helpTopic" />

    <div class="ab-subtab-nav" role="tablist">
      <button
        v-for="entry in tabs" :key="entry.id"
        type="button" role="tab"
        :class="['ab-subtab-nav__btn', { 'is-active': tab === entry.id }]"
        :aria-selected="tab === entry.id ? 'true' : 'false'"
        @click="pick(entry.id)"
      >{{ entry.label }}</button>
    </div>

    <div v-show="tab === 'list'" id="ab-pages-overview" class="ab-screen">
      <div class="ab-panel">
        <p class="ab-page-desc">{{ abT('COM_AIBOOST_PAGES_INTRO') }}</p>
        <p class="ab-page-desc">{{ abT('COM_AIBOOST_PAGES_READONLY') }}</p>
      </div>

    <section class="ab-section">
      <SectionHeader :number="1" :title="abT('COM_AIBOOST_PAGES_TABLE_HEAD')" />

      <div class="ab-section__body">
        <div class="ab-filters ab-pages-filters ab-mb-3">
          <div class="ab-field grow">
            <label class="ab-label" for="ab-pages-search">{{ abT('COM_AIBOOST_PAGES_SEARCH_LABEL') }}</label>
            <input
              id="ab-pages-search" v-model="search" type="text" class="ab-input"
              :placeholder="abT('COM_AIBOOST_PAGES_SEARCH_PLACEHOLDER')"
              @keyup.enter="runSearch()"
            >
          </div>

          <div class="ab-field">
            <label class="ab-label" for="ab-pages-kind">{{ abT('COM_AIBOOST_PAGES_KIND_LABEL') }}</label>
            <div class="ab-select-field">
              <select id="ab-pages-kind" v-model="kind" class="ab-select" @change="runKind()">
                <option value="">{{ abT('COM_AIBOOST_PAGES_KIND_ALL') }}</option>
                <option v-for="one in table.kinds" :key="one" :value="one">{{ kindWord(one) }}</option>
              </select>
            </div>
          </div>

        </div>

        <div v-if="table.writeError" class="ab-alert ab-alert--danger ab-alert--block ab-mb-3">
          <div class="ab-alert__body">{{ table.writeError }}</div>
        </div>

        <div :class="['ab-notice', scanTone, 'ab-mb-3']">
          <span class="ab-notice__tag">{{ abT('COM_AIBOOST_PAGES_SCAN_HEAD') }}</span>

          <span class="ab-notice__msg">
            <BusyState
              v-if="scanRunning"
              inline
              :label="abT('COM_AIBOOST_PAGES_SCAN_BUSY', { done: scanDone, total: scanTotal })"
            />
            <b v-if="scanLead" class="ab-pages-scan__lead">{{ scanLead }}</b>
            <span v-if="scanDetail">{{ scanDetail }}</span>

            <span v-if="scanRunning && scanCurrentUrl" class="ab-mono ab-pages-scan-url">{{ readableAddress(scanCurrentUrl) }}</span>
          </span>

          <span class="ab-notice__acts">
            <button
              v-if="!scanRunning" type="button" class="ab-btn ab-btn--sm ab-btn--primary"
              :disabled="sweep.loading" @click="startScan()"
            >{{ abT(hasScan ? 'COM_AIBOOST_PAGES_SCAN_RESTART' : 'COM_AIBOOST_PAGES_SCAN_START') }}</button>

            <button
              v-if="scanRunning" type="button" class="ab-btn ab-btn--sm ab-btn--default"
              @click="stopScan()"
            >{{ abT('COM_AIBOOST_PAGES_SCAN_STOP') }}</button>

            <button
              v-if="scanRunning && !sweep.stepping" type="button" class="ab-btn ab-btn--sm ab-btn--default"
              @click="resumeScan()"
            >{{ abT('COM_AIBOOST_PAGES_SCAN_RESUME') }}</button>

          </span>
        </div>

        <div class="ab-row ab-mb-3">
          <button
            v-for="chip in scanChips" :key="chip.key"
            type="button"
            :class="['ab-chip', { 'is-active': (table.group || 'all') === chip.key }]"
            :aria-pressed="(table.group || 'all') === chip.key ? 'true' : 'false'"
            @click="runGroup(chip.key)"
          >
            <span v-if="chip.dot !== ''" :class="['dot', chip.dot]" aria-hidden="true"></span>
            {{ chip.label }}
            <span v-if="chip.count !== null && chip.measured" class="n">{{ chip.count }}</span>
            <span
              v-else-if="chip.count !== null" class="n"
              :title="abT('COM_AIBOOST_PAGES_GROUP_NOT_SCANNED')"
              :aria-label="abT('COM_AIBOOST_PAGES_GROUP_NOT_SCANNED')"
            >—</span>
          </button>

          <div class="ab-check ab-pages-handset">
            <input
              id="ab-pages-handset" class="ab-check__input" type="checkbox"
              :checked="table.handSet" @change="runHandSet($event.target.checked)"
            >
            <label class="ab-check__label" for="ab-pages-handset">
              {{ abT('COM_AIBOOST_PAGES_HANDSET_FILTER', { count: table.handSetCount }) }}
            </label>
          </div>
        </div>

        <p v-if="scanPartial" class="ab-help">
          {{ abT('COM_AIBOOST_PAGES_MEASURED_ON', { scanned: table.scanned, total: scanAll }) }}
        </p>
        <p class="ab-help ab-mb-1 ab-pages-site-default">
          <b>{{ abT('COM_AIBOOST_PAGES_SITE_DEFAULT') }}</b>
          <span class="ab-mono">{{ siteDefaultLabel }}</span>
          <a :href="siteRobotsHref()">{{ abT('COM_AIBOOST_PAGES_SITE_DEFAULT_LINK') }}</a>
        </p>
        <p class="ab-help ab-mb-3">{{ abT('COM_AIBOOST_PAGES_TRISTATE_CAPTION') }}</p>

        <div v-if="table.error" class="ab-alert ab-alert--danger ab-alert--block ab-mb-3">
          <div class="ab-alert__body">{{ table.error }}</div>
        </div>

        <BusyState
          v-if="table.loading && !table.rows.length"
          :label="abT('COM_AIBOOST_PAGES_BUSY')" :note="abT('COM_AIBOOST_PAGES_BUSY_NOTE')"
        />

        <template v-else>
          <BusyState v-if="table.loading" inline class="ab-mb-3" :label="abT('COM_AIBOOST_PAGES_BUSY')" />

          <p v-if="!table.rows.length" class="ab-help">{{ emptySentence }}</p>

          <template v-else>
            <div ref="tableScope" class="ab-table-scope ab-overflow-x-auto">
              <table class="ab-table ab-table--stack ab-table--openable ab-table--sticky ab-pages-table">
                <thead>
                  <tr>
                    <th>{{ colPage }}</th>
                    <th>{{ colSitemap }}</th>
                    <th>{{ colIndexed }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="one in table.rows" :key="one.kind + '#' + one.id + '#' + one.url"
                    :class="{ 'is-open': isOpen(one), 'is-hand-set': one.indexHandSet || one.sitemapHandSet }"
                    @click="open(one)"
                  >
                    <td :data-label="colPage">
                      <span class="ab-pages-name"><span class="ab-pages-name__line"><button
                        type="button" class="ab-link ab-link-btn"
                        aria-controls="ab-pages-check"
                        @click.stop="open(one)"
                      >
                        {{ one.title || readableAddress(one.url) }}
                      </button><span class="ab-pages-kind"><span class="ab-pages-kind__sep">{{ kindBeside(one.kind).separator }}</span>{{ kindBeside(one.kind).words }}</span></span></span>
                      <p v-if="lockNoteKey(one)" class="ab-help ab-mt-1">{{ abT(lockNoteKey(one)) }}</p>
                    </td>

                    <td :data-label="colSitemap" @click.stop>
                      <div v-if="one.sitemapWritable" class="ab-select-field ab-cellselect">
                        <select
                          class="ab-select ab-cellselect__input"
                          :value="one.sitemapChoice || 'default'"
                          :aria-label="abT('COM_AIBOOST_PAGES_SITEMAP_SWITCH_LABEL')"
                          :title="sitemapInForce(one)"
                          :disabled="table.writing !== ''"
                          @change="setSitemapChoice(one, $event.target.value, $event)"
                        >
                          <option v-for="opt in sitemapPositions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                          </option>
                        </select>
                      </div>
                      <div v-else-if="one.kind !== 'homepage'" class="ab-help ab-mb-2">
                        {{ abT('COM_AIBOOST_PAGES_SITEMAP_NO_STORE') }}
                      </div>

                      <BusyState
                        v-if="isWritingSitemap(one)" inline
                        :label="abT('COM_AIBOOST_PAGES_SWITCH_BUSY')"
                      />

                      <div
                        v-else-if="!one.sitemapWritable"
                        class="ab-select-field ab-cellselect ab-cellselect--static"
                      >
                        <select
                          class="ab-select ab-cellselect__input" disabled
                          :value="one.sitemapChoice || 'default'"
                          :aria-label="sitemapLabel(one)" :title="sitemapLabel(one)"
                        >
                          <option v-for="opt in sitemapPositions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                          </option>
                        </select>
                      </div>
                      <p
                        v-if="drawsResolved(one.sitemapChoice, one.inSitemap)"
                        class="ab-tristate-resolved"
                      >{{ sitemapResolved(one) }}</p>
                      <p
                        v-if="drawsReason(one.sitemapChoice, one.inSitemap, one.sitemapReason)"
                        class="ab-tristate-why"
                      >{{ sitemapWhy(one) }}</p>
                      <p
                        v-if="notListedWarningKey(one)"
                        class="ab-tristate-why"
                      >{{ abT(notListedWarningKey(one)) }}</p>
                    </td>

                    <td :data-label="colIndexed" @click.stop>
                      <div v-if="one.indexWritable" class="ab-select-field ab-cellselect">
                        <select
                          class="ab-select ab-cellselect__input"
                          :value="one.indexChoice || 'default'"
                          :aria-label="abT('COM_AIBOOST_PAGES_SWITCH_LABEL')"
                          :title="indexInForce(one)"
                          :disabled="table.writing !== ''"
                          @change="setChoice(one, $event.target.value, $event)"
                        >
                          <option v-for="opt in indexPositionsFor(one)" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                          </option>
                        </select>
                      </div>

                      <BusyState
                        v-if="isWriting(one)" inline
                        :label="abT('COM_AIBOOST_PAGES_SWITCH_BUSY')"
                      />

                      <div
                        v-else-if="!one.indexWritable"
                        class="ab-select-field ab-cellselect ab-cellselect--static"
                      >
                        <select
                          class="ab-select ab-cellselect__input" disabled
                          :value="one.indexChoice || 'default'"
                          :aria-label="indexLabel(one)" :title="indexLabel(one)"
                        >
                          <option v-for="opt in indexPositionsFor(one)" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                          </option>
                        </select>
                      </div>
                      <p
                        v-if="(one.indexChoice || 'default') === 'default'"
                        class="ab-tristate-resolved"
                      >{{ indexResolved(one) }}</p>
                      <p
                        v-if="drawsReason(one.indexChoice, one.indexed, one.indexReason)"
                        class="ab-tristate-why"
                      >{{ indexWhy(one) }}</p>
                    </td>

                  </tr>
                </tbody>
              </table>
            </div>

            <p v-if="tableOverflows" class="ab-help ab-mt-2">{{ abT('COM_AIBOOST_PAGES_TABLE_SCROLLS') }}</p>

            <div class="ab-pager">
              <span class="ab-pager__count">{{ rangeSentence }}</span>
              <div v-if="pagerShown" class="ab-pager__actions">
                <button
                  type="button" class="ab-btn ab-btn--sm ab-btn--default"
                  :disabled="table.offset === 0 || table.loading" @click="previousPage()"
                >{{ abT('COM_AIBOOST_PAGES_PREV') }}</button>
                <button
                  type="button" class="ab-btn ab-btn--sm ab-btn--default"
                  :disabled="!hasMore || table.loading" @click="nextPage()"
                >{{ abT('COM_AIBOOST_PAGES_NEXT') }}</button>
              </div>
            </div>
          </template>
        </template>
      </div>
    </section>
    </div>

    <PagesSiteReadTab
      v-show="tab === 'run'"
      @show-flagged="showFlagged()"
      @show-overview="pick('list')"
    />

    <PagesAdviceTab v-show="tab === 'advice'" />

    <PagesCheckTab v-show="tab === 'check'" ref="checkTab" />

  </div>
</template>

<script>
import AbIcon from './components/AbIcon.vue'
import BusyState from './components/BusyState.vue'
import PageHeader from './components/PageHeader.vue'
import PagesAdviceTab from './tabs/PagesAdviceTab.vue'
import PagesCheckTab from './tabs/PagesCheckTab.vue'
import PagesSiteReadTab from './tabs/PagesSiteReadTab.vue'
import SectionHeader from './components/SectionHeader.vue'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  PAGE_SIZE,
  SCAN_COUNTERS,
  applyFilter,
  checkAddress,
  checkAddressWhenFree,
  checkState,
  chipMeasured,
  drawsReason,
  drawsResolved,
  emptyKey,
  goTo,
  lockNoteKey,
  notListedWarningKey,
  offerableIndexStates,
  putChoiceBack,
  readTable,
  setIndexing,
  setSitemap,
  tableState,
  typeBeside,
  writingKey,
} from './pagesState.js'
import { pagerHasSomewhereToGo } from './pager.js'
import { readSweepOnce, resumeIfRunning, startSweep, stopSweep, sweepState } from './urlStatusState.js'
import { utcStamp } from './previewState.js'
import { t as abT } from './i18n.js'
import { readableAddress, sameAddress } from './readableAddress.js'
import { PAGES_TABS, checkAskedBy, isPagesTab, resolvePagesTab } from './pagesTabs.js'
import { pageHelpTopic } from './helpTopics.js'
import { siteRobotsHref } from './cmsLinks.js'
import { PAGES_RULE_KEYS } from '#edition/pagesRuleKeys.js'
import { PAGES_INDEX_WHY_KEYS, PAGES_SITEMAP_WHY_KEYS } from '#edition/pagesWhyKeys.js'
import { SHOP_PAGE_WHY_KEYS } from './shopPageKeys.js'

const KIND_KEYS = {
  homepage: 'COM_AIBOOST_PAGES_KIND_HOMEPAGE',
  article:  'COM_AIBOOST_PAGES_KIND_ARTICLE',
  category: 'COM_AIBOOST_PAGES_KIND_CATEGORY',
  menu:     'COM_AIBOOST_PAGES_KIND_MENU',
  tag:      'COM_AIBOOST_PAGES_KIND_TAG',
}

const SITEMAP_WHY_KEYS = {
  'sitemap-off':        'COM_AIBOOST_PAGES_WHY_SITEMAP_OFF',
  homepage:             'COM_AIBOOST_PAGES_WHY_HOMEPAGE',
  'type-on':            'COM_AIBOOST_PAGES_WHY_TYPE_ON',
  'type-off':           'COM_AIBOOST_PAGES_WHY_TYPE_OFF',
  excluded:             'COM_AIBOOST_PAGES_WHY_EXCLUDED',
  'container-excluded': 'COM_AIBOOST_PAGES_WHY_CONTAINER',
  system:               'COM_AIBOOST_PAGES_WHY_SYSTEM',
  'noindex-type':       'COM_AIBOOST_PAGES_WHY_NOINDEX_TYPE',
  'noindex-own':        'COM_AIBOOST_PAGES_WHY_NOINDEX_OWN',
  'noindex-menu':       'COM_AIBOOST_PAGES_WHY_NOINDEX_MENU',
  unusable:             'COM_AIBOOST_PAGES_WHY_UNUSABLE',
  duplicate:            'COM_AIBOOST_PAGES_WHY_DUPLICATE',
  cap:                  'COM_AIBOOST_PAGES_WHY_CAP',
  included:             'COM_AIBOOST_PAGES_WHY_INCLUDED',
  ...SHOP_PAGE_WHY_KEYS,
  ...PAGES_SITEMAP_WHY_KEYS,
}

const BLOCKED_KEYS = {
  'no-table':      'COM_AIBOOST_PAGES_SCAN_NO_TABLE',
  'table-foreign': 'COM_AIBOOST_PAGES_SCAN_TABLE_FOREIGN',
}

const INDEX_WHY_KEYS = {
  default:        'COM_AIBOOST_PAGES_WHY_INDEX_DEFAULT',
  'noindex-type': 'COM_AIBOOST_PAGES_WHY_INDEX_TYPE',
  'hand-set':     'COM_AIBOOST_PAGES_WHY_INDEX_HAND_SET',
  'site-noindex': 'COM_AIBOOST_PAGES_WHY_INDEX_SITE_DEFAULT',
  'noindex-own':  'COM_AIBOOST_PAGES_WHY_NOINDEX_OWN',
  'noindex-menu': 'COM_AIBOOST_PAGES_WHY_NOINDEX_MENU',
  ...PAGES_INDEX_WHY_KEYS,
}

const INDEX_LABEL_KEYS = [
  ['default',          'COM_AIBOOST_PAGES_ROBOTS_USE_GLOBAL'],
  ['index_follow',     'COM_AIBOOST_PAGES_ROBOTS_INDEX_FOLLOW'],
  ['noindex_follow',   'COM_AIBOOST_PAGES_ROBOTS_NOINDEX_FOLLOW'],
  ['index_nofollow',   'COM_AIBOOST_PAGES_ROBOTS_INDEX_NOFOLLOW'],
  ['noindex_nofollow', 'COM_AIBOOST_PAGES_ROBOTS_NOINDEX_NOFOLLOW'],
]

let indexPositionsCache = null

function indexPositions() {
  if (indexPositionsCache === null) {
    indexPositionsCache = INDEX_LABEL_KEYS.map(([value, key]) => ({ value, label: abT(key) }))
  }

  return indexPositionsCache
}

/**
 * @param  {object} one one table row, as the server sent it
 * @return {Array<{value: string, label: string}>} the options this row may be offered
 */
/**
 * ⛔ **THE OPTIONS ARE PER ROW, BECAUSE A RULE IN FORCE IS PER ROW.** On a row a rule already
 * governs, the two `index` states would be accepted, stored and then overruled by the
 * emitter — a choice offered that will not be honoured, which is the defect
 * docs/adr/0006-every-option-does-what-its-description-promises.md names. The filter itself
 * lives in pagesState.js so a test can reach it without a screen.
 */
function indexPositionsFor(one) {
  const offered = offerableIndexStates(one)

  return indexPositions().filter((position) => offered.includes(position.value))
}

const RULE_KEYS = {
  sitemap_articles:           'COM_AIBOOST_PAGES_RULE_ARTICLES',
  sitemap_categories:         'COM_AIBOOST_PAGES_RULE_CATEGORIES',
  sitemap_menu_items:         'COM_AIBOOST_PAGES_RULE_MENU',
  sitemap_tags:               'COM_AIBOOST_PAGES_RULE_TAGS',
  sitemap_exclude_articles:   'COM_AIBOOST_PAGES_RULE_EXCLUDE_ARTICLES',
  sitemap_exclude_categories: 'COM_AIBOOST_PAGES_RULE_EXCLUDE_CATEGORIES',
  sitemap_exclude_menu_items: 'COM_AIBOOST_PAGES_RULE_EXCLUDE_MENU',
  sitemap_include_articles:   'COM_AIBOOST_PAGES_RULE_INCLUDE_ARTICLES',
  sitemap_include_categories: 'COM_AIBOOST_PAGES_RULE_INCLUDE_CATEGORIES',
  sitemap_include_menu_items: 'COM_AIBOOST_PAGES_RULE_INCLUDE_MENU',
  enable_sitemap:             'COM_AIBOOST_PAGES_RULE_ENABLE_SITEMAP',
  noindex_tag:                'COM_AIBOOST_PAGES_RULE_NOINDEX_TAG',
  noindex_search:             'COM_AIBOOST_PAGES_RULE_NOINDEX_SEARCH',
  noindex_author:             'COM_AIBOOST_PAGES_RULE_NOINDEX_AUTHOR',
  noindex_date:               'COM_AIBOOST_PAGES_RULE_NOINDEX_DATE',
  ...PAGES_RULE_KEYS,
}

function sitemapWord(yes) {
  return abT(yes ? 'COM_AIBOOST_PAGES_WORD_LISTED' : 'COM_AIBOOST_PAGES_WORD_NOT_LISTED')
}

function indexWord(yes) {
  return abT(yes ? 'COM_AIBOOST_PAGES_WORD_IN_SEARCH' : 'COM_AIBOOST_PAGES_WORD_HIDDEN')
}

function sitemapWhy(one) {
  return abT(
    SITEMAP_WHY_KEYS[one.sitemapReason] || 'COM_AIBOOST_PAGES_WHY_UNKNOWN',
    { rule: abT(RULE_KEYS[one.sitemapKey] || 'COM_AIBOOST_PAGES_RULE_UNKNOWN') }
  )
}

function indexWhy(one) {
  return abT(
    INDEX_WHY_KEYS[one.indexReason] || 'COM_AIBOOST_PAGES_WHY_UNKNOWN',
    { rule: abT(RULE_KEYS[one.indexKey] || 'COM_AIBOOST_PAGES_RULE_UNKNOWN') }
  )
}

/**
 * @param {string} choice     the DIRECT entry, or `default`
 * @param {string} nowWord    the EFFECTIVE value, short
 * @param {string} chosenWord what the owner picked, short
 * @param {string} why        where it came from — names a rule, never a value
 * @param {string} autoWord   what the rules ALONE would say, or '' when the column does not
 *                            print it. ⚠️ **The indexing column passes '' ON PURPOSE.**
 *                            `AddressRow` has carried `indexAuto` since before-first-sale 08,
 *                            but that field feeds {@link indexPositionsFor} — which states
 *                            are OFFERED — and not this sentence: where a rule governs the
 *                            row, `why` already names that rule, and a second clause saying
 *                            the same thing in other words is how two halves of one line
 *                            start to disagree.
 */
/**
 * EVERY STAMP THIS SCREEN PRINTS, IN ONE PLACE AND IN ONE FORM.
 *
 * ⛔ **ONE FORMATTER** — the newest-reading line above the table reads it, and Check
 * addresses prints its `Read at` through `readAtLabel()` in the same form. Two copies of
 * a date rule is how they end up disagreeing about a timezone.
 *
 * ⛔ **`en-GB`, AND THAT IS A DEFECT REPAIR RATHER THAN A PREFERENCE — ORDER 0500.**
 * MEASURED on the bed: this screen printed `Read at 8/18/2026, 1:00:45 PM.` and
 * `Last scanned 8/14/2026, 10:25:13 PM` — a US month-first date and a 12-hour clock,
 * on a product whose every shipped string is en-GB. **`8/9/2026` is a different DAY to
 * a British reader and to an American one, and nothing on the screen says which was
 * meant**, so this is an ambiguous value rather than an ugly one. `dateStyle: 'long'`
 * gives `18 August 2026 at 13:00`: the month is a WORD, so no reader has to guess the
 * order, and the clock is 24-hour with no seconds.
 * ⛔ **A BARE `toLocaleString()` — WITH OR WITHOUT `undefined` FOR THE LOCALE — IS WHAT
 * PRODUCED THE DEFECT.** It follows the BROWSER's locale, which on a British owner's
 * machine with a US-English browser is `M/D/YYYY`. The reader's own locale would be the
 * right answer if we had one; `window.aiBoostBootstrap` carries `strings` and no
 * language tag (MEASURED: `Bootstrap::forScreen()` sends no locale), so **the honest
 * fallback is the product's own language**. ⚠️ **If a tag is ever added to the
 * bootstrap, THIS is the one function that reads it** — that is the whole reason there
 * is only one.
 * ⚠️ **THE SERVER STORES UTC WITHOUT A ZONE MARKER**, so the stamp goes through
 * {@link utcStamp} first or a reading taken ten minutes ago renders hours in the past —
 * on a stamp whose whole job is "how old is this", worse than no stamp at all. It also
 * passes a browser-made ISO string through untouched, which is what lets this one
 * function serve both kinds of caller.
 * ⚠️ **`''` MEANS "I COULD NOT READ IT", never "there is none"** — each caller decides
 * what to say about that, and none of them prints `Invalid Date`.
 */
const READING_LOCALE = 'en-GB'

function readingTime(stamp) {
  const iso = utcStamp(stamp)
  if (iso === '') return ''
  const when = new Date(iso)
  if (Number.isNaN(when.getTime())) return ''

  return when.toLocaleString(READING_LOCALE, { dateStyle: 'long', timeStyle: 'medium' })
}

function inForceLine(choice, nowWord, chosenWord, why, autoWord) {
  const parts = []
  if (choice === 'default') {
    parts.push(abT('COM_AIBOOST_PAGES_INFORCE_DEFAULT', { value: nowWord }))
  } else {
    parts.push(abT('COM_AIBOOST_PAGES_INFORCE_CHOSEN', { value: chosenWord }))
    if (autoWord) parts.push(abT('COM_AIBOOST_PAGES_INFORCE_AUTO', { value: autoWord }))
  }
  if (why) parts.push(why)
  return parts.join(' · ')
}

function sitemapInForce(one) {
  return inForceLine(
    one.sitemapChoice,
    sitemapWord(one.inSitemap),
    sitemapWord(one.sitemapChoice === 'in'),
    sitemapWhy(one),
    one.sitemapHandSet ? sitemapWord(one.sitemapAuto) : ''
  )
}

function indexChoiceLabel(choice) {
  const found = indexPositions().find((one) => one.value === (choice || 'default'))

  return found ? found.label : abT('COM_AIBOOST_PAGES_ROBOTS_USE_GLOBAL')
}

function indexInForce(one) {
  return inForceLine(
    one.indexChoice,
    indexWord(one.indexed),
    indexChoiceLabel(one.indexChoice),
    indexWhy(one),
    ''
  )
}

function sitemapLabel(one) {
  return abT(one.inSitemap ? 'COM_AIBOOST_PAGES_IN_SITEMAP_YES' : 'COM_AIBOOST_PAGES_IN_SITEMAP_NO')
    + ' · ' + sitemapInForce(one)
}

function indexLabel(one) {
  return abT(one.indexed ? 'COM_AIBOOST_PAGES_INDEXED_YES' : 'COM_AIBOOST_PAGES_INDEXED_NO')
    + ' · ' + indexInForce(one)
}

/**
 * @param {Event} event     the change that asked for the write
 * @param {Promise} writing the store call already in flight
 * @param {object} row      the row the control answers for
 * @param {string} field    `indexChoice` or `sitemapChoice`
 */
async function keepSwitchFocus(event, writing, row, field) {
  const from = event && event.target
  const cell = from && typeof from.closest === 'function' ? from.closest('.ab-cellselect') : null
  const done = await writing
  await nextTick()
  if (!cell || !cell.isConnected) return done

  const live = cell.querySelector('select')
  if (!live) return done

  putChoiceBack(live, row, field)
  if (typeof live.focus === 'function') live.focus()

  return done
}

export default {
  name: 'PagesPage',
  components: {
    AbIcon, BusyState, PageHeader,
    PagesAdviceTab, PagesCheckTab, PagesSiteReadTab, SectionHeader,
  },

  setup() {
    const tab = ref('list')
    const select = (id) => { if (isPagesTab(id)) tab.value = id }

    const route = useRoute()
    const router = useRouter()

    const seedFromQuery = () => {
      const query = route && route.query ? route.query : {}
      select(resolvePagesTab(query.tab))

      const asked = checkAskedBy(query)
      if (asked === null) return
      if (asked.pane !== '') checkState.pane = asked.pane
      void checkAddressWhenFree(asked.url)

      const { url, pane, ...rest } = query
      Promise.resolve(router.replace({ query: rest })).catch(() => {})
    }
    checkState.pane = ''
    seedFromQuery()
    watch(
      () => (route && route.query ? [route.query.tab, route.query.url, route.query.pane] : []),
      seedFromQuery
    )

    /**
     * @param {string} id  one of {@link PAGES_TABS}
     */
    const pick = (id) => {
      if (!isPagesTab(id)) return
      select(id)
      Promise.resolve(router.replace({ query: { ...route.query, tab: id } })).catch(() => {})
    }

    const search = ref(tableState.q)
    const kind = ref(tableState.kind)
    const root = ref(null)
    const checkTab = ref(null)

    const tableScope = ref(null)
    const tableOverflows = ref(false)
    const measureScope = () => {
      const el = tableScope.value
      tableOverflows.value = !!el && (el.scrollWidth - el.clientWidth) > 1
    }

    let scopeSizes = null
    const watchScope = () => {
      const el = tableScope.value
      if (scopeSizes) {
        scopeSizes.disconnect()
        scopeSizes = null
      }
      if (!el) {
        tableOverflows.value = false
        return
      }
      if (typeof ResizeObserver === 'function') {
        scopeSizes = new ResizeObserver(measureScope)
        scopeSizes.observe(el)
        if (el.firstElementChild) scopeSizes.observe(el.firstElementChild)
      }
      measureScope()
    }
    watch([tableScope, () => tableState.rows], watchScope, { flush: 'post' })
    onBeforeUnmount(() => {
      if (scopeSizes) scopeSizes.disconnect()
      scopeSizes = null
    })

    const listScroll = ref([])

    const scrollBoxes = () => {
      const out = []
      if (typeof document === 'undefined' || typeof window === 'undefined') return out
      const doc = document.scrollingElement || document.documentElement
      if (doc) out.push(doc)
      let node = root.value
      while (node && node.nodeType === 1 && node !== doc) {
        const how = window.getComputedStyle(node).overflowY
        if (how === 'auto' || how === 'scroll' || how === 'overlay') out.push(node)
        node = node.parentElement
      }

      return out
    }

    const rememberListScroll = () => {
      listScroll.value = scrollBoxes().map((box) => [box, box.scrollTop])
    }

    const putScroll = (box, top) => {
      if (typeof box.scrollTo === 'function') {
        box.scrollTo({ top, left: box.scrollLeft, behavior: 'instant' })
        if (Math.abs(box.scrollTop - top) <= 1) return
      }
      box.scrollTop = top
    }

    const RESTORE_BUDGET_MS = 1200

    const RESTORE_STABLE_FRAMES = 3

    let restorePass = 0

    const restoreListScroll = async () => {
      const saved = listScroll.value.filter((one) => one[1] > 0)
      if (saved.length === 0) return
      const pass = ++restorePass
      const began = Date.now()
      const until = began + RESTORE_BUDGET_MS
      const give = () => { restorePass += 1 }
      const listen = (on) => {
        if (typeof window === 'undefined') return
        const how = on ? 'addEventListener' : 'removeEventListener'
        window[how]('wheel', give, { passive: true })
        window[how]('touchstart', give, { passive: true })
        window[how]('keydown', give)
      }

      const probe = (typeof window !== 'undefined' && window.AB_SCROLL_PROBE)
        ? (detail) => console.debug('[AiBoost scroll]', detail)
        : null

      if (probe) {
        probe({ phase: 'begin', boxes: saved.map((one) => ({
          box: one[0].tagName + (one[0].id ? '#' + one[0].id : ''),
          isDocumentScroller: one[0] === (document.scrollingElement || document.documentElement),
          scrollBehavior: window.getComputedStyle(one[0]).scrollBehavior,
          want: one[1],
        })) })
      }

      listen(true)
      await nextTick()

      const mark = saved.map(() => ({ height: -1, stable: 0 }))
      let frame = 0

      const settle = () => {
        if (pass !== restorePass) {
          if (probe) probe({ phase: 'cancel', frame })
          listen(false)

          return
        }
        frame += 1
        let settled = true
        for (let i = 0; i < saved.length; i += 1) {
          const box = saved[i][0]
          const want = saved[i][1]
          const height = box.scrollHeight
          const room = Math.max(0, height - box.clientHeight)
          const before = box.scrollTop
          const target = Math.min(want, room)
          if (Math.abs(before - target) > 1) putScroll(box, target)
          const after = box.scrollTop
          const held = Math.abs(after - target) <= 1
          mark[i].stable = (held && height === mark[i].height) ? mark[i].stable + 1 : 0
          mark[i].height = height
          if (mark[i].stable < RESTORE_STABLE_FRAMES) settled = false
          if (probe) {
            probe({
              phase: 'frame',
              frame, box: i, scrollHeight: height, clientHeight: box.clientHeight,
              room, want, target, before, after, held, stable: mark[i].stable,
            })
          }
        }
        const spent = Date.now() >= until
        if (spent || typeof requestAnimationFrame !== 'function') {
          if (probe) {
            probe({
              phase: 'end', settled,
              frame, ms: Date.now() - began,
              at: saved.map((one) => one[0].scrollTop), want: saved.map((one) => one[1]),
            })
          }
          listen(false)

          return
        }
        requestAnimationFrame(settle)
      }
      settle()
    }

    watch(tab, (now, before) => {
      if (before === 'list') rememberListScroll()
      if (now === 'list') void restoreListScroll()
    })

    const isOpen = (one) => checkState.readUrl !== '' && sameAddress(checkState.readUrl, one.url)

    onMounted(async () => {
      void readTable()
      await readSweepOnce()
      resumeIfRunning()
    })

    const job = computed(() => sweepState.job || {})
    const scanRunning = computed(() => job.value.status === 'running')
    const scanDone = computed(() => Number(job.value.done || 0))
    const scanTotal = computed(() => Number(job.value.total || 0))

    const scanStoppedShort = computed(
      () => job.value.status === 'cancelled' && scanDone.value < scanTotal.value
    )

    watch(() => job.value.status, (now, before) => {
      if (before === 'running' && now && now !== 'running') void readTable()
    })

    const rangeFrom = computed(() => (tableState.total === 0 ? 0 : tableState.offset + 1))
    const rangeTo = computed(() => Math.min(tableState.offset + tableState.rows.length, tableState.total))

    const scanAll = computed(() => Number(tableState.groups.all || 0))

    const newestReading = computed(() => readingTime(tableState.newestReading))

    return {
      abT,
      siteRobotsHref,
      readableAddress,
      helpTopic: pageHelpTopic('pages'),
      root,
      checkTab,
      tableScope,
      tableOverflows,
      tab,
      select,
      pick,
      tabs: computed(() => PAGES_TABS.map(
        (one) => ({ id: one.id, label: abT(one.labelKey) })
      )),

      table: tableState,
      search,
      kind,

      colPage: computed(() => abT('COM_AIBOOST_PAGES_COL_PAGE')),
      colSitemap: computed(() => abT('COM_AIBOOST_PAGES_COL_SITEMAP')),
      colIndexed: computed(() => abT('COM_AIBOOST_PAGES_COL_INDEXED')),

      sweep: sweepState,
      scanRunning,
      scanDone,
      scanTotal,

      hasScan: computed(() => sweepState.job !== null),

      scanCurrentUrl: computed(() => String(job.value.currentUrl || '')),

      scanLead: computed(() => {
        if (scanRunning.value) return ''
        if (sweepState.blocked !== '') {
          return BLOCKED_KEYS[sweepState.blocked] ? abT('COM_AIBOOST_PAGES_SCAN_NOTE_BLOCKED') : ''
        }
        if (scanStoppedShort.value) return ''
        if (job.value.status === 'cancelled') {
          return abT('COM_AIBOOST_PAGES_SCAN_NOTE_STOPPED', { done: scanDone.value, total: scanTotal.value })
        }
        if (job.value.status === 'done') {
          return abT('COM_AIBOOST_PAGES_SCAN_NOTE_DONE', { total: scanTotal.value })
        }

        if (sweepState.job === null) return abT('COM_AIBOOST_PAGES_SCAN_NOTE_NEVER')

        return ''
      }),

      scanDetail: computed(() => {
        const parts = []

        if (sweepState.blocked !== '') {
          parts.push(abT(BLOCKED_KEYS[sweepState.blocked] || 'COM_AIBOOST_PAGES_SCAN_BLOCKED'))
        } else if (sweepState.error !== '') {
          parts.push(sweepState.error)
        } else if (scanStoppedShort.value) {
          parts.push(abT('COM_AIBOOST_PAGES_SCAN_STOPPED_SHORT', {
            done: scanDone.value, total: scanTotal.value,
          }))
        }

        if (job.value.truncated) parts.push(abT('COM_AIBOOST_PAGES_SCAN_CAPPED', { cap: scanTotal.value }))

        if (newestReading.value !== '') {
          parts.push(abT('COM_AIBOOST_PAGES_SCAN_NEWEST', { time: newestReading.value }))
        }

        if (sweepState.job === null) parts.push(abT('COM_AIBOOST_PAGES_SCAN_HELP'))

        return parts.join(' ')
      }),

      scanTone: computed(() => {
        if (sweepState.blocked !== '' || sweepState.error !== '') return 'ab-notice--danger'
        if (scanStoppedShort.value) return 'ab-notice--warning'
        if (job.value.status === 'done') return 'ab-notice--success'
        return ''
      }),

      scanChips: computed(() => SCAN_COUNTERS
        .filter((chip) => chip.key !== 'refused' || Number(tableState.groups.refused || 0) > 0)
        .map((chip) => ({
          key: chip.key,
          dot: chip.dot,
          label: abT(chip.label),
          count: tableState.groups[chip.key] ?? null,
          measured: chipMeasured(tableState, chip),
        }))),

      scanAll,

      scanPartial: computed(() => tableState.scanned > 0 && tableState.scanned < scanAll.value),

      emptySentence: computed(() => {
        const said = emptyKey(tableState)
        return abT(said.key, said.params)
      }),

      hasMore: computed(() => tableState.offset + tableState.rows.length < tableState.total),
      pagerShown: computed(() => pagerHasSomewhereToGo({ offset: tableState.offset, rows: tableState.rows.length, total: tableState.total })),

      rangeSentence: computed(() => abT('COM_AIBOOST_PAGES_RANGE', {
        from: rangeFrom.value,
        to: rangeTo.value,
        total: tableState.total,
        found: tableState.found,
      })),

      kindWord: (value) => abT(KIND_KEYS[value] || 'COM_AIBOOST_PAGES_KIND_OTHER'),
      kindBeside: (value) => {
        const type = abT(KIND_KEYS[value] || 'COM_AIBOOST_PAGES_KIND_OTHER')
        return typeBeside(abT('COM_AIBOOST_PAGES_TYPE_BESIDE', { type }), type)
      },

      sitemapWhy,
      indexWhy,
      drawsReason,
      drawsResolved,
      notListedWarningKey,

      startScan: () => startSweep(),
      stopScan: () => stopSweep(),
      resumeScan: () => resumeIfRunning(),

      runSearch: () => applyFilter({ q: search.value.trim() }),
      runKind: () => applyFilter({ kind: kind.value }),
      runHandSet: (on) => applyFilter({ handSet: !!on }),
      runGroup: (key) => applyFilter({ group: key === 'all' ? '' : key }),
      showFlagged: () => {
        pick('list')
        return applyFilter({ group: 'flagged' })
      },

      isWriting: (one) => tableState.writing === writingKey(one, 'indexing'),
      isWritingSitemap: (one) => tableState.writing === writingKey(one, 'sitemap'),

      setChoice: (one, choice, event) =>
        keepSwitchFocus(event, setIndexing(one, choice), one, 'indexChoice'),
      setSitemapChoice: (one, choice, event) =>
        keepSwitchFocus(event, setSitemap(one, choice), one, 'sitemapChoice'),

      sitemapPositions: [
        { value: 'default', label: abT('COM_AIBOOST_PAGES_SWITCH_DEFAULT') },
        { value: 'in', label: abT('COM_AIBOOST_PAGES_SITEMAP_IN') },
        { value: 'out', label: abT('COM_AIBOOST_PAGES_SITEMAP_OUT') },
      ],
      siteDefaultLabel: computed(() => indexChoiceLabel(tableState.siteDefault)),
      indexPositionsFor,

      sitemapResolved: (one) => abT('COM_AIBOOST_PAGES_TRISTATE_RESOLVED', { value: sitemapWord(one.inSitemap) }),
      indexResolved: (one) => abT('COM_AIBOOST_PAGES_TRISTATE_RESOLVED', { value: indexWord(one.indexed) }),

      lockNoteKey,

      sitemapInForce,
      sitemapLabel,
      indexInForce,
      indexLabel,

      previousPage: () => goTo(tableState.offset - PAGE_SIZE),
      nextPage: () => goTo(tableState.offset + PAGE_SIZE),
      isOpen,
      open: async (one) => {
        const reading = checkAddress(one.url)
        pick('check')
        await nextTick()
        const el = checkTab.value && checkTab.value.$el
        if (el && el.scrollIntoView) el.scrollIntoView({ behavior: 'instant', block: 'start' })
        return reading
      },
    }
  },
}
</script>
