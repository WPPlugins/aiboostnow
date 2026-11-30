<template>
  <p v-if="report.leftOut && report.leftOut.count" class="ab-alert ab-alert--info" role="status">{{ abT('COM_AIBOOST_IMPORT_LEFT_OUT') }}</p>
</template>

<script>
export default {
  name: 'ImportLeftOutPart',
  props: {
    report: { type: Object, required: true },
  },
}
</script>
