<template>
  <div class="ab-screen">
    <PageHeader :title="abT(titleKey)">
      <HelpButton v-if="topic" :topic="topic" />
    </PageHeader>

    <HelpPanel v-if="topic" :topic="topic" />

    <ConfirmDialog
      v-if="handSetPrompt"
      :title="abT('COM_AIBOOST_SETTINGS_HANDSET_TITLE')"
      :message="abT(handSetApplies ? 'COM_AIBOOST_SETTINGS_HANDSET_REACH_BODY' : 'COM_AIBOOST_SETTINGS_HANDSET_BODY', { count: handSetPrompt })"
      :confirm-label="abT('COM_AIBOOST_SETTINGS_HANDSET_KEEP')"
      :extra-label="handSetApplies ? abT('COM_AIBOOST_SETTINGS_HANDSET_APPLY') : ''"
      @confirm="keepHandSet"
      @extra="applyToHandSet"
      @cancel="putGuardedBack"
    />

    <div v-if="settingsUnreadable" class="ab-alert ab-alert--danger ab-alert--block">
      <strong>{{ abT('COM_AIBOOST_SETTINGS_UNREADABLE_TITLE') }}</strong>
      {{ abT('COM_AIBOOST_SETTINGS_UNREADABLE_BODY') }}
    </div>

    <div v-if="notes.length" class="ab-notices-block">
      <template v-for="note in notes" :key="note.kind + note.group">
        <div v-if="note.kind === 'stood-down'" class="ab-notice" role="status">
          <span class="ab-notice__ico" aria-hidden="true"><AbIcon name="info" /></span>
          <span class="ab-notice__msg">{{ abT(note.key) }}</span>
        </div>
        <FileAtAddress v-else-if="note.kind === 'file'" :file="note.file" />
        <div v-else class="ab-notice ab-notice--warning" role="status">
          <span class="ab-notice__ico" aria-hidden="true"><AbIcon name="warn" /></span>
          <span class="ab-notice__msg">{{ abT('COM_AIBOOST_HEALTH_WRITERS_ALSO_NAMED', { extension: abT(note.writerKey) }) }}</span>
        </div>
      </template>
    </div>

    <component :is="tab" :s="values" />
  </div>
</template>

<script>
import PageHeader from '../components/PageHeader.vue'
import ConfirmDialog from '../components/ConfirmDialog.vue'
import FileAtAddress from '../components/FileAtAddress.vue'
import OrgTab from '../tabs/OrgTab.vue'
import TitlesMetaTab from '../tabs/TitlesMetaTab.vue'
import SocialTab from '../tabs/SocialTab.vue'
import AeoTab from '../tabs/AeoTab.vue'
import CodeTab from '../tabs/CodeTab.vue'
import SitemapTab from '../tabs/SitemapTab.vue'
import RobotsTab from '../tabs/RobotsTab.vue'
import AnalyticsTab from '../tabs/AnalyticsTab.vue'
import { t as abT } from '../i18n.js'
import { toast } from '../composables/useToast.js'
import { pagesApplyRule, saveScreen } from '../api.js'
import { seedValues, isJsonValueValid } from '../screenState.js'
import { manifestFields } from '../screenManifest.js'
import { screenHelpTopic } from '../helpTopics.js'
import { changedGroupRules, handSetQuestion, proposedRules, HAND_SET_RULES } from '../handSetGuard.js'
import { changedKeys, createAutosave } from '../autosave.js'
import { createSaveReport, snapshot, same } from '../saveReport.js'
import { labelOnScreen } from '../unsavedMarks.js'
import { ownerSavedOnScreen, switchedOnState } from '../robotsSwitchedOn.js'
import { conflicts, ensureConflicts } from '../conflictsState.js'
import { notesForScreen } from '../fileAside.js'
import { noteLanded } from '../landedSettings.js'

export const SCREEN_TABS = {
  org:       OrgTab,
  titles:    TitlesMetaTab,
  social:    SocialTab,
  'search-engines': SitemapTab,
  robots:    RobotsTab,
  aeo:       AeoTab,
  analytics: AnalyticsTab,
  code:      CodeTab,
}

/** Does a carried drawing exist for this screen? Read by `router.js`. */
export function hasCarriedScreen(screen) {
  return Object.prototype.hasOwnProperty.call(SCREEN_TABS, screen)
}

