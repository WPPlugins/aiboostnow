<template>
  <div class="ab-stack">
    <div>
      <h3 class="ab-fw-bold ab-mb-2">{{ abT('COM_AIBOOST_URLLIST_HEAD') }}</h3>
      <p class="ab-help">{{ abT('COM_AIBOOST_URLLIST_INTRO') }}</p>
    </div>

    <div class="ab-field">
      <label class="ab-label" for="ab-urllist-box">{{ abT('COM_AIBOOST_URLLIST_LABEL') }}</label>
      <textarea
        id="ab-urllist-box" v-model="text" rows="8"
        class="ab-textarea ab-textarea--mono"
        :placeholder="abT('COM_AIBOOST_URLLIST_PLACEHOLDER')"
        :disabled="list.running"
      ></textarea>
    </div>

    <p v-if="list.collectError" class="ab-help ab-text-danger">{{ list.collectError }}</p>
    <template v-else-if="sourceSentence">
      <p class="ab-help">{{ sourceSentence }}</p>
      <p v-if="list.capped" class="ab-help">{{ abT('COM_AIBOOST_URLLIST_SOURCE_CAPPED', { count: list.loaded }) }}</p>
    </template>

    <div v-if="overCap" class="ab-alert ab-alert--warning ab-alert--block">
      <div class="ab-alert__body">
        {{ abT('COM_AIBOOST_URLLIST_OVER_CAP', { pasted: ready, cap: cap, rest: ready - cap }) }}
      </div>
    </div>
    <p v-else-if="ready" class="ab-help ab-fw-medium">{{ readyWord }}</p>

    <div class="ab-cluster">
      <button
        type="button" class="ab-btn ab-btn--default"
        :disabled="list.collecting || list.running" :aria-busy="list.collecting" @click="load()"
      >
        {{ abT('COM_AIBOOST_URLLIST_LOAD') }}
      </button>
      <button
        type="button" class="ab-btn ab-btn--primary"
        :disabled="list.running || ready === 0" :aria-busy="list.running" @click="run()"
      >
        {{ abT('COM_AIBOOST_URLLIST_RUN') }}
      </button>
      <button
        v-if="list.running" type="button" class="ab-btn ab-btn--danger-ghost" @click="stop()"
      >{{ abT('COM_AIBOOST_URLLIST_STOP') }}</button>
      <button
        v-else type="button" class="ab-btn ab-btn--ghost"
        :disabled="text.trim() === ''" @click="clear()"
      >{{ abT('COM_AIBOOST_URLLIST_CLEAR') }}</button>
    </div>

    <p v-if="list.running" class="ab-help ab-fw-medium">
      {{ abT('COM_AIBOOST_URLLIST_PROGRESS', { done: list.done, total: list.total }) }}
    </p>

    <template v-if="list.entries.length">
      <p class="ab-help">{{ abT('COM_AIBOOST_URLLIST_READ_AT', { time: readAt }) }}</p>

      <div v-if="stoppedShort" class="ab-alert ab-alert--warning ab-alert--block">
        <div class="ab-alert__body">
          {{ abT('COM_AIBOOST_URLLIST_STOPPED', { done: list.done, total: list.total }) }}
        </div>
      </div>

      <div v-if="list.skipped" class="ab-alert ab-alert--warning ab-alert--block">
        <div class="ab-alert__body">
          {{ abT('COM_AIBOOST_URLLIST_SKIPPED', { skipped: list.skipped, cap: cap }) }}
        </div>
      </div>

      <ResultsFilter v-model="filter" :chips="chips" />

      <p v-if="!shown.length" class="ab-help">{{ abT('COM_AIBOOST_URLSTATUS_FILTER_EMPTY') }}</p>

      <div class="ab-stack ab-stack--sm">
        <template v-for="(entry, i) in shown" :key="'u' + i">
          <BusyState
            v-if="entry.loading" inline
            :label="abT('COM_AIBOOST_URLLIST_READING_ONE', { url: entry.asked })"
          />
          <div v-else-if="entry.error" class="ab-alert ab-alert--danger ab-alert--block">
            <div class="ab-alert__body">
              <span class="ab-mono">{{ readableAddress(entry.asked) }}</span> — {{ entry.error }}
            </div>
          </div>
          <UrlStatusRow v-else-if="entry.result" :row="entry.result" />
        </template>
      </div>
    </template>
  </div>
