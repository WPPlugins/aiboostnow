<template>
  <p v-if="key" :id="id || null" :class="invalid ? 'ab-error' : 'ab-help'" :data-ab-box-rule="field">{{ abT(key) }}</p>
</template>

<script>
import { BOX_RULES } from '../boxRules.js'

export default {
  name: 'BoxRule',
  props: {
    field: { type: String, required: true },
    id: { type: String, default: '' },
    invalid: { type: Boolean, default: false },
  },
  computed: {
    key() { return BOX_RULES[this.field] || '' },
  },
}
</script>
