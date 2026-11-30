<template>
  <div v-if="section === null || inTab">
    <component
      :is="inTab ? 'div' : 'section'"
      v-if="!result.fetched"
      :class="inTab ? null : 'ab-section'"
    >
      <div :class="inTab ? null : 'ab-section__body'">
        <h3 v-if="!inTab" class="ab-fw-bold ab-mb-1">{{ abT('COM_AIBOOST_ANALYZER_NOT_READ') }}</h3>
        <p v-else class="ab-help ab-fw-medium ab-mb-1">{{ abT('COM_AIBOOST_ANALYZER_NOT_READ') }}</p>
        <p class="ab-help">{{ abT(answeredWithStatus
          ? 'COM_AIBOOST_ANALYZER_NOT_READ_NOTE_STATUS'
          : 'COM_AIBOOST_ANALYZER_NOT_READ_NOTE') }}</p>
        <p v-if="result.reason" class="ab-help ab-mono">{{ result.reason }}</p>
      </div>
    </component>

    <p v-else-if="inTab && !hasChecks" class="ab-help">{{ abT('COM_AIBOOST_PAGES_TAB_EMPTY_PROBLEMS') }}</p>

    <template v-else>
      <component :is="inTab ? 'div' : 'section'" :class="inTab ? 'ab-mb-4' : 'ab-section'">
        <div :class="inTab ? null : 'ab-section__body'">
          <h3 v-if="!inTab" class="ab-fw-bold ab-mb-1">
            {{ abT(verdict === 'ok' ? 'COM_AIBOOST_ANALYZER_CLEAN' : 'COM_AIBOOST_ANALYZER_ATTENTION') }}
          </h3>
          <p v-if="!inTab" class="ab-help ab-mb-1">{{ abT('COM_AIBOOST_ANALYZER_READ', { url: result.url }) }}</p>
          <p v-if="!inTab" class="ab-help ab-mb-2">{{ abT('COM_AIBOOST_ANALYZER_READ_AT', { time: readAt }) }}</p>
          <div v-else class="ab-row">
            <span class="ab-stamp">{{ abT('COM_AIBOOST_ANALYZER_READ_AT', { time: readAt }) }}</span>
          </div>
          <div v-if="!inTab" class="ab-cluster">
            <span class="ab-badge ab-badge--danger">{{ abT('COM_AIBOOST_ANALYZER_COUNT_FAIL', { count: countOf('fail') }) }}</span>
            <span class="ab-badge ab-badge--warning">{{ abT('COM_AIBOOST_ANALYZER_COUNT_WARN', { count: countOf('warn') }) }}</span>
            <span class="ab-badge ab-badge--info">{{ abT('COM_AIBOOST_ANALYZER_COUNT_INFO', { count: countOf('info') }) }}</span>
            <span class="ab-badge ab-badge--success">{{ abT('COM_AIBOOST_ANALYZER_COUNT_PASS', { count: countOf('pass') }) }}</span>
          </div>
        </div>
      </component>

      <component :is="inTab ? 'div' : 'section'" :class="inTab ? null : 'ab-section'">
        <div :class="inTab ? null : 'ab-section__body'">
          <h3 v-if="!inTab" class="ab-fw-bold ab-mb-2">{{ abT('COM_AIBOOST_ANALYZER_LIST_HEAD') }}</h3>
          <ResultsFilter v-model="filter" :chips="chips" />
          <p v-if="!visible.length" class="ab-help">{{ abT('COM_AIBOOST_ANALYZER_FILTER_EMPTY') }}</p>
          <div v-for="row in visible" :key="row.id" class="ab-check">
            <AbIcon :name="icoName(row.level)" :class="['ab-check__ico', icoTone(row.level)]" aria-hidden="true" />
            <div class="ab-check__body">
              <h5>{{ checkLabel(row) }}</h5>
              <p>{{ findingSentence(row) }}</p>
              <template v-if="row.level !== 'pass'">
                <p>
                  <b>{{ abT('COM_AIBOOST_ANALYZER_WHY_HEAD') }}:</b> {{ checkWhy(row) }}
                </p>
                <p>
                  <b>{{ abT('COM_AIBOOST_ANALYZER_ADVICE_HEAD') }}:</b> {{ findingAdvice(row) }}
                </p>
                <a v-if="hrefFor(row)" :href="hrefFor(row)" target="_blank" rel="noopener">
                  {{ linkLabel(row) }}
                </a>
              </template>
            </div>
            <span class="ab-check__verdict ab-badge" :class="tone(row.level)">{{ levelWord(row.level) }}</span>
          </div>
        </div>
      </component>
    </template>
  </div>
</template>

<script>
import AbIcon from './AbIcon.vue'
import ResultsFilter from './ResultsFilter.vue'
import { computed, ref } from 'vue'
import {
  checkLabel,
  checkWhy,
  chipsFor,
  findingAdvice,
  findingHref,
  findingSentence,
  levelWord,
  tone,
  visibleRows,
} from '../analyzerView.js'
import { checkAnalysis, checkPreview } from '../pagesState.js'
import { readAtLabel } from '../previewState.js'
import { t as abT } from '../i18n.js'

