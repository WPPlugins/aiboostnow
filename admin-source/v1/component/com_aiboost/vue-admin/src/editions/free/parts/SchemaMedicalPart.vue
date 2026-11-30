<template></template>

<script>
export default {
  name: 'SchemaMedicalPart',
  props: {
    s: { type: Object, required: true },
    businessSectionNumbers: { type: Object, default: () => ({}) },
  },
}
</script>
