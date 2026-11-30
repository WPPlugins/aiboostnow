<template>
  <div v-if="section === null || inTab" class="ab-healthrow">
    <AbIcon :name="icon" :class="['ab-healthrow__icon', toneClass]" />

    <div class="ab-healthrow__body">
      <p class="ab-healthrow__title">{{ readableAddress(row.url) }}</p>

      <p v-if="wideForm" class="ab-help">{{ abT('COM_AIBOOST_URLSTATUS_ASKED_CAPTION') }}</p>

      <p v-if="kindLabel" class="ab-help">
        <span class="ab-fw-medium">{{ kindLabel }}</span>
        <template v-if="row.title"> — {{ row.title }}</template>
      </p>

      <div class="ab-cluster ab-mt-1">
        <span :class="['ab-badge', badgeClass]">{{ statusText }}</span>

        <span v-if="row.noindex" class="ab-badge ab-badge--warning">
          {{ abT(noindexKey) }}
        </span>

        <span v-if="row.thin" class="ab-badge ab-badge--info">
          {{ abT('COM_AIBOOST_URLSTATUS_BADGE_THIN') }}
        </span>

        <span v-if="canonicalBadge" class="ab-badge" :class="canonicalTone">{{ canonicalBadge }}</span>
      </div>

      <p v-if="endsElsewhere" class="ab-help ab-mt-1">
        <span class="ab-fw-medium">{{ abT('COM_AIBOOST_URLSTATUS_FINAL_HEAD') }}: </span><span class="ab-mono">{{ readableAddress(finalUrl) }}</span>
      </p>

      <p v-if="codeFromKey" class="ab-help ab-mt-1">{{ abT(codeFromKey, { code: httpCode }) }}</p>

      <p v-if="chainShown" class="ab-help ab-mt-1">
        <span class="ab-fw-medium">{{ abT('COM_AIBOOST_URLSTATUS_CHAIN_HEAD') }}: </span>
        <template v-for="(hop, i) in hops" :key="'h' + i">
          <span class="ab-mono">{{ readableAddress(hop.url) }}</span>
          <template v-if="hop.http"> ({{ hop.http }})</template>
          <template v-if="i < hops.length - 1"> → </template>
        </template>
        <template v-if="offsite">
          → <span class="ab-mono">{{ readableAddress(offsite) }}</span>
          <span class="ab-badge ab-badge--info ab-ml-1">{{ abT('COM_AIBOOST_URLSTATUS_CHAIN_OFFSITE') }}</span>
        </template>
      </p>

      <p v-if="chainShown" class="ab-help ab-mt-1">{{ abT('COM_AIBOOST_URLSTATUS_CHAIN_ENDS') }}</p>

      <p v-if="capped" class="ab-help ab-mt-1">{{ abT('COM_AIBOOST_URLSTATUS_CHAIN_CAPPED', { max: hops.length }) }}</p>

      <p v-if="noindexSourceKey" class="ab-help ab-mt-1">{{ abT(noindexSourceKey) }}</p>

      <p v-if="wideForm && row.thin" class="ab-help ab-mt-1">{{ abT('COM_AIBOOST_URLSTATUS_THIN_NOTE', { chars: row.textChars }) }}</p>

      <p v-if="wideForm && row.canonical" class="ab-help ab-mt-1">
        <span class="ab-fw-medium">{{ abT('COM_AIBOOST_URLSTATUS_CANONICAL_HEAD') }}: </span><span class="ab-mono">{{ readableAddress(row.canonical) }}</span>
      </p>

      <p v-if="unread" class="ab-help ab-mt-1">{{ abT('COM_AIBOOST_URLSTATUS_UNREAD') }}</p>

      <p v-if="plainAddress" class="ab-help ab-mt-1">{{ abT('COM_AIBOOST_PAGES_TAB_EMPTY_ADDRESS') }}</p>
    </div>
  </div>
</template>

<script>
import AbIcon from './AbIcon.vue'
import { computed } from 'vue'
import { t as abT } from '../i18n.js'
import { readableAddress, sameAddress } from '../readableAddress.js'

const CATEGORY_KEYS = {
  ok: 'COM_AIBOOST_URLSTATUS_CAT_OK',
  redirect: 'COM_AIBOOST_URLSTATUS_CAT_REDIRECT',
  broken: 'COM_AIBOOST_URLSTATUS_CAT_BROKEN',
  unreachable: 'COM_AIBOOST_URLSTATUS_CAT_UNREACHABLE',
  refused: 'COM_AIBOOST_URLSTATUS_CAT_REFUSED',
}

const CATEGORY_TONE = {
  ok: 'ab-badge--success',
  redirect: 'ab-badge--warning',
  broken: 'ab-badge--danger',
  unreachable: 'ab-badge--danger',
  refused: 'ab-badge--info',
}

const CATEGORY_ICON = {
  ok: 'ok',
  redirect: 'warn',
  broken: 'err',
  unreachable: 'err',
  refused: 'info',
}