</template>

<script>
import BusyState from './BusyState.vue'
import ResultsFilter from './ResultsFilter.vue'
import UrlStatusRow from './UrlStatusRow.vue'
import { computed, ref } from 'vue'
import {
  LIST_CAP,
  checkList,
  listState,
  loadAdvertisedAddresses,
  parseAddressList,
  stopList,
} from '../urlStatusState.js'
import { readAtLabel } from '../previewState.js'
import { t as abT } from '../i18n.js'
import { readableAddress } from '../readableAddress.js'

const SOURCE_KEYS = {
  sitemap: 'COM_AIBOOST_ANALYZER_SOURCE_SITEMAP',
  'sitemap-unusable': 'COM_AIBOOST_ANALYZER_SOURCE_UNUSABLE',
  menu: 'COM_AIBOOST_ANALYZER_SOURCE_MENU',
}

const BUCKETS = [
  { key: 'ok', label: 'COM_AIBOOST_URLSTATUS_CHIP_OK', tone: 'ok' },
  { key: 'redirect', label: 'COM_AIBOOST_URLSTATUS_CHIP_REDIRECT', tone: 'warning' },
  { key: 'broken', label: 'COM_AIBOOST_URLSTATUS_CHIP_BROKEN', tone: 'error' },
  { key: 'unreachable', label: 'COM_AIBOOST_URLSTATUS_CHIP_UNREACHABLE', tone: 'error' },
  { key: 'refused', label: 'COM_AIBOOST_URLSTATUS_CHIP_REFUSED', tone: 'info' },
]

export default {
  name: 'UrlListCheckPanel',
  components: { BusyState, ResultsFilter, UrlStatusRow },

  setup() {
    const text = ref('')
    const filter = ref('all')

    const ready = computed(() => parseAddressList(text.value).length)

    const counts = computed(() => {
      const out = { all: 0 }
      for (const bucket of BUCKETS) {
        out[bucket.key] = 0
      }
      for (const entry of listState.entries) {
        if (!entry.result) {
          continue
        }
        out.all += 1
        const bucket = entry.result.category
        if (out[bucket] !== undefined) {
          out[bucket] += 1
        }
      }
      return out
    })

    return {
      abT,
      readableAddress,
      text,
      filter,
      ready,
      cap: LIST_CAP,
      list: listState,

      overCap: computed(() => ready.value > LIST_CAP),

      readyWord: computed(() => abT(
        ready.value === 1 ? 'COM_AIBOOST_URLLIST_READY_ONE' : 'COM_AIBOOST_URLLIST_READY_MANY',
        { count: ready.value }
      )),

      sourceSentence: computed(() => {
        const key = SOURCE_KEYS[listState.source]
        return key ? abT(key, { found: listState.found }) : ''
      }),

      readAt: computed(() => readAtLabel(listState.readAt)),

      stoppedShort: computed(() => !listState.running && listState.total > 0 && listState.done < listState.total),

      chips: computed(() => [
        { key: 'all', label: abT('COM_AIBOOST_URLSTATUS_CHIP_ALL'), tone: 'all', count: counts.value.all },
        ...BUCKETS.map((bucket) => ({
          key: bucket.key,
          label: abT(bucket.label),
          tone: bucket.tone,
          count: counts.value[bucket.key],
        })),
      ]),

      shown: computed(() => listState.entries.filter((entry) => {
        if (!entry.result) {
          return true
        }
        return filter.value === 'all' || entry.result.category === filter.value
      })),

      async load() {
        const loaded = await loadAdvertisedAddresses()
        if (loaded !== '') {
          text.value = loaded.split('\n').map(readableAddress).join('\n')
        }
      },
      run: () => checkList(text.value),
      stop: () => stopList(),
      clear() {
        text.value = ''
      },
    }
  },
}
</script>