const PREVIEW_OF = [[checkAnalysis, checkPreview]]

const EMITTED_TAG_KEYS = {
  title: 'COM_AIBOOST_ANALYZER_TAG_TITLE',
  description: 'COM_AIBOOST_ANALYZER_TAG_DESCRIPTION',
  canonical: 'COM_AIBOOST_ANALYZER_TAG_CANONICAL',
  robots: 'COM_AIBOOST_ANALYZER_TAG_ROBOTS',
}

/**
 * @param {string[]} names tag names, already filtered to the ones that are not ours
 */
function tagSentence(names) {
  const words = names.map((name) => abT(EMITTED_TAG_KEYS[name]))
  if (words.length === 0) {
    return ''
  }

  let out = words[words.length - 1]
  for (let i = words.length - 2; i >= 0; i -= 1) {
    out = i === words.length - 2
      ? abT('COM_AIBOOST_ANALYZER_LIST_AND', { first: words[i], last: out })
      : abT('COM_AIBOOST_ANALYZER_LIST_SEP', { first: words[i], rest: out })
  }

  return out
}

const LEVEL_ICONS = { fail: 'err', warn: 'warn', info: 'info', pass: 'ok' }
const LEVEL_ICON_TONES = { fail: 'bad', warn: 'warn', info: 'dim', pass: 'ok' }

export default {
  name: 'PageAnalysisResult',
  components: { AbIcon, ResultsFilter },
  props: {
    result: { type: Object, required: true },
    section: { type: String, default: null },
    emitted: { type: Array, default: null },
  },
  setup(props) {
    const chosen = ref('')

    const nativeTags = computed(() => {
      if (Array.isArray(props.emitted)) {
        return props.emitted
      }

      const url = String(props.result.url || '')
      if (url === '') {
        return []
      }

      const believable = (preview) => preview.readAt !== ''
        && preview.fetched
        && String(preview.url || '') === url
      const native = (preview) => (preview.code && preview.code.native) || []

      for (const pair of PREVIEW_OF) {
        if (props.result === pair[0] && believable(pair[1])) {
          return native(pair[1])
        }
      }

      for (const pair of PREVIEW_OF) {
        if (believable(pair[1])) {
          return native(pair[1])
        }
      }

      return []
    })

    const notOurs = computed(() => Object.keys(EMITTED_TAG_KEYS).filter(
      (name) => nativeTags.value.some((row) => row && row.name === name && row.ours === false)
    ))

    const emittedFinding = computed(() => {
      if (notOurs.value.length === 0) {
        return null
      }

      return {
        id: 'emitted_elsewhere',
        check: 'emitted_elsewhere',
        level: 'warn',
        values: { tags: tagSentence(notOurs.value) },
        checkKey: 'COM_AIBOOST_ANALYZER_CHECK_EMITTED_ELSEWHERE',
        whyKey: 'COM_AIBOOST_ANALYZER_CHECK_EMITTED_ELSEWHERE_WHY',
        textKey: 'COM_AIBOOST_ANALYZER_FINDING_EMITTED_ELSEWHERE',
        adviceKey: 'COM_AIBOOST_ANALYZER_FINDING_EMITTED_ELSEWHERE_ADVICE',
      }
    })

    const rows = computed(() => {
      const checks = props.result.checks || []

      return emittedFinding.value === null ? checks : [emittedFinding.value, ...checks]
    })

    const attention = computed(() => rows.value.filter(
      (row) => row.level === 'fail' || row.level === 'warn'
    ).length)

    const filter = computed({
      get: () => (chosen.value !== '' ? chosen.value : (attention.value > 0 ? 'attention' : 'all')),
      set: (key) => { chosen.value = String(key || '') },
    })

    return {
      abT,
      filter,
      inTab: computed(() => props.section === 'problems'),
      hasChecks: computed(() => rows.value.length > 0),
      readAt: computed(() => readAtLabel(props.result.readAt)),
      answeredWithStatus: computed(() => props.result.http !== null && props.result.http !== undefined),
      countOf: (level) => rows.value.filter((row) => row.level === level).length,
      verdict: computed(() => (attention.value > 0 ? 'attention' : 'ok')),
      chips: computed(() => chipsFor(rows.value)),
      visible: computed(() => visibleRows(rows.value, filter.value)),
      checkLabel,
      checkWhy,
      findingSentence,
      findingAdvice,
      tone,
      levelWord,
      icoName: (level) => LEVEL_ICONS[level] || LEVEL_ICONS.info,
      icoTone: (level) => LEVEL_ICON_TONES[level] || LEVEL_ICON_TONES.info,
      hrefFor: (row) => row.href || findingHref(row),
      linkLabel: (row) => abT(row.linkKey || 'COM_AIBOOST_ANALYZER_OPEN_SETTINGS'),
    }
  },
}
</script>
