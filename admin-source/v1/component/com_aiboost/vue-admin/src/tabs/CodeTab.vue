<template>
  <div class="ab-settings-tab ab-screen">

    <CodeSettingsPart :s="s" />
  </div>
</template>

<script>
import CodeSettingsPart from '#edition/parts/CodeSettingsPart.vue'

export default {
  name: 'CodeTab',
  components: { CodeSettingsPart },
  props: {
    s: { type: Object, required: true },
  },

  methods: {
    openSubTab() {},
  },
}
</script>
