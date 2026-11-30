<template>
  <div class="ab-screen">
    <PageHeader :title="abT('COM_AIBOOST_NAV_HEALTH')">
      <button
        type="button"
        class="ab-btn ab-btn--primary"
        :disabled="health.state === 'running'"
        @click="run"
      >
        {{ abT(health.state === 'running' ? 'COM_AIBOOST_HEALTH_CHECKING' : 'COM_AIBOOST_HEALTH_RECHECK') }}
      </button>
      <button
        type="button"
        class="ab-btn ab-btn--secondary"
        :disabled="health.state === 'running' || !health.rows.length"
        @click="copyReport"
      >
        {{ abT(copied ? 'COM_AIBOOST_HEALTH_COPY_DONE' : 'COM_AIBOOST_HEALTH_COPY') }}
      </button>
      <HelpButton :topic="helpTopic" />
    </PageHeader>

    <HelpPanel :topic="helpTopic" />

    <div v-if="manualText" class="ab-alert ab-alert--warning ab-mb-3">
      <div class="ab-alert__body">
        <div class="ab-alert__title">{{ abT('COM_AIBOOST_HEALTH_COPY_MANUAL_TITLE') }}</div>
        <p>{{ abT('COM_AIBOOST_HEALTH_COPY_MANUAL') }}</p>
        <textarea
          class="ab-textarea ab-textarea--code"
          rows="14"
          readonly
          :aria-label="abT('COM_AIBOOST_HEALTH_COPY_MANUAL_LABEL')"
          :value="manualText"
        ></textarea>
      </div>
    </div>

    <section class="ab-section">
      <SectionHeader :number="1" :title="abT('COM_AIBOOST_HEALTH_HEADING')" />

      <div class="ab-section__body">
        <BusyState
          v-if="health.state === 'running'"
          :label="abT('COM_AIBOOST_HEALTH_CHECKING')"
          :note="abT('COM_AIBOOST_HEALTH_CHECKING_NOTE')"
        />

        <div v-else-if="health.state === 'error'" class="ab-alert ab-alert--danger">
          <div class="ab-alert__body">
            <div class="ab-alert__title">{{ abT('COM_AIBOOST_HEALTH_RUN_FAILED') }}</div>
            <p>{{ health.error }}</p>
          </div>
        </div>

        <div v-else-if="health.state === 'idle'" class="ab-empty">
          <div class="ab-empty__text">{{ abT('COM_AIBOOST_HEALTH_NOT_RUN') }}</div>
        </div>

        <template v-else>
          <HealthVerdict
            :crit="verdict.crit"
            :warn="verdict.warn"
          />

          <div class="ab-row ab-mb-3">
            <span v-if="health.readAt" class="ab-stamp">
              {{ abT('COM_AIBOOST_HEALTH_READ_AT', { when: readAtLabel }) }}
            </span>
            <span class="push ab-stamp">{{ abT('COM_AIBOOST_HEALTH_SUMMARY', summaryClauses) }}</span>
          </div>

          <div class="ab-check" v-for="row in health.rows" :key="row.id" :data-ab-health-row="row.id">
            <AbIcon :name="icon(row)" :class="['ab-check__ico', tone(row)]" aria-hidden="true" />
            <div class="ab-check__body">
              <h5>{{ abT(row.titleKey) }}</h5>
              <FileAtAddress v-if="heldFile(row)" :file="heldFile(row)" />
              <p v-else>{{ message(row) }}</p>
              <ul v-if="row.listKeys && row.listKeys.length" class="ab-list">
                <li v-for="key in row.listKeys" :key="key">{{ abT(key) }}</li>
              </ul>
              <p v-if="row.writersKey">{{ writers(row) }}</p>
              <RootRobotsLines v-if="linesToCopy(row)" :lines="linesToCopy(row)" />
              <div v-else-if="row.evidence" class="ab-evidence">{{ readableAddress(row.evidence) }}</div>
              <p v-if="linksDrawn(row.links).length">
                <template v-for="(link, i) in linksDrawn(row.links)" :key="link.href">
                  <span v-if="i > 0"> · </span><a class="ab-link" :href="link.href" :target="opensElsewhere(link.href) ? '_blank' : null" rel="noopener noreferrer">{{ abT(link.labelKey) }}</a>
                </template>
              </p>
            </div>
            <span class="ab-check__verdict ab-badge" :class="badgeTone(row)">{{ abT(row.verdictKey) }}</span>
          </div>
        </template>
      </div>
    </section>

    <p class="ab-panel ab-help">
      <TransText :text="abT('COM_AIBOOST_HEALTH_OUTPUT_MOVED')">
        <template #where>
          <router-link to="/dashboard" class="ab-link">{{ abT('COM_AIBOOST_NAV_DASHBOARD') }}</router-link>
        </template>
        <template #section><strong>{{ abT('COM_AIBOOST_DASH_PUBLISHING_HEADING') }}</strong></template>
      </TransText>
    </p>
  </div>
</template>

<script>
import PageHeader from './components/PageHeader.vue'
import HealthVerdict from './components/HealthVerdict.vue'
import TransText from './components/TransText.vue'
import RootRobotsLines from './components/RootRobotsLines.vue'
import FileAtAddress from './components/FileAtAddress.vue'
import { linesToCopy } from './siteReach.js'
import { health, runHealth } from './healthState.js'
import { heldFileOf } from './fileAside.js'
import { verdictBadge, verdictIcon, verdictTone } from './healthRowTone.js'
import { isLanguageKey } from './healthRowFacts.js'
import { summaryClauses as buildSummaryClauses, summaryOf } from './healthSummaryLine.js'
import { verdictSentence } from './healthHeaderView.js'
import { pageHelpTopic } from './helpTopics.js'
import { t } from './i18n.js'
import { readableAddress } from './readableAddress.js'
import { linksDrawn } from './drawnScreens.js'

