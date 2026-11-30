<template>
  <div>
    <textarea
      :id="inputId || null"
      class="ab-textarea ab-textarea--code"
      rows="5"
      spellcheck="false"
      :value="modelValue"
      :placeholder="placeholder"
      @input="$emit('update:modelValue', $event.target.value)"
    ></textarea>
    <p v-if="!valid" class="ab-error" role="alert">{{ abT('COM_AIBOOST_JSON_INVALID') }}</p>
  </div>
</template>

<script>
import { t } from '../i18n.js'
import { isJsonValueValid } from '../screenState.js'

export default {
  name: 'JsonField',
  props: {
    inputId: { type: String, default: '' },
    field: { type: Object, required: true },
    modelValue: { type: String, default: '' },
  },
  emits: ['update:modelValue'],
  computed: {
    valid() { return isJsonValueValid(this.modelValue) },
    placeholder() { return this.field.default === '[]' ? '[]' : '{}' },
  },
  methods: { abT: t },
}
</script>
