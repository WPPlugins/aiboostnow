<template>
  <div class="ab-settings-tab ab-screen">

    <div class="ab-subtab-nav" role="tablist">
      <button
        v-for="sec in visibleTitlesSections" :key="sec.id"
        type="button" role="tab"
        :class="['ab-subtab-nav__btn', { 'is-active': titlesSection === sec.id }]"
        :aria-selected="titlesSection === sec.id ? 'true' : 'false'"
        @click="titlesSection = sec.id"
      >{{ sec.label }}</button>
      <a class="ab-btn ab-btn--sm ab-btn--default ab-subtab-nav__action"
         href="#/pages?tab=advice">
        {{ abT('COM_AIBOOST_INDEXING_OPEN_ADVISOR') }}
      </a>
    </div>
    <div v-if="titlesSection !== 'indexing'" class="ab-notice ab-mb-4">
      <span class="ab-notice__ico" aria-hidden="true"><AbIcon name="info" /></span>
      <span class="ab-notice__msg">{{ abT('COM_AIBOOST_TITLES_EXPECTATION_NOTE') }}</span>
    </div>

    <template v-if="titlesSection === 'title_templates'">
      <FeatureOffStrip v-if="s.enable_titles !== '1'" field="enable_titles" text-key="COM_AIBOOST_FEATURE_OFF_TITLES"
        :where="abT('COM_AIBOOST_TITLES_HEAD')" anchor="ab-sec-titles-templates" />

      <div class="ab-section" id="ab-sec-titles-templates">
        <SectionHeader :number="1" :title="abT('COM_AIBOOST_TITLES_HEAD')" />
        <div class="ab-section__body">
          <div class="ab-help">
            {{ abT('COM_AIBOOST_TITLES_HELP') }}
          </div>
          <ToggleRow v-model="s.enable_titles" field="enable_titles"
            :label="abT('COM_AIBOOST_TITLES_ENABLE')"
            :help="abT('COM_AIBOOST_TITLES_ENABLE_HELP')" />
          <div class="ab-row ab-gap-5 ab-flex-wrap ab-items-start">
            <div class="ab-field ab-field--sm">
              <label class="ab-label" for="ab-f-title_separator">{{ abT('COM_AIBOOST_TITLES_SEPARATOR') }}</label>
              <input id="ab-f-title_separator" v-model="s.title_separator" data-ab-field="title_separator" type="text" class="ab-input ab-input--narrow ab-input--mono" placeholder=" | ">
            </div>
            <div class="ab-field ab-field--md">
              <label class="ab-label" for="ab-f-title_template_maxlen">{{ abT('COM_AIBOOST_TITLES_MAXLEN') }} <span class="ab-muted">{{ abT('COM_AIBOOST_TITLES_MAXLEN_HINT') }}</span></label>
              <input id="ab-f-title_template_maxlen" v-model="s.title_template_maxlen" data-ab-field="title_template_maxlen" type="number" min="0" max="120" class="ab-input ab-input--narrow ab-input--mono" placeholder="0">
            </div>
          </div>
          <p class="ab-help" data-ab-help="title_takeover">{{ abT('COM_AIBOOST_TITLES_TAKEOVER_NOTE') }}</p>
          <div class="ab-field-grid">
          <div class="ab-field" :class="{ 'is-invalid': tokenError('title_template_home') }">
            <label class="ab-label" for="ab-f-title_template_home">{{ abT('COM_AIBOOST_PAGETYPE_HOME') }}</label>
            <textarea id="ab-f-title_template_home"
              v-ab-grow
              :value="s.title_template_home" data-ab-field="title_template_home" rows="1"
              class="ab-input ab-input--mono ab-input--oneline ab-grow"
              :placeholder="abT('COM_AIBOOST_TITLES_HOME_PH')"
              @keydown.enter.prevent
              @input="writeOneLine('title_template_home', $event)"
            ></textarea>
            <TokenChips field="title_template_home" :model-value="s.title_template_home"
              @update:model-value="s.title_template_home = oneLine($event)" />
            <div v-if="tokenError('title_template_home')" class="ab-error">{{ tokenError('title_template_home') }}</div>
            <TranslationPart field-key="title_template_home" />
          </div>
          <div class="ab-field" :class="{ 'is-invalid': tokenError('title_template_article') }">
            <label class="ab-label" for="ab-f-title_template_article">{{ abT('COM_AIBOOST_PAGETYPE_ARTICLE') }}</label>
            <textarea id="ab-f-title_template_article"
              v-ab-grow
              :value="s.title_template_article" data-ab-field="title_template_article" rows="1"
              class="ab-input ab-input--mono ab-input--oneline ab-grow"
              placeholder="{page_title_only}{separator}{site_name}"
              @keydown.enter.prevent
              @input="writeOneLine('title_template_article', $event)"
            ></textarea>
            <TokenChips field="title_template_article" :model-value="s.title_template_article"
              @update:model-value="s.title_template_article = oneLine($event)" />
            <div v-if="tokenError('title_template_article')" class="ab-error">{{ tokenError('title_template_article') }}</div>
            <TranslationPart field-key="title_template_article" />
          </div>
          <div class="ab-field" :class="{ 'is-invalid': tokenError('title_template_category') }">
            <label class="ab-label" for="ab-f-title_template_category">{{ abT('COM_AIBOOST_PAGETYPE_CATEGORY') }}</label>
            <textarea id="ab-f-title_template_category"
              v-ab-grow
              :value="s.title_template_category" data-ab-field="title_template_category" rows="1"
              class="ab-input ab-input--mono ab-input--oneline ab-grow"
              placeholder="{page_title_only}{separator}{site_name}"
              @keydown.enter.prevent
              @input="writeOneLine('title_template_category', $event)"
            ></textarea>
            <TokenChips field="title_template_category" :model-value="s.title_template_category"
              @update:model-value="s.title_template_category = oneLine($event)" />
            <div v-if="tokenError('title_template_category')" class="ab-error">{{ tokenError('title_template_category') }}</div>
            <TranslationPart field-key="title_template_category" />
          </div>
          <div class="ab-field" :class="{ 'is-invalid': tokenError('title_template_search') }">
            <label class="ab-label" for="ab-f-title_template_search">{{ abT('COM_AIBOOST_PAGETYPE_SEARCH') }}</label>
            <textarea id="ab-f-title_template_search"
              v-ab-grow
              :value="s.title_template_search" data-ab-field="title_template_search" rows="1"
              class="ab-input ab-input--mono ab-input--oneline ab-grow"
              :placeholder="abT('COM_AIBOOST_TITLES_SEARCH_PH')"
              @keydown.enter.prevent
              @input="writeOneLine('title_template_search', $event)"
            ></textarea>
            <TokenChips field="title_template_search" :model-value="s.title_template_search"
              @update:model-value="s.title_template_search = oneLine($event)" />
            <div v-if="tokenError('title_template_search')" class="ab-error">{{ tokenError('title_template_search') }}</div>
            <TranslationPart field-key="title_template_search" />
          </div>
          <div class="ab-field" :class="{ 'is-invalid': tokenError('title_template_tag') }">
            <label class="ab-label" for="ab-f-title_template_tag">{{ abT('COM_AIBOOST_PAGETYPE_TAG') }}</label>
            <textarea id="ab-f-title_template_tag"
              v-ab-grow
              :value="s.title_template_tag" data-ab-field="title_template_tag" rows="1"
              class="ab-input ab-input--mono ab-input--oneline ab-grow"
              placeholder="{page_title_only}{separator}{site_name}"
              @keydown.enter.prevent
              @input="writeOneLine('title_template_tag', $event)"
            ></textarea>
            <TokenChips field="title_template_tag" :model-value="s.title_template_tag"
              @update:model-value="s.title_template_tag = oneLine($event)" />
            <div v-if="tokenError('title_template_tag')" class="ab-error">{{ tokenError('title_template_tag') }}</div>
            <TranslationPart field-key="title_template_tag" />
          </div>
          <div class="ab-field" :class="{ 'is-invalid': tokenError('title_template_default') }">
            <label class="ab-label" for="ab-f-title_template_default">{{ abT('COM_AIBOOST_PAGETYPE_DEFAULT') }}</label>
            <textarea id="ab-f-title_template_default"
              v-ab-grow
              :value="s.title_template_default" data-ab-field="title_template_default" rows="1"
              class="ab-input ab-input--mono ab-input--oneline ab-grow"
              placeholder="{page_title_only}{separator}{site_name}"
              @keydown.enter.prevent
              @input="writeOneLine('title_template_default', $event)"
            ></textarea>
            <TokenChips field="title_template_default" :model-value="s.title_template_default"
              @update:model-value="s.title_template_default = oneLine($event)" />
            <div v-if="tokenError('title_template_default')" class="ab-error">{{ tokenError('title_template_default') }}</div>
            <TranslationPart field-key="title_template_default" />
          </div>
          </div>
          <BoxRule field="section:title_templates" />
          <BoxRule field="title_template_default" />
        </div>
      </div>
    </template>

    <template v-if="titlesSection === 'descriptions'">
      <div class="ab-section">
        <SectionHeader :number="1" :title="abT('COM_AIBOOST_DESC_HEAD')" />
        <div class="ab-section__body">
          <div class="ab-help">
            {{ abT('COM_AIBOOST_DESC_HELP') }}
          </div>
          <div class="ab-row ab-gap-5 ab-flex-wrap ab-items-start">
            <div class="ab-field ab-field--md">
              <label class="ab-label" for="ab-f-meta_desc_maxlen">{{ abT('COM_AIBOOST_TITLES_MAXLEN') }} <span class="ab-muted">{{ abT('COM_AIBOOST_DESC_MAXLEN_HINT') }}</span></label>
              <input id="ab-f-meta_desc_maxlen" v-model="s.meta_desc_maxlen" data-ab-field="meta_desc_maxlen" type="number" min="0" max="320" class="ab-input ab-input--narrow ab-input--mono" placeholder="160">
              <BoxRule field="meta_desc_maxlen" />
            </div>
          </div>
          <div class="ab-field-grid">
          <div class="ab-field" :class="{ 'is-invalid': tokenError('meta_desc_template_home') }">
            <label class="ab-label" for="ab-f-meta_desc_template_home">{{ abT('COM_AIBOOST_PAGETYPE_HOME') }}</label>
            <textarea id="ab-f-meta_desc_template_home" v-model="s.meta_desc_template_home" data-ab-field="meta_desc_template_home" class="ab-input ab-input--mono" rows="5" placeholder="{description}"></textarea>
            <TokenChips field="meta_desc_template_home" v-model="s.meta_desc_template_home" />
            <div v-if="tokenError('meta_desc_template_home')" class="ab-error">{{ tokenError('meta_desc_template_home') }}</div>
            <TranslationPart field-key="meta_desc_template_home" field-type="textarea" />
          </div>
          <div class="ab-field" :class="{ 'is-invalid': tokenError('meta_desc_template_article') }">
            <label class="ab-label" for="ab-f-meta_desc_template_article">{{ abT('COM_AIBOOST_PAGETYPE_ARTICLE') }}</label>
            <textarea id="ab-f-meta_desc_template_article" v-model="s.meta_desc_template_article" data-ab-field="meta_desc_template_article" class="ab-input ab-input--mono" rows="5" placeholder="{description}"></textarea>
            <TokenChips field="meta_desc_template_article" v-model="s.meta_desc_template_article" />
            <div v-if="tokenError('meta_desc_template_article')" class="ab-error">{{ tokenError('meta_desc_template_article') }}</div>
            <TranslationPart field-key="meta_desc_template_article" field-type="textarea" />
          </div>
          <div class="ab-field" :class="{ 'is-invalid': tokenError('meta_desc_template_category') }">
            <label class="ab-label" for="ab-f-meta_desc_template_category">{{ abT('COM_AIBOOST_PAGETYPE_CATEGORY') }}</label>
            <textarea id="ab-f-meta_desc_template_category" v-model="s.meta_desc_template_category" data-ab-field="meta_desc_template_category" class="ab-input ab-input--mono" rows="5" placeholder="{description}"></textarea>
            <TokenChips field="meta_desc_template_category" v-model="s.meta_desc_template_category" />
            <div v-if="tokenError('meta_desc_template_category')" class="ab-error">{{ tokenError('meta_desc_template_category') }}</div>
            <TranslationPart field-key="meta_desc_template_category" field-type="textarea" />
          </div>
          <div class="ab-field" :class="{ 'is-invalid': tokenError('meta_desc_template_search') }">
            <label class="ab-label" for="ab-f-meta_desc_template_search">{{ abT('COM_AIBOOST_PAGETYPE_SEARCH') }}</label>
            <textarea id="ab-f-meta_desc_template_search" v-model="s.meta_desc_template_search" data-ab-field="meta_desc_template_search" class="ab-input ab-input--mono" rows="5" placeholder="{description}"></textarea>
            <TokenChips field="meta_desc_template_search" v-model="s.meta_desc_template_search" />
            <div v-if="tokenError('meta_desc_template_search')" class="ab-error">{{ tokenError('meta_desc_template_search') }}</div>
            <TranslationPart field-key="meta_desc_template_search" field-type="textarea" />
          </div>
          <div class="ab-field" :class="{ 'is-invalid': tokenError('meta_desc_template_tag') }">
            <label class="ab-label" for="ab-f-meta_desc_template_tag">{{ abT('COM_AIBOOST_PAGETYPE_TAG') }}</label>
            <textarea id="ab-f-meta_desc_template_tag" v-model="s.meta_desc_template_tag" data-ab-field="meta_desc_template_tag" class="ab-input ab-input--mono" rows="5" placeholder="{description}"></textarea>
            <TokenChips field="meta_desc_template_tag" v-model="s.meta_desc_template_tag" />
            <div v-if="tokenError('meta_desc_template_tag')" class="ab-error">{{ tokenError('meta_desc_template_tag') }}</div>
            <TranslationPart field-key="meta_desc_template_tag" field-type="textarea" />
          </div>
          <div class="ab-field" :class="{ 'is-invalid': tokenError('meta_desc_template_default') }">
            <label class="ab-label" for="ab-f-meta_desc_template_default">{{ abT('COM_AIBOOST_PAGETYPE_DEFAULT') }}</label>
            <textarea id="ab-f-meta_desc_template_default" v-model="s.meta_desc_template_default" data-ab-field="meta_desc_template_default" class="ab-input ab-input--mono" rows="5" placeholder="{description}"></textarea>
            <TokenChips field="meta_desc_template_default" v-model="s.meta_desc_template_default" />
            <div v-if="tokenError('meta_desc_template_default')" class="ab-error">{{ tokenError('meta_desc_template_default') }}</div>
            <TranslationPart field-key="meta_desc_template_default" field-type="textarea" />
          </div>
          </div>
          <BoxRule field="section:meta_desc_templates" />
          <BoxRule field="meta_desc_template_default" />
        </div>
      </div>
    </template>

    <template v-if="titlesSection === 'canonicals'">
      <div class="ab-section">
        <SectionHeader :number="1" :title="abT('COM_AIBOOST_CANONICAL_HEAD')" />
        <div class="ab-section__body">
          <ToggleRow v-model="s.enable_canonical" field="enable_canonical"
            :label="abT('COM_AIBOOST_CANONICAL_ENABLE')"
            :help="abT('COM_AIBOOST_CANONICAL_ENABLE_HELP')" />
          <TitlesCanonicalMapPart :s="s" />
        </div>
      </div>
    </template>

    <template v-if="titlesSection === 'indexing'">
      <TitlesNoindexPathsPart :s="s" :number="indexingSectionNumbers.exceptions" />

      <div class="ab-section">
        <SectionHeader :number="indexingSectionNumbers.rules" :title="abT('COM_AIBOOST_INDEXING_RULES_HEAD')" />
        <div class="ab-section__body">
          <div class="ab-help">
            {{ abT('COM_AIBOOST_INDEXING_HELP') }}
          </div>
          <div class="ab-toggle-grid ab-toggle-grid--2">
            <ToggleRow v-model="s.noindex_search" field="noindex_search"
              class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
              :label="abT('COM_AIBOOST_INDEXING_NOINDEX_SEARCH')">
              <template #help>{{ abT('COM_AIBOOST_INDEXING_NOINDEX_SEARCH_HELP') }}</template>
            </ToggleRow>
            <ToggleRow v-model="s.noindex_tag" field="noindex_tag"
              class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
              :label="abT('COM_AIBOOST_INDEXING_NOINDEX_TAG')">
              <template #help>{{ abT('COM_AIBOOST_INDEXING_NOINDEX_TAG_HELP') }}</template>
            </ToggleRow>
            <ToggleRow v-if="serves('noindex_author')" v-model="s.noindex_author" field="noindex_author"
              class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
              :label="abT('COM_AIBOOST_INDEXING_NOINDEX_AUTHOR')">
              <template #help>{{ abT('COM_AIBOOST_INDEXING_NOINDEX_AUTHOR_HELP') }}</template>
            </ToggleRow>
            <ToggleRow v-if="serves('noindex_date')" v-model="s.noindex_date" field="noindex_date"
              class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
              :label="abT('COM_AIBOOST_INDEXING_NOINDEX_DATE')">
              <template #help>{{ abT('COM_AIBOOST_INDEXING_NOINDEX_DATE_HELP') }}</template>
            </ToggleRow>
          </div>
        </div>
      </div>

      <TitlesSnippetPart :s="s" :number="indexingSectionNumbers.snippet" />
    </template>

  </div>