const COPIED_FOR_MS = 2000

const INDENT = '  '

export default {
  name: 'HealthPage',
  components: { PageHeader, HealthVerdict, TransText, RootRobotsLines, FileAtAddress },

  setup() {
    return { health, helpTopic: pageHelpTopic('health') }
  },

  data() {
    return {
      copied: false,
      manualText: '',
      copiedTimer: 0,
    }
  },

  computed: {
    verdict() {
      const rows = this.health.rows
      return {
        crit: rows.filter((r) => r.verdict === 'fail').length,
        warn: rows.filter((r) => r.verdict === 'warn').length,
      }
    },

    readAtLabel() {
      if (!this.health.readAt) return ''
      const at = new Date(this.health.readAt)
      return Number.isNaN(at.getTime())
        ? ''
        : at.toLocaleString('en-GB', { dateStyle: 'long', timeStyle: 'medium' })
    },

    summary() {
      return summaryOf(this.health.rows)
    },

    summaryClauses() {
      return buildSummaryClauses(this.summary, {
        totalOne:       t('COM_AIBOOST_HEALTH_SUMMARY_TOTAL_ONE'),
        totalMany:      t('COM_AIBOOST_HEALTH_SUMMARY_TOTAL_MANY'),
        fineOne:        t('COM_AIBOOST_HEALTH_SUMMARY_FINE_ONE'),
        fineMany:       t('COM_AIBOOST_HEALTH_SUMMARY_FINE_MANY'),
        offOne:         t('COM_AIBOOST_HEALTH_SUMMARY_OFF_ONE'),
        offMany:        t('COM_AIBOOST_HEALTH_SUMMARY_OFF_MANY'),
        blindOne:       t('COM_AIBOOST_HEALTH_SUMMARY_BLIND_ONE'),
        blindMany:      t('COM_AIBOOST_HEALTH_SUMMARY_BLIND_MANY'),
      })
    },
  },

  mounted() {
    if (this.health.state === 'idle') this.run()
  },

  beforeUnmount() {
    if (this.copiedTimer) window.clearTimeout(this.copiedTimer)
  },

  methods: {
    readableAddress,
    linesToCopy,
    heldFile: heldFileOf,

    run() {
      runHealth()
    },

    reportText() {
      const head = [
        t('COM_AIBOOST_HEALTH_COPY_TITLE'),
        t('COM_AIBOOST_HEALTH_COPY_READ_AT', { when: this.readAtLabel }),
        t('COM_AIBOOST_HEALTH_COPY_SUMMARY', this.summaryClauses),
        verdictSentence(this.verdict),
      ].join('\n')

      const blocks = this.health.rows.map((row) => {
        const lines = [
          '[' + t(row.verdictKey).toUpperCase() + '] ' + t(row.titleKey),
          INDENT + this.message(row),
        ]
        for (const key of row.listKeys || []) lines.push(INDENT + '- ' + t(key))
        if (row.writersKey) lines.push(INDENT + this.writers(row))
        if (row.evidence) {
          for (const line of readableAddress(row.evidence).split(/\r?\n/)) lines.push(INDENT + line)
        }
        return lines.join('\n')
      })

      return [head, ...blocks].join('\n\n')
    },

    async copyReport() {
      const text = this.reportText()
      this.manualText = ''

      if (typeof window !== 'undefined' && window.isSecureContext
        && navigator.clipboard && navigator.clipboard.writeText) {
        try {
          await navigator.clipboard.writeText(text)
          this.confirmCopied()
          return
        } catch (_e) {
        }
      }

      if (this.copyByCommand(text)) {
        this.confirmCopied()
        return
      }

      this.manualText = text
    },

    /**
     * @returns {boolean} true only when the browser reported the copy happened.
     */
    copyByCommand(text) {
      const returnFocusTo = document.activeElement
      let box = null
      try {
        box = document.createElement('textarea')
        box.value = text
        box.className = 'ab-visually-hidden'
        document.body.appendChild(box)
        box.focus({ preventScroll: true })
        box.setSelectionRange(0, box.value.length)
        return document.execCommand('copy') === true
      } catch (_e) {
        return false
      } finally {
        if (box && box.parentNode) box.parentNode.removeChild(box)
        if (returnFocusTo && typeof returnFocusTo.focus === 'function') {
          returnFocusTo.focus({ preventScroll: true })
        }
      }
    },

    confirmCopied() {
      this.copied = true
      if (this.copiedTimer) window.clearTimeout(this.copiedTimer)
      this.copiedTimer = window.setTimeout(() => {
        this.copied = false
        this.copiedTimer = 0
      }, COPIED_FOR_MS)
    },

    linksDrawn,

    opensElsewhere(href) {
      return /^https?:\/\//i.test(String(href))
    },

    message(row) {
      return t(row.messageKey, this.resolved(row))
    },

    writers(row) {
      return t(row.writersKey, this.resolved(row))
    },

    resolved(row) {
      const params = {}
      for (const [name, value] of Object.entries(row.params || {})) {
        params[name] = isLanguageKey(value) ? t(String(value)) : value
      }
      return params
    },

    icon(row) {
      return verdictIcon(row.verdict)
    },

    tone(row) {
      return verdictTone(row.verdict)
    },

    badgeTone(row) {
      return verdictBadge(row.verdict)
    },
  },
}
</script>
