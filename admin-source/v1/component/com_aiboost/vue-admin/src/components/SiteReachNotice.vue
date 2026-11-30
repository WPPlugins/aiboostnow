<template>
  <div v-if="notice" class="ab-alert ab-alert--danger ab-alert--block ab-mb-3" role="status" :data-ab-site-reach="notice.key">
    <div class="ab-alert__body">
      <p class="ab-mt-0 ab-mb-0">{{ abT(notice.key) }}</p>
      <RootRobotsLines v-if="notice.lines" :lines="notice.lines" />
    </div>
  </div>
</template>

<script>
import RootRobotsLines from './RootRobotsLines.vue'
import { t as abT } from '../i18n.js'

export default {
  name: 'SiteReachNotice',
  components: { RootRobotsLines },
  props: {
    notice: { type: Object, default: null },
  },
  methods: { abT },
}
</script>
