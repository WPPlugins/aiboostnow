<template>
  <div class="ab-section" id="ab-sec-robots-seo-tools">
    <SectionHeader :number="number" :title="abT('COM_AIBOOST_CRAWLERS_SCRAPER_HEAD')" />
    <div class="ab-section__body">
      <div class="ab-field ab-field--state" :class="{ 'is-inactive': !rulesActive }">
        <div v-if="serves('robots_scraper_rules')" class="ab-crawler-groups" data-ab-field="robots_scraper_rules">
          <div v-for="group in GROUPS" :key="group.key" class="ab-crawler-block">
            <CrawlerGroupRow :group="group" :active="rulesActive" :answer="answerFor(group)" @answer="policy => applyGroup(group, policy)" />
            <div class="ab-toggle-grid ab-toggle-grid--bots ab-crawler-block__rows">
              <BotRuleRow v-for="bot in group.bots" :key="bot.id" :bot="bot" :active="rulesActive" v-model="scraperRules[bot.id]" />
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
import { t as abT } from '../i18n.js'
import { screenManifestMixin } from '../screenManifest.js'
import {
  FAMILY_SCRAPER, crawlerFamily, readFamilyRules, writeFamilyRules,
  crawlerGroups, groupAnswer, groupChanges,
} from '../crawlerRowState.js'

export default {
  name: 'ScraperRulesCard',
  components: { BotRuleRow, CrawlerGroupRow },
  mixins: [screenManifestMixin('robots')],
  props: {
    s: { type: Object, required: true },
    number: { type: Number, default: 1 },
  },
  data() {
    const scrapers = crawlerFamily(FAMILY_SCRAPER)

    return {
      GROUPS: crawlerGroups(scrapers),
      scraperRules: readFamilyRules(this.s, FAMILY_SCRAPER),
    }
  },
  computed: {
    rulesActive() {
      return this.serves('robots_scraper_rules') && this.isActive('robots_scraper_rules')
    },
  },
  watch: {
    scraperRules: {
      handler(value) { writeFamilyRules(this.s, FAMILY_SCRAPER, value) },
      deep: true,
    },
  },
  methods: {
    abT,

    answerFor(group) {
      return groupAnswer(group.bots, this.scraperRules)
    },

    applyGroup(group, policy) {
      Object.assign(this.scraperRules, groupChanges(group.bots, policy, this.scraperRules))
    },
  },
}
</script>
