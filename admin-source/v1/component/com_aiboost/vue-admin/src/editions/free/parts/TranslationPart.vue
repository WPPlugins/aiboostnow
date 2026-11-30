<template></template>

<script>
export default {
  name: 'TranslationPart',
  props: {
    fieldKey: { type: String, required: true },
    fieldType: { type: String, default: 'text' },
    grow: { type: Boolean, default: false },
  },
}
</script>
