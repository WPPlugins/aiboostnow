<template>
  <div class="ab-picker" :class="{ 'is-open': open }">
    <ul v-if="selected.length" class="ab-chipset" :class="{ 'is-disabled': disabled, 'is-single': single }">
      <li v-for="item in selected" :key="item.id" class="ab-chip" :class="{ 'is-unresolved': !item.title }">
        <span class="ab-chip__label">{{ item.title || chipUnresolvedLabel(item) }}</span>
        <span v-if="!item.title && unresolvedText" class="ab-chip__meta">{{ unresolvedText }}</span>
        <button
          type="button"
          class="ab-chip__remove"
          :disabled="disabled"
          :aria-label="removeLabel + ' ' + (item.title || chipUnresolvedLabel(item))"
          @click="$emit('remove', item)"
        >
          <AbIcon name="close" :size="12" />
        </button>
      </li>
    </ul>
    <p v-else-if="emptyText" class="ab-help ab-mb-1">{{ emptyText }}</p>

    <div class="ab-picker__control">
      <input
        ref="input"
        :id="inputId || null"
        type="text"
        class="ab-input ab-picker__input"
        role="combobox"
        aria-autocomplete="list"
        :aria-expanded="open ? 'true' : 'false'"
        :aria-controls="listId"
        :placeholder="placeholder"
        :disabled="disabled"
        :value="modelValue"
        @input="onInput"
        @focus="onFocus"
        @blur="onBlur"
        @keydown.down.prevent="openList(true)"
        @keydown.esc.prevent="close"
      >
      <button
        type="button"
        class="ab-picker__toggle"
        :class="{ 'is-open': open }"
        :aria-label="toggleLabel"
        :aria-expanded="open ? 'true' : 'false'"
        :aria-controls="listId"
        :disabled="disabled"
        @mousedown.prevent
        @click="toggle"
      >
        <AbIcon name="chevron" :size="14" />
      </button>
      <span v-if="loading" class="ab-picker__busy ab-spinner ab-spinner--sm" aria-hidden="true"></span>
    </div>

    <ul v-if="open && results.length" :id="listId" class="ab-picker__list" role="listbox">
      <li
        v-for="(item, i) in results"
        :key="itemKey(item, i)"
        role="option"
        :aria-selected="false"
        class="ab-picker__option"
        @mousedown.prevent="pick(item)"
      >
        <slot name="option" :item="item" :index="i">{{ item }}</slot>
      </li>
    </ul>

    <p v-if="error" class="ab-help ab-mt-1 ab-text-danger">{{ error }}</p>
    <p v-else-if="open && hint" class="ab-help ab-mt-1">{{ hint }}</p>
  </div>
</template>

<script>
let uid = 0

export default {
  name: 'SearchPicker',
  props: {
    modelValue: { type: String, default: '' },
    results: { type: Array, default: () => [] },
    placeholder: { type: String, default: '' },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    inputId: { type: String, default: '' },
    toggleLabel: { type: String, default: '' },
    debounce: { type: Number, default: 250 },
    optionKey: { type: [String, Function], default: '' },

    selected: { type: Array, default: () => [] },
    emptyText: { type: String, default: '' },
    removeLabel: { type: String, default: '' },
    unresolvedText: { type: String, default: '' },
    unresolvedLabel: { type: String, default: '#{id}' },

    single: { type: Boolean, default: false },
  },
  emits: ['update:modelValue', 'search', 'pick', 'open', 'close', 'remove'],
  data() {
    uid += 1
    return { open: false, listId: 'ab-picker-list-' + uid }
  },
  beforeUnmount() {
    if (this._t) clearTimeout(this._t)
    if (this._blurT) clearTimeout(this._blurT)
  },
  methods: {
    chipUnresolvedLabel(item) {
      return String(this.unresolvedLabel).replace('{id}', String(item.id))
    },
    itemKey(item, i) {
      if (typeof this.optionKey === 'function') return this.optionKey(item, i)
      if (this.optionKey && item && typeof item === 'object') return item[this.optionKey] ?? i
      if (item && typeof item === 'object' && 'id' in item) return item.id
      return i
    },
    onInput(e) {
      this.$emit('update:modelValue', e.target.value)
      this.openList(false)
      if (this._t) clearTimeout(this._t)
      this._t = setTimeout(() => this.$emit('search', e.target.value), this.debounce)
    },
    onFocus() {
      if (!this.open) this.openList(true)
    },
    onBlur() {
      this._blurT = setTimeout(() => this.close(), 150)
    },
    openList(ask) {
      const wasOpen = this.open
      this.open = true
      if (!wasOpen) this.$emit('open')
      if (ask) this.$emit('search', this.modelValue)
    },
    close() {
      if (!this.open) return
      this.open = false
      this.$emit('close')
    },
    toggle() {
      if (this.disabled) return
      if (this.open) { this.close(); return }
      this.$refs.input && this.$refs.input.focus()
      if (!this.open) this.openList(true)
    },
    pick(item) {
      if (this._blurT) clearTimeout(this._blurT)
      this.open = false
      this.$emit('pick', item)
    },
  },
}
</script>
