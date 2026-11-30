<template>
  <div class="ab-crawler-group" :class="'ab-crawler-group--' + answer">
    <div class="ab-crawler-group__text">
      <div :id="nameId" class="ab-label">{{ abT(group.labelKey) }}</div>
      <div v-if="group.helpKey" class="ab-help ab-crawler-group__why">{{ abT(group.helpKey) }}</div>
    </div>
    <div
      class="ab-bot-answers"
      role="radiogroup"
      :aria-labelledby="nameId"
      :aria-describedby="undecided ? mixedId : null"
      :inert="!active || null"
    >
      <label
        v-for="option in ANSWERS"
        :key="option.value"
        class="ab-bot-answer"
        :class="['ab-bot-answer--' + option.value, { 'is-chosen': answer === option.value }]"
      >
        <input
          type="radio"
          class="ab-bot-answer__input"
          :name="groupName"
          :value="option.value"
          :checked="answer === option.value"
          @click="choose(option.value)"
          @change="choose(option.value)"
        >
        <span class="ab-bot-answer__text">{{ abT(option.labelKey) }}</span>
      </label>
    </div>
    <p v-if="undecided" :id="mixedId" class="ab-crawler-group__note">{{ abT('COM_AIBOOST_CRAWLERS_GROUP_MIXED') }}</p>
  </div>
</template>

<script>
import { t as abT } from '../i18n.js'
import { GROUP_ANSWERS, GROUP_MIXED } from '../crawlerRowState.js'

let seq = 0

export default {
  name: 'CrawlerGroupRow',
  props: {
    group: { type: Object, required: true },
    answer: { type: String, default: '' },
    active: { type: Boolean, default: true },
  },
  emits: ['answer'],
  created() {
    this.uid = 'ab-crawler-group-' + (seq += 1)
    this.pending = null
  },
  computed: {
    ANSWERS: () => GROUP_ANSWERS,
    undecided() { return this.answer === GROUP_MIXED },
    groupName() { return this.uid },
    nameId() { return this.uid + '-name' },
    mixedId() { return this.uid + '-mixed' },
  },
  methods: {
    abT,

    choose(value) {
      if (this.pending === value) return

      this.pending = value
      this.$nextTick(() => { this.pending = null })
      this.$emit('answer', value)
    },
  },
}
</script>
