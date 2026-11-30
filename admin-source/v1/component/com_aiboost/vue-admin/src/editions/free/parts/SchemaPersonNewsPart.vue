<template></template>

<script>
export default {
  name: 'SchemaPersonNewsPart',
  props: {
    s: { type: Object, required: true },
    businessSectionNumbers: { type: Object, default: () => ({}) },
  },
}
</script>
