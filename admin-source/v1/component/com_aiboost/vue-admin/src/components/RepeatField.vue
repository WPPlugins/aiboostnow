<template>
  <div>
    <div v-for="(row, i) in rows" :key="i" class="ab-repeat-row ab-d-flex ab-items-center ab-gap-2 ab-mb-2">
      <textarea
        v-ab-grow
        :id="i === 0 ? inputId : null"
        :aria-label="i === 0 ? null : rowName(i)"
        rows="1"
        class="ab-input ab-input--mono ab-input--wide ab-grow ab-repeat-row__value"
        :placeholder="placeholder"
        :value="row"
        @keydown.enter.prevent
        @input="write(i, $event.target.value)"
      ></textarea>
      <button
        type="button"
        class="ab-btn ab-btn--square ab-btn--ghost ab-btn--danger-ghost"
        :disabled="rows.length <= 1"
        :title="abT('COM_AIBOOST_FIELD_ROW_REMOVE')"
        :aria-label="abT('COM_AIBOOST_FIELD_ROW_REMOVE')"
        @click="drop(i)"
      >−</button>
    </div>
    <button type="button" class="ab-btn ab-btn--ghost" @click="append">{{ abT('COM_AIBOOST_FIELD_ROW_ADD') }}</button>
  </div>
</template>

<script>
import { t } from '../i18n.js'
import { toRows, fromRows, addRow, removeRow } from '../repeatRows.js'
import { abGrow } from '../growToFit.js'

export default {
  name: 'RepeatField',
  directives: { abGrow },
  props: {
    inputId: { type: String, default: '' },
    field: { type: Object, required: true },
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    label: { type: String, default: '' },
  },
  emits: ['update:modelValue'],
  data() {
    return { rows: toRows(this.modelValue) }
  },
  computed: {
  },
  watch: {
    modelValue(next) {
      if (next !== fromRows(this.rows)) this.rows = toRows(next)
    },
  },
  methods: {
    abT: t,
    rowName(i) { return ((this.label || this.field.key) + ' ' + (i + 1)).trim() },
    write(i, value) { this.rows = this.rows.map((row, n) => (n === i ? value : row)); this.publish() },
    append() { this.rows = addRow(this.rows); this.publish() },
    drop(i) { this.rows = removeRow(this.rows, i); this.publish() },
    publish() { this.$emit('update:modelValue', fromRows(this.rows)) },
  },
}
</script>
