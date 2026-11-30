<template></template>

<script>
export default {
  name: 'SchemaServicesPart',
  props: {
    s: { type: Object, required: true },
    businessSectionNumbers: { type: Object, default: () => ({}) },
  },
}
</script>
