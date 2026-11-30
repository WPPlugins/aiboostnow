<template>
  <label class="ab-toggle-row" :class="{ 'is-disabled': disabled }">
    <div class="ab-toggle-row__text">
      <div class="ab-label"><slot>{{ label }}</slot></div>
      <div v-if="hasHelp" class="ab-help"><slot name="help">{{ help }}</slot></div>
    </div>
    <span class="ab-toggle" :class="{ 'is-on': isOn, 'is-fixed': disabled }">
      <input
        ref="input"
        type="checkbox"
        class="ab-toggle__input"
        :checked="isOn"
        :disabled="disabled"
        :data-ab-field="field || null"
        @change="onChange"
      >
      <span class="ab-toggle__track"></span>
    </span>
    <span v-if="$slots.trailing" class="ab-toggle-row__trailing"><slot name="trailing" /></span>
  </label>
</template>

<script>
import { drawnOffByTheLock } from '../drawnOffByTheLock.js'

export default {
  name: 'ToggleRow',
  props: {
    modelValue: { type: [String, Number, Boolean], default: '0' },
    label:      { type: String, default: '' },
    help:       { type: String, default: '' },
    field:      { type: String, default: '' },
    disabled:   { type: Boolean, default: false },
    trueValue:  { type: [String, Number, Boolean], default: '1' },
    falseValue: { type: [String, Number, Boolean], default: '0' },
  },
  emits: ['update:modelValue', 'change'],
  mixins: [drawnOffByTheLock],
  computed: {
    isOn() {
      if (this.heldOff) return false
      return String(this.modelValue) === String(this.trueValue)
        || this.modelValue === true
    },
    hasHelp() { return !!this.help || !!this.$slots.help },
  },
  methods: {
    onChange(e) {
      if (this.disabled) {
        this.syncFromModel()
        return
      }
      const next = e.target.checked ? this.trueValue : this.falseValue
      this.$emit('update:modelValue', next)
      this.$emit('change', next)
      this.$nextTick(this.syncFromModel)
    },

    syncFromModel() {
      const el = this.$refs.input
      if (el && el.checked !== this.isOn) el.checked = this.isOn
    },
  },
}
</script>
