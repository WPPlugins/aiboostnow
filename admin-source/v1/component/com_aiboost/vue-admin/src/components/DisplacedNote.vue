<template>
  <p v-if="text" class="ab-help ab-mt-2" :data-ab-displaced="field">
    <AbIcon name="info" aria-hidden="true" /> {{ text }}
  </p>
</template>

<script>
import { t } from '../i18n.js'
import { displacementNoteKey } from '../screenManifest.js'

export default {
  name: 'DisplacedNote',
  props: {
    field: { type: String, required: true },
  },
  computed: {
    text() {
      const key = displacementNoteKey(this.field)
      return key ? t(key) : ''
    },
  },
}
</script>
