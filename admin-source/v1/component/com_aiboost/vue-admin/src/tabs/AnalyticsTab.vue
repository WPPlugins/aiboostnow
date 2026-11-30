<template>
  <div class="ab-settings-tab ab-screen">

    <div v-if="analyticsTabs.length > 1" class="ab-subtab-nav" role="tablist">
      <button
        v-for="tab in analyticsTabs" :key="tab.id"
        type="button" role="tab"
        :class="['ab-subtab-nav__btn', { 'is-active': analyticsTab === tab.id }]"
        :aria-selected="analyticsTab === tab.id ? 'true' : 'false'"
        @click="analyticsTab = tab.id"
      >{{ tab.label }}</button>
    </div>

    <template v-if="analyticsTab === 'analytics'">

      <AnalyticsTrackingPart :s="s" />

    </template>

    <template v-else-if="analyticsTab === 'pixel'">

      <AnalyticsPixelPart :s="s" />

    </template>

    <template v-else-if="analyticsTab === 'verification'">

      <div class="ab-section" id="ab-sec-analytics-verification">
        <SectionHeader :number="sectionNumbers.verification" :title="abT('COM_AIBOOST_ANALYTICS_VERIFY_HEAD')" />
        <div class="ab-section__body">
          <ManifestField
            v-if="verificationSwitch"
            :field="verificationSwitch"
            :active="isActive('enable_verification')"
            :model-value="s.enable_verification"
            @update:model-value="v => { s.enable_verification = v }"
          />

          <ManifestField
            v-if="serves('gsc_verification_codes')"
            :field="manifestField('gsc_verification_codes')"
            :active="isActive('gsc_verification_codes')"
            :model-value="s.gsc_verification_codes"
            @update:model-value="v => { s.gsc_verification_codes = v }"
          />

          <ManifestField
            v-if="serves('bing_verification_codes')"
            :field="manifestField('bing_verification_codes')"
            :active="isActive('bing_verification_codes')"
            :model-value="s.bing_verification_codes"
            @update:model-value="v => { s.bing_verification_codes = v }"
          />

          <ManifestField
            v-if="serves('gsc_additional_html')"
            :field="manifestField('gsc_additional_html')"
            :active="isActive('gsc_additional_html')"
            :model-value="s.gsc_additional_html"
            control-class="ab-textarea--mono"
            @update:model-value="v => { s.gsc_additional_html = v }"
          />

          <ManifestField
            v-if="serves('fb_domain_verification')"
            :field="manifestField('fb_domain_verification')"
            :active="isActive('fb_domain_verification')"
            :model-value="s.fb_domain_verification"
            @update:model-value="v => { s.fb_domain_verification = v }"
          />
        </div>
      </div>

    </template>

  </div>
</template>

<script>
import ManifestField from '../components/ManifestField.vue'
import AnalyticsTrackingPart from '#edition/parts/AnalyticsTrackingPart.vue'
import AnalyticsPixelPart from '#edition/parts/AnalyticsPixelPart.vue'
import t from '../i18n.js'
import { ANALYTICS_PANES } from '#edition/analyticsPanes.js'
import { screenManifestMixin, manifestFields } from '../screenManifest.js'
import { scrollToSection } from '../sectionAnchors.js'
import { ANALYTICS_TAB_LABEL_KEYS, analyticsSectionNumbers, tabForAnalyticsSection } from '../analyticsScreen.js'

export default {
  name: 'AnalyticsTab',
  components: { ManifestField, AnalyticsTrackingPart, AnalyticsPixelPart },
  mixins: [screenManifestMixin('analytics')],
  props: {
    s: { type: Object, required: true },
  },

  data() {
    return {
      analyticsTab: ANALYTICS_PANES[0],
    }
  },

  computed: {
    sectionNumbers() {
      return analyticsSectionNumbers({})
    },

    analyticsTabs() {
      return ANALYTICS_PANES.map((id) => ({ id, label: t(ANALYTICS_TAB_LABEL_KEYS[id]) }))
    },

    verificationSwitch() {
      return manifestFields('analytics').find((f) => f.key === 'enable_verification') || null
    },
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
      this.analyticsTab = tabForAnalyticsSection(id, ANALYTICS_PANES) || ANALYTICS_PANES[0]
      this.$nextTick(() => scrollToSection('analytics', id))
    },
  },
}
</script>
