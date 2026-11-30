<template>
  <div class="ab-settings-tab ab-screen">

    <RobotsManagementCard :s="s" :number="sectionNumbers.file" />

    <AiCrawlerRulesCard
      v-if="serves('robots_bot_rules')"
      :s="s" :number="sectionNumbers.crawlerRules" />

    <ScraperRulesCard
      v-if="serves('robots_scraper_rules')"
      :s="s" :number="sectionNumbers.seoTools" />

  </div>
</template>

<script>
import RobotsManagementCard from './RobotsManagementCard.vue'
import AiCrawlerRulesCard from './AiCrawlerRulesCard.vue'
import ScraperRulesCard from './ScraperRulesCard.vue'
import { screenManifestMixin } from '../screenManifest.js'
import { scrollToSection } from '../sectionAnchors.js'

export default {
  name: 'RobotsTab',
  components: { RobotsManagementCard, AiCrawlerRulesCard, ScraperRulesCard },
  mixins: [screenManifestMixin('robots')],
  props: {
    s: { type: Object, required: true },
  },

  computed: {
    sectionNumbers() {
      let next = 1
      const numbers = { file: next++ }
      if (this.serves('robots_bot_rules')) numbers.crawlerRules = next++
      if (this.serves('robots_scraper_rules')) numbers.seoTools = next++

      return numbers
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
      this.$nextTick(() => scrollToSection('robots', id))
    },
  },
}
</script>
