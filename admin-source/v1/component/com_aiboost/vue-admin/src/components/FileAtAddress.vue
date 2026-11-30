<template>
  <div v-if="shown || refusal" class="ab-notices-block ab-mb-0" :data-ab-file="file">
    <div v-if="shown" class="ab-notice" :class="{ 'ab-notice--warning': standing.held }" role="status">
      <span class="ab-notice__ico" aria-hidden="true"><AbIcon :name="standing.held ? 'warn' : 'info'" /></span>
      <span v-if="standing.held" class="ab-notice__msg">
        <b v-if="putBack">{{ abT('COM_AIBOOST_FILE_PUT_BACK_DONE', { file }) }}</b>
        {{ abT('COM_AIBOOST_FILE_HELD', { file }) }}
      </span>
      <TransText v-else :text="abT('COM_AIBOOST_FILE_SET_ASIDE_DONE', { file })" class="ab-notice__msg">
        <template #copy><span class="ab-nowrap">{{ standing.copy }}</span></template>
      </TransText>
      <span class="ab-notice__acts">
        <button
          v-if="standing.held"
          type="button"
          class="ab-btn ab-btn--sm ab-btn--default"
          :disabled="busy"
          @click="setAside"
        >{{ abT('COM_AIBOOST_FILE_SET_ASIDE') }}</button>
        <button
          v-else
          type="button"
          class="ab-btn ab-btn--sm ab-btn--default"
          :disabled="busy"
          @click="putBackNow"
        >{{ abT('COM_AIBOOST_FILE_PUT_BACK') }}</button>
      </span>
    </div>
    <div v-if="refusal" class="ab-notice ab-notice--danger" role="alert">
      <span class="ab-notice__ico" aria-hidden="true"><AbIcon name="warn" /></span>
      <span class="ab-notice__msg">{{ refusal }}</span>
    </div>
  </div>
</template>

<script>
import { t as abT } from '../i18n.js'
import TransText from './TransText.vue'
import { filesPutBack, filesSetAside } from '../api.js'
import { fileStandings, noteStanding, refusalOf, standingAfterRefusal } from '../fileAside.js'

export default {
  name: 'FileAtAddress',

  components: { TransText },

  props: {
    file: { type: String, required: true },
  },

  data() {
    return { busy: false, putBack: false, refusal: '' }
  },

  computed: {
    standing() {
      return fileStandings[this.file] || null
    },

    shown() {
      return !!this.standing && (this.standing.held || this.standing.copy !== '')
    },
  },

  methods: {
    abT,

    async setAside() {
      await this.click(() => filesSetAside(this.file), (done) => {
        noteStanding(this.file, false, done.copy)
        this.putBack = false
      })
    },

    async putBackNow() {
      await this.click(() => filesPutBack(this.file), () => {
        noteStanding(this.file, true, '')
        this.putBack = true
      })
    },

    async click(task, landed) {
      this.busy = true
      this.refusal = ''
      try {
        landed(await task())
      } catch (failure) {
        const said = refusalOf(failure, this.file)
        this.refusal = said ? abT(said.key, said.params) : String((failure && failure.message) || '')
        if (this.standing && failure && failure.reason) {
          const next = standingAfterRefusal(this.standing, failure.reason)
          noteStanding(next.file, next.held, next.copy)
        }
      } finally {
        this.busy = false
      }
    },
  },
}
</script>
