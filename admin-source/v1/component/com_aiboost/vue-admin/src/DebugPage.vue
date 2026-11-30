<template>
  <div ref="root" class="ab-page-debug ab-screen">
    <PageHeader :title="abT('COM_AIBOOST_NAV_DEBUG')">
      <HelpButton :topic="helpTopic" />
    </PageHeader>

    <HelpPanel :topic="helpTopic" />

    <div v-if="refused" class="ab-notice" role="status">
      <span class="ab-notice__ico" aria-hidden="true"><AbIcon name="info" /></span>
      <span class="ab-notice__msg">{{ abT('COM_AIBOOST_DEBUG_SUPERUSER') }}</span>
    </div>

    <template v-else>
      <div class="ab-subtab-nav" role="tablist">
        <button
          v-for="entry in tabs" :key="entry.id"
          type="button" role="tab"
          :class="['ab-subtab-nav__btn', { 'is-active': tab === entry.id }]"
          :aria-selected="tab === entry.id ? 'true' : 'false'"
          @click="tab = entry.id"
        >{{ entry.label }}</button>
      </div>

      <div class="ab-panel">
        <p class="ab-page-desc">{{ abT('COM_AIBOOST_DEBUG_SUBTITLE') }}</p>
      </div>
    </template>

    <template v-if="openTab === 'error-log'">
      <section class="ab-section">
        <SectionHeader :number="1" :title="abT('COM_AIBOOST_DEBUG_LOGGING_HEAD')" />
        <div class="ab-section__body">
          <div class="ab-toggle-grid ab-toggle-grid--2">
          <ToggleRow
            field="error_log_enabled"
            class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
            :model-value="draft.error_log_enabled"
            :disabled="!seeded"
            true-value="1" false-value="0"
            :label="abT('COM_AIBOOST_DEBUG_ERROR_LOG_ENABLED_LABEL')"
            @change="draft.error_log_enabled = $event"
          >
            <template #help>
              <TransText :text="abT('COM_AIBOOST_DEBUG_ERROR_LOG_ENABLED_HELP')">
                <template #table><code>{{ logTable }}</code></template>
              </TransText>
            </template>
          </ToggleRow>
          </div>
        </div>
      </section>

      <div v-if="!loggingOn" class="ab-alert ab-alert--warning ab-alert--block ab-mb-4">
        <div class="ab-alert__body">
          <TransText :text="abT('COM_AIBOOST_DEBUG_LOGGING_OFF')">
            <template #control><strong>{{ abT('COM_AIBOOST_DEBUG_ERROR_LOG_ENABLED_LABEL') }}</strong></template>
          </TransText>
        </div>
      </div>

      <div v-if="info.logUnusable" class="ab-alert ab-alert--danger ab-alert--block ab-mb-4">
        <div class="ab-alert__body">{{ logUnusableText }}</div>
      </div>

      <section class="ab-section">
        <SectionHeader :number="2" :title="abT('COM_AIBOOST_DEBUG_EVENTS_HEAD')" />
        <div class="ab-section__body">
          <p class="ab-page-desc ab-mt-0">
            <TransText :text="abT('COM_AIBOOST_DEBUG_LOG_INTRO', { rows: retentionRows, days: retentionDays })">
              <template #table><code>{{ logTable }}</code></template>
            </TransText>
          </p>

          <div class="ab-err-filters">
            <div class="ab-field ab-err-filter ab-err-filter--sev">
              <label class="ab-label">{{ colSeverity }}</label>
              <div class="ab-pills">
                <button
                  v-for="level in SEVERITIES" :key="level"
                  type="button"
                  class="ab-pill ab-pill--quiet"
                  :class="{ 'is-active': filters.severity.includes(level) }"
                  :aria-pressed="filters.severity.includes(level) ? 'true' : 'false'"
                  @click="toggleSeverity(level)"
                >
                  <span :class="['ab-chip-dot', 'ab-chip-dot--' + level]" aria-hidden="true"></span>
                  {{ severityLabel(level) }}
                </button>
              </div>
            </div>

            <div class="ab-field ab-err-filter">
              <label class="ab-label" for="ab-err-origin">{{ abT('COM_AIBOOST_DEBUG_ORIGIN') }}</label>
              <div class="ab-select-field">
                <select id="ab-err-origin" v-model="filters.origin" class="ab-select" @change="refilter">
                  <option value="all">{{ abT('COM_AIBOOST_DEBUG_ORIGIN_ALL') }}</option>
                  <option value="backend">{{ abT('COM_AIBOOST_DEBUG_ORIGIN_BACKEND') }}</option>
                  <option value="frontend">{{ abT('COM_AIBOOST_DEBUG_ORIGIN_FRONTEND') }}</option>
                </select>
              </div>
            </div>

            <div class="ab-field ab-err-filter">
              <label class="ab-label" for="ab-err-source">{{ colSource }}</label>
              <div class="ab-select-field">
                <select id="ab-err-source" v-model="filters.source" class="ab-select" @change="refilter">
                  <option value="">{{ abT('COM_AIBOOST_DEBUG_SOURCE_ALL') }}</option>
                  <option v-for="src in visibleSources" :key="src" :value="src">{{ src }}</option>
                </select>
              </div>
            </div>

            <div class="ab-field ab-err-filter ab-err-filter--search">
              <label class="ab-label" for="ab-err-q">{{ abT('COM_AIBOOST_DEBUG_SEARCH_LABEL') }}</label>
              <input
                id="ab-err-q" v-model="filters.q" type="text" class="ab-input"
                :placeholder="abT('COM_AIBOOST_DEBUG_SEARCH_PLACEHOLDER')"
                @input="onSearch"
              >
            </div>
          </div>

          <div class="ab-err-actions">
            <button
              type="button" class="ab-btn ab-btn--ghost"
              :disabled="events.state === 'loading'" :aria-busy="events.state === 'loading'" @click="reloadEvents"
            >
              <AbIcon name="refresh" :size="14" class="ab-mr-1" aria-hidden="true" />
              {{ abT('COM_AIBOOST_REFRESH') }}
            </button>

            <button
              type="button" class="ab-btn ab-btn--ghost"
              :disabled="!events.rows.length" @click="copyVisible"
            >
              <AbIcon name="copy" :size="14" class="ab-mr-1" aria-hidden="true" />
              {{ abT('COM_AIBOOST_DEBUG_COPY') }}
            </button>

            <button
              type="button" class="ab-btn ab-btn--ghost ab-btn--danger-ghost"
              :disabled="clearing || !events.summary.total" :aria-busy="clearing" @click="askClear"
            >
              <AbIcon name="trash" :size="14" class="ab-mr-1" aria-hidden="true" />
              {{ abT('COM_AIBOOST_DEBUG_CLEAR_ALL') }}
            </button>
          </div>

      <div class="ab-debug-summary ab-mb-4">
        <span class="ab-badge">{{ abT('COM_AIBOOST_DEBUG_SUMMARY_TOTAL', { count: events.summary.total || 0 }) }}</span>
        <span :class="['ab-badge', (events.summary.errors24h || 0) > 0 ? 'ab-badge--danger' : 'ab-badge--success']">
          {{ abT('COM_AIBOOST_DEBUG_SUMMARY_ERRORS_24H', { count: events.summary.errors24h || 0 }) }}
        </span>
        <span v-if="events.summary.lastAt" class="ab-badge">
          {{ abT('COM_AIBOOST_DEBUG_SUMMARY_LAST_EVENT', { date: localTime(events.summary.lastAt) }) }}
        </span>
      </div>

      <p v-if="events.readAt" class="ab-help ab-mb-0">
        {{ abT('COM_AIBOOST_DEBUG_READ_AT', { when: localTime(events.readAt) }) }}
      </p>
        </div>

        <div class="ab-section__body ab-p-0">
          <BusyState
            v-if="events.state === 'loading' && !events.rows.length"
            :label="abT('COM_AIBOOST_DEBUG_BUSY')"
          />
          <div v-else-if="events.state === 'error'" class="ab-alert ab-alert--danger ab-mt-3 ab-mb-3">
            <div class="ab-alert__body">{{ events.error }}</div>
          </div>
          <div v-else-if="!events.rows.length && !loggingOn" class="ab-help ab-p-3">
            {{ abT('COM_AIBOOST_DEBUG_EMPTY_LOGGING_OFF') }}
          </div>
          <div v-else-if="!filters.severity.length" class="ab-help ab-p-3">
            {{ abT('COM_AIBOOST_DEBUG_EMPTY_NO_SEVERITY') }}
          </div>
          <div v-else-if="!events.rows.length" class="ab-help ab-p-3">
            {{ abT('COM_AIBOOST_DEBUG_EMPTY_FILTERED') }}
          </div>

          <table v-else class="ab-table ab-errors-table ab-mb-0">
            <thead>
              <tr>
                <th class="ab-errcol-chev"></th>
                <th class="ab-errcol-when">{{ colLastSeen }}</th>
                <th class="ab-errcol-sev">{{ colSeverity }}</th>
                <th class="ab-errcol-src">{{ colSource }}</th>
                <th>{{ colMessage }}</th>
              </tr>
            </thead>
            <tbody>
              <template v-for="group in grouped" :key="group.key">
                <tr
                  :class="['ab-err-row', 'ab-err-row--' + group.severity]"
                  @click="toggleExpand(group.key)"
                >
                  <td class="ab-text-center">
                    <AbIcon :name="ui.expanded[group.key] ? 'chevron' : 'arrow'" :size="14" aria-hidden="true" />
                  </td>
                  <td :data-label="colLastSeen"><code class="ab-text-small">{{ group.lastAt }}</code></td>
                  <td :data-label="colSeverity">
                    <span :class="['ab-badge', severityBadge(group.severity)]">{{ severityLabel(group.severity) }}</span>
                  </td>
                  <td :data-label="colSource">
                    <span :class="['ab-source-tag', isFrontendSource(group.source) ? 'ab-source-tag--fe' : 'ab-source-tag--be']">
                      {{ isFrontendSource(group.source)
                        ? abT('COM_AIBOOST_DEBUG_ORIGIN_TAG_FE')
                        : abT('COM_AIBOOST_DEBUG_ORIGIN_TAG_BE') }}
                    </span>
                    <code class="ab-text-small">{{ group.source || '—' }}</code>
                  </td>
                  <td class="ab-err-msg" :data-label="colMessage">
                    <span v-if="group.count > 1" class="ab-badge ab-err-count">{{ group.count }}×</span>
                    {{ readableAddress(group.message) }}
                  </td>
                </tr>
                <tr v-if="ui.expanded[group.key]" class="ab-err-detail-row">
                  <td></td>
                  <td colspan="4">
                    <p v-if="group.count > 1" class="ab-help ab-mb-2">
                      {{ abT('COM_AIBOOST_DEBUG_OCCURRENCES', { count: group.count }) }}
                    </p>
                    <div v-for="row in group.rows" :key="row.id" class="ab-err-detail">
                      <div class="ab-err-detail-meta">
                        <span><strong>{{ abT('COM_AIBOOST_DEBUG_DETAIL_WHEN') }}</strong> <code>{{ row.createdAt }}</code></span>
                        <span><strong>{{ abT('COM_AIBOOST_DEBUG_DETAIL_REQUEST_ID') }}</strong> <code>{{ row.requestId || '—' }}</code></span>
                        <span><strong>{{ abT('COM_AIBOOST_DEBUG_DETAIL_ROW_ID') }}</strong> #{{ row.id }}</span>
                      </div>
                      <div v-if="row.context" class="ab-mb-2">
                        <strong class="ab-text-small">{{ abT('COM_AIBOOST_DEBUG_DETAIL_CONTEXT') }}</strong>
                        <pre class="ab-err-context">{{ readableAddress(asText(row.context)) }}</pre>
                      </div>
                      <p v-else class="ab-help ab-mb-2">{{ abT('COM_AIBOOST_DEBUG_DETAIL_NO_CONTEXT') }}</p>
                      <div class="ab-err-detail-actions">
                        <button
                          type="button" class="ab-btn ab-btn--ghost"
                          @click.stop="copyRow(row)"
                        >
                          <AbIcon name="copy" :size="14" class="ab-mr-1" aria-hidden="true" />
                          {{ abT('COM_AIBOOST_DEBUG_COPY_ROW') }}
                        </button>
                        <button
                          v-if="isFrontendSource(row.source)"
                          type="button" class="ab-btn ab-btn--ghost"
                          :title="abT('COM_AIBOOST_DEBUG_COPY_BUG_REPORT_TITLE')"
                          @click.stop="copyBugReport(row)"
                        >
                          <AbIcon name="copy" :size="14" class="ab-mr-1" aria-hidden="true" />
                          {{ abT('COM_AIBOOST_DEBUG_COPY_BUG_REPORT') }}
                        </button>
                      </div>
                    </div>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>

          <div v-if="events.rows.length" class="ab-err-pagination">
            <div class="ab-help">
              <TransText :text="abT('COM_AIBOOST_DEBUG_PAGINATION_SHOWING')">
                <template #range><strong>{{ rangeStart }}–{{ rangeEnd }}</strong></template>
                <template #total><strong>{{ events.total }}</strong></template>
              </TransText>
              <!--
                ⚠️ THE SEPARATOR BELOW IS LOAD-BEARING, and the reason it has to be
                written out is the reason it was missing for months in the old
                screen: Vue's `whitespace: 'condense'` drops a whitespace-only node
                next to a COMMENT as well as between two elements, and the
                production build drops the comment too — so a comment sitting in
                the gap makes the gap render as NOTHING. MEASURED on a live j5pro
                admin (order 0367): `Showing 1–11 of 11— grouped into 2 entries`.
                Keep it IMMEDIATELY adjacent to the `<span>`, with no newline and
                no comment between the two.
              -->{{ ' ' }}<span v-if="collapsed > 0"><TransText :text="collapsed === 1
                ? abT('COM_AIBOOST_DEBUG_PAGINATION_GROUPED_ONE', { count: collapsed })
                : abT('COM_AIBOOST_DEBUG_PAGINATION_GROUPED_MANY', { count: collapsed })">
                <template #entries><strong>{{ grouped.length }}</strong></template>
              </TransText></span>
            </div>
            <div v-if="pagerShown" class="ab-err-pagination__actions">
              <button
                type="button" class="ab-btn ab-btn--ghost"
                :disabled="events.offset === 0 || events.state === 'loading'" @click="prevPage"
              >{{ abT('COM_AIBOOST_DEBUG_PAGE_PREV') }}</button>
              <button
                type="button" class="ab-btn ab-btn--ghost"
                :disabled="!hasMore || events.state === 'loading'" @click="nextPage"
              >{{ abT('COM_AIBOOST_DEBUG_PAGE_NEXT') }}</button>
            </div>
          </div>
        </div>
      </section>
    </template>

    <template v-if="openTab === 'system-information'">
      <BusyState v-if="info.state === 'loading'" :label="abT('COM_AIBOOST_DEBUG_ENV_BUSY')" />

      <div v-else-if="info.state === 'error'" class="ab-alert ab-alert--danger ab-alert--block">
        <div class="ab-alert__body">
          <div class="ab-alert__title">{{ abT('COM_AIBOOST_DEBUG_INFO_FAILED') }}</div>
          <p>{{ info.error }}</p>
        </div>
      </div>

      <template v-else>
        <div v-if="info.readAt" class="ab-panel ab-mb-4">
          <p class="ab-help ab-mt-0 ab-mb-0 ab-d-flex ab-items-center ab-flex-wrap ab-gap-2">
            <span>{{ abT('COM_AIBOOST_DEBUG_READ_AT', { when: localTime(info.readAt) }) }}</span>
            <button type="button" class="ab-btn ab-btn--ghost ab-btn--sm" @click="reloadInfo">
              {{ abT('COM_AIBOOST_REDIRECTS_RELOAD') }}
            </button>
          </p>
        </div>

        <section class="ab-section">
          <SectionHeader :number="sysinfoNumbers.environment" :title="abT('COM_AIBOOST_DEBUG_ENV_HEAD')" />
          <div class="ab-section__body">
            <dl class="ab-kv ab-mb-0">
              <template v-for="row in environmentRows" :key="row.key">
                <dt>{{ row.label }}</dt>
                <dd v-if="row.value"><span class="ab-mono">{{ row.value }}</span></dd>
                <dd v-else>—</dd>
              </template>
            </dl>
          </div>
        </section>

        <section v-if="!wordPress" class="ab-section">
          <SectionHeader :number="sysinfoNumbers.plugins" :title="abT('COM_AIBOOST_DEBUG_PLUGINS_HEAD')" />
          <div class="ab-section__body ab-p-0">
            <div v-if="!info.plugins.length" class="ab-help ab-p-3">
              {{ abT('COM_AIBOOST_DEBUG_PLUGINS_EMPTY') }}
            </div>
            <div v-else class="ab-table-scope">
            <table class="ab-table ab-table--stack ab-plugins-table ab-mb-0">
              <thead>
                <tr>
                  <th>{{ colPlugin }}</th>
                  <th>{{ colElement }}</th>
                  <th>{{ colStatus }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="plugin in info.plugins" :key="plugin.element">
                  <td :data-label="colPlugin">{{ plugin.label }}</td>
                  <td :data-label="colElement"><code class="ab-text-small">{{ plugin.element }}</code></td>
                  <td :data-label="colStatus">
                    <span :class="['ab-badge', plugin.enabled ? 'ab-badge--success' : 'ab-badge--danger']">
                      {{ plugin.enabled
                        ? abT('COM_AIBOOST_DEBUG_PLUGIN_ENABLED')
                        : abT('COM_AIBOOST_DEBUG_PLUGIN_DISABLED') }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
            </div>
          </div>
        </section>

        <section class="ab-section">
          <SectionHeader :number="sysinfoNumbers.bundle" :title="abT('COM_AIBOOST_DEBUG_BUNDLE_HEAD')" />
          <div class="ab-section__body">
            <p class="ab-help ab-mt-0 ab-mb-3">
              <TransText :text="abT('COM_AIBOOST_DEBUG_BUNDLE_INTRO')">
                <template #scrubbed><strong>{{ abT('COM_AIBOOST_DEBUG_BUNDLE_SCRUBBED') }}</strong></template>
              </TransText>
            </p>
            <p class="ab-help ab-mt-0 ab-mb-3">{{ abT('COM_AIBOOST_DEBUG_BUNDLE_REDACTED') }}</p>
            <button
              type="button" class="ab-btn ab-btn--primary"
              :disabled="bundling" :aria-busy="bundling" @click="downloadBundle"
            >
              {{ abT('COM_AIBOOST_DEBUG_BUNDLE_DOWNLOAD') }}
            </button>
          </div>
        </section>

        <section v-if="resetRevealed" class="ab-section">
          <SectionHeader :number="sysinfoNumbers.reset" :title="abT('COM_AIBOOST_DEBUG_RESET_HEAD')" />
          <div class="ab-section__body">
            <div class="ab-notice ab-notice--danger ab-mb-3" role="status">
              <span class="ab-notice__ico" aria-hidden="true"><AbIcon name="warn" /></span>
              <span class="ab-notice__msg"><b>{{ abT('COM_AIBOOST_DEBUG_RESET_LEAD') }}</b> {{ abT('COM_AIBOOST_DEBUG_RESET_HELP') }}</span>
            </div>
    <button type="button" class="ab-btn ab-btn--danger" @click="resetOpen = true">
              {{ abT('COM_AIBOOST_DEBUG_RESET_BTN') }}
            </button>
          </div>
        </section>
      </template>
    </template>

    <ResetSettings
      v-if="resetOpen"
      :word="RESET_WORD_OPERATOR"
      @cancel="resetOpen = false"
    />

    <ConfirmDialog
      v-if="pending"
      :message="pending.message"
      @confirm="confirmPending"
      @cancel="pending = null"
    />
  </div>
</template>

<script>
import { ref, computed, onMounted, onUpdated, onBeforeUnmount, watch } from 'vue'
import PageHeader from './components/PageHeader.vue'
import SectionHeader from './components/SectionHeader.vue'
import ToggleRow from './components/ToggleRow.vue'
import BusyState from './components/BusyState.vue'
import ConfirmDialog from './components/ConfirmDialog.vue'
import ResetSettings from './components/ResetSettings.vue'
import TransText from './components/TransText.vue'
import AbIcon from './components/AbIcon.vue'
import { t as abT } from './i18n.js'
import { readableAddress } from './readableAddress.js'
import { useToast } from './composables/useToast.js'
import { pageHelpTopic } from './helpTopics.js'
import { groupLogRows, collapsedCount } from './errorLogGrouping.js'
import {
  info, events, filters, ui, isFrontendSource,
  loadInfo, loadInfoOnce, loadEvents, loadEventsOnce, refilter, saveFlags, clearLog,
} from './debugState.js'
import { pagerHasSomewhereToGo } from './pager.js'
import { debugBundle } from './api.js'
import { changedKeys, createAutosave } from './autosave.js'
import { createSaveReport, snapshot } from './saveReport.js'
import { labelOnScreen } from './unsavedMarks.js'
import { RESET_WORD_OPERATOR } from './resetSettings.js'
import { isWordPress } from './cms.js'

const SEVERITIES = ['error', 'info', 'resolved']

const LOG_KEYS = ['error_log_enabled']

const LOG_LABELS = {
  error_log_enabled: 'COM_AIBOOST_DEBUG_ERROR_LOG_ENABLED_LABEL',
}

/** @param {Record<string,string>} settings @returns {Record<string,string>} */
function logSettings(settings) {
  const out = {}
  for (const key of LOG_KEYS) out[key] = settings[key]
  return out
}

const PRECEDING_MAX = 5

export default {
  name: 'DebugPage',
  components: { PageHeader, SectionHeader, ToggleRow, BusyState, ConfirmDialog, ResetSettings, TransText, AbIcon },

  computed: {
    sysinfoNumbers() {
      const order = [
        ['environment', true],
        ['plugins', !this.wordPress],
        ['bundle', true],
        ['reset', this.resetRevealed],
      ]
      const map = {}
      let n = 0
      for (const [key, visible] of order) {
        if (visible) map[key] = ++n
      }
      return map
    },
  },

  setup() {
    const toast = useToast()

    const root = ref(null)
    const tab = ref('error-log')
    const clearing = ref(false)
    const bundling = ref(false)
    /** @type {import('vue').Ref<null|{message:string, run:Function}>} */
    const pending = ref(null)

    const resetRevealed = ref(false)
    const resetOpen = ref(false)

    const draft = ref(logSettings(info.settings))
    const storedHere = ref(logSettings(info.settings))
    const queued = ref({})
    let gone = false

    const autosave = createAutosave({
      payload: (keys) => toPost(keys),
      write: (keys, sent) => saveFlags(sent),
      onResult: (result) => saveReport.report(result),
    })

    const saveReport = createSaveReport({
      autosave,
      root: () => root.value,
      values: () => draft.value,
      stored: () => storedHere.value,
      queue: () => queued.value,
      nameFor,
      reachable: () => !gone,
    })

    const alreadyKnown = () => ({ ...storedHere.value, ...queued.value })

    function unsettled() {
      return Object.keys(queued.value).length > 0
        || autosave.failedKeys().length > 0
        || changedKeys(alreadyKnown(), draft.value, LOG_KEYS).length > 0
    }

    const seeded = ref(info.readAt !== '')

    watch(() => info.settings, (next) => {
      if (!seeded.value) {
        seeded.value = true
        draft.value = logSettings(next)
        storedHere.value = logSettings(next)

        return
      }
      if (unsettled()) return
      draft.value = logSettings(next)
      storedHere.value = logSettings(next)
    }, { deep: true })

    watch(draft, () => onEdit(), { deep: true })

    function onEdit() {
      if (!seeded.value) return

      const changed = changedKeys(alreadyKnown(), draft.value, LOG_KEYS)
      if (changed.length === 0) return

      for (const key of changed) queued.value[key] = draft.value[key]
      autosave.note(changed)
    }

    function toPost(keys) {
      const owned = {}
      for (const key of keys) {
        owned[key] = Object.prototype.hasOwnProperty.call(queued.value, key)
          ? snapshot(queued.value[key])
          : snapshot(draft.value[key])
      }

      return owned
    }

    function nameFor(key) {
      const own = labelOnScreen(root.value, key)
        || (LOG_LABELS[key] ? abT(LOG_LABELS[key]) : key)

      return own + ' (' + abT('COM_AIBOOST_NAV_DEBUG') + ')'
    }

    const refused = computed(() => info.state === 'refused' || events.state === 'refused')
    const openTab = computed(() => (refused.value ? '' : tab.value))

    const loggingOn = computed(() => draft.value.error_log_enabled !== '0')

    const retentionRows = computed(() => info.retention.rows || 1000)
    const retentionDays = computed(() => info.retention.days || 30)

    const wordPress = isWordPress()
    const logTable = computed(() => info.logTable || (wordPress ? '' : '#__aiboost_error_log'))

    const tabs = computed(() => [
      { id: 'error-log', label: abT('COM_AIBOOST_DEBUG_TAB_ERROR_LOG') },
      { id: 'system-information', label: abT('COM_AIBOOST_DEBUG_TAB_SYSINFO') },
    ])

    const colSeverity = computed(() => abT('COM_AIBOOST_DEBUG_SEVERITY'))
    const colSource = computed(() => abT('COM_AIBOOST_DEBUG_SOURCE'))
    const colMessage = computed(() => abT('COM_AIBOOST_DEBUG_COL_MESSAGE'))
    const colLastSeen = computed(() => abT('COM_AIBOOST_DEBUG_COL_LAST_SEEN'))
    const colPlugin = computed(() => abT('COM_AIBOOST_DEBUG_COL_PLUGIN'))
    const colElement = computed(() => abT('COM_AIBOOST_DEBUG_COL_ELEMENT'))
    const colStatus = computed(() => abT('COM_AIBOOST_DEBUG_COL_STATUS'))

    const environmentRows = computed(() => [
      { key: 'aiboost', label: abT('COM_AIBOOST_DEBUG_ENV_AIBOOST'), value: info.environment.aiboost },
      { key: 'joomla', label: abT('COM_AIBOOST_DEBUG_ENV_JOOMLA'), value: info.environment.joomla },
      { key: 'php', label: abT('COM_AIBOOST_DEBUG_ENV_PHP'), value: info.environment.php },
      { key: 'server', label: abT('COM_AIBOOST_DEBUG_ENV_SERVER'), value: info.environment.server },
      { key: 'memoryLimit', label: abT('COM_AIBOOST_DEBUG_ENV_MEMORY'), value: info.environment.memoryLimit },
      { key: 'maxExecutionTime', label: abT('COM_AIBOOST_DEBUG_ENV_MAXEXEC'), value: info.environment.maxExecutionTime },
    ])

    const visibleSources = computed(() => {
      if (filters.origin === 'frontend') return events.sources.filter(isFrontendSource)
      if (filters.origin === 'backend') return events.sources.filter((s) => !isFrontendSource(s))
      return events.sources
    })

    const grouped = computed(() => groupLogRows(events.rows))
    const collapsed = computed(() => collapsedCount(events.rows, grouped.value))

    const rangeStart = computed(() => (events.total === 0 ? 0 : events.offset + 1))
    const rangeEnd = computed(() => Math.min(events.offset + events.rows.length, events.total))
    const hasMore = computed(() => events.offset + events.rows.length < events.total)
    const pagerShown = computed(() => pagerHasSomewhereToGo({ offset: events.offset, rows: events.rows.length, total: events.total }))

    const logUnusableText = computed(() => (info.logUnusable === 'table-foreign'
      ? abT('COM_AIBOOST_DEBUG_LOG_TABLE_FOREIGN')
      : abT('COM_AIBOOST_DEBUG_LOG_NO_TABLE')))

    function severityLabel(level) {
      if (level === 'info') return abT('COM_AIBOOST_DEBUG_SEVERITY_INFO')
      if (level === 'error') return abT('COM_AIBOOST_DEBUG_SEVERITY_ERROR')
      if (level === 'resolved') return abT('COM_AIBOOST_DEBUG_SEVERITY_RESOLVED')
      return level
    }

    function severityBadge(level) {
      if (level === 'error') return 'ab-badge--danger'
      if (level === 'resolved') return 'ab-badge--success'
      if (level === 'info') return 'ab-badge--info'
      return ''
    }

    function localTime(value) {
      if (!value) return ''
      try {
        const iso = value.includes('T') ? value : value.replace(' ', 'T') + 'Z'
        const at = new Date(iso)
        return Number.isNaN(at.getTime())
          ? value
          : at.toLocaleString('en-GB', { dateStyle: 'long', timeStyle: 'medium' })
      } catch { return value }
    }

    function asText(context) {
      if (context === null || context === undefined) return ''
      if (typeof context === 'string') return context
      try { return JSON.stringify(context, null, 2) } catch { return String(context) }
    }

    function toggleSeverity(level) {
      const at = filters.severity.indexOf(level)
      if (at === -1) filters.severity.push(level)
      else filters.severity.splice(at, 1)
      refilter()
    }

    let searchTimer = null
    function onSearch() {
      clearTimeout(searchTimer)
      searchTimer = setTimeout(() => refilter(), 250)
    }

    function toggleExpand(key) {
      ui.expanded[key] = !ui.expanded[key]
    }

    async function reloadEvents() {
      await loadEvents()
    }

    async function reloadInfo() {
      await loadInfo()
    }

    function nextPage() {
      if (!hasMore.value) return
      events.offset += events.limit
      loadEvents()
    }

    function prevPage() {
      events.offset = Math.max(0, events.offset - events.limit)
      loadEvents()
    }

    function askClear() {
      pending.value = {
        message: abT('COM_AIBOOST_DEBUG_CONFIRM_CLEAR'),
        run: async () => {
          clearing.value = true
          try {
            await clearLog()
            toast.success(abT('COM_AIBOOST_DEBUG_CLEARED'))
          } catch (e) {
            toast.error((e && e.message) || abT('COM_AIBOOST_DEBUG_ACTION_FAILED'))
          } finally {
            clearing.value = false
          }
        },
      }
    }

    function confirmPending() {
      const job = pending.value
      pending.value = null
      if (job) job.run()
    }

    async function copyToClipboard(text) {
      try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          await navigator.clipboard.writeText(text)
        } else {
          const box = document.createElement('textarea')
          box.value = text
          box.style.position = 'fixed'
          box.style.opacity = '0'
          document.body.appendChild(box)
          box.select()
          document.execCommand('copy')
          document.body.removeChild(box)
        }
        toast.success(abT('COM_AIBOOST_DEBUG_COPIED'))
      } catch (e) {
        toast.error((e && e.message) || abT('COM_AIBOOST_DEBUG_ACTION_FAILED'))
      }
    }

    function rowAsJson(row) {
      return {
        id: row.id,
        createdAt: row.createdAt,
        severity: row.severity,
        source: row.source || null,
        message: row.message || '',
        requestId: row.requestId || null,
        context: row.context ?? null,
      }
    }

    function copyRow(row) {
      copyToClipboard(JSON.stringify(rowAsJson(row), null, 2))
    }

    function copyVisible() {
      if (!events.rows.length) return
      copyToClipboard(JSON.stringify(events.rows.map(rowAsJson), null, 2))
    }

    function buildBugReport(row) {
      const context = (row.context && typeof row.context === 'object') ? row.context : {}
      const route = context.route || ''
      const userAgent = context.user_agent || ''
      const stack = context.stack || ''

      const rest = {}
      for (const key in context) {
        if (key === 'route' || key === 'user_agent' || key === 'stack') continue
        rest[key] = context[key]
      }

      const lines = []
      lines.push('## ' + abT('COM_AIBOOST_DEBUG_BUG_HEAD') + ': '
        + (row.message || abT('COM_AIBOOST_DEBUG_BUG_NO_MESSAGE')))
      lines.push('')
      lines.push('- **When (UTC):** ' + (row.createdAt || '—'))
      lines.push('- **Severity:** ' + (row.severity || '—'))
      lines.push('- **Source:** `' + (row.source || '—') + '`')
      lines.push('- **Route:** ' + (route ? '`' + route + '`' : '—'))
      lines.push('- **User agent:** ' + (userAgent || '—'))
      lines.push('- **Request ID:** ' + (row.requestId ? '`' + row.requestId + '`' : '—'))
      lines.push('- **Row ID:** #' + row.id)
      lines.push('')

      if (stack) {
        lines.push('### Stack', '```', String(stack), '```', '')
      }
      if (Object.keys(rest).length) {
        lines.push('### ' + abT('COM_AIBOOST_DEBUG_BUG_OTHER_CONTEXT'),
          '```json', JSON.stringify(rest, null, 2), '```', '')
      }

      const at = events.rows.findIndex((r) => r.id === row.id)
      const preceding = at >= 0 ? events.rows.slice(at + 1, at + 1 + PRECEDING_MAX) : []
      if (preceding.length) {
        lines.push('### ' + abT('COM_AIBOOST_DEBUG_BUG_PRECEDING', { count: preceding.length }))
        for (const one of preceding) {
          const message = String(one.message || '').replace(/\s+/g, ' ').slice(0, 240)
          lines.push('- `' + (one.createdAt || '—') + '` **' + one.severity + '** `'
            + (one.source || '—') + '` — ' + message)
        }
        lines.push('')
      }

      return lines.join('\n')
    }

    function copyBugReport(row) {
      copyToClipboard(buildBugReport(row))
    }

    async function downloadBundle() {
      bundling.value = true
      try {
        const payload = await debugBundle()
        const blob = new Blob([JSON.stringify(payload.file, null, 2)], { type: 'application/json' })
        const href = URL.createObjectURL(blob)
        const link = document.createElement('a')
        link.href = href
        link.download = payload.filename
        document.body.appendChild(link)
        link.click()
        document.body.removeChild(link)
        URL.revokeObjectURL(href)
      } catch (e) {
        toast.error((e && e.message) || abT('COM_AIBOOST_DEBUG_ACTION_FAILED'))
      } finally {
        bundling.value = false
      }
    }

    const ARM_WINDOW_MS = 3000
    let armedForK = false
    let armTimer = null
    function disarm() {
      armedForK = false
      if (armTimer) { clearTimeout(armTimer); armTimer = null }
    }
    function onRevealKey(e) {
      if (e.ctrlKey && e.altKey && e.shiftKey && e.code === 'KeyJ') {
        e.preventDefault()
        disarm()
        armedForK = true
        armTimer = setTimeout(disarm, ARM_WINDOW_MS)

        return
      }
      if (armedForK && e.code === 'KeyK') {
        e.preventDefault()
        disarm()
        resetRevealed.value = true
        tab.value = 'system-information'

        return
      }
      disarm()
    }

    onMounted(() => {
      loadInfoOnce()
      loadEventsOnce()
      window.addEventListener('keydown', onRevealKey)
    })

    onUpdated(() => saveReport.paintMarks())

    onBeforeUnmount(() => {
      gone = true
      autosave.flushNow()
      if (autosave.failedKeys().length > 0) saveReport.tellTheBar()
      clearTimeout(searchTimer)
      window.removeEventListener('keydown', onRevealKey)
      disarm()
    })

    return {
      abT, readableAddress, SEVERITIES,
      helpTopic: pageHelpTopic('debug'),
      info, events, filters, ui,
      root, tab, tabs, draft, seeded, clearing, bundling, pending,
      loggingOn, logUnusableText, retentionRows, retentionDays, wordPress, logTable,
      environmentRows, visibleSources, grouped, collapsed,
      rangeStart, rangeEnd, hasMore, pagerShown,
      colSeverity, colSource, colMessage, colLastSeen, colPlugin, colElement, colStatus,
      severityLabel, severityBadge, localTime, asText, isFrontendSource,
      toggleSeverity, onSearch, toggleExpand, refilter,
      reloadEvents, reloadInfo, nextPage, prevPage,
      askClear, confirmPending,
      copyRow, copyVisible, copyBugReport, downloadBundle,
      resetRevealed, resetOpen, RESET_WORD_OPERATOR, refused, openTab,
    }
  },
}
</script>
