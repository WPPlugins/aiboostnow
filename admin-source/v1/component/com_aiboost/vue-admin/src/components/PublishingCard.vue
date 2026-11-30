<template>
  <section class="ab-section">
    <SectionHeader :number="number" :title="abT('COM_AIBOOST_DASH_PUBLISHING_HEADING')" />

    <div class="ab-section__body">
      <p class="ab-page-desc ab-mt-0">{{ abT('COM_AIBOOST_DASH_PUBLISHING_INTRO') }}</p>

      <div class="ab-toggle-grid ab-toggle-grid--2">
        <ToggleRow
          class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
          field="master_output_disabled"
          :model-value="silent"
          true-value="1" false-value="0"
          :label="abT('COM_AIBOOST_HEALTH_MASTER_LABEL')"
          :help="abT('COM_AIBOOST_HEALTH_MASTER_HELP')"
          :disabled="publishing.saving !== '' || reading"
          @change="ask($event === '1')"
        />

        <ToggleRow
          class="ab-toggle-row--full ab-toggle-grid__cell ab-toggle-grid__cell--plain"
          field="hide_comments"
          :model-value="hidden"
          true-value="1" false-value="0"
          :label="abT('COM_AIBOOST_HEALTH_HIDECOMMENTS_LABEL')"
          :help="abT('COM_AIBOOST_HEALTH_HIDECOMMENTS_HELP')"
          :disabled="publishing.saving !== ''"
          @change="write('hide_comments', $event === '1')"
        />
      </div>

      <div v-if="silent" class="ab-notice ab-notice--warning ab-mt-3 ab-mb-0" role="status">
        <span class="ab-notice__ico" aria-hidden="true"><AbIcon name="warn" /></span>
        <span class="ab-notice__msg">{{ abT('COM_AIBOOST_DASH_PUBLISHING_SILENCED') }}</span>
      </div>

      <div v-if="publishing.robotsStuck" class="ab-notice ab-notice--warning ab-mt-3 ab-mb-0" role="status">
        <span class="ab-notice__ico" aria-hidden="true"><AbIcon name="warn" /></span>
        <span class="ab-notice__msg">{{ abT(silent
          ? 'COM_AIBOOST_DASH_PUBLISHING_ROBOTS_STUCK_SILENT'
          : 'COM_AIBOOST_DASH_PUBLISHING_ROBOTS_STUCK_LIVE') }}</span>
      </div>
    </div>

    <ConfirmDialog
      v-if="asking !== null"
      :title="abT('COM_AIBOOST_HEALTH_MASTER_LABEL')"
      :message="asking
        ? abT('COM_AIBOOST_DASH_PUBLISHING_CONFIRM_SILENCE')
          + (emptied ? ' ' + abT('COM_AIBOOST_DASH_PUBLISHING_CONFIRM_EMPTY') : '')
        : abT('COM_AIBOOST_DASH_PUBLISHING_CONFIRM_RESUME')"
      :confirm-label="abT(!asking
        ? 'COM_AIBOOST_DASH_PUBLISHING_CONFIRM_RESUME_OK'
        : emptied
          ? 'COM_AIBOOST_DASH_PUBLISHING_CONFIRM_NO_FILE'
          : 'COM_AIBOOST_DASH_PUBLISHING_CONFIRM_SILENCE_OK')"
      :extra-label="asking && emptied && joomlaDefault
        ? abT(JOOMLA_DEFAULT_LABEL_KEY)
        : ''"
      @confirm="confirm(emptied ? 'no-file' : '')"
      @extra="confirm('joomla-default')"
      @cancel="asking = null"
    />
  </section>
</template>

<script>
import SectionHeader from './SectionHeader.vue'
import ToggleRow from './ToggleRow.vue'
import ConfirmDialog from './ConfirmDialog.vue'
import AbIcon from './AbIcon.vue'
import { t } from '../i18n.js'
import { useToast } from '../composables/useToast.js'
import { publishing, masterSilent, commentsHidden, savePublishing } from '../publishingState.js'
import { debugRobots } from '../api.js'
import { isWordPress } from '../cms.js'
import { JOOMLA_DEFAULT_LABEL_KEY } from '#edition/publishingChoices.js'

export default {
  name: 'PublishingCard',
  components: { SectionHeader, ToggleRow, ConfirmDialog, AbIcon },

  props: {
    number: { type: [Number, String], default: null },
  },

  setup() {
    return { toast: useToast(), JOOMLA_DEFAULT_LABEL_KEY }
  },

  data() {
    return { publishing, asking: null, reading: false, emptied: false, joomlaDefault: false }
  },

  computed: {
    silent() {
      return masterSilent()
    },

    hidden() {
      return commentsHidden()
    },

  },

  methods: {
    async ask(on) {
      this.emptied = false
      this.joomlaDefault = false

      if (on) {
        this.reading = true
        try {
          const robots = await debugRobots()
          this.emptied = robots.silenceEmptiesIt
          this.joomlaDefault = robots.joomlaDefault && !isWordPress()
        } catch (e) {
        } finally {
          this.reading = false
        }
      }

      this.asking = on
    },

    confirm(whenEmpty) {
      const on = this.asking
      this.asking = null
      this.write('master_output_disabled', on, on ? whenEmpty : '')
    },

    async write(key, on, whenEmpty = '') {
      try {
        if (await savePublishing(key, on, whenEmpty)) {
          this.toast.success(t('COM_AIBOOST_DEBUG_SAVED'))
        }
      } catch (e) {
        this.toast.error((e && e.message) || t('COM_AIBOOST_DEBUG_ACTION_FAILED'))
      }
    },
  },
}
</script>
