<template>
  <div id="ab-pages-advice" class="ab-screen">
    <IndexingAdvicePanel :first-section-number="sectionNumbers.advice" />
  </div>
</template>

<script>
import IndexingAdvicePanel from '../components/IndexingAdvicePanel.vue'

export default {
  name: 'PagesAdviceTab',
  components: { IndexingAdvicePanel },

  computed: {
    sectionNumbers() {
      const order = [
        ['advice', true],
      ]
      const map = {}
      let n = 0
      for (const [key, visible] of order) {
        if (visible) map[key] = ++n
      }
      return map
    },
  },
}
</script>
