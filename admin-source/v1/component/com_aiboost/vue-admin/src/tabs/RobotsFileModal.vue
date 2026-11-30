<template>
  <AbDialog
    wide :title="abT('COM_AIBOOST_CRAWLERS_ROBOTS_PREVIEW_HEAD')"
    :close-label="abT('COM_AIBOOST_CLOSE')" @close="$emit('close')"
  >
    <template #body>
      <div class="ab-field">
        <label class="ab-label" for="ab-robots-url">{{ abT('COM_AIBOOST_CRAWLERS_ROBOTS_URL_LABEL') }}</label>
        <div class="ab-robots-urlbar">
          <input id="ab-robots-url" type="text" class="ab-input ab-input--mono" :value="readableAddress(robotsUrl)" readonly
            @focus="$event.target.select()">
          <a class="ab-btn ab-btn--default" :href="robotsUrl" target="_blank" rel="noopener">{{ abT('COM_AIBOOST_OPEN') }}</a>
        </div>
      </div>

      <BusyState v-if="robots.loading && !robots.readAt" :label="abT('COM_AIBOOST_CRAWLERS_ROBOTS_BUSY')" />
      <div v-else-if="robots.error" class="ab-alert ab-alert--danger ab-alert--block ab-mt-4">{{ robots.error }}</div>
      <RobotsPreviewResult v-else-if="robots.readAt" :robots="robots" />
    </template>
    <template #foot>
      <button type="button" class="ab-btn ab-btn--default push"
        :disabled="robots.loading" :aria-busy="robots.loading" @click="load">
        {{ abT('COM_AIBOOST_REFRESH') }}
      </button>
      <button type="button" class="ab-btn ab-btn--primary" ref="closeBtn" @click="$emit('close')">{{ abT('COM_AIBOOST_CLOSE') }}</button>
    </template>
  </AbDialog>
</template>

<script>
import AbDialog from '../components/AbDialog.vue'
import RobotsPreviewResult from './RobotsPreviewResult.vue'
import { t as abT } from '../i18n.js'
import { readableAddress } from '../readableAddress.js'
import { previewRobots } from '../api.js'
import { robotsState, readRobots, siteRootUrl } from '../previewState.js'

export default {
  name: 'RobotsFileModal',
  components: { AbDialog, RobotsPreviewResult },
  emits: ['close'],
  data() { return { robots: robotsState } },
  computed: {
    robotsUrl() { return siteRootUrl('robots.txt') },
  },
  methods: {
    abT,
    readableAddress,
    load() { return readRobots(previewRobots) },
  },
  mounted() {
    this.load()
    this.$nextTick(() => { try { this.$refs.closeBtn && this.$refs.closeBtn.focus() } catch (e) { } })
  },
}
</script>
