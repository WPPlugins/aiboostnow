<template>
  <SearchPicker
    v-model="query"
    :results="results"
    :selected="chips"
    :loading="loading"
    :error="error"
    :disabled="disabled"
    :input-id="inputId"
    :placeholder="abT('COM_AIBOOST_PICKER_PLACEHOLDER')"
    :hint="hint"
    :empty-text="abT('COM_AIBOOST_PICKER_EMPTY')"
    :toggle-label="abT('COM_AIBOOST_PICKER_TOGGLE')"
    :remove-label="abT('COM_AIBOOST_PICKER_REMOVE')"
    :unresolved-text="unresolvedText"
    option-key="id"
    @search="search"
    @pick="add"
    @remove="remove"
  >
    <template #option="{ item }">
      <span class="ab-picker__option-title">{{ item.title }}</span>
      <span v-if="item.meta" class="ab-picker__option-meta">{{ item.meta }}</span>
    </template>
  </SearchPicker>
</template>

<script>
import SearchPicker from './SearchPicker.vue'
import { pickerSearch, pickerTitles } from '../api.js'
import { t } from '../i18n.js'

export default {
  name: 'PickerField',
  components: { SearchPicker },
  props: {
    inputId: { type: String, default: '' },
    field: { type: Object, required: true },
    modelValue: { type: [String, Array], default: () => [] },
    disabled: { type: Boolean, default: false },
  },
  emits: ['update:modelValue'],
  data() {
    return { query: '', results: [], loading: false, error: '', titles: {}, lookupFailed: false }
  },
  computed: {
    ids() {
      const raw = this.modelValue
      const list = Array.isArray(raw) ? raw : String(raw || '').split(',')
      return list.map((v) => String(v).trim()).filter((v) => v !== '')
    },
    unresolvedText() {
      return this.lookupFailed ? '' : t('COM_AIBOOST_PICKER_UNRESOLVED')
    },
    chips() {
      return this.ids.map((id) => ({ id, title: this.titles[id] || '' }))
    },
    hint() {
      if (this.loading) return ''
      return this.results.length ? '' : t('COM_AIBOOST_PICKER_NO_MATCHES')
    },
  },
  watch: {
    ids: {
      immediate: true,
      handler(ids) { this.resolve(ids) },
    },
  },
  methods: {
    async resolve(ids) {
      const missing = ids.filter((id) => !(id in this.titles))
      if (!missing.length) return
      try {
        for (const row of await pickerTitles(this.field.picks, missing)) {
          this.titles[String(row.id)] = row.title
        }
        for (const id of missing) {
          if (!(id in this.titles)) this.titles[id] = ''
        }
        this.lookupFailed = false
      } catch (e) {
        this.lookupFailed = true
        this.error = e.message
      }
    },
    async search(term) {
      this.loading = true
      this.error = ''
      try {
        this.results = await pickerSearch(this.field.picks, term)
      } catch (e) {
        this.results = []
        this.error = e.message
      } finally {
        this.loading = false
      }
    },
    add(item) {
      const id = String(item.id)
      this.titles[id] = item.title
      if (this.ids.includes(id)) return
      this.query = ''
      this.$emit('update:modelValue', this.ids.concat([id]))
    },
    remove(item) {
      const id = String(item.id)
      this.$emit('update:modelValue', this.ids.filter((v) => v !== id))
    },
  },
}
</script>