export default {
  name: 'CarriedScreen',
  components: { PageHeader, ConfirmDialog, FileAtAddress },

  setup() {
    return { conflicts }
  },

  props: {
    screen: { type: String, required: true },
    titleKey: { type: String, default: '' },
  },

  data() {
    const boot = window.aiBoostBootstrap || {}
    return {
      values: {},
      settingsUnreadable: boot.settingsUnreadable === true,
      storedHere: {},
      pending: {},
      pendingScreen: '',
      armed: false,
      handSetPrompt: 0,
      handSetAskedFor: [],
      handSetChecking: false,
      handSetApplies: null,
      guarded: [],
      badJson: [],
      autosave: null,
      saveReport: null,
    }
  },

  computed: {
    tab() {
      return SCREEN_TABS[this.screen] || null
    },

    fields() {
      return manifestFields(this.screen)
    },

    ownedKeys() {
      return this.fields.map((f) => f.key)
    },

    topic() {
      return screenHelpTopic(this.screen)
    },

    notes() {
      return notesForScreen(conflicts.rows, this.screen)
    },
  },

  watch: {
    screen: {
      immediate: true,
      async handler(next, previous) {
        if (previous !== undefined && this.autosave) await this.autosave.flushNow()
        this.seed()
      },
    },

    values: {
      deep: true,
      handler() { this.onEdit() },
    },
  },

  created() {
    this.autosave = createAutosave({
      payload: (keys) => this.toPost(keys),
      write: async (keys, sent) => {
        const screen = this.pendingScreen || this.screen
        const answer = await saveScreen(screen, sent)
        ownerSavedOnScreen(switchedOnState, screen, (answer && answer.written) || [])
        return answer
      },
      onResult: (result) => {
        this.saveReport.report(result)
        ensureConflicts()
      },
    })

    this.saveReport = createSaveReport({
      autosave: this.autosave,
      root: () => this.$el,
      values: () => this.values,
      stored: () => this.storedHere,
      queue: () => this.pending,
      nameFor: (key) => this.nameFor(key),
      coerce: (key, text) => this.fromStored(key, text),
      alsoKeep: (key, landed) => this.keepInBootstrap(key, landed),
      heldBack: () => this.badJson,
      heldBackReason: () => abT('COM_AIBOOST_AUTOSAVE_FAILED_JSON'),
    })
  },

  mounted() {
    ensureConflicts()
  },

  updated() {
    this.paintMarks()
  },

  async beforeUnmount() {
    if (this.autosave) await this.autosave.flushNow()
  },

  methods: {
    abT,

    seed() {
      this.handSetAskedFor = []
      this.handSetPrompt = 0
      this.guarded = []
      this.pending = {}
      this.badJson = []
      this.armed = false
      this.values = seedValues(this.fields, (window.aiBoostBootstrap || {}).settings || {})
      this.storedHere = snapshot(this.values)

      this.$nextTick(() => {
        this.storedHere = snapshot(this.values)
        this.armed = true
      })
    },

    alreadyKnown() {
      return { ...this.storedHere, ...this.pending }
    },

    writable(key) {
      const field = this.fields.find((f) => f.key === key)
      return !field || field.type !== 'json' || isJsonValueValid(this.values[key])
    },

    fromStored(key, text) {
      return seedValues(this.fields.filter((f) => f.key === key), { [key]: text })[key]
    },

    onEdit() {
      if (!this.armed || this.handSetChecking || this.handSetPrompt) return

      const changed = changedKeys(this.alreadyKnown(), this.values, this.ownedKeys)
      const bad = changed.filter((key) => !this.writable(key))
      if (!same(bad, this.badJson)) {
        this.badJson = bad
        this.tellTheBar(null)
      }
      if (changed.length === 0) return

      const sendable = changed.filter((key) => this.writable(key))
      const guarded = sendable.filter((key) => HAND_SET_RULES.includes(key))
      const unguarded = sendable.filter((key) => !HAND_SET_RULES.includes(key))

      this.queueWrite(unguarded)
      if (guarded.some((key) => !this.handSetAskedFor.includes(key))) {
        this.askAboutHandSet(guarded)
        return
      }
      this.queueWrite(guarded)
    },

    queueWrite(keys) {
      if (keys.length === 0) return
      for (const key of keys) this.pending[key] = snapshot(this.values[key])
      this.pendingScreen = this.screen
      this.autosave.note(keys)
    },

    async askAboutHandSet(guarded) {
      this.handSetChecking = true
      let question = { count: 0, appliesTo: null }
      const changed = proposedRules(this.values, changedGroupRules(
        this.values, JSON.stringify(this.storedHere), (key) => this.ownedKeys.includes(key)
      ))
      try {
        if (Object.keys(changed).length > 0) question = await handSetQuestion(changed)
      } finally {
        this.handSetChecking = false
      }

      if (question.count === 0) {
        this.queueWrite(guarded)
        return
      }
      this.guarded = guarded
      this.handSetApplies = question.appliesTo
      this.handSetPrompt = question.count
    },

    async applyToHandSet() {
      if (!this.handSetApplies) return
      this.handSetChecking = true
      try {
        await pagesApplyRule(this.handSetApplies)
      } catch (error) {
        toast.error(error.message)
        this.putGuardedBack()
        return
      } finally {
        this.handSetChecking = false
      }
      this.keepHandSet()
    },

    keepHandSet() {
      const guarded = this.guarded
      this.handSetPrompt = 0
      this.guarded = []
      this.handSetAskedFor = this.handSetAskedFor.concat(
        guarded.filter((key) => !this.handSetAskedFor.includes(key))
      )
      this.queueWrite(guarded)
    },

    putGuardedBack() {
      for (const key of this.guarded) this.values[key] = snapshot(this.storedHere[key])
      this.handSetPrompt = 0
      this.guarded = []
    },

    toPost(keys) {
      const owned = {}
      for (const key of keys) {
        owned[key] = Object.prototype.hasOwnProperty.call(this.pending, key)
          ? snapshot(this.pending[key])
          : snapshot(this.values[key])
      }
      return owned
    },

    keepInBootstrap(key, { value, text, readBack }) {
      const boot = window.aiBoostBootstrap || {}
      boot.settings = boot.settings || {}
      boot.settings[key] = readBack
        ? text
        : (Array.isArray(value) ? value.join(',') : value)
      noteLanded(key)
    },

    nameFor(key) {
      const field = this.fields.find((f) => f.key === key)
      const own = labelOnScreen(this.$el, key) || (field ? abT(field.labelKey) : key)
      const screen = this.titleKey ? abT(this.titleKey) : ''
      return screen ? own + ' (' + screen + ')' : own
    },

    tellTheBar(error) {
      if (this.saveReport) this.saveReport.tellTheBar(error)
    },

    paintMarks() {
      if (this.saveReport) this.saveReport.paintMarks()
    },
  },
}
</script>
