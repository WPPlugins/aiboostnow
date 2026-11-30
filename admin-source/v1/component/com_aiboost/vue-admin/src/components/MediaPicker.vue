<template>
  <div class="ab-media-picker">
    <div v-if="hasNativeField && !library" ref="nativeHost" class="ab-media-picker__native-hidden" inert></div>

    <div
      v-if="!compact"
      class="ab-media-picker__preview"
      :class="[
        { 'has-image': modelValue && !previewError },
        'ab-media-picker__preview--bg-' + bgMode
      ]"
      :role="hasNativeField ? 'button' : null"
      :tabindex="hasNativeField ? 0 : null"
      :title="!hasNativeField
        ? null
        : modelValue
          ? abT('COM_AIBOOST_MEDIA_CHANGE')
          : abT('COM_AIBOOST_MEDIA_CHOOSE')"
      @click="triggerSelect"
      @keydown.enter.prevent="triggerSelect"
      @keydown.space.prevent="triggerSelect"
    >
      <img v-if="modelValue && !previewError" :src="previewSrc" :alt="label || abT('COM_AIBOOST_MEDIA_PREVIEW_ALT')" @error="onPreviewError" @load="previewError = false">
      <div v-if="modelValue && !previewError" class="ab-media-picker__bg-toggle" role="group" :aria-label="abT('COM_AIBOOST_MEDIA_BG_GROUP')">
        <button
          type="button"
          :class="['ab-media-picker__bg-btn', { 'is-active': bgMode === 'light' }]"
          @click.stop="bgMode = 'light'"
          :title="abT('COM_AIBOOST_MEDIA_BG_LIGHT')"
        >{{ abT('COM_AIBOOST_MEDIA_BG_LIGHT_SHORT') }}</button>
        <button
          type="button"
          :class="['ab-media-picker__bg-btn', { 'is-active': bgMode === 'dark' }]"
          @click.stop="bgMode = 'dark'"
          :title="abT('COM_AIBOOST_MEDIA_BG_DARK')"
        >{{ abT('COM_AIBOOST_MEDIA_BG_DARK_SHORT') }}</button>
      </div>
      <button
        v-if="modelValue"
        type="button"
        class="ab-media-picker__clear"
        :title="label
          ? abT('COM_AIBOOST_MEDIA_REMOVE_NAMED', { label })
          : abT('COM_AIBOOST_MEDIA_REMOVE')"
        :aria-label="abT('COM_AIBOOST_MEDIA_REMOVE')"
        @click.stop="clearImage"
      >
        <AbIcon name="close" />
      </button>
      <div v-else class="ab-media-picker__placeholder">
        <span class="ab-media-picker__placeholder-text">{{ abT(hasNativeField ? 'COM_AIBOOST_MEDIA_EMPTY' : 'COM_AIBOOST_MEDIA_EMPTY_PASTE') }}</span>
      </div>
      <div v-if="modelValue && previewError" class="ab-media-picker__placeholder ab-media-picker__placeholder--faded">
        <span class="ab-media-picker__placeholder-text ab-text-muted">{{ abT('COM_AIBOOST_MEDIA_NOT_FOUND') }}</span>
      </div>
      <slot name="overlay"></slot>
    </div>

    <div class="ab-media-picker__input-row">
      <input
        :id="inputId || null"
        :value="modelValue"
        @input="onUrlInput($event.target.value)"
        type="url"
        class="ab-input"
        :placeholder="placeholder || abT('COM_AIBOOST_MEDIA_URL_PLACEHOLDER')"
      >
      <button
        v-if="hasNativeField"
        type="button"
        class="ab-btn ab-btn--default ab-media-picker__select-btn"
        @click="triggerSelect"
        :title="abT('COM_AIBOOST_MEDIA_OPEN_MANAGER')"
      >
        <!-- ⛔ A FOLDER GLYPH WAS HERE AND NEVER DREW. Same cause as the cross above: filled
             SVG against a stroke-only reset. It kept its box, though, so it pushed the label off
             centre — which is exactly what Bojan saw and correctly guessed the cause of
             (*"možda fali ikonica"*). `AbIcon`'s set has no folder and none was invented for
             this; the button reads better with a centred label than with a decoration. -->
        {{ abT('COM_AIBOOST_MEDIA_SELECT') }}
      </button>
    </div>

  </div>
</template>

<script>
import AbIcon from './AbIcon.vue'
import { isWordPress } from '../cms.js'

