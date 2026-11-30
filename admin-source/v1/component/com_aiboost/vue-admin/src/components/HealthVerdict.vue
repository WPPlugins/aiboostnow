<template>
  <div class="ab-hv">

    <div v-if="title || $slots.aside" class="ab-hv__head">
      <h3 v-if="title" class="ab-h ab-mb-0">{{ title }}</h3>
      <slot name="aside" />
    </div>

    <b :class="summaryClass">{{ verdict }}</b>

  </div>
</template>

<script>
import { computed } from 'vue'
import { verdictSentence, summaryClass } from '../healthHeaderView.js'
import { t as abT } from '../i18n.js'

export default {
  name: 'HealthVerdict',
  props: {
    crit:  { type: Number, default: 0 },
    warn:  { type: Number, default: 0 },
    title: { type: String, default: '' },
  },
  setup (props) {
    const verdict = computed(() => verdictSentence(props, {
      none:         abT('COM_AIBOOST_HEALTH_HEADER_NO_PROBLEMS'),
      criticalOne:  abT('COM_AIBOOST_HEALTH_HEADER_COUNT_CRITICAL_ONE'),
      criticalMany: abT('COM_AIBOOST_HEALTH_HEADER_COUNT_CRITICAL_MANY'),
      warningOne:   abT('COM_AIBOOST_HEALTH_HEADER_COUNT_WARNING_ONE'),
      warningMany:  abT('COM_AIBOOST_HEALTH_HEADER_COUNT_WARNING_MANY'),
    }))

    return {
      verdict,
      summaryClass: computed(() => summaryClass(props)),
    }
  },
}
</script>