</template>

<script>
import FeatureOffStrip from '../components/FeatureOffStrip.vue'
import BoxRule from '../components/BoxRule.vue'
import TokenChips from '../components/TokenChips.vue'
import TranslationPart from '#edition/parts/TranslationPart.vue'
import TitlesCanonicalMapPart from '#edition/parts/TitlesCanonicalMapPart.vue'
import TitlesNoindexPathsPart from '#edition/parts/TitlesNoindexPathsPart.vue'
import TitlesSnippetPart from '#edition/parts/TitlesSnippetPart.vue'
import { INDEXING_SECTIONS } from '#edition/indexingSections.js'
import { fieldErrorMessage } from '../templateTokens.js'
import { oneLine } from '../oneLine.js'
import { screenManifestMixin } from '../screenManifest.js'

export default {
  name: 'TitlesMetaTab',
  components: { FeatureOffStrip, BoxRule, TokenChips, TranslationPart, TitlesCanonicalMapPart, TitlesNoindexPathsPart, TitlesSnippetPart },
  mixins: [screenManifestMixin('titles')],
  props: {
    s: { type: Object, required: true },
  },

  data() {
    return {
      titlesSection: 'title_templates',
    }
  },

  mounted() {
    this.seedSectionFromQuery()
  },

  watch: {
    '$route.query.section': function () {
      this.seedSectionFromQuery()
    },
  },

  computed: {
    indexingSectionNumbers() {
      const order = INDEXING_SECTIONS.map(([key, servedBy]) => [key, servedBy === '' || this.serves(servedBy)])
      const map = {}
      let n = 0
      for (const [key, visible] of order) {
        if (visible) map[key] = ++n
      }
      return map
    },

    visibleTitlesSections() {
      return [
        { id: 'title_templates', label: this.abT('COM_AIBOOST_TITLES_SUBTAB_TITLES') },
        { id: 'descriptions',    label: this.abT('COM_AIBOOST_TITLES_SUBTAB_DESCRIPTIONS') },
        { id: 'canonicals',      label: this.abT('COM_AIBOOST_TITLES_SUBTAB_CANONICALS') },
        { id: 'indexing',        label: this.abT('COM_AIBOOST_TITLES_SUBTAB_INDEXING') },
      ]
    },
  },

  methods: {
    oneLine,

    writeOneLine(fieldKey, event) {
      const el = event.target
      const clean = oneLine(el.value)

      if (el.value !== clean) {
        const caret = Math.min(el.selectionStart, clean.length)
        el.value = clean
        el.setSelectionRange(caret, caret)
      }

      this.s[fieldKey] = clean
    },

    tokenError(fieldKey) {
      return fieldErrorMessage(this.s[fieldKey], fieldKey)
    },

    openSubTab(id) {
      const known = ['title_templates', 'descriptions', 'canonicals', 'indexing']
      if (known.includes(id)) {
        this.titlesSection = id
      }
    },

    seedSectionFromQuery() {
      const asked = this.$route && this.$route.query ? this.$route.query.section : ''
      if (asked) {
        this.openSubTab(String(asked))
      }
    },
  },
}
</script>
