<template>
  <div class="ab-pagehead">
    <div class="ab-pagehead__row">
      <h2>{{ title }}</h2>
      <div v-if="$slots.default" class="ab-pagehead__acts">
        <slot />
      </div>
    </div>
  </div>

  <CriticalBar />
</template>

<script>
import CriticalBar from './CriticalBar.vue'

export default {
  name: 'PageHeader',
  components: { CriticalBar },
  props: {
    title: { type: String, required: true },
  },
}
</script>
