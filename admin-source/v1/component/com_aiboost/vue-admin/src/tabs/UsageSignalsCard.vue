<template>
  <RobotsUsageSignalsPart>
    <div id="ab-sec-robots-usage-signals" class="ab-subcard">
      <div class="ab-subcard-head">
        <span class="ab-eyebrow">{{ abT('COM_AIBOOST_USAGE_SIGNALS_HEAD') }}</span>
        <SectionTagPart class="ab-ml-1" />
      </div>

      <p class="ab-help">
        <TransText :text="abT('COM_AIBOOST_USAGE_SIGNALS_HELP')">
          <template #robotstxt><code>robots.txt</code></template>
          <template #rules><em>{{ abT('COM_AIBOOST_USAGE_SIGNALS_HELP_RULES') }}</em></template>
        </TransText>
      </p>

      <div v-if="!signalsActive" class="ab-alert ab-alert--info ab-alert--compact">
        <span class="ab-alert__icon" aria-hidden="true"><AbIcon name="info" /></span>
        <div class="ab-alert__body ab-fs-xs">
          <TransText :text="abT('COM_AIBOOST_USAGE_SIGNALS_NEEDS_ROBOTS')">
            <template #robotstxt><code>robots.txt</code></template>
          </TransText>
        </div>
      </div>

      <!-- ../__tests__/a-hint-outlives-the-block-it-sits-in.test.mjs -->
      <div class="ab-field ab-field--state" :class="{ 'is-inactive': !signalsActive }">
        <ToggleRow v-model="s.enable_content_signals" field="enable_content_signals"
          :inert="!signalsActive || null"
          :label="abT('COM_AIBOOST_USAGE_SIGNALS_ENABLE')" />

        <template v-if="s.enable_content_signals === '1'">
          <div class="ab-field-grid ab-field-grid--3">
            <div class="ab-field" v-for="sig in SIGNALS" :key="sig.key">
              <label class="ab-label" :for="sig.key">{{ sig.label }}<HintButton
                :text="sig.help" :id-base="sig.key" /></label>
              <select :id="sig.key" class="ab-select" v-model="s[sig.key]" :data-ab-field="sig.key"
                :inert="!signalsActive || null">
                <option value="yes">{{ abT('COM_AIBOOST_USAGE_SIGNALS_YES') }}</option>
                <option value="no">{{ abT('COM_AIBOOST_USAGE_SIGNALS_NO') }}</option>
                <option value="unset">{{ abT('COM_AIBOOST_USAGE_SIGNALS_UNSET') }}</option>
              </select>
            </div>
          </div>

          <div class="ab-field">
            <label class="ab-label">{{ abT('COM_AIBOOST_USAGE_SIGNALS_PREVIEW') }}<HintButton
              :text="previewHelp" id-base="usage_signals_preview" /></label>
            <div class="ab-evidence">{{ previewLine }}</div>
          </div>
        </template>
      </div>
    </div>
  </RobotsUsageSignalsPart>
</template>

<script>
import RobotsUsageSignalsPart from '#edition/parts/RobotsUsageSignalsPart.vue'
import SectionTagPart from '#edition/parts/SectionTagPart.vue'
import HintButton from '../components/HintButton.vue'
import { t as abT } from '../i18n.js'
import { screenManifestMixin } from '../screenManifest.js'

let _signals = null
function signals() {
  if (_signals) return _signals
  _signals = [
    { key: 'content_signal_search', wire: 'search',
      label: abT('COM_AIBOOST_USAGE_SIGNAL_SEARCH_LABEL'),
      help: abT('COM_AIBOOST_USAGE_SIGNAL_SEARCH_HELP') },
    { key: 'content_signal_ai_input', wire: 'ai-input',
      label: abT('COM_AIBOOST_USAGE_SIGNAL_AI_INPUT_LABEL'),
      help: abT('COM_AIBOOST_USAGE_SIGNAL_AI_INPUT_HELP') },
    { key: 'content_signal_ai_train', wire: 'ai-train',
      label: abT('COM_AIBOOST_USAGE_SIGNAL_AI_TRAIN_LABEL'),
      help: abT('COM_AIBOOST_USAGE_SIGNAL_AI_TRAIN_HELP') },
  ]
  return _signals
}

export default {
  name: 'UsageSignalsCard',
  components: { RobotsUsageSignalsPart, SectionTagPart, HintButton },
  mixins: [screenManifestMixin('robots')],
  props: {
    s: { type: Object, required: true },
  },
  data() { return { SIGNALS: signals() } },
  computed: {
    signalsActive() {
      return this.isActive('enable_content_signals')
    },

    previewHelp() {
      return abT('COM_AIBOOST_USAGE_SIGNALS_PREVIEW_HELP', { group: 'User-agent: *' })
    },

    previewLine() {
      if (!this.signalsActive) return abT('COM_AIBOOST_USAGE_SIGNALS_PREVIEW_UNMANAGED')

      const parts = []
      for (const sig of signals()) {
        const v = String(this.s[sig.key] || '').toLowerCase()
        if (v === 'yes' || v === 'no') parts.push(sig.wire + '=' + v)
      }
      return parts.length ? 'Content-Signal: ' + parts.join(', ')
        : abT('COM_AIBOOST_USAGE_SIGNALS_PREVIEW_EMPTY')
    },
  },
}
</script>
