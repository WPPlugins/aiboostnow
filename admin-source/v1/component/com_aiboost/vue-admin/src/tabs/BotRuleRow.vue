<template>
  <div
    class="ab-bot-row ab-toggle-grid__cell"
    :class="isBlocked ? 'ab-bot-row--block' : 'ab-bot-row--allow'"
    @click="flip"
  >
    <div class="ab-bot-row__text">
      <div :id="nameId" class="ab-label">{{ bot.ua }}</div>
      <div v-if="vendorLine" :id="vendorId" class="ab-help">{{ vendorLine }}</div>
    </div>
    <div
      class="ab-bot-answers"
      role="radiogroup"
      :aria-labelledby="nameId"
      :aria-describedby="describedBy || null"
      :inert="!active || null"
      @click.stop
    >
      <label
        v-for="answer in ANSWERS"
        :key="answer.value"
        class="ab-bot-answer"
        :class="['ab-bot-answer--' + answer.value, { 'is-chosen': effective === answer.value }]"
      >
        <input
          type="radio"
          class="ab-bot-answer__input"
          :name="groupName"
          :value="answer.value"
          :checked="effective === answer.value"
          @click="choose(answer.value)"
          @change="choose(answer.value)"
        >
        <span class="ab-bot-answer__text">{{ abT(answer.labelKey) }}</span>
      </label>
    </div>
    <p v-if="bot.noteKey" :id="noteId" class="ab-bot-note">{{ abT(bot.noteKey) }}</p>
  </div>
</template>

<script>
import { t as abT } from '../i18n.js'
import { BOT_BLOCK, ROW_ANSWERS, effectiveRule, flippedRule, rowVendorLine } from '../crawlerRowState.js'

let seq = 0

export default {
  name: 'BotRuleRow',
  props: {
    bot: { type: Object, required: true },
    modelValue: { type: String, default: '' },
    active: { type: Boolean, default: true },
  },
  emits: ['update:modelValue'],
  created() {
    this.uid = 'ab-bot-' + (seq += 1)
  },
  computed: {
    ANSWERS: () => ROW_ANSWERS,
    effective() { return effectiveRule(this.modelValue) },
    isBlocked() { return this.effective === BOT_BLOCK },
    groupName() { return this.uid },
    nameId() { return this.uid + '-name' },
    vendorId() { return this.uid + '-vendor' },
    noteId() { return this.uid + '-note' },
    vendorLine() { return rowVendorLine(this.bot) },
    describedBy() {
      return [this.vendorLine ? this.vendorId : '', this.bot.noteKey ? this.noteId : ''].filter(Boolean).join(' ')
    },
  },
  methods: {
    abT,

    choose(value) {
      if (value !== this.modelValue) this.$emit('update:modelValue', value)
    },

    flip() {
      if (!this.active) return
      this.$emit('update:modelValue', flippedRule(this.modelValue))
    },
  },
}
</script>
