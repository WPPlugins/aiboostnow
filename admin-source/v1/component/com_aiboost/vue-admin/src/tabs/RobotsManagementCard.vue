<template>
  <div class="ab-section" id="ab-sec-robots-file">
    <SectionHeader :number="number" :title="abT('COM_AIBOOST_CRAWLERS_ROBOTS_HEAD')">
      <template #actions>
        <RobotsFileButton />
      </template>
    </SectionHeader>
    <div class="ab-section__body">
      <p class="ab-help">
        <TransText :text="abT('COM_AIBOOST_CRAWLERS_ROBOTS_HELP')">
          <template #robotstxt><code>robots.txt</code></template>
        </TransText>
      </p>
      <div v-if="switchedOn" class="ab-alert ab-alert--info ab-alert--block ab-mb-3" role="status" :data-ab-notice="switchedOn.key">{{ abT(switchedOn.key) }}</div>
      <SiteReachNotice :notice="reachNotice" />
      <div v-if="cannotWrite" class="ab-alert ab-alert--warning ab-alert--block ab-mb-3" role="status">{{ abT('COM_AIBOOST_CRAWLERS_ROBOTS_NOT_WRITABLE') }}</div>
      <ToggleRow v-model="s.enable_robots" field="enable_robots"
        :label="abT(manifestField('enable_robots').labelKey)"
        :help="abT(manifestField('enable_robots').descriptionKey)" />

      <UsageSignalsCard v-if="serves('enable_content_signals')" :s="s" />
    </div>
  </div>
</template>

<script>
import RobotsFileButton from './RobotsFileButton.vue'
import UsageSignalsCard from './UsageSignalsCard.vue'
import SiteReachNotice from '../components/SiteReachNotice.vue'
import { robotsNotice, siteReach } from '../siteReach.js'
import { robotsState } from '../previewState.js'
import { switchedOnNotice, switchedOnState } from '../robotsSwitchedOn.js'
import { t as abT } from '../i18n.js'
import { screenManifestMixin } from '../screenManifest.js'

export default {
  name: 'RobotsManagementCard',
  components: { RobotsFileButton, UsageSignalsCard, SiteReachNotice },
  mixins: [screenManifestMixin('robots')],
  props: {
    s: { type: Object, required: true },
    number: { type: Number, default: 1 },
  },
  computed: {
    reachNotice() {
      return robotsNotice(siteReach(robotsState.reach), this.s.enable_robots === '1')
    },
    switchedOn() {
      return switchedOnNotice(switchedOnState)
    },
    cannotWrite() {
      return typeof window !== 'undefined' && (window.aiBoostBootstrap || {}).robotsWritable === false
    },
  },
  methods: {
    abT,
  },
}
</script>
