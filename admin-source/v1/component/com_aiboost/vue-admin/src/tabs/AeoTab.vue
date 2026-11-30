<template>
  <div class="ab-settings-tab ab-screen">

    <FeatureOffStrip v-if="s.enable_llms !== '1'" field="enable_llms" text-key="COM_AIBOOST_FEATURE_OFF_AEO"
      :where="abT('COM_AIBOOST_AEO_LLMS_HEAD')" anchor="ab-sec-aeo-llms" />

    <div class="ab-section" id="ab-sec-aeo-llms">
      <SectionHeader :number="sectionNumbers.llms" :title="abT('COM_AIBOOST_AEO_LLMS_HEAD')" />
      <div class="ab-section__body">
        <SiteReachNotice :notice="reachNotice" />
        <div class="ab-toggle-grid ab-toggle-grid--2">
          <ToggleRow v-model="s.enable_llms" field="enable_llms"
            class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
            :help="abT(manifestField('enable_llms').descriptionKey)">
            <TransText :text="abT('COM_AIBOOST_AEO_LLMS_ENABLE')">
              <template #file><code>/llms.txt</code></template>
            </TransText>
          </ToggleRow>
          <ToggleRow v-if="serves('llms_follow_sitemap')" v-model="s.llms_follow_sitemap" field="llms_follow_sitemap"
            class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
            :label="abT(manifestField('llms_follow_sitemap').labelKey)"
            :help="abT(manifestField('llms_follow_sitemap').descriptionKey)" />
        </div>

        <template v-if="LLMS_SWITCHES.some((key) => s[key] === '1')">
          <div :class="serves('llms_recent_articles') ? 'ab-field-grid' : ''">
          <div class="ab-field" data-ab-field="llms_description">
            <label class="ab-label" for="ab-f-llms_description">{{ abT('COM_AIBOOST_AEO_LLMS_DESC') }}<HintButton
              :text="abT('COM_AIBOOST_AEO_LLMS_DESC_HELP', { file: 'llms.txt' })"
              id-base="llms_description" /></label>
            <textarea id="ab-f-llms_description" v-model="s.llms_description" data-ab-field="llms_description" class="ab-input" rows="3"
              :placeholder="abT('COM_AIBOOST_AEO_LLMS_DESC_PH')"></textarea>
            <BoxRule field="llms_description" />
          </div>

          <ManifestField
            v-if="serves('llms_recent_articles')"
            :field="manifestField('llms_recent_articles')"
            :model-value="s.llms_recent_articles"
            :active="isActive('llms_recent_articles')"
            @update:model-value="s.llms_recent_articles = $event"
          />
          </div>

          <ManifestField
            v-if="serves('llms_include_about')"
            :field="manifestField('llms_include_about')"
            :model-value="s.llms_include_about"
            :active="isActive('llms_include_about')"
            @update:model-value="s.llms_include_about = $event"
          />

          <AeoFaqNotePart />
        </template>
      </div>
    </div>

    <AeoLlmsFullPart :s="s" :number="sectionNumbers.llmsFull" />

    <AeoIndexNowPart>
      <div class="ab-section" id="ab-sec-aeo-indexnow">
        <SectionHeader :number="sectionNumbers.indexnow">
          {{ abT('COM_AIBOOST_AEO_INDEXNOW_HEAD') }}
          <SectionTagPart />
        </SectionHeader>
        <div class="ab-section__body">
          <div class="ab-toggle-grid ab-toggle-grid--2">
            <ToggleRow v-model="s.enable_indexnow" field="enable_indexnow"
              class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
              :label="abT('COM_AIBOOST_AEO_INDEXNOW_ENABLE')" />
            <ToggleRow v-model="s.indexnow_auto_submit" field="indexnow_auto_submit"
              class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
              :label="abT('COM_AIBOOST_AEO_INDEXNOW_AUTO')"
              :help="abT('COM_AIBOOST_AEO_INDEXNOW_AUTO_HELP')" />
          </div>
          <div class="ab-field" :class="{ 'is-invalid': keyBreaksItsRule }">
            <label class="ab-label" for="ab-f-indexnow_key">{{ abT('COM_AIBOOST_AEO_INDEXNOW_KEY') }}<span
              class="ab-req" :title="abT('COM_AIBOOST_REQUIRED_FIELD')">*</span><HintButton
              :text="abT('COM_AIBOOST_AEO_INDEXNOW_KEY_HELP', { path: '/<key>.txt' })"
              id-base="indexnow_key" /></label>
            <div class="ab-cluster">
              <input id="ab-f-indexnow_key" v-model="s.indexnow_key" data-ab-field="indexnow_key"
                type="text" class="ab-input ab-input--mono"
                aria-describedby="ab-rule-indexnow_key" :aria-invalid="keyBreaksItsRule ? 'true' : null"
                :placeholder="abT('COM_AIBOOST_AEO_INDEXNOW_KEY_PH')">
              <button @click="generateKey" type="button" class="ab-btn ab-btn--ghost">{{ abT('COM_AIBOOST_AEO_INDEXNOW_GENERATE') }}</button>
            </div>
            <BoxRule field="indexnow_key" id="ab-rule-indexnow_key" :invalid="keyBreaksItsRule" />
          </div>

          <p v-if="lastSent" class="ab-help" data-ab-indexnow-last>{{ lastSent }}</p>
        </div>
      </div>
    </AeoIndexNowPart>

    <AeoPlainTextPart :s="s" :number="sectionNumbers.plainText" />

  </div>
