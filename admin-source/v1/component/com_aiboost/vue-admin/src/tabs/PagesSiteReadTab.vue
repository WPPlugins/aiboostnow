<template>
  <div id="ab-pages-site-read" class="ab-screen">
    <div class="ab-panel ab-mb-4">
      <p class="ab-page-desc ab-mb-0">{{ abT('COM_AIBOOST_PAGES_PROBLEMS_INTRO') }}</p>
      <p class="ab-page-desc ab-mb-0">{{ abT('COM_AIBOOST_ANALYZER_NO_SCORE') }}</p>
    </div>

    <section class="ab-section">
      <SectionHeader :number="1" :title="abT('COM_AIBOOST_PAGES_PROBLEMS_RUN_HEAD')" />
      <div class="ab-section__body">
        <BusyState
          v-if="read && read.running"
          :label="abT('COM_AIBOOST_PAGES_SCAN_BUSY', { done: read.done, total: read.total })"
          :note="abT('COM_AIBOOST_ANALYZER_BUSY_NOTE')"
        />
        <p v-else-if="!read && !sweep.loading" class="ab-help ab-mb-0">
          {{ abT('COM_AIBOOST_PAGES_PROBLEMS_EMPTY') }}
          <button
            type="button" class="ab-link ab-link-btn"
            @click="$emit('show-overview')"
          >{{ abT('COM_AIBOOST_PAGES_PROBLEMS_OPEN_OVERVIEW') }}</button>
        </p>

        <p v-if="read && read.flagged > 0" class="ab-help ab-mb-0 ab-mt-3">
          {{ abT('COM_AIBOOST_PAGES_FLAGGED_LINE', { count: read.flagged }) }}
          <button
            type="button" class="ab-link ab-link-btn"
            @click="$emit('show-flagged')"
          >{{ abT('COM_AIBOOST_PAGES_FLAGGED_SHOW') }}</button>
        </p>

        <SiteAnalysisResult class="ab-mt-4" />
      </div>
    </section>
  </div>
</template>

<script>
import BusyState from '../components/BusyState.vue'
import SectionHeader from '../components/SectionHeader.vue'
import SiteAnalysisResult from '../components/SiteAnalysisResult.vue'
import { computed } from 'vue'
import { siteReadOf } from '../siteRead.js'
import { sweepState } from '../urlStatusState.js'
import { t as abT } from '../i18n.js'

export default {
  name: 'PagesSiteReadTab',
  components: { BusyState, SectionHeader, SiteAnalysisResult },

  emits: ['show-flagged', 'show-overview'],

  setup() {
    return {
      abT,
      sweep: sweepState,
      read: computed(() => siteReadOf(sweepState.job)),
    }
  },
}
</script>
