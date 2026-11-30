<template>
  <div :class="inline ? null : 'ab-modal-backdrop'" @click.self="onScrim">
    <div
      class="ab-dialog"
      :class="{ 'ab-dialog--wide': wide, 'ab-dialog--danger': danger }"
      :role="inline ? null : 'dialog'"
      :aria-modal="inline ? null : 'true'"
      :aria-label="titleId ? null : title"
      :aria-labelledby="titleId || null"
    >
      <div class="ab-dialog__head">
        <slot name="head">
          <AbIcon v-if="icon" :name="icon" />
          <h2 class="ab-dialog__ttl" :id="titleId || null">{{ title }}</h2>
          <button
            type="button" class="ab-dialog__x" :aria-label="closeLabel"
            :disabled="closeDisabled" @click="$emit('close')"
          >×</button>
        </slot>
      </div>
      <div class="ab-dialog__body"><slot name="body" /></div>
      <div class="ab-dialog__foot"><slot name="foot" /></div>
    </div>
  </div>
</template>

<script>
import AbIcon from './AbIcon.vue'

export default {
  name: 'AbDialog',
  components: { AbIcon },
  props: {
    title:         { type: String, default: '' },
    titleId:       { type: String, default: '' },
    icon:          { type: String, default: '' },
    wide:          { type: Boolean, default: false },
    danger:        { type: Boolean, default: false },
    closeLabel:    { type: String, default: '' },
    closeDisabled: { type: Boolean, default: false },
    inline:        { type: Boolean, default: false },
  },
  emits: ['close'],
  methods: {
    onScrim() {
      if (!this.inline) this.$emit('close')
    },
  },
  mounted() {
    if (this.inline) return
    this._onKey = (e) => { if (e.key === 'Escape') this.$emit('close') }
    window.addEventListener('keydown', this._onKey)
  },
  beforeUnmount() {
    if (this._onKey) window.removeEventListener('keydown', this._onKey)
  },
}
</script>
