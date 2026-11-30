<template>
  <div class="ab-screen">
    <section class="ab-section">
      <SectionHeader :number="firstSectionNumber" :title="abT('COM_AIBOOST_AUDIT_IDX_HEAD')" />
      <div class="ab-section__body">
        <p class="ab-help ab-mb-4">{{ abT('COM_AIBOOST_AUDIT_IDX_INTRO') }}</p>
        <button type="button" class="ab-btn ab-btn--primary"
          :disabled="idx.loading || busyId !== ''" :aria-busy="idx.loading" @click="run()">
          {{ abT('COM_AIBOOST_AUDIT_IDX_RUN') }}
        </button>
      </div>
    </section>

    <BusyState
      v-if="idx.loading && !idx.readAt"
      :label="abT('COM_AIBOOST_AUDIT_IDX_BUSY')"
      :note="abT('COM_AIBOOST_AUDIT_IDX_BUSY_NOTE')"
    />
    <BusyState v-else-if="idx.loading" inline :label="abT('COM_AIBOOST_AUDIT_IDX_BUSY_RELOAD')" />

    <div v-if="idx.error" class="ab-alert ab-alert--danger ab-alert--block ab-mb-4">
      <div class="ab-alert__body">{{ idx.error }}</div>
    </div>

    <template v-if="idx.readAt">
      <p class="ab-help ab-mb-3">{{ abT('COM_AIBOOST_AUDIT_READ_AT', { when: idxReadAt }) }}</p>

      <div v-if="idx.truncated" class="ab-alert ab-alert--warning ab-alert--block ab-mb-4">
        <div class="ab-alert__body">{{ abT('COM_AIBOOST_AUDIT_IDX_TRUNCATED', { scanned: idx.scanned }) }}</div>
      </div>

      <div class="ab-cluster ab-mb-4">
        <span class="ab-badge ab-badge--info">{{ recommendedWord }}</span>
        <span class="ab-badge ab-badge--success">{{ abT('COM_AIBOOST_AUDIT_IDX_CONFIRMED', { count: idx.summary.confirmed }) }}</span>
        <span class="ab-badge" :class="idx.summary.pending ? 'ab-badge--warning' : 'ab-badge--info'">
          {{ abT('COM_AIBOOST_AUDIT_IDX_PENDING', { count: idx.summary.pending }) }}
        </span>
      </div>

      <section class="ab-section">
        <div class="ab-section__body">
          <h3 class="ab-fw-bold ab-mb-2">{{ abT('COM_AIBOOST_AUDIT_IDX_HIDE_HEAD') }}</h3>
          <p class="ab-help ab-mb-3">{{ abT('COM_AIBOOST_AUDIT_IDX_SOURCE') }}</p>

          <div v-if="writeError" class="ab-alert ab-alert--danger ab-alert--block ab-mb-3">
            <div class="ab-alert__body">{{ writeError }}</div>
          </div>

          <p v-if="!hideRows.length" class="ab-help">{{ abT('COM_AIBOOST_AUDIT_IDX_NOTHING') }}</p>
          <div v-else class="ab-table-scope ab-overflow-x-auto">
            <table class="ab-table ab-table--stack ab-audit-idx-hide">
              <thead>
                <tr>
                  <th>{{ colPage }}</th>
                  <th>{{ colDo }}</th>
                </tr>
              </thead>
              <tbody v-for="group in hideGroups" :key="group.reason">
                <tr
                  v-for="{ head, row } in group.lines" :key="row ? row.id : group.reason"
                  :class="{ 'ab-audit-idx-group': head && !row }"
                >
                  <td v-if="head" :colspan="row || group.allCount >= 2 ? null : 2">
                    <h4 v-if="group.headingKey" class="ab-audit-idx-group__head">{{ abT(group.headingKey) }}</h4>
                    <p class="ab-audit-idx-group__reason">{{ abT(group.reasonKey) }}</p>
                  </td>
                  <td v-else :data-label="colPage">
                    <div class="ab-fw-semibold">{{ row.title }}</div>
                    <code v-if="row.path" class="ab-text-small">{{ readableAddress(row.path) }}</code>
                  </td>
                  <template v-if="row">
                    <td :data-label="colDo">
                      <div class="ab-audit-idx-buttons">
                        <button
                          v-if="row.confirmed"
                          type="button" class="ab-btn ab-btn--ghost ab-btn--sm"
                          :disabled="busyId !== '' || idx.loading" :aria-busy="busyId === row.id" @click="undoRow(row)"
                        >
                          <TransText :text="abT(undoKey(row))">
                            <template #gives><code>{{ row.defaultGives }}</code></template>
                          </TransText>
                        </button>
                        <button
                          v-else
                          type="button" class="ab-btn ab-btn--primary ab-btn--sm"
                          :disabled="busyId !== '' || idx.loading" :aria-busy="busyId === row.id" @click="confirmRow(row)"
                        >
                          {{ abT('COM_AIBOOST_AUDIT_IDX_CONFIRM') }}
                        </button>
                        <a class="ab-btn ab-btn--ghost ab-btn--sm" :href="controlHref(row)">
                          {{ abT(row.kind === 'type'
                            ? 'COM_AIBOOST_AUDIT_IDX_OPEN_SETTING'
                            : 'COM_AIBOOST_AUDIT_IDX_OPEN_ITEM') }}
                        </a>
                      </div>
                      <p v-if="row.confirmed" class="ab-audit-idx-done ab-text-success ab-fw-semibold">
                        <AbIcon name="check" />{{ ' ' }}<TransText :text="abT(doneKey(row))">
                          <template #robots><code>{{ row.robots }}</code></template>
                        </TransText>
                      </p>
                    </td>
                  </template>
                  <td v-else-if="head && group.allCount >= 2">
                    <button
                      type="button" class="ab-link-btn ab-link ab-audit-idx-all"
                      :disabled="busyId !== '' || idx.loading" :aria-busy="busyId === groupBusyId(group)" @click="doGroup(group)"
                    >
                      {{ abT('COM_AIBOOST_AUDIT_IDX_CONFIRM_ALL', { count: group.allCount }) }}
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <p v-if="idx.absent.length" class="ab-help ab-mt-3">
            {{ abT('COM_AIBOOST_AUDIT_IDX_ABSENT', { types: absentNames }) }}
          </p>
        </div>
      </section>

      <section v-if="idx.keep.length" class="ab-section">
        <div class="ab-section__body">
          <h3 class="ab-fw-bold ab-mb-2">{{ abT('COM_AIBOOST_AUDIT_IDX_KEEP_HEAD') }}</h3>
          <p v-if="keepCapped" class="ab-help ab-mb-4">
            {{ abT('COM_AIBOOST_AUDIT_IDX_KEEP_CAPPED', { shown: idx.keep.length, total: idx.keepTotal }) }}
          </p>
          <div v-for="group in keepGroups" :key="group.reason" class="ab-audit-idx-keep ab-mb-3">
            <p class="ab-mb-2">{{ abT(group.reasonKey) }}</p>
            <details class="ab-disclose">
              <summary class="ab-disclose__head">{{ abT(group.showKey, { count: group.rows.length }) }}</summary>
              <div class="ab-table-scope ab-overflow-x-auto">
                <table class="ab-table ab-table--stack ab-audit-idx-keeplist">
                  <thead>
                    <tr>
                      <th>{{ colKeepPage }}</th>
                      <th>{{ colKeepAddress }}</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="row in group.rows" :key="row.id">
                      <td :data-label="colKeepPage" class="ab-fw-semibold">{{ row.title }}</td>
                      <td :data-label="colKeepAddress"><code class="ab-text-small">{{ readableAddress(row.path) }}</code></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </details>
          </div>
        </div>
      </section>

      <p class="ab-help">{{ abT('COM_AIBOOST_AUDIT_IDX_NOTE') }}</p>
    </template>
  </div>
