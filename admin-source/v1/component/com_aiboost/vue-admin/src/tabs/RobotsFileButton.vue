<template>
  <button type="button" class="ab-btn ab-btn--sm ab-btn--default" @click="open = true">
    {{ abT('COM_AIBOOST_CRAWLERS_ROBOTS_PREVIEW_BTN') }}
  </button>
  <Teleport to=".ab-root">
    <RobotsFileModal v-if="open" @close="open = false" />
  </Teleport>
</template>

<script>
import RobotsFileModal from './RobotsFileModal.vue'
import { t as abT } from '../i18n.js'

export default {
  name: 'RobotsFileButton',
  components: { RobotsFileModal },
  data() { return { open: false } },
  methods: { abT },
}
</script>
