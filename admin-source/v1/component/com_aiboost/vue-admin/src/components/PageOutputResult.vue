<template>
  <div v-if="section === null || inTab">
    <template v-if="!inTab">
      <p class="ab-help ab-mb-3">{{ abT('COM_AIBOOST_AUDIT_READ_AT', { when: readAt }) }}</p>

      <div v-if="!result.fetched" class="ab-alert ab-alert--warning ab-alert--block ab-mb-4">
        <div class="ab-alert__body">
          <div class="ab-alert__title">{{ abT('COM_AIBOOST_AUDIT_UNREADABLE_TITLE') }}</div>
          <p>{{ unreadableSentence }}</p>
        </div>
      </div>
    </template>

    <template v-if="emptySlice">
      <p v-if="section === 'serp'" class="ab-help">{{ abT('COM_AIBOOST_PAGES_TAB_EMPTY_SERP') }}</p>
      <p v-else-if="section === 'share'" class="ab-help">{{ abT('COM_AIBOOST_PAGES_TAB_EMPTY_SHARE') }}</p>
      <p v-else-if="section === 'elig'" class="ab-help">{{ abT('COM_AIBOOST_PAGES_TAB_EMPTY_ELIG') }}</p>
      <p v-else class="ab-help">{{ abT('COM_AIBOOST_PAGES_TAB_EMPTY_CODE') }}</p>
    </template>

    <template v-if="result.fetched">
      <p v-if="!inTab" class="ab-help ab-mb-4">
        {{ abT('COM_AIBOOST_AUDIT_READ_FROM', { url: result.url }) }}
        <span v-if="!result.hasBlock">{{ abT('COM_AIBOOST_AUDIT_NO_BLOCK') }}</span>
      </p>

      <component
        :is="inTab ? 'div' : 'section'"
        v-if="shows('serp')"
        :class="inTab ? null : 'ab-section'"
      >
        <div :class="inTab ? null : 'ab-section__body'">
          <h3 v-if="!inTab" class="ab-fw-bold ab-mb-2">{{ abT('COM_AIBOOST_AUDIT_SERP_HEAD') }}</h3>
          <p class="ab-sub ab-sub--measure ab-mb-4">{{ abT('COM_AIBOOST_AUDIT_SERP_HELP') }}</p>

          <div v-if="result.serp.noindex" class="ab-alert ab-alert--warning ab-alert--block ab-mb-4">
            <div class="ab-alert__body">{{ abT('COM_AIBOOST_AUDIT_SERP_NOINDEX') }}</div>
          </div>

          <div class="ab-audit-serp-pair">
            <div v-for="form in ['desktop', 'mobile']" :key="form" :class="['ab-preview', 'ab-preview--' + form]">
              <div class="ab-preview__cap">
                {{ abT(form === 'desktop' ? 'COM_AIBOOST_AUDIT_SERP_DESKTOP' : 'COM_AIBOOST_AUDIT_SERP_MOBILE') }}
              </div>
              <div class="ab-preview__body ab-serp">
                <div class="u">{{ readableAddress(displayUrl) }}</div>
                <div class="t" :class="{ 'ab-preview-empty': !serpTitle }">
                  {{ serpTitle || abT('COM_AIBOOST_AUDIT_SERP_NO_TITLE') }}
                </div>
                <div class="d" :class="{ 'ab-preview-empty': !serpDescription }">
                  {{ serpDescription || abT('COM_AIBOOST_AUDIT_SERP_NO_DESC') }}
                </div>
              </div>
            </div>
          </div>

          <p v-if="serpTitle || serpDescription" class="ab-help ab-audit-lengths">
            <span v-if="serpTitle" :class="titleLong ? 'ab-audit-len--warn' : 'ab-audit-len--ok'">
              {{ titleLong
                ? abT('COM_AIBOOST_AUDIT_LEN_TITLE_LONG', { count: titleLen })
                : abT('COM_AIBOOST_AUDIT_LEN_TITLE', { count: titleLen }) }}
            </span>
            <span v-if="serpDescription" :class="descLong ? 'ab-audit-len--warn' : 'ab-audit-len--ok'">
              {{ descLong
                ? abT('COM_AIBOOST_AUDIT_LEN_DESC_LONG', { count: descLen })
                : abT('COM_AIBOOST_AUDIT_LEN_DESC', { count: descLen }) }}
            </span>
          </p>
        </div>
      </component>

      <component
        :is="inTab ? 'div' : 'section'"
        v-if="shows('share')"
        :class="inTab ? null : 'ab-section'"
      >
        <div :class="inTab ? null : 'ab-section__body'">
          <h3 v-if="!inTab" class="ab-fw-bold ab-mb-2">{{ abT('COM_AIBOOST_AUDIT_SHARE_HEAD') }}</h3>
          <p class="ab-sub ab-sub--measure ab-mb-4">{{ abT('COM_AIBOOST_AUDIT_SHARE_HELP') }}</p>
          <SharePreviewCards :tags="result.social" :source="result.url" />
          <div v-if="!shareImage" class="ab-alert ab-alert--warning ab-alert--block ab-mt-4">
            <div class="ab-alert__body">{{ abT('COM_AIBOOST_AUDIT_SHARE_NO_IMAGE') }}</div>
          </div>
        </div>
      </component>

      <component
        :is="inTab ? 'div' : 'section'"
        v-if="shows('code')"
        :class="inTab ? null : 'ab-section'"
      >
        <div :class="inTab ? null : 'ab-section__body'">
          <h3 v-if="!inTab" class="ab-fw-bold ab-mb-2">{{ abT('COM_AIBOOST_AUDIT_CODE_HEAD') }}</h3>
          <p class="ab-sub ab-sub--measure ab-mb-4">{{ abT('COM_AIBOOST_AUDIT_CODE_HELP') }}</p>

          <div class="ab-fw-semibold ab-text-small ab-mt-4 ab-mb-1">{{ abT('COM_AIBOOST_AUDIT_NATIVE_HEAD') }}</div>
          <p class="ab-help ab-mb-2">{{ abT('COM_AIBOOST_AUDIT_NATIVE_HELP') }}</p>
          <div class="ab-table-scope ab-overflow-x-auto ab-mb-4">
            <table class="ab-table ab-table--stack ab-headtags">
              <thead>
                <tr>
                  <th>{{ colTag }}</th>
                  <th>{{ colValue }}</th>
                  <th>{{ colEmittedBy }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in result.code.native" :key="row.name">
                  <td :data-label="colTag" class="ab-mono">{{ row.name }}</td>
                  <td :data-label="colValue">
                    <span v-if="row.value">{{ readableAddress(row.value) }}</span>
                    <span v-else class="ab-preview-empty">{{ abT('COM_AIBOOST_AUDIT_EMPTY_VALUE') }}</span>
                  </td>
                  <td :data-label="colEmittedBy">
                    <span class="ab-badge" :class="row.ours === true ? 'ab-badge--primary' : 'ab-badge--info'">
                      {{ row.ours === null
                        ? abT('COM_AIBOOST_AUDIT_EMITTED_UNKNOWN')
                        : abT(row.ours ? 'COM_AIBOOST_AUDIT_EMITTED_OURS' : 'COM_AIBOOST_AUDIT_EMITTED_OTHER') }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="ab-row ab-mb-1">
            <div class="ab-fw-semibold ab-text-small">{{ abT('COM_AIBOOST_AUDIT_BLOCK_HEAD') }}</div>
            <span class="push"></span>
            <button
              type="button" class="ab-btn ab-btn--default ab-btn--sm"
              :disabled="!result.code.block" @click="copyBlock"
            >{{ abT(copied ? 'COM_AIBOOST_AUDIT_COPIED' : 'COM_AIBOOST_AUDIT_COPY') }}</button>
          </div>
          <details v-if="result.code.block" class="ab-codefold">
            <summary class="ab-coderow">
              <b>{{ abT('COM_AIBOOST_AUDIT_FOLD_CODE') }}</b>
              <span class="lines">{{ sizeNote(result.code.block) }}</span>
              <AbIcon name="chevron" class="chev" aria-hidden="true" />
            </summary>
            <pre class="ab-codeblock">{{ readableAddress(result.code.block) }}</pre>
          </details>
          <p v-else class="ab-help">{{ abT('COM_AIBOOST_AUDIT_NO_CONSOLIDATED') }}</p>

          <template v-if="result.schema.count">
            <div class="ab-fw-semibold ab-text-small ab-mt-4 ab-mb-1">{{ abT('COM_AIBOOST_AUDIT_JSONLD_HEAD') }}</div>
            <details v-for="(bar, i) in codeBars" :key="'code-' + i" class="ab-codefold">
              <summary class="ab-coderow">
                <b>{{ bar.label }}</b>
                <span class="lines">{{ sizeNote(bar.pretty) }}</span>
                <AbIcon name="chevron" class="chev" aria-hidden="true" />
              </summary>
              <pre class="ab-codeblock">{{ readableAddress(bar.pretty) }}</pre>
            </details>
          </template>
        </div>
      </component>

      <component
        :is="inTab ? 'div' : 'section'"
        v-if="shows('elig')"
        :class="inTab ? null : 'ab-section'"
      >
        <div :class="inTab ? null : 'ab-section__body'">
          <h3 v-if="!inTab" class="ab-fw-bold ab-mb-2">{{ abT('COM_AIBOOST_AUDIT_ELIG_HEAD') }}</h3>
          <p class="ab-sub ab-sub--measure ab-mb-4">{{ abT('COM_AIBOOST_AUDIT_ELIG_HELP') }}</p>

          <div v-if="result.schema.malformed" class="ab-alert ab-alert--danger ab-alert--block ab-mb-4">
            <div class="ab-alert__body">
              <!-- ⛔ TWO LITERAL KEYS, ONE PER NUMBER. A bracketed plural is a
                   machine declining to resolve one, and the owner reads it as
                   one — there is no plural machinery in `t()`, so the number
                   picks the key here and both keys stay literal for the bundle
                   scan. -->
              {{ result.schema.malformed === 1
                ? abT('COM_AIBOOST_AUDIT_ELIG_MALFORMED_ONE')
                : abT('COM_AIBOOST_AUDIT_ELIG_MALFORMED', { count: result.schema.malformed }) }}
            </div>
          </div>

          <div v-if="!result.schema.count" class="ab-alert ab-alert--info ab-alert--block">
            <div class="ab-alert__body">{{ abT('COM_AIBOOST_AUDIT_ELIG_NONE') }}</div>
          </div>

          <div v-else>
            <div v-for="(group, i) in eligibilityGroups" :key="'elig-' + i" class="ab-check">
              <span class="ab-check__verdict ab-check__verdict--wraps ab-badge" :class="verdictTone(group.eligibility)">
                {{ verdictWord(group.eligibility) }}
              </span>
              <div class="ab-check__body">
                <h5>{{ group.title }}</h5>
                <p v-if="retiredMarkKey(group.eligibility)">{{ abT(retiredMarkKey(group.eligibility)) }}</p>
                <p v-if="group.count > 1">
                  {{ abT('COM_AIBOOST_AUDIT_ELIG_REPEATED', { count: group.count }) }}
                </p>
                <p v-if="group.eligibility.recognised && !group.eligibility.eligible">
                  {{ abT('COM_AIBOOST_AUDIT_ELIG_NEEDS', { fields: fieldList(group.eligibility.missingKeys) }) }}
                </p>
                <p v-else-if="group.eligibility.recognised && group.eligibility.recommendedMissingKeys.length">
                  {{ abT('COM_AIBOOST_AUDIT_ELIG_STRENGTHEN', { fields: fieldList(group.eligibility.recommendedMissingKeys) }) }}
                </p>
                <p v-if="group.eligibility.noteKey">{{ abT(group.eligibility.noteKey) }}</p>
              </div>
            </div>
          </div>

          <div class="ab-row ab-mt-4">
            <span class="ab-sub">{{ abT('COM_AIBOOST_AUDIT_VALIDATOR_INTRO') }}</span>
            <a class="ab-btn ab-btn--default ab-btn--sm"
               :href="validatorUrl" target="_blank" rel="noopener"
            >{{ abT('COM_AIBOOST_AUDIT_VALIDATOR_LINK') }}</a>
          </div>
        </div>
      </component>
    </template>
  </div>
</template>

<script>
import AbIcon from './AbIcon.vue'
import SharePreviewCards from './SharePreviewCards.vue'
import { computed, ref } from 'vue'
import { abUrl } from '../outboundLinks.js'
import { readAtLabel } from '../previewState.js'
import { t as abT } from '../i18n.js'
import { readableAddress } from '../readableAddress.js'
import { unreadableSaid } from '../analyzerView.js'
import { retiredMarkKey, verdictTone, verdictWordKey } from '../richResultVerdict.js'

const TITLE_LIMIT = 60
const DESC_LIMIT = 160

const SLICES = ['serp', 'share', 'elig', 'code']

const TYPE_NAME_KEYS = {
  aboutpage:                'COM_AIBOOST_RICHRESULT_TYPENAME_ABOUTPAGE',
  aggregaterating:          'COM_AIBOOST_RICHRESULT_TYPENAME_AGGREGATERATING',
  audioobject:              'COM_AIBOOST_RICHRESULT_TYPENAME_AUDIOOBJECT',
  collectionpage:           'COM_AIBOOST_RICHRESULT_TYPENAME_COLLECTIONPAGE',
  contactpage:              'COM_AIBOOST_RICHRESULT_TYPENAME_CONTACTPAGE',
  contactpoint:             'COM_AIBOOST_RICHRESULT_TYPENAME_CONTACTPOINT',
  creativework:             'COM_AIBOOST_RICHRESULT_TYPENAME_CREATIVEWORK',
  howtostep:                'COM_AIBOOST_RICHRESULT_TYPENAME_HOWTOSTEP',
  imageobject:              'COM_AIBOOST_RICHRESULT_TYPENAME_IMAGEOBJECT',
  itemlist:                 'COM_AIBOOST_RICHRESULT_TYPENAME_ITEMLIST',
  listitem:                 'COM_AIBOOST_RICHRESULT_TYPENAME_LISTITEM',
  mediaobject:              'COM_AIBOOST_RICHRESULT_TYPENAME_MEDIAOBJECT',
  menuitem:                 'COM_AIBOOST_RICHRESULT_TYPENAME_MENUITEM',
  newsmediaorganization:    'COM_AIBOOST_RICHRESULT_TYPENAME_NEWSMEDIAORGANIZATION',
  openinghoursspecification: 'COM_AIBOOST_RICHRESULT_TYPENAME_OPENINGHOURS',
  postaladdress:            'COM_AIBOOST_RICHRESULT_TYPENAME_POSTALADDRESS',
  profilepage:              'COM_AIBOOST_RICHRESULT_TYPENAME_PROFILEPAGE',
  searchresultspage:        'COM_AIBOOST_RICHRESULT_TYPENAME_SEARCHRESULTSPAGE',
  sitenavigationelement:    'COM_AIBOOST_RICHRESULT_TYPENAME_SITENAVIGATION',
  speakablespecification:   'COM_AIBOOST_RICHRESULT_TYPENAME_SPEAKABLE',
  webapplication:           'COM_AIBOOST_RICHRESULT_TYPENAME_WEBAPPLICATION',
}

const TYPE_WORD_PARTS = [
  'about', 'action', 'address', 'answer', 'application', 'article', 'audio', 'blog', 'book',
  'brand', 'business', 'card', 'catalog', 'collection', 'comment', 'contact', 'course',
  'creative', 'data', 'definition', 'document', 'education', 'element', 'entry', 'event',
  'feed', 'gallery', 'group', 'header', 'footer', 'home', 'hotel', 'hours', 'image', 'info',
  'item', 'job', 'legal', 'list', 'local', 'media', 'medical', 'menu', 'movie', 'music',
  'navigation', 'news', 'object', 'offer', 'opening', 'organization', 'page', 'part',
  'person', 'place', 'point', 'posting', 'postal', 'post', 'product', 'profile', 'property',
  'question', 'radio', 'recipe', 'restaurant', 'result', 'review', 'role', 'schedule',
  'school', 'search', 'section', 'series', 'service', 'sidebar', 'site', 'software',
  'speakable', 'specification', 'sports', 'statement', 'step', 'store', 'table', 'tech',
  'thing', 'ticket', 'trip', 'type', 'value', 'video', 'visual', 'web', 'work',
].sort((a, b) => b.length - a.length)

function spacedTypeName(bare) {
  const walk = (rest) => {
    if (rest === '') {
      return []
    }
    for (const part of TYPE_WORD_PARTS) {
      for (const candidate of [part, part + 's']) {
        if (rest.indexOf(candidate) !== 0) {
          continue
        }
        const tail = walk(rest.slice(candidate.length))
        if (tail !== null) {
          return [candidate].concat(tail)
        }
      }
    }

    return null
  }

  const spaced = (words) => words.join(' ').replace(/^./, (c) => c.toUpperCase())

  const parts = walk(bare)
  if (parts !== null && parts.length >= 2) {
    return spaced(parts)
  }

  for (const part of TYPE_WORD_PARTS) {
    if (part.length < 5) {
      break
    }
    for (const tail of [part, part + 's']) {
      const head = bare.slice(0, bare.length - tail.length)
      if (head.length >= 3 && bare.slice(-tail.length) === tail) {
        return spaced([head, tail])
      }
    }
  }

  return ''
}

export default {
  name: 'PageOutputResult',
  components: { AbIcon, SharePreviewCards },
  props: {
    result: { type: Object, required: true },
    section: { type: String, default: null },
  },
  setup(props) {
    const copied = ref(false)

    const inTab = computed(() => SLICES.indexOf(props.section) !== -1)

    const serpTitle = computed(() => (props.result.serp || {}).title || '')
    const serpDescription = computed(() => (props.result.serp || {}).description || '')
    const titleLen = computed(() => serpTitle.value.length)
    const descLen = computed(() => serpDescription.value.length)

    const typeLabel = (eligibility) => {
      const e = eligibility || {}
      if (e.typeIsKey) {
        return abT(e.typeKey)
      }
      const raw  = String(e.typeKey || '')
      const bare = raw.toLowerCase()
      if (Object.prototype.hasOwnProperty.call(TYPE_NAME_KEYS, bare)) {
        return abT(TYPE_NAME_KEYS[bare])
      }

      return spacedTypeName(bare) || raw
    }

    const schemaNodes = computed(() => ((props.result.schema || {}).nodes) || [])

    const nodeNaming = computed(() => {
      const labels = schemaNodes.value.map((node) => typeLabel(node.eligibility))
      const totals = new Map()
      labels.forEach((label) => totals.set(label, (totals.get(label) || 0) + 1))

      const seen = new Map()

      return labels.map((label) => {
        seen.set(label, (seen.get(label) || 0) + 1)

        return { label, ordinal: seen.get(label), total: totals.get(label) }
      })
    })

    const nthLabel = (label, ordinals, total) => abT('COM_AIBOOST_AUDIT_JSONLD_NTH', {
      label,
      index: ordinals.join(', '),
      total,
    })

    const eligibilityGroups = computed(() => {
      const groups = []
      const index  = new Map()
      schemaNodes.value.forEach((node, i) => {
        const e = node.eligibility || {}
        const signature = [
          e.typeKey, e.typeIsKey, e.recognised, e.eligible, e.noteKey,
          (e.missingKeys || []).join(','),
          (e.recommendedMissingKeys || []).join(','),
        ].join('|')
        const named = nodeNaming.value[i]

        if (!index.has(signature)) {
          index.set(signature, groups.length)
          groups.push({
            eligibility: e,
            count: 1,
            label: named.label,
            total: named.total,
            ordinals: [named.ordinal],
          })

          return
        }
        const group = groups[index.get(signature)]
        group.count++
        group.ordinals.push(named.ordinal)
      })

      const rowsPerType = new Map()
      groups.forEach((group) => rowsPerType.set(group.label, (rowsPerType.get(group.label) || 0) + 1))

      return groups.map((group) => ({
        ...group,
        title: rowsPerType.get(group.label) > 1
          ? nthLabel(group.label, group.ordinals, group.total)
          : group.label,
      }))
    })

    const codeBars = computed(() => schemaNodes.value.map((node, i) => {
      const named = nodeNaming.value[i]

      return {
        pretty: node.pretty,
        label: named.total > 1
          ? nthLabel(named.label, [named.ordinal], named.total)
          : named.label,
      }
    }))

    return {
      eligibilityGroups,
      codeBars,
      abT,
      readableAddress,
      copied,
      inTab,

      shows: (name) => props.section === null || props.section === name,

      emptySlice: computed(() => inTab.value && !props.result.fetched),

      sizeNote: (text) => {
        const body  = String(text || '')
        const lines = body === '' ? 0 : body.split('\n').length

        return lines === 1
          ? abT('COM_AIBOOST_AUDIT_FOLD_SIZE_ONE')
          : abT('COM_AIBOOST_AUDIT_FOLD_SIZE', { lines })
      },

      serpTitle,
      serpDescription,
      titleLen,
      descLen,
      titleLong: computed(() => titleLen.value > TITLE_LIMIT),
      descLong: computed(() => descLen.value > DESC_LIMIT),
      shareImage: computed(() => {
        const social = props.result.social || {}
        return social['og:image'] || social['twitter:image'] || ''
      }),

      readAt: computed(() => readAtLabel(props.result.readAt)),

      displayUrl: computed(() => String(props.result.url || '').replace(/^https?:\/\//, '').replace(/\/$/, '')),

      unreadableSentence: computed(() => {
        const why = unreadableSaid(props.result)
        return abT(why.key, why.params)
      }),

      colTag: computed(() => abT('COM_AIBOOST_AUDIT_COL_TAG')),
      colValue: computed(() => abT('COM_AIBOOST_AUDIT_COL_VALUE')),
      colEmittedBy: computed(() => abT('COM_AIBOOST_AUDIT_COL_EMITTED_BY')),

      validatorUrl: computed(() => abUrl('json_ld_validator', { utm_source: 'component', utm_medium: 'site-audit' })),

      verdictTone,
      retiredMarkKey,

      verdictWord: (eligibility) => abT(verdictWordKey(eligibility)),

      fieldList: (keys) => (keys || []).map((key) => abT(key)).join(', '),

      copyBlock: async () => {
        try {
          await navigator.clipboard.writeText(props.result.code.block || '')
          copied.value = true
          setTimeout(() => { copied.value = false }, 2000)
        } catch (e) {
        }
      },
    }
  },
}
</script>

<style>

.ab-audit-serp-pair {
  display: flex;
  flex-wrap: wrap;
  gap: var(--ab-space-4);
}
.ab-audit-serp-pair > .ab-preview {
  flex: 1 1 20rem;
  min-width: 0;
}

.ab-audit-lengths {
  display: flex;
  flex-wrap: wrap;
  gap: var(--ab-space-1) var(--ab-space-4);
  margin-top: var(--ab-space-3);
}
.ab-audit-len--ok { color: var(--ab-text-muted); }
.ab-audit-len--warn { color: var(--ab-warning); }

</style>