</template>

<script>
import AbIcon from './AbIcon.vue'
import BusyState from './BusyState.vue'
import SectionHeader from './SectionHeader.vue'
import TransText from './TransText.vue'
import { computed, ref } from 'vue'
import { indexingScan, pagesSetIndexing, saveScreen } from '../api.js'
import { indexingState, readAtLabel, readIndexing } from '../previewState.js'
import { t as abT } from '../i18n.js'
import { readableAddress } from '../readableAddress.js'
import { pageEditorHref } from '../cmsLinks.js'
import { manifestFields } from '../screenManifest.js'
import { SHOP_HEADING_KEYS, SHOP_REASON_KEYS } from '../shopPageKeys.js'

const IDX_REASON_KEYS = {
  search_page:     'COM_AIBOOST_AUDIT_IDX_REASON_SEARCH',
  tag_page:        'COM_AIBOOST_AUDIT_IDX_REASON_TAG',
  author_page:     'COM_AIBOOST_AUDIT_IDX_REASON_ARCHIVE',
  date_page:       'COM_AIBOOST_AUDIT_IDX_REASON_ARCHIVE',
  user_utility:    'COM_AIBOOST_AUDIT_IDX_REASON_USER',
  ...SHOP_REASON_KEYS,
  primary_content: 'COM_AIBOOST_AUDIT_IDX_REASON_CONTENT',
  default_keep:    'COM_AIBOOST_AUDIT_IDX_REASON_DEFAULT',
}

