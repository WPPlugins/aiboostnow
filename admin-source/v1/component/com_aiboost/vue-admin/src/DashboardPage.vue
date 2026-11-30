<template>
  <div class="ab-screen">
    <PageHeader :title="abT('COM_AIBOOST_NAV_DASHBOARD')">
      <HelpButton :topic="helpTopic" />
    </PageHeader>

    <HelpPanel :topic="helpTopic" />

    <div v-if="settingsState === 'unreadable'" class="ab-notice ab-notice--danger ab-mb-4" role="alert">
      <span class="ab-notice__ico" aria-hidden="true"><AbIcon name="warn" /></span>
      <span class="ab-notice__msg">
        <b>{{ abT('COM_AIBOOST_SETTINGS_STATE_HEADING') }}</b>
        {{ abT('COM_AIBOOST_SETTINGS_STATE_UNREADABLE') }}
      </span>
    </div>

    <PartCards :number="sectionNumbers.parts" />

    <DashboardExtensionsPart :number="sectionNumbers.extensions" />

    <section class="ab-section">
      <SectionHeader :number="sectionNumbers.health" :title="abT('COM_AIBOOST_NAV_HEALTH')">
        <template #actions>
          <button
            type="button"
            class="ab-btn ab-btn--primary ab-btn--sm"
            :disabled="health.state === 'running'"
            :aria-busy="health.state === 'running'"
            @click="runHealth"
          >
            {{ abT(healthButtonKey) }}
          </button>
        </template>
      </SectionHeader>

      <div class="ab-section__body">
        <BusyState
          v-if="healthView === 'running'"
          :label="abT('COM_AIBOOST_HEALTH_CHECKING')"
          :note="abT('COM_AIBOOST_DASH_HEALTH_CHECKING_NOW')"
        />

        <template v-else-if="healthView === 'none' || healthView === 'error'">
          <h3 class="ab-h ab-mb-1">
            {{ abT(healthView === 'error' ? 'COM_AIBOOST_DASH_HEALTH_UNAVAILABLE' : 'COM_AIBOOST_DASH_HEALTH_NONE_YET') }}
          </h3>
          <p class="ab-help ab-mt-0" aria-live="polite">
            {{ healthView === 'error' ? health.error : abT('COM_AIBOOST_DASH_HEALTH_FIRST_RUN_HINT') }}
          </p>
        </template>

        <p v-else class="ab-page-desc ab-mt-0 ab-mb-0" aria-live="polite">{{ healthSentence }}</p>

        <p class="ab-mt-3 ab-mb-0">
          <router-link to="/health" class="ab-link">
            {{ abT('COM_AIBOOST_DASH_OPEN', { screen: abT('COM_AIBOOST_NAV_HEALTH') }) }}
          </router-link>
        </p>
      </div>
    </section>

    <PublishingCard :number="sectionNumbers.publishing" />
  </div>
</template>

<script>
import PageHeader from './components/PageHeader.vue'
import PartCards from './components/PartCards.vue'
import PublishingCard from './components/PublishingCard.vue'
import { health, lastHealthRun, runHealth } from './healthState.js'
import { attentionSentence, sectionView, runButtonKey } from './healthAttention.js'
import { pageHelpTopic } from './helpTopics.js'
import DashboardExtensionsPart from '#edition/parts/DashboardExtensionsPart.vue'
import { extensionsSectionDrawn } from '#edition/dashboardSections.js'

export default {
  name: 'DashboardPage',
  components: { PageHeader, PartCards, PublishingCard, DashboardExtensionsPart },

  setup() {
    return { health, lastHealthRun, helpTopic: pageHelpTopic('dashboard'), extensionsDrawn: extensionsSectionDrawn() }
  },

  data() {
    const boot = window.aiBoostBootstrap || {}
    return {
      settingsState: boot.settingsState || 'unreadable',
    }
  },

  computed: {
    sectionNumbers() {
      let next = 1
      const numbers = { parts: next++ }
      if (this.extensionsDrawn) numbers.extensions = next++
      numbers.health = next++
      numbers.publishing = next++

      return numbers
    },

    lastRun() {
      return this.lastHealthRun.run
    },

    healthView() {
      return sectionView(this.health, this.lastRun)
    },

    healthSentence() {
      return attentionSentence(this.lastRun)
    },

    healthButtonKey() {
      return runButtonKey(this.lastRun)
    },
  },

  methods: {
    runHealth,
  },
}
</script>
