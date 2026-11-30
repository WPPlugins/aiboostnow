<template>
  <div v-if="tokens.length" class="ab-tokenchips">
    <span class="ab-tokenchips__lead">{{ abT('COM_AIBOOST_TOKENCHIPS_INSERT') }}</span>
    <button
      v-for="t in tokens" :key="t.name"
      type="button" class="ab-tokenchip"
      :title="t.help"
      @click="insert(t.token)"
    >{{ t.token }}</button>
  </div>
</template>

<script>
import { tokenHelp, insertToken } from '../templateTokens.js'
import { t as abT } from '../i18n.js'

export default {
  name: 'TokenChips',

  props: {
    field: { type: String, required: true },
    modelValue: { type: String, default: '' },
  },

  emits: ['update:modelValue'],

  computed: {
    tokens() {
      const help = tokenHelp(this.field)
      return Object.keys(help).map(name => ({ name, token: '{' + name + '}', help: abT(help[name]) }))
    },
  },

  methods: {
    control() {
      const wrap = this.$el && this.$el.closest ? this.$el.closest('.ab-trans-row, .ab-field') : null
      const local = wrap ? wrap.querySelector('input.ab-input, textarea.ab-input') : null
      if (local) return local
      if (wrap && wrap.classList.contains('ab-trans-row')) return null
      return document.querySelector('[data-ab-field="' + this.field + '"]')
    },

    insert(token) {
      const el = this.control()
      const start = el ? el.selectionStart : null
      const end = el ? el.selectionEnd : null
      const next = insertToken(this.modelValue, token, start, end)

      this.$emit('update:modelValue', next.value)

      if (!el) return
      this.$nextTick(() => {
        el.focus()
        if (typeof el.setSelectionRange === 'function') {
          el.setSelectionRange(next.caret, next.caret)
        }
      })
    },
  },
}
</script>