const CATEGORY_ICON_TONE = {
  ok: 'ab-text-success',
  redirect: 'ab-text-warning',
  broken: 'ab-text-danger',
  unreachable: 'ab-text-danger',
  refused: 'ab-text-muted',
}

const KIND_KEYS = {
  homepage: 'COM_AIBOOST_URLSTATUS_KIND_HOMEPAGE',
  article: 'COM_AIBOOST_URLSTATUS_KIND_ARTICLE',
  category: 'COM_AIBOOST_URLSTATUS_KIND_CATEGORY',
  menu: 'COM_AIBOOST_URLSTATUS_KIND_MENU',
  tag: 'COM_AIBOOST_URLSTATUS_KIND_TAG',
}

const CANONICAL_KEYS = {
  missing: 'COM_AIBOOST_URLSTATUS_CANON_MISSING',
  many: 'COM_AIBOOST_URLSTATUS_CANON_MANY',
  elsewhere: 'COM_AIBOOST_URLSTATUS_CANON_ELSEWHERE',
  offsite: 'COM_AIBOOST_URLSTATUS_CANON_OFFSITE',
}

const NOINDEX_KEYS = {
  meta: 'COM_AIBOOST_URLSTATUS_BADGE_NOINDEX_META',
  header: 'COM_AIBOOST_URLSTATUS_BADGE_NOINDEX_HEADER',
  both: 'COM_AIBOOST_URLSTATUS_BADGE_NOINDEX_BOTH',
}

const NOINDEX_SOURCE_KEYS = {
  meta: 'COM_AIBOOST_URLSTATUS_NOINDEX_FROM_META',
  header: 'COM_AIBOOST_URLSTATUS_NOINDEX_FROM_HEADER',
  both: 'COM_AIBOOST_URLSTATUS_NOINDEX_FROM_BOTH',
}

export default {
  name: 'UrlStatusRow',
  components: { AbIcon },
  props: {
    row: { type: Object, required: true },
    wide: { type: Boolean, default: false },
    section: { type: String, default: null },
  },
  setup(props) {
    const category = computed(() => CATEGORY_KEYS[props.row.category] ? props.row.category : 'unreachable')

    const hops = computed(() => Array.isArray(props.row.chain) ? props.row.chain : [])

    const inTab = computed(() => props.section === 'address')

    const wideForm = computed(() => props.wide || inTab.value)

    const offsite = computed(() => {
      const last = hops.value[hops.value.length - 1]
      return last && last.refused ? last.nextUrl : ''
    })

    const canonicalBadge = computed(() => {
      const key = CANONICAL_KEYS[props.row.canonicalStatus]
      return key ? abT(key) : ''
    })

    const capped = computed(() => props.row.reason === 'too-many-redirects')
    const unread = computed(() => props.row.canonicalStatus === 'unknown')

    const chainShown = computed(() => hops.value.length > 1 || !!offsite.value)

    const finalUrl = computed(() => String(props.row.finalUrl || ''))

    const endsElsewhere = computed(() => finalUrl.value !== ''
      && !sameAddress(finalUrl.value, props.row.url))

    const httpCode = computed(
      () => (props.row.http === null || props.row.http === undefined ? '' : String(props.row.http))
    )

    const plainAddress = computed(() => inTab.value
      && category.value === 'ok'
      && hops.value.length <= 1
      && !offsite.value
      && !capped.value
      && !unread.value
      && !props.row.noindex
      && !props.row.thin
      && !canonicalBadge.value
      && !(wideForm.value && props.row.canonical))

    return {
      abT,
      readableAddress,
      hops,
      offsite,
      inTab,
      wideForm,
      canonicalBadge,
      capped,
      unread,
      chainShown,
      finalUrl,
      endsElsewhere,
      httpCode,
      plainAddress,

      codeFromKey: computed(() => {
        if (!wideForm.value || httpCode.value === '') return ''
        if (endsElsewhere.value) return 'COM_AIBOOST_URLSTATUS_CODE_FROM_FINAL'
        return plainAddress.value ? '' : 'COM_AIBOOST_URLSTATUS_CODE_FROM_ASKED'
      }),

      noindexSourceKey: computed(
        () => (props.row.noindex ? (NOINDEX_SOURCE_KEYS[props.row.noindexFrom] || '') : '')
      ),

      icon: computed(() => CATEGORY_ICON[category.value]),
      toneClass: computed(() => CATEGORY_ICON_TONE[category.value]),
      badgeClass: computed(() => CATEGORY_TONE[category.value]),

      statusText: computed(() => abT(CATEGORY_KEYS[category.value]) + (props.row.http ? ' (' + props.row.http + ')' : '')),

      kindLabel: computed(() => (KIND_KEYS[props.row.kind] ? abT(KIND_KEYS[props.row.kind]) : '')),

      canonicalTone: computed(
        () => (props.row.canonicalStatus === 'elsewhere' ? 'ab-badge--info' : 'ab-badge--warning')
      ),
      noindexKey: computed(() => NOINDEX_KEYS[props.row.noindexFrom] || 'COM_AIBOOST_URLSTATUS_BADGE_NOINDEX_META'),
    }
  },
}
</script>