const IDX_HEADING_KEYS = {
  search_page:  'COM_AIBOOST_AUDIT_IDX_TYPE_SEARCH',
  tag_page:     'COM_AIBOOST_AUDIT_IDX_TYPE_TAG',
  author_page:  'COM_AIBOOST_AUDIT_IDX_TYPE_AUTHOR',
  date_page:    'COM_AIBOOST_AUDIT_IDX_TYPE_DATE',
  user_utility: 'COM_AIBOOST_AUDIT_IDX_GROUP_USER',
  ...SHOP_HEADING_KEYS,
}

function groupByReason(rows) {
  const groups = []
  for (const row of rows) {
    let group = groups.find((one) => one.reason === row.reason)
    if (!group) {
      group = {
        reason: row.reason,
        reasonKey: IDX_REASON_KEYS[row.reason] || 'COM_AIBOOST_AUDIT_IDX_REASON_UNKNOWN',
        rows: [],
      }
      groups.push(group)
    }
    group.rows.push(row)
  }

  return groups
}

function linesOf(rows) {
  if (rows.length === 1 && rows[0].kind === 'type') {
    return [{ head: true, row: rows[0] }]
  }

  return [{ head: true, row: null }, ...rows.map((row) => ({ head: false, row }))]
}

const IDX_TYPE_KEYS = {
  noindex_search: 'COM_AIBOOST_AUDIT_IDX_TYPE_SEARCH',
  noindex_tag:    'COM_AIBOOST_AUDIT_IDX_TYPE_TAG',
  noindex_author: 'COM_AIBOOST_AUDIT_IDX_TYPE_AUTHOR',
  noindex_date:   'COM_AIBOOST_AUDIT_IDX_TYPE_DATE',
}

const IDX_SETTINGS_HREF = '#/settings?tab=titles&section=indexing'

const IDX_SETTINGS_SCREEN = 'titles'

const IDX_WRITABLE_SETTINGS = ['noindex_search', 'noindex_tag']

const IDX_LISTED_SETTINGS = ['noindex_author', 'noindex_date']

const idxListed = (setting) => manifestFields(IDX_SETTINGS_SCREEN).some((field) => field.key === setting)

const idxDrawn = (row) => row.kind !== 'type' || !IDX_LISTED_SETTINGS.includes(row.setting) || idxListed(row.setting)

const idxOffered = (setting) => IDX_WRITABLE_SETTINGS.includes(setting) || (IDX_LISTED_SETTINGS.includes(setting) && idxListed(setting))

const IDX_PAGE_CHOICE = 'noindex_follow'

const IDX_PAGE_UNDO = 'default'

