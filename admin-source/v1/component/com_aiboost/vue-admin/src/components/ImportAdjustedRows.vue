<template>
  <details class="ab-disclose ab-mb-2" :open="open">
    <summary class="ab-disclose__head">{{ head }}</summary>
    <div class="ab-table-scope ab-overflow-x-auto">
      <table class="ab-table ab-table--stack">
        <thead><tr><th>{{ colKey }}</th><th>{{ colFile }}</th><th>{{ colStored }}</th></tr></thead>
        <tbody>
          <tr v-for="row in rows" :key="row.key">
            <td :data-label="colKey"><code class="ab-text-small">{{ row.key }}</code></td>
            <td :data-label="colFile">{{ shortValue(row.file) }}</td>
            <td :data-label="colStored">{{ shortValue(row.stored) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </details>
</template>

<script>
import { t as abT } from '../i18n.js'
import { shortValue } from '../importValue.js'

export default {
  name: 'ImportAdjustedRows',
  props: {
    head: { type: String, required: true },
    rows: { type: Array, required: true },
    open: { type: Boolean, default: false },
  },
  setup() {
    return {
      shortValue,
      colKey: abT('COM_AIBOOST_IMPORT_COL_KEY'),
      colFile: abT('COM_AIBOOST_IMPORT_COL_FILE'),
      colStored: abT('COM_AIBOOST_IMPORT_COL_STORED'),
    }
  },
}
</script>
