<template>
  <div class="ab-section__head">
    <span v-if="chip" class="ab-section__num">{{ chip }}</span>
    <span v-if="eyebrow" class="ab-section__eyebrow">{{ eyebrow }}</span>
    <slot>{{ title }}</slot>
    <span v-if="$slots.actions" class="ab-section__actions"><slot name="actions" /></span>
  </div>
</template>

<script>
export default {
  name: 'SectionHeader',
  props: {
    title: { type: String, default: '' },
    number: { type: [Number, String], default: null },
    eyebrow: { type: String, default: '' },
    index: { type: String, default: '' },
  },
  computed: {
    chip() {
      return this.index || this.paddedNumber
    },
    paddedNumber() {
      if (this.number === null || this.number === '' || this.number === false) return ''
      const n = Number(this.number)
      if (!Number.isFinite(n) || n <= 0) return ''
      return String(n).padStart(2, '0')
    },
  },
}
</script>