export default {
  name: 'MediaPicker',
  components: { AbIcon },
  props: {
    inputId: { type: String, default: '' },
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    label: { type: String, default: '' },
    compact: { type: Boolean, default: false },
    fieldKey: { type: String, default: '' },
  },
  emits: ['update:modelValue'],
  data() {
    return {
      previewError: false,
      bgMode: 'light',
      hasNativeField: false,
      library: false,
    }
  },
  computed: {
    previewSrc() {
      return this.normalizeMediaUrl(this.modelValue)
    },
  },
  watch: {
    modelValue(v) {
      this.previewError = false
      if (this._nativeInput && this._nativeInput.value !== (v || '')) {
        this._nativeInput.value = v || ''
      }
    },
  },
  mounted() {
    if (isWordPress()) this.mountLibrary()
    else this.mountNativeField()
  },
  beforeUnmount() {
    this.stopNativeSync()
    if (this._nativeInput && this._onNativeChange) {
      this._nativeInput.removeEventListener('change', this._onNativeChange)
      this._nativeInput.removeEventListener('input', this._onNativeChange)
    }
  },
  methods: {
    mountLibrary() {
      this.library = Boolean(typeof window !== 'undefined' && window.wp && window.wp.media)
      this.hasNativeField = this.library
    },

    openLibrary() {
      if (!this._frame) {
        this._frame = window.wp.media({
          title: this.abT('COM_AIBOOST_MEDIA_OPEN_MANAGER'),
          button: { text: this.abT('COM_AIBOOST_MEDIA_SELECT') },
          library: { type: 'image' },
          multiple: false,
        })
        this._frame.on('select', () => this.chooseFromLibrary())
      }
      this._frame.open()
    },

    chooseFromLibrary() {
      const chosen = this._frame.state().get('selection').first()
      const address = chosen ? String(chosen.get('url') || '') : ''
      if (address === '' || address === this.modelValue) return
      this.$emit('update:modelValue', address)
      this.previewError = false
    },

    mountNativeField() {
      const map = (typeof window !== 'undefined' && window.aiBoostBootstrap && window.aiBoostBootstrap.mediaFields) || {}
      const markup = this.fieldKey ? map[this.fieldKey] : ''
      if (!markup) {
        this.hasNativeField = false
        return
      }
      this.hasNativeField = true
      this.$nextTick(() => {
        const host = this.$refs.nativeHost
        if (!host) return
        host.innerHTML = markup
        const input = host.querySelector('.field-media-input') || host.querySelector('input[type="text"], input[type="url"]')
        if (!input) return
        this._nativeInput = input
        if (input.value !== (this.modelValue || '')) {
          input.value = this.modelValue || ''
        }
        this._onNativeChange = () => this.syncFromNative()
        input.addEventListener('change', this._onNativeChange)
        input.addEventListener('input', this._onNativeChange)
      })
    },

    normalizeMediaUrl(v) {
      v = (v || '').trim()
      if (!v) return ''
      if (/^[a-z][a-z0-9+.-]*:/i.test(v) || v.startsWith('//')) return v
      if (v.startsWith('/')) return v
      return '/' + v.replace(/^\.?\//, '')
    },

    syncFromNative() {
      if (!this._nativeInput) return
      const v = this.normalizeMediaUrl(this._nativeInput.value)
      if (v !== (this.modelValue || '')) {
        this.$emit('update:modelValue', v)
        this.previewError = false
      }
    },

    triggerSelect() {
      if (this.library) {
        this.openLibrary()
        return
      }
      const host = this.$refs.nativeHost
      const btn = host && (host.querySelector('.button-select') || host.querySelector('button'))
      if (!btn) return
      btn.click()
      this.startNativeSync()
    },

    startNativeSync() {
      this.stopNativeSync()
      let ticks = 0
      this._syncTimer = window.setInterval(() => {
        ticks++
        if (!this._nativeInput) { this.stopNativeSync(); return }
        const v = this.normalizeMediaUrl(this._nativeInput.value)
        if (v !== (this.modelValue || '')) {
          this.$emit('update:modelValue', v)
          this.previewError = false
          this.stopNativeSync()
          return
        }
        if (ticks > 600) this.stopNativeSync()
      }, 300)
    },

    stopNativeSync() {
      if (this._syncTimer) {
        window.clearInterval(this._syncTimer)
        this._syncTimer = null
      }
    },

    onUrlInput(v) {
      this.$emit('update:modelValue', v)
    },

    onPreviewError() {
      this.previewError = true
    },

    clearImage() {
      this.$emit('update:modelValue', '')
      if (this._nativeInput) this._nativeInput.value = ''
      this.previewError = false
    },
  },
}
</script>

<style>
.ab-media-picker {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.ab-media-picker__native-hidden {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0 0 0 0);
  clip-path: inset(50%);
  white-space: nowrap;
  border: 0;
}
@media (min-width: 681px) { .ab-media-picker__input-row { max-width: var(--ab-field-width); } }
.ab-field-grid .ab-media-picker__preview,
.ab-field-grid .ab-media-picker__input-row,
.ab-field-cols .ab-media-picker__preview,
.ab-field-cols .ab-media-picker__input-row { max-width: none; }

.ab-media-picker__input-row {
  display: flex;
  gap: 8px;
  align-items: stretch;
  flex-wrap: wrap;
}
.ab-media-picker__input-row .ab-input {
  flex: 1 1 240px;
  min-width: min(100%, 15rem);
}
.ab-media-picker__select-btn {
  flex: 0 0 auto;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  white-space: nowrap;
}
.ab-media-picker__placeholder--faded {
  opacity: .6;
}
.ab-media-picker__preview {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  max-width: 22rem;
  min-height: 110px;
  padding: 12px;
  border: 2px dashed var(--ab-border-strong);
  border-radius: 8px;
  background: var(--ab-bg-elev);
  transition: border-color .2s ease, background-color .2s ease;
  cursor: pointer;
}
.ab-media-picker__preview:not([role]) {
  cursor: default;
}
.ab-media-picker__preview:focus-visible {
  outline: 2px solid var(--ab-primary);
  outline-offset: 2px;
}
.ab-media-picker__preview.has-image {
  padding-top: 42px;
  background-image: linear-gradient(var(--ab-border), var(--ab-border));
  background-repeat: no-repeat;
  background-position: 0 41px;
  background-size: 100% 1px;
  border-style: solid;
  border-color: var(--ab-border);
  background: var(--ab-bg);
}
.ab-media-picker__preview--bg-light.has-image {
  background: var(--ab-text-on-primary);
  border-color: var(--ab-border-strong);
}
.ab-media-picker__preview--bg-dark.has-image {
  background: var(--ab-canvas-dark);
  border-color: var(--ab-border-strong);
}
.ab-media-picker__preview img {
  max-height: 140px;
  max-width: 100%;
  border-radius: 4px;
  object-fit: contain;
}
.ab-media-picker__bg-toggle {
  position: absolute;
  top: 6px;
  left: 6px;
  display: inline-flex;
  gap: 2px;
  padding: 2px;
  background: color-mix(in srgb, var(--ab-canvas-dark) 88%, transparent);
  border-radius: 999px;
  backdrop-filter: blur(4px);
}
.ab-media-picker__bg-btn {
  height: 24px;
  padding: 0 .5rem;
  font-family: var(--ab-font-mono);
  font-size: .68rem;
  font-weight: 700;
  letter-spacing: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: transparent;
  color: color-mix(in srgb, var(--ab-text-on-primary) 88%, transparent);
  border: 0;
  border-radius: 999px;
  cursor: pointer;
  transition: background .12s ease, color .12s ease;
}
.ab-media-picker__bg-btn:hover {
  color: var(--ab-text-on-primary);
  background: color-mix(in srgb, var(--ab-text-on-primary) 12%, transparent);
}
.ab-media-picker__bg-btn.is-active {
  background: color-mix(in srgb, var(--ab-text-on-primary) 92%, transparent);
  color: var(--ab-canvas-dark);
}
.ab-media-picker__bg-btn:focus-visible {
  outline: 2px solid var(--ab-text-on-primary);
  outline-offset: 1px;
}
.ab-media-picker__clear {
  position: absolute;
  top: 6px;
  right: 6px;
  width: 28px;
  height: 28px;
  padding: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: var(--ab-danger);
  color: var(--ab-text-on-primary);
  border: 0;
  border-radius: 50%;
  cursor: pointer;
  box-shadow: var(--ab-shadow-md);
  transition: background .15s ease, transform .15s ease;
}
.ab-media-picker__clear:hover {
  background: var(--ab-danger-hover);
  transform: scale(1.08);
}
.ab-media-picker__clear:focus-visible {
  outline: 2px solid var(--ab-text-on-primary);
  outline-offset: 2px;
}
.ab-media-picker__placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  color: var(--ab-text-muted);
  font-size: .82rem;
  text-align: center;
}
.ab-media-picker__placeholder-text { opacity: .85; }
</style>
