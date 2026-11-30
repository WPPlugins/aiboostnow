<template></template>

<script>
export default {
  name: 'SchemaVenuePart',
  props: {
    s: { type: Object, required: true },
    businessSectionNumbers: { type: Object, default: () => ({}) },
  },
}
</script>
