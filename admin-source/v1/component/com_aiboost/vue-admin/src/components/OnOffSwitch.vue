<template>
  <span
    class="ab-toggle ab-toggle--onoff"
    :class="{ 'is-on': drawnOn, 'is-fixed': disabled }"
    role="switch"
    :aria-checked="drawnOn ? 'true' : 'false'"
    :tabindex="disabled ? -1 : 0"
    @click="toggle"
    @keydown.enter.prevent="toggle"
    @keydown.space.prevent="toggle"
  >
    <span class="ab-toggle__track"></span>
    <span v-if="!hideText" class="ab-toggle__label">{{ drawnOn ? abT('COM_AIBOOST_SWITCH_ON') : abT('COM_AIBOOST_SWITCH_OFF') }}</span>
  </span>
</template>

<script>
import { drawnOffByTheLock } from '../drawnOffByTheLock.js'

export default {
  name: 'OnOffSwitch',
  props: {
    modelValue: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    hideText: { type: Boolean, default: false },
  },
  emits: ['update:modelValue', 'change'],
  mixins: [drawnOffByTheLock],
  computed: {
    drawnOn() { return !!this.modelValue && !this.heldOff },
  },
  methods: {
    toggle() {
      if (this.disabled) return
      const next = !this.modelValue
      this.$emit('update:modelValue', next)
      this.$emit('change', next)
    },
  },
}
</script>
