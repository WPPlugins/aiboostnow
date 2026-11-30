<template></template>

<script>
export default {
  name: 'SchemaExpertisePart',
  props: {
    s: { type: Object, required: true },
    businessSectionNumbers: { type: Object, default: () => ({}) },
  },
}
</script>
