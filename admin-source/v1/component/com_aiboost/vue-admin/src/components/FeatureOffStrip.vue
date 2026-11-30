<template>
  <div class="ab-alert ab-alert--info ab-alert--compact ab-mb-4" :data-ab-feature-off="field">
    <span class="ab-alert__icon" aria-hidden="true"><AbIcon name="info" /></span>
    <div class="ab-alert__body ab-fs-xs">
      <TransText :text="abT(textKey)">
        <template #where><button type="button" class="ab-link ab-link-btn"
          @click="openSwitch">{{ where }}</button></template>
      </TransText>
    </div>
  </div>
</template>

<script>
import { scrollToAnchor } from '../sectionAnchors.js'

export default {
  name: 'FeatureOffStrip',
  props: {
    field: { type: String, required: true },
    textKey: { type: String, required: true },
    where: { type: String, required: true },
    anchor: { type: String, required: true },
  },
  methods: {
    openSwitch() {
      scrollToAnchor(this.anchor)
    },
  },
}
</script>