export default {
  name: 'IndexingAdvicePanel',
  components: { AbIcon, BusyState, SectionHeader, TransText },

  props: {
    firstSectionNumber: { type: [Number, null], default: 1 },
  },

  setup() {
    const hideRows = computed(() => [...indexingState.types, ...indexingState.pages].filter(idxDrawn))

    const hideGroups = computed(() => groupByReason(hideRows.value)
      .map((group) => ({
        ...group,
        headingKey: IDX_HEADING_KEYS[group.reason] || '',
        lines: linesOf(group.rows),
        allCount: group.rows.filter((row) => row.kind === 'page' && !row.confirmed).length,
      })))

    const keepGroups = computed(() => groupByReason(indexingState.keep)
      .map((group) => ({
        ...group,
        showKey: group.rows.length === 1 ? 'COM_AIBOOST_AUDIT_IDX_KEEP_SHOW_ONE' : 'COM_AIBOOST_AUDIT_IDX_KEEP_SHOW',
      })))

    const busyId = ref('')

    const writeError = ref('')

    async function writeRow(row, press) {
      if (busyId.value !== '') {
        return
      }

      busyId.value = row.id
      writeError.value = ''
      const failed = press ? 'COM_AIBOOST_AUDIT_IDX_APPLY_FAILED' : 'COM_AIBOOST_API_REASON_WRITE'

      try {
        if (row.kind === 'type') {
          if (!idxOffered(row.setting)) {
            writeError.value = abT('COM_AIBOOST_AUDIT_IDX_APPLY_UNKNOWN')
            return
          }

          const saved = await saveScreen(IDX_SETTINGS_SCREEN, { [row.setting]: press ? '1' : '0' })
          if (!(saved.written || []).includes(row.setting)) {
            writeError.value = abT(failed)
            return
          }
        } else {
          await pagesSetIndexing({ kind: 'menu', id: row.itemId, choice: press ? IDX_PAGE_CHOICE : IDX_PAGE_UNDO })
        }

        await readIndexing(() => indexingScan())
      } catch (e) {
        writeError.value = (e && e.reason) === 'unknown-row'
          ? abT('COM_AIBOOST_AUDIT_IDX_APPLY_UNKNOWN_ROW')
          : ((e && e.message) || abT(failed))
      } finally {
        busyId.value = ''
      }
    }

    function groupBusyId(group) {
      return 'group:' + group.reason
    }

    async function doGroup(group) {
      if (busyId.value !== '') {
        return
      }

      const rows = group.rows.filter((row) => row.kind === 'page' && !row.confirmed)
      busyId.value = groupBusyId(group)
      writeError.value = ''
      let failed = 0

      try {
        for (const row of rows) {
          try {
            await pagesSetIndexing({ kind: 'menu', id: row.itemId, choice: IDX_PAGE_CHOICE })
          } catch {
            failed += 1
          }
        }

        await readIndexing(() => indexingScan())
        if (failed > 0) {
          writeError.value = abT('COM_AIBOOST_AUDIT_IDX_ALL_PARTIAL',
            { done: rows.length - failed, total: rows.length, failed })
        }
      } finally {
        busyId.value = ''
      }
    }

    function doneKey(row) {
      return row.kind === 'type' ? 'COM_AIBOOST_AUDIT_IDX_DONE_TYPE' : 'COM_AIBOOST_AUDIT_IDX_DONE_PAGE'
    }

    function undoKey(row) {
      return row.kind === 'type' ? 'COM_AIBOOST_AUDIT_IDX_UNDO_TYPE' : 'COM_AIBOOST_AUDIT_IDX_UNDO_PAGE'
    }

    const recommendedWord = computed(() => abT(
      indexingState.summary.recommended === 1
        ? 'COM_AIBOOST_AUDIT_IDX_RECOMMENDED_ONE'
        : 'COM_AIBOOST_AUDIT_IDX_RECOMMENDED_MANY',
      { count: indexingState.summary.recommended }
    ))

    function controlHref(row) {
      return row.kind === 'type' ? IDX_SETTINGS_HREF : pageEditorHref(row.itemId)
    }

    return {
      abT,
      readableAddress,
      idx: indexingState,
      idxReadAt: computed(() => readAtLabel(indexingState.readAt)),
      hideRows,
      hideGroups,
      keepGroups,
      recommendedWord,
      keepCapped: computed(() => indexingState.keepTotal > indexingState.keep.length),
      absentNames: computed(() => indexingState.absent
        .map((id) => abT(IDX_TYPE_KEYS[id] || 'COM_AIBOOST_AUDIT_IDX_TYPE_UNKNOWN')).join(', ')),

      colPage: computed(() => abT('COM_AIBOOST_AUDIT_IDX_COL_PAGE')),
      colDo: computed(() => abT('COM_AIBOOST_AUDIT_IDX_COL_DO')),
      colKeepPage: computed(() => abT('COM_AIBOOST_AUDIT_IDX_KEEP_COL_PAGE')),
      colKeepAddress: computed(() => abT('COM_AIBOOST_AUDIT_IDX_KEEP_COL_ADDRESS')),

      controlHref,
      busyId,
      writeError,
      confirmRow: (row) => writeRow(row, true),
      undoRow: (row) => writeRow(row, false),
      groupBusyId,
      doGroup,
      doneKey,
      undoKey,
      run: () => readIndexing(() => indexingScan()),
    }
  },
}
</script>

