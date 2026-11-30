<template>
  <div
    class="ab-field"
    :class="{ 'is-inactive': !active, 'is-invalid': !valid }"
    :data-ab-field="field.type === 'toggle' ? null : field.key"
  >
    <label v-if="field.type !== 'toggle'" class="ab-label" :for="domId">{{ label }}<HintButton
      v-if="hint" :text="hint" :id-base="field.key" /></label>

    <ToggleRow
      v-if="field.type === 'toggle'"
      :inert="!active || null"
      :model-value="value"
      :field="field.key"
      :label="label"
      :help="help"
      @update:model-value="emitValue"
    />

    <select
      v-else-if="field.type === 'select'"
      :id="domId"
      :inert="!active || null"
      class="ab-select"
      :class="controlClass"
      :value="value"
      @change="emitValue($event.target.value)"
    >
      <option v-for="opt in options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
    </select>

    <textarea
      v-else-if="field.type === 'textarea'"
      :id="domId"
      :inert="!active || null"
      class="ab-textarea"
      :class="controlClass"
      rows="3"
      :value="value"
      :placeholder="placeholder"
      @input="emitValue($event.target.value)"
    ></textarea>

    <RepeatField
      v-else-if="field.type === 'repeat'"
      :inert="!active || null"
      :label="label"
      :input-id="domId"
      :field="field"
      :placeholder="placeholder"
      :model-value="value"
      @update:model-value="emitValue"
    />

    <input
      v-else-if="field.type === 'number'"
      :id="domId"
      :inert="!active || null"
      type="number"
      min="0"
      class="ab-input ab-input--narrow"
      :value="value"
      :placeholder="placeholder"
      @input="emitValue($event.target.value)"
    >

    <PickerField
      v-else-if="field.type === 'picker'"
      :inert="!active || null"
      :input-id="domId"
      :field="field"
      :model-value="value"
      :disabled="!active"
      @update:model-value="emitValue"
    />

    <JsonField
      v-else-if="field.type === 'json'"
      :inert="!active || null"
      :input-id="domId"
      :field="field"
      :model-value="value"
      @update:model-value="emitValue"
    />

    <MediaPicker
      v-else-if="field.type === 'media'"
      :inert="!active || null"
      :input-id="domId"
      :model-value="value"
      :field-key="field.key"
      :label="label"
      :placeholder="placeholder"
      @update:model-value="emitValue"
    />

    <input
      v-else
      :id="domId"
      :inert="!active || null"
      :type="field.type === 'url' ? 'url' : 'text'"
      class="ab-input"
      :class="controlClass"
      :value="value"
      :placeholder="placeholder"
      @input="emitValue($event.target.value)"
    >

    <BoxRule v-if="field.type !== 'toggle'" :field="field.key" />
    <p v-if="help && field.type !== 'toggle'" class="ab-help">{{ help }}</p>
  </div>
</template>

<script>
import PickerField from './PickerField.vue'
import RepeatField from './RepeatField.vue'
import MediaPicker from './MediaPicker.vue'
import JsonField from './JsonField.vue'
import HintButton from './HintButton.vue'
import BoxRule from './BoxRule.vue'
import { t } from '../i18n.js'
import { isJsonValueValid, placeholderFor } from '../screenState.js'

export default {
  name: 'ManifestField',
  components: { PickerField, RepeatField, MediaPicker, JsonField, HintButton, BoxRule },
  props: {
    field: { type: Object, required: true },
    modelValue: { type: [String, Array], default: '' },
    active: { type: Boolean, default: true },
    // face only, never a width — ab-components.css owns the ladder
    controlClass: { type: String, default: '' },
  },
  emits: ['update:modelValue'],
  computed: {
    domId() { return 'ab-f-' + this.field.key },
    value() { return this.modelValue },
    placeholder() { return placeholderFor(this.field) },
    valid() { return this.field.type !== 'json' || isJsonValueValid(this.modelValue) },
    label() { return t(this.field.labelKey) },
    help() {
      if (this.hint) return ''
      return this.field.descriptionKey ? t(this.field.descriptionKey) : ''
    },
    hint() { return this.field.hintKey ? t(this.field.hintKey) : '' },
    options() {
      return Object.entries(this.field.options || {}).map(([value, key]) => ({ value, label: t(key) }))
    },
  },
  methods: {
    emitValue(next) { this.$emit('update:modelValue', next) },
  },
}
</script>
