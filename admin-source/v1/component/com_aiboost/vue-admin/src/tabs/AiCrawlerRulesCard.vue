<template>
  <div class="ab-section" id="ab-sec-robots-crawler-rules">
    <SectionHeader :number="number" :title="abT('COM_AIBOOST_CRAWLERS_AI_HEAD')" />
    <div class="ab-section__body">
      <div v-if="serves('robots_bot_rules') && !rulesActive" class="ab-alert ab-alert--info ab-alert--compact">
        <span class="ab-alert__icon" aria-hidden="true"><AbIcon name="info" /></span>
        <div class="ab-alert__body ab-fs-xs">
          <TransText :text="abT('COM_AIBOOST_CRAWLERS_AI_NEEDS_ROBOTS')">
            <template #robotstxt><code>robots.txt</code></template>
            <template #where><button type="button" class="ab-link ab-link-btn"
              @click="openRobotsFileSection">{{ abT('COM_AIBOOST_CRAWLERS_ROBOTS_HEAD') }}</button></template>
          </TransText>
        </div>
      </div>

      <div class="ab-field ab-field--state" :class="{ 'is-inactive': !rulesActive }">
        <div v-if="serves('robots_bot_rules')" class="ab-crawler-groups" data-ab-field="robots_bot_rules">
          <div v-for="group in GROUPS" :key="group.key" class="ab-crawler-block">
            <CrawlerGroupRow :group="group" :active="rulesActive" :answer="answerFor(group)" @answer="policy => applyGroup(group, policy)" />
            <div class="ab-toggle-grid ab-toggle-grid--bots ab-crawler-block__rows">
              <BotRuleRow v-for="bot in group.bots" :key="bot.id" :bot="bot" :active="rulesActive" v-model="botRules[bot.id]" />
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import BotRuleRow from './BotRuleRow.vue'
import CrawlerGroupRow from './CrawlerGroupRow.vue'
import AbIcon from '../components/AbIcon.vue'
import { t as abT } from '../i18n.js'
import { screenManifestMixin } from '../screenManifest.js'
import { scrollToSection } from '../sectionAnchors.js'
import {
  FAMILY_AI,
  crawlerFamily, readFamilyRules, writeFamilyRules,
  crawlerGroups, groupAnswer, groupChanges,
} from '../crawlerRowState.js'

export default {
  name: 'AiCrawlerRulesCard',
  components: { BotRuleRow, CrawlerGroupRow, AbIcon },
  mixins: [screenManifestMixin('robots')],
  props: {
    s: { type: Object, required: true },
    number: { type: Number, default: 1 },
  },
  data() {
    const bots = crawlerFamily(FAMILY_AI)

    return {
      GROUPS: crawlerGroups(bots),
      botRules: readFamilyRules(this.s, FAMILY_AI),
    }
  },
  computed: {
    rulesActive() {
      return this.serves('robots_bot_rules') && this.isActive('robots_bot_rules')
    },
  },
  watch: {
    botRules: {
      handler(value) { writeFamilyRules(this.s, FAMILY_AI, value) },
      deep: true,
    },
  },
  methods: {
    abT,

    openRobotsFileSection() {
      scrollToSection('robots', 'file')
    },

    answerFor(group) {
      return groupAnswer(group.bots, this.botRules)
    },

    applyGroup(group, policy) {
      Object.assign(this.botRules, groupChanges(group.bots, policy, this.botRules))
    },
  },
}
</script>
