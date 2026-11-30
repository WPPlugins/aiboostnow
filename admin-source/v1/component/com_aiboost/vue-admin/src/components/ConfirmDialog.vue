<template>
  <AbDialog
    icon="warn" :title="title" :close-label="cancelLabel" :wide="!!extraLabel"
    @close="$emit('cancel')"
  >
    <template #body>{{ message }}</template>
    <template #foot>
      <button type="button" class="ab-btn ab-btn--ghost push" @click="$emit('cancel')">
        {{ cancelLabel }}
      </button>
      <button
        v-if="extraLabel" type="button" class="ab-btn ab-btn--default"
        @click="$emit('extra')"
      >
        {{ extraLabel }}
      </button>
      <button type="button" class="ab-btn ab-btn--primary" ref="confirmBtn" @click="$emit('confirm')">
        {{ confirmLabel }}
      </button>
    </template>
  </AbDialog>
</template>

<script>
import AbDialog from './AbDialog.vue'
import { t } from '../i18n.js'

export default {
  name: 'ConfirmDialog',
  components: { AbDialog },
  props: {
    title:        { type: String, default: () => t('COM_AIBOOST_CONFIRM_TITLE') },
    message:      { type: String, default: '' },
    confirmLabel: { type: String, default: () => t('COM_AIBOOST_CONFIRM_OK') },
    cancelLabel:  { type: String, default: () => t('COM_AIBOOST_CONFIRM_CANCEL') },
    extraLabel:   { type: String, default: '' },
  },
  emits: ['confirm', 'cancel', 'extra'],
  mounted() {
    this.$nextTick(() => { try { this.$refs.confirmBtn && this.$refs.confirmBtn.focus() } catch (e) { } })
  },
}
</script>
