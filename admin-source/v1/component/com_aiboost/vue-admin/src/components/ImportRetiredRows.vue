<template>
  <details class="ab-disclose ab-mb-2">
    <summary class="ab-disclose__head">{{ head }}</summary>
    <ul><li v-for="row in rows" :key="row.key"><code class="ab-text-small">{{ row.key }}</code> <span class="ab-help">{{ abT('COM_AIBOOST_IMPORT_RETIRED_IN', { version: row.version }) }}</span></li></ul>
  </details>
</template>

<script>
import { t as abT } from '../i18n.js'

export default {
  name: 'ImportRetiredRows',
  props: {
    head: { type: String, required: true },
    rows: { type: Array, required: true },
  },
  setup() {
    return { abT }
  },
}
</script>
