<template>
  <div class="ab-root-robots">
    <pre class="ab-evidence ab-root-robots__lines">{{ lines }}</pre>
    <button type="button" class="ab-btn ab-btn--default ab-btn--sm" @click="confirmCopy(lines)">
      {{ abT(copied ? 'COM_AIBOOST_COPIED' : 'COM_AIBOOST_SITE_REACH_COPY') }}
    </button>
  </div>
</template>

<script>
import { copiedLabelMixin } from '../copyText.js'
import { t as abT } from '../i18n.js'

export default {
  name: 'RootRobotsLines',
  mixins: [copiedLabelMixin],
  props: {
    lines: { type: String, required: true },
  },
  methods: { abT },
}
</script>

<style scoped>
.ab-root-robots { display: grid; gap: .5rem; justify-items: start; margin-top: .5rem; }
.ab-root-robots__lines { display: block; -webkit-line-clamp: unset; margin: 0; width: 100%; box-sizing: border-box; }
</style>
