<template>
  <details class="ab-disclose ab-mb-2" :open="open">
    <summary class="ab-disclose__head">{{ head }}</summary>
    <ul>
      <li v-for="(row, at) in rows" :key="at"><code class="ab-text-small">{{ row.key }}</code> <template v-if="row.item && row.reason !== 'pick-unnamed'"><code class="ab-text-small">{{ row.item }}</code>{{ ' ' }}</template><span v-if="reason(row)" class="ab-help">{{ reason(row) }}</span></li>
    </ul>
  </details>
</template>

<script>
import { t as abT } from '../i18n.js'

const REASONS = {
  site: 'COM_AIBOOST_IMPORT_OTHER_CMS_SITE',
  host: 'COM_AIBOOST_IMPORT_OTHER_CMS_HOST',
  section: 'COM_AIBOOST_IMPORT_OTHER_CMS_SECTION',
  'pick-none': 'COM_AIBOOST_IMPORT_OTHER_CMS_PICK_NONE',
  'pick-many': 'COM_AIBOOST_IMPORT_OTHER_CMS_PICK_MANY',
  'pick-unnamed': 'COM_AIBOOST_IMPORT_OTHER_CMS_PICK_UNNAMED',
  extension: 'COM_AIBOOST_IMPORT_OTHER_CMS_EXTENSION',
}

export default {
  name: 'ImportOtherCmsRows',
  props: {
    head: { type: String, required: true },
    cms: { type: String, required: true },
    rows: { type: Array, required: true },
    open: { type: Boolean, default: false },
  },
  setup(props) {
    function reason(row) {
      return REASONS[row.reason] ? abT(REASONS[row.reason], { cms: props.cms, count: row.count, id: row.item }) : ''
    }
    return { reason }
  },
}
</script>
