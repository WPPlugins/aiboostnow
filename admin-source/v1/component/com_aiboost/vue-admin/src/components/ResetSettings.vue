<template>
  <AbDialog
    danger icon="warn" :title="abT(keys.title)" :title-id="titleId"
    :close-label="abT('COM_AIBOOST_CONFIRM_CANCEL')" :close-disabled="state === 'working'"
    @close="onCancel"
  >
    <template #body>
      <template v-if="state !== 'done'">
        <p class="ab-help ab-mt-0">{{ abT(keys.intro) }}</p>

        <template v-if="offerExport">
          <div class="ab-notice ab-mb-2">
            <span class="ab-notice__ico" aria-hidden="true"><AbIcon name="info" /></span>
            <span class="ab-notice__msg">
              <b>{{ abT('COM_AIBOOST_RESET_BACKUP_LEAD') }}</b> {{ abT('COM_AIBOOST_RESET_BACKUP_HELP') }}
            </span>
          </div>
          <div class="ab-row ab-mb-3">
            <button
              type="button" class="ab-btn ab-btn--default"
              :disabled="transfer.exporting" :aria-busy="transfer.exporting" @click="onExport"
            >
              {{ abT('COM_AIBOOST_IMPORT_EXPORT_BTN') }}
            </button>
          </div>
          <div v-if="transfer.exportError" class="ab-alert ab-alert--danger ab-mb-3" role="status">{{ transfer.exportError }}</div>
        </template>

        <p class="ab-mb-2"><b>{{ abT('COM_AIBOOST_RESET_GOES_LEAD') }}</b> {{ abT(keys.goes) }}</p>
        <p v-if="keys.content" class="ab-reset-loss ab-mb-2">{{ abT(keys.content) }}</p>
        <p class="ab-mb-3"><b>{{ abT('COM_AIBOOST_RESET_STAYS_LEAD') }}</b> {{ abT(keys.stays) }}</p>

        <div class="ab-confirmword">
          <label class="ab-label" :for="inputId">{{ abT('COM_AIBOOST_RESET_TYPE', { word }) }}</label>
          <input
            :id="inputId" ref="wordInput" v-model="typed"
            type="text" class="ab-input" autocomplete="off" spellcheck="false"
            :disabled="state === 'working'"
            @keydown.enter.prevent="run"
          />
        </div>

        <div v-if="refused" class="ab-notice ab-mt-3" role="status">
          <span class="ab-notice__ico" aria-hidden="true"><AbIcon name="info" /></span>
          <span class="ab-notice__msg">{{ abT('COM_AIBOOST_RESET_SUPERUSER') }}</span>
        </div>
        <div v-else-if="error" class="ab-alert ab-alert--danger ab-mt-3" role="status">{{ error }}</div>
      </template>

      <div v-else class="ab-alert ab-alert--success" role="status">
        <span class="ab-alert__icon" aria-hidden="true"><AbIcon name="check" /></span>
        <div class="ab-alert__body">
          <b>{{ abT(keys.doneLead) }}</b> {{ abT(keys.done) }}
        </div>
      </div>
    </template>

    <template #foot>
      <button v-if="state !== 'done'" type="button" class="ab-btn ab-btn--ghost push" :disabled="state === 'working'" @click="onCancel">
        {{ abT('COM_AIBOOST_CONFIRM_CANCEL') }}
      </button>
      <button
        v-if="state === 'done'"
        type="button" class="ab-btn ab-btn--primary" @click="reload"
      >{{ abT('COM_AIBOOST_RESET_RELOAD') }}</button>
      <button
        v-else
        type="button" class="ab-btn ab-btn--danger"
        :disabled="!armed || refused || state === 'working'" :aria-busy="state === 'working'" @click="run"
      >
        {{ abT(keys.button) }}
      </button>
    </template>
  </AbDialog>
</template>

<script>
import { computed, onMounted, ref } from 'vue'
import AbDialog from './AbDialog.vue'
import AbIcon from './AbIcon.vue'
import { t as abT } from '../i18n.js'
import { settingsReset, isSuperUserRefusal } from '../api.js'
import { armsReset, scopeOfWord, RESET_SCOPE_OPERATOR } from '../resetSettings.js'
import { transfer, exportConfig } from '../transferState.js'

export default {
  name: 'ResetSettings',
  components: { AbDialog, AbIcon },
  props: {
    /** The word this door asks for — one of the two in `resetSettings.js`. */
    word: { type: String, required: true },
    offerExport: { type: Boolean, default: false },
  },
  emits: ['cancel', 'done'],

  setup(props, { emit }) {
    const typed = ref('')
    const error = ref('')
    const refused = ref(false)
    const state = ref('idle')
    const wordInput = ref(null)
    const inputId = 'ab-reset-word'
    const titleId = 'ab-reset-title'

    const armed = computed(() => armsReset(typed.value, props.word))

    const keys = computed(() => (scopeOfWord(props.word) === RESET_SCOPE_OPERATOR
      ? {
        title: 'COM_AIBOOST_RESET_HARD_TITLE',
        intro: 'COM_AIBOOST_RESET_HARD_INTRO',
        goes: 'COM_AIBOOST_RESET_HARD_GOES',
        content: 'COM_AIBOOST_RESET_HARD_CONTENT',
        stays: 'COM_AIBOOST_RESET_HARD_STAYS',
        button: 'COM_AIBOOST_RESET_HARD_BTN',
        doneLead: 'COM_AIBOOST_RESET_HARD_DONE_LEAD',
        done: 'COM_AIBOOST_RESET_HARD_DONE',
      }
      : {
        title: 'COM_AIBOOST_RESET_TITLE',
        intro: 'COM_AIBOOST_RESET_INTRO',
        goes: 'COM_AIBOOST_RESET_GOES',
        content: '',
        stays: 'COM_AIBOOST_RESET_STAYS',
        button: 'COM_AIBOOST_RESET_BTN',
        doneLead: 'COM_AIBOOST_RESET_DONE_LEAD',
        done: 'COM_AIBOOST_RESET_DONE',
      }))

    function onCancel() {
      if (state.value === 'working') return
      if (state.value === 'done') {
        reload()

        return
      }
      emit('cancel')
    }

    function onExport() {
      exportConfig()
    }

    async function run() {
      if (!armed.value || refused.value || state.value !== 'idle') return
      state.value = 'working'
      error.value = ''
      try {
        await settingsReset(typed.value)
        state.value = 'done'
        emit('done')
      } catch (e) {
        refused.value = isSuperUserRefusal(e)
        error.value = refused.value ? '' : ((e && e.message) || String(e))
        state.value = 'idle'
      }
    }

    function reload() {
      window.location.reload()
    }

    onMounted(() => {
      setTimeout(() => { try { wordInput.value && wordInput.value.focus() } catch (e) { } }, 0)
    })

    return { abT, transfer, typed, error, refused, state, armed, keys, wordInput, inputId, titleId, onCancel, onExport, run, reload }
  },
}
</script>

<style scoped>
.ab-reset-loss {
  border-left: 3px solid var(--ab-danger, #b42318);
  padding-left: 10px;
  color: var(--ab-danger, #b42318);
  font-weight: var(--ab-font-weight-semibold);
}
</style>