</template>

<script>
import FeatureOffStrip from '../components/FeatureOffStrip.vue'
import BoxRule from '../components/BoxRule.vue'
import ManifestField from '../components/ManifestField.vue'
import HintButton from '../components/HintButton.vue'
import SiteReachNotice from '../components/SiteReachNotice.vue'
import AeoLlmsFullPart from '#edition/parts/AeoLlmsFullPart.vue'
import AeoIndexNowPart from '#edition/parts/AeoIndexNowPart.vue'
import AeoPlainTextPart from '#edition/parts/AeoPlainTextPart.vue'
import SectionTagPart from '#edition/parts/SectionTagPart.vue'
import AeoFaqNotePart from '#edition/parts/AeoFaqNotePart.vue'
import { AEO_SECTIONS, LLMS_SWITCHES } from '#edition/aeoSections.js'
import { contentNotice, siteReach } from '../siteReach.js'
import { debugEvents, debugInfo } from '../api.js'
import { lastSentLine } from '../indexnowLastSent.js'
import { indexNowKeyReads } from '../indexNowKeyRule.js'
import { screenManifestMixin } from '../screenManifest.js'
import { scrollToSection } from '../sectionAnchors.js'

export default {
  name: 'AeoTab',
  components: { FeatureOffStrip, BoxRule, ManifestField, HintButton, SiteReachNotice, AeoLlmsFullPart, AeoIndexNowPart, AeoPlainTextPart, SectionTagPart, AeoFaqNotePart },
  mixins: [screenManifestMixin('aeo')],
  props: {
    s: { type: Object, required: true },
  },

  data() {
    return {
      lastSentSaid: null,
      LLMS_SWITCHES,
    }
  },

  computed: {
    sectionNumbers() {
      const numbers = {}
      AEO_SECTIONS.forEach((id, at) => { numbers[id] = at + 1 })
      return numbers
    },
    reachNotice() {
      return contentNotice(siteReach())
    },
    keyBreaksItsRule() {
      return indexNowKeyReads(this.s.indexnow_key) === 'invalid'
    },
    lastSent() {
      const said = this.lastSentSaid
      if (!said) return ''
      const a = said.params.addresses
      return this.abT(said.key, { ...said.params, addresses: a ? this.abT(a.key, a.params) : '' })
    },
  },

  created() {
    this.readLastSent()
  },

  watch: {
    '$route.query.section': {
      immediate: true,
      handler(section) {
        this.openSection(String(section || ''))
      },
    },
  },

  methods: {
    openSection(id) {
      this.$nextTick(() => scrollToSection('aeo', id))
    },

    generateKey() {
      const chars = 'abcdefghijklmnopqrstuvwxyz0123456789'
      this.s.indexnow_key = Array.from(
        { length: 32 },
        () => chars[Math.floor(Math.random() * chars.length)]
      ).join('')
    },

    async readLastSent() {
      try {
        const info = await debugInfo()
        const loggingOn = info.settings.error_log_enabled !== '0'
        const row = loggingOn ? (await debugEvents({ source: 'indexnow', limit: 1 })).rows[0] : null
        this.lastSentSaid = lastSentLine({ loggingOn, row })
      } catch {
        this.lastSentSaid = null
      }
    },
  },
}
</script>