<style>
.ab-audit-idx-group__head {
  margin: 0 0 var(--ab-space-1);
  font-size: var(--ab-font-size-base);
  font-weight: var(--ab-font-weight-semibold);
}

.ab-audit-idx-group__reason {
  margin: 0;
}

.ab-link-btn.ab-link.ab-audit-idx-all {
  text-decoration: underline;
}

.ab-link-btn.ab-link.ab-audit-idx-all:disabled {
  color: var(--ab-text-muted);
  cursor: not-allowed;
}

.ab-audit-idx-buttons {
  display: flex;
  flex-wrap: nowrap;
  align-items: center;
  gap: var(--ab-space-2);
}

.ab-audit-idx-hide .ab-btn {
  font-size: .82rem;
  min-height: 24px;
}

.ab-audit-idx-keep .ab-disclose {
  background: none;
  border: none;
  padding-right: 0;
  padding-left: 0;
}

.ab-audit-idx-keep .ab-disclose > :not(summary) {
  padding: var(--ab-space-2) 0 0;
  background: none;
}

.ab-audit-idx-keep code {
  overflow-wrap: anywhere;
}

.ab-audit-idx-done {
  margin: var(--ab-space-2) 0 0;
}

@container ab-table (min-width: 760px) {
  .ab-audit-idx-hide td + td {
    width: 1%;
  }

  .ab-audit-idx-done {
    white-space: nowrap;
    width: max-content;
  }

  .ab-audit-idx-hide tbody + tbody tr:first-child td {
    padding-top: var(--ab-space-5);
  }

  .ab-audit-idx-hide tbody:not(:last-child) tr:last-child td {
    border-bottom: 1px solid var(--ab-border);
  }
}

@container ab-table (min-width: 481px) and (max-width: 759px) {
  .ab-audit-idx-hide,
  .ab-audit-idx-hide tbody,
  .ab-audit-idx-hide tr,
  .ab-audit-idx-hide td {
    display: block;
  }

  .ab-audit-idx-hide thead {
    position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
    overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; border: 0;
  }

  .ab-audit-idx-hide td:first-child:not(:last-child) {
    border-bottom: none;
  }

  .ab-audit-idx-hide td + td {
    padding-top: 0;
  }

  .ab-audit-idx-hide tbody:not(:last-child) tr:last-child td:last-child {
    border-bottom: 1px solid var(--ab-border);
  }
}

@container ab-table (max-width: 759px) {
  .ab-audit-idx-hide tbody + tbody {
    margin-top: var(--ab-space-5);
  }
}

@container ab-table (max-width: 480px) {
  .ab-audit-idx-hide .ab-audit-idx-group {
    border: none;
    background: none;
    padding: 0;
  }

  .ab-audit-idx-hide .ab-audit-idx-group td {
    border-bottom: none;
  }

  .ab-audit-idx-buttons {
    flex-wrap: wrap;
  }
}
</style>
