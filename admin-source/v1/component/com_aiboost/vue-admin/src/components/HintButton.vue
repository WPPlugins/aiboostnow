<template>
  <span class="ab-hint" :class="{ 'is-open': open }">
    <button
      ref="btn"
      type="button"
      class="ab-hint__btn"
      :id="btnId"
      :aria-expanded="open ? 'true' : 'false'"
      :aria-controls="tipId"
      :aria-label="abT('COM_AIBOOST_HINT_OPEN')"
      @click.stop="onClick"
      @pointerenter="onHover($event, true)"
      @pointerleave="onHover($event, false)"
      @focus="onFocus"
      @blur="onBlur"
    >?</button>
    <span
      ref="tip"
      :id="tipId"
      class="ab-hint__tip"
      role="note"
      :style="{ '--ab-hint-x': placed.x, '--ab-hint-top': placed.top, '--ab-hint-bottom': placed.bottom, '--ab-hint-max': placed.max }"
    >{{ text }}</span>
  </span>
</template>

<script>
import { t as abT } from '../i18n.js'
import { placeHint } from '../hintPlacement.js'

const HOVERING_POINTERS = ['mouse', 'pen']

export default {
  name: 'HintButton',

  props: {
    text: { type: String, required: true },
    idBase: { type: String, required: true },
  },

  data() {
    return {
      hovered: false,
      pinned: false,
      focusedByKeyboard: false,
      escaping: false,
      placed: { x: '', top: '', bottom: '', max: '' },
    }
  },

  computed: {
    btnId() { return 'ab-hint-b-' + this.idBase },
    tipId() { return 'ab-hint-t-' + this.idBase },
    open() { return this.hovered || this.pinned || this.focusedByKeyboard },
  },

  watch: {
    open(isOpen) {
      if (!isOpen) return
      this.place()
      this.$nextTick(() => this.place())
    },
  },

  methods: {
    abT,

    place() {
      const label = this.$el.closest('.ab-label')
      const column = this.$el.closest('.ab-section__body') || this.$el.closest('.ab-field')
      if (!label || !column) return

      const tip = this.$refs.tip
      this.placed = placeHint(
        label.getBoundingClientRect(),
        column.getBoundingClientRect(),
        { width: window.innerWidth, height: window.innerHeight },
        this.open && tip ? tip.getBoundingClientRect() : { width: 0, height: 0 },
      )
    },

    onClick() {
      this.pinned = !this.pinned
    },

    onHover(e, isIn) {
      if (!e || HOVERING_POINTERS.indexOf(e.pointerType) === -1) return
      this.hovered = isIn
    },

    onFocus(e) {
      if (this.escaping) return
      try {
        this.focusedByKeyboard = !!(e.target && e.target.matches(':focus-visible'))
      } catch (err) {
        this.focusedByKeyboard = false
      }
    },

    onBlur() {
      this.focusedByKeyboard = false
      this.pinned = false
    },

    close() {
      this.hovered = false
      this.pinned = false
      this.focusedByKeyboard = false
    },

    onDocClick(e) {
      if (!this.open) return
      if (this.$el && this.$el.contains(e.target)) return
      this.close()
    },

    onKey(e) {
      if (e.key === 'Escape' && this.open) {
        this.close()
        if (this.$refs.btn) {
          this.escaping = true
          this.$refs.btn.focus()
          this.escaping = false
        }
      }
    },

    onViewportChange() {
      if (this.open) this.place()
    },
  },

  mounted() {
    document.addEventListener('click', this.onDocClick)
    document.addEventListener('keydown', this.onKey)
    window.addEventListener('scroll', this.onViewportChange, true)
    window.addEventListener('resize', this.onViewportChange)
  },
  beforeUnmount() {
    document.removeEventListener('click', this.onDocClick)
    document.removeEventListener('keydown', this.onKey)
    window.removeEventListener('scroll', this.onViewportChange, true)
    window.removeEventListener('resize', this.onViewportChange)
  },
}
</script>
