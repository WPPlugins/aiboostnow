<template>
  <div class="ab-screen">
    <PageHeader :title="abT('COM_AIBOOST_NAV_IMPORT')">
      <HelpButton :topic="helpTopic" />
    </PageHeader>

    <HelpPanel :topic="helpTopic" />

    <div class="ab-section">
      <SectionHeader :number="1" :title="abT('COM_AIBOOST_IMPORT_TRANSFER_HEAD')" />
      <div class="ab-section__body">
        <div class="ab-grid-2">
          <div class="ab-stack">
            <h3 class="ab-fw-bold ab-mb-2">{{ abT('COM_AIBOOST_IMPORT_EXPORT_HEAD') }}</h3>
            <p class="ab-help ab-mt-0">{{ abT('COM_AIBOOST_IMPORT_EXPORT_HELP') }}</p>
            <div class="ab-row">
              <button type="button" class="ab-btn ab-btn--primary" :disabled="transfer.exporting" :aria-busy="transfer.exporting" @click="onExport">
                {{ abT('COM_AIBOOST_IMPORT_EXPORT_BTN') }}
              </button>
            </div>
            <div v-if="transfer.exportError" class="ab-alert ab-alert--danger ab-mt-2" role="status">{{ transfer.exportError }}</div>
            <p class="ab-help">{{ abT('COM_AIBOOST_IMPORT_SAFETY') }}</p>
          </div>
          <div class="ab-stack">
            <h3 class="ab-fw-bold ab-mb-2">{{ abT('COM_AIBOOST_IMPORT_UPLOAD_HEAD') }}</h3>
            <p class="ab-help ab-mt-0">{{ abT('COM_AIBOOST_IMPORT_UPLOAD_HELP') }}</p>
            <input
              ref="fileInput"
              type="file"
              accept="application/json,.json"
              class="ab-visually-hidden"
              :aria-label="abT('COM_AIBOOST_IMPORT_FILE_ARIA')"
              @change="onFileChange"
            />
            <div class="ab-row">
              <button type="button" class="ab-btn ab-btn--default" :disabled="busy" @click="chooseFile">
                {{ abT('COM_AIBOOST_IMPORT_CHOOSE') }}
              </button>
              <span class="ab-help">{{ transfer.fileName || abT('COM_AIBOOST_IMPORT_NO_FILE') }}</span>
            </div>

            <BusyState v-if="transfer.state === 'reading'" :label="abT('COM_AIBOOST_IMPORT_BUSY')" />
            <div v-if="transfer.error" class="ab-alert ab-alert--danger ab-mt-2" role="status">{{ transfer.error }}</div>
          </div>
        </div>
        <div class="ab-notice ab-notice--warning ab-mb-0" role="status">
          <span class="ab-notice__ico" aria-hidden="true"><AbIcon name="warn" /></span>
          <span class="ab-notice__msg"><b>{{ abT('COM_AIBOOST_IMPORT_SAFETY_CARRIES_LEAD') }}</b> {{ abT('COM_AIBOOST_IMPORT_SAFETY_CARRIES') }}</span>
        </div>
      </div>
    </div>

    <div class="ab-section">
      <SectionHeader :number="2" :title="abT(transfer.state === 'applied' ? 'COM_AIBOOST_IMPORT_REPORT_HEAD_DONE' : 'COM_AIBOOST_IMPORT_REPORT_HEAD')" />
      <div class="ab-section__body">

        <div v-if="!report" class="ab-empty">{{ abT('COM_AIBOOST_IMPORT_REPORT_EMPTY') }}</div>

        <template v-if="report">
        <p class="ab-help ab-help--unmeasured ab-mt-0">
          <span v-if="report.meta.exportedAt">{{ abT('COM_AIBOOST_IMPORT_EXPORTED_AT', { when: formatWhen(report.meta.exportedAt) }) }}</span><span
            v-if="report.meta.version"> · {{ abT('COM_AIBOOST_IMPORT_FROM_VERSION', { from: report.meta.version, to: report.meta.thisVersion }) }}</span><span
            v-if="transfer.readAt"> · {{ abT('COM_AIBOOST_IMPORT_READ_AT', { when: formatWhen(transfer.readAt) }) }}</span>
        </p>
        <ImportCodePart :report="report" :can-edit-code="canEditCode" :transfer="transfer" />

        <div class="ab-row ab-mb-3">
          <span class="ab-badge" :class="report.counts.new ? 'ab-badge--success' : 'ab-badge--info'">{{ abT('COM_AIBOOST_IMPORT_COUNT_NEW', { count: report.counts.new }) }}</span>
          <span class="ab-badge" :class="report.counts.changed ? 'ab-badge--warning' : 'ab-badge--info'">{{ abT('COM_AIBOOST_IMPORT_COUNT_CHANGED', { count: report.counts.changed }) }}</span>
          <span class="ab-badge ab-badge--info">{{ abT('COM_AIBOOST_IMPORT_COUNT_UNCHANGED', { count: report.counts.unchanged }) }}</span>
          <span v-if="report.counts.kept" class="ab-badge ab-badge--info">{{ abT('COM_AIBOOST_IMPORT_COUNT_KEPT', { count: report.counts.kept }) }}</span>
          <span v-if="report.counts.ignored" class="ab-badge ab-badge--warning">{{ abT('COM_AIBOOST_IMPORT_COUNT_IGNORED', { count: report.counts.ignored }) }}</span>
          <span v-if="report.counts.refused" class="ab-badge ab-badge--danger">{{ abT('COM_AIBOOST_IMPORT_COUNT_REFUSED', { count: report.counts.refused }) }}</span>
          <span v-if="report.counts.adjusted" class="ab-badge ab-badge--warning">{{ abT('COM_AIBOOST_IMPORT_COUNT_ADJUSTED', { count: report.counts.adjusted }) }}</span>
          <span v-if="report.counts.retired" class="ab-badge ab-badge--warning">{{ abT('COM_AIBOOST_IMPORT_COUNT_RETIRED', { count: report.counts.retired }) }}</span>
          <ImportHeldBackCountPart :report="report" />
        </div>

        <ImportLeftOutPart :report="report" />

        <ImportRulesPart :rules="rules" />

        <p class="ab-alert ab-alert--info">{{ abT('COM_AIBOOST_IMPORT_UNTOUCHED', { count: report.counts.untouched }) }}<ImportRulesUntouchedPart :rules="rules" /></p>

        <details v-if="report.changed.length" class="ab-disclose ab-mb-2">
          <summary class="ab-disclose__head">{{ abT(transfer.state === 'applied' ? 'COM_AIBOOST_IMPORT_CHANGED_SUMMARY_DONE' : 'COM_AIBOOST_IMPORT_CHANGED_SUMMARY', { count: report.changed.length }) }}</summary>
          <div class="ab-table-scope ab-overflow-x-auto">
            <table class="ab-table ab-table--stack">
              <thead><tr><th>{{ colKey }}</th><th>{{ colCurrent }}</th><th>{{ colFile }}</th></tr></thead>
              <tbody>
                <tr v-for="row in report.changed" :key="row.key">
                  <td :data-label="colKey"><code class="ab-text-small">{{ row.key }}</code></td>
                  <td :data-label="colCurrent">{{ readableAddress(shortValue(row.current)) }}</td>
                  <td :data-label="colFile">{{ readableAddress(shortValue(row.incoming)) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </details>

        <details v-if="report.new.length" class="ab-disclose ab-mb-2">
          <summary class="ab-disclose__head">{{ abT(transfer.state === 'applied' ? 'COM_AIBOOST_IMPORT_NEW_SUMMARY_DONE' : 'COM_AIBOOST_IMPORT_NEW_SUMMARY', { count: report.new.length }) }}</summary>
          <ul><li v-for="k in report.new" :key="k"><code class="ab-text-small">{{ k }}</code></li></ul>
        </details>

        <details v-if="report.kept.length" class="ab-disclose ab-mb-2">
          <summary class="ab-disclose__head">{{ abT(transfer.state === 'applied' ? 'COM_AIBOOST_IMPORT_KEPT_SUMMARY_DONE' : 'COM_AIBOOST_IMPORT_KEPT_SUMMARY', { count: report.kept.length }) }}</summary>
          <ul><li v-for="k in report.kept" :key="k"><code class="ab-text-small">{{ k }}</code></li></ul>
        </details>

        <details v-if="report.untouched.length" class="ab-disclose ab-mb-2">
          <summary class="ab-disclose__head">{{ abT('COM_AIBOOST_IMPORT_UNTOUCHED_SUMMARY', { count: report.counts.untouched }) }}</summary>
          <ul><li v-for="k in report.untouched" :key="k"><code class="ab-text-small">{{ k }}</code></li></ul>
          <p v-if="report.counts.untouched > report.untouched.length" class="ab-help">{{ abT('COM_AIBOOST_IMPORT_LIST_CAPPED', { shown: report.untouched.length, total: report.counts.untouched }) }}</p>
        </details>

        <ImportHeldBackPart :report="report" />

        <details v-if="report.refused && report.refused.length" class="ab-disclose ab-mb-2">
          <summary class="ab-disclose__head">{{ abT(transfer.state === 'applied' ? 'COM_AIBOOST_IMPORT_REFUSED_SUMMARY_DONE' : 'COM_AIBOOST_IMPORT_REFUSED_SUMMARY', { count: report.refused.length }) }}</summary>
          <ul><li v-for="k in report.refused" :key="k"><code class="ab-text-small">{{ k }}</code></li></ul>
        </details>

        <ImportAdjustedRows
          v-if="report.adjusted && report.adjusted.length"
          open
          :rows="report.adjusted"
          :head="abT(transfer.state === 'applied' ? 'COM_AIBOOST_IMPORT_ADJUSTED_SUMMARY_DONE' : report.adjusted.length === 1 ? 'COM_AIBOOST_IMPORT_ADJUSTED_SUMMARY_ONE' : 'COM_AIBOOST_IMPORT_ADJUSTED_SUMMARY_MANY', { count: report.adjusted.length })"
        />

        <ImportRetiredRows
          v-if="report.retired && report.retired.length"
          :rows="report.retired"
          :head="abT(transfer.state === 'applied' ? 'COM_AIBOOST_IMPORT_RETIRED_SUMMARY_DONE' : report.retired.length === 1 ? 'COM_AIBOOST_IMPORT_RETIRED_SUMMARY_ONE' : 'COM_AIBOOST_IMPORT_RETIRED_SUMMARY_MANY', { count: report.retired.length })"
        />

        <ImportOtherCmsRows
          v-if="report.otherCms && report.otherCms.rows.length"
          open
          :rows="report.otherCms.rows"
          :cms="report.otherCms.fromName"
          :head="abT(transfer.state === 'applied' ? 'COM_AIBOOST_IMPORT_OTHER_CMS_SUMMARY_DONE' : report.otherCms.rows.length === 1 ? 'COM_AIBOOST_IMPORT_OTHER_CMS_SUMMARY_ONE' : 'COM_AIBOOST_IMPORT_OTHER_CMS_SUMMARY_MANY', { count: report.otherCms.rows.length, cms: report.otherCms.fromName })"
        />

        <details v-if="report.ignored.length" class="ab-disclose ab-mb-2">
          <summary class="ab-disclose__head">{{ abT(report.counts.ignored === 1 ? 'COM_AIBOOST_IMPORT_IGNORED_SUMMARY_ONE' : 'COM_AIBOOST_IMPORT_IGNORED_SUMMARY_MANY', { count: report.counts.ignored }) }}</summary>
          <ul><li v-for="k in report.ignored" :key="k"><code class="ab-text-small">{{ k }}</code></li></ul>
          <p v-if="report.counts.ignored > report.ignored.length" class="ab-help">{{ abT('COM_AIBOOST_IMPORT_LIST_CAPPED', { shown: report.ignored.length, total: report.counts.ignored }) }}</p>
        </details>

        </template>

        <div v-if="transfer.state !== 'applied'" class="ab-mt-4">
          <div class="ab-label ab-mb-2">{{ abT('COM_AIBOOST_IMPORT_MODE_HEAD') }}</div>

          <div class="ab-check ab-mb-2">
            <input class="ab-check__input" type="radio" id="ab-import-mode-replace" name="ab-import-mode"
              :value="MODE_REPLACE" :checked="transfer.mode === MODE_REPLACE" :disabled="busy" @change="onMode(MODE_REPLACE)" />
            <label class="ab-check__label" for="ab-import-mode-replace"><b>{{ abT('COM_AIBOOST_IMPORT_MODE_REPLACE_LEAD') }}</b> {{ abT('COM_AIBOOST_IMPORT_MODE_REPLACE') }}</label>
          </div>
          <div class="ab-check ab-mb-3">
            <input class="ab-check__input" type="radio" id="ab-import-mode-fill" name="ab-import-mode"
              :value="MODE_FILL" :checked="transfer.mode === MODE_FILL" :disabled="busy" @change="onMode(MODE_FILL)" />
            <label class="ab-check__label" for="ab-import-mode-fill"><b>{{ abT('COM_AIBOOST_IMPORT_MODE_FILL_LEAD') }}</b> {{ abT('COM_AIBOOST_IMPORT_MODE_FILL') }}</label>
          </div>

          <div v-if="report" class="ab-row">
            <button type="button" class="ab-btn ab-btn--primary" :disabled="busy || (report.touchesCode && !canEditCode)" :aria-busy="transfer.state === 'applying'" @click="onApply">
              {{ abT('COM_AIBOOST_IMPORT_APPLY_BTN') }}
            </button>
            <button type="button" class="ab-btn ab-btn--ghost" :disabled="busy" @click="onCancel">{{ abT('COM_AIBOOST_IMPORT_CANCEL') }}</button>
          </div>
        </div>

        <template v-if="report && transfer.state === 'applied'">
        <div
          class="ab-alert ab-mt-4"
          :class="wroteEverything ? 'ab-alert--success' : 'ab-alert--warning'"
          role="status"
        >
          <span class="ab-alert__icon" aria-hidden="true"><AbIcon :name="wroteEverything ? 'check' : 'warn'" /></span>
          <div class="ab-alert__body">
            <b>{{ abT('COM_AIBOOST_IMPORT_APPLIED_LEAD', { written: transfer.written }) }}<ImportRulesWrittenPart :rules="rules" :transfer="transfer" /></b>
            {{ wroteEverything
              ? (report.counts.untouched
                  ? abT('COM_AIBOOST_IMPORT_APPLIED', { untouched: report.counts.untouched })
                  : abT('COM_AIBOOST_IMPORT_APPLIED_CLEAN'))
              : abT('COM_AIBOOST_IMPORT_APPLIED_PARTIAL', { written: transfer.written, requested: report.counts.requested }) }}
            <p v-if="!transfer.recorded" class="ab-mb-0">{{ abT('COM_AIBOOST_IMPORT_RECORD_NOT_KEPT') }}</p>
          </div>
        </div>
        <div class="ab-row ab-mt-3">
          <button type="button" class="ab-btn ab-btn--ghost" @click="onCancel">{{ abT('COM_AIBOOST_IMPORT_DONE') }}</button>
        </div>
        </template>
      </div>
    </div>

    <div class="ab-section">
      <SectionHeader :number="3" :title="abT('COM_AIBOOST_IMPORT_RECORDS_SECTION')" />
      <div class="ab-section__body">
        <p class="ab-help ab-mt-0">{{ abT('COM_AIBOOST_IMPORT_RECORDS_HELP') }}</p>
        <div v-if="transfer.recordsError" class="ab-alert ab-alert--danger" role="status">{{ transfer.recordsError }}</div>
        <div v-if="!transfer.records.length" class="ab-empty">{{ abT('COM_AIBOOST_IMPORT_RECORDS_EMPTY') }}</div>
        <div v-else class="ab-table-scope ab-overflow-x-auto">
          <table class="ab-table ab-table--stack ab-table--wrap-head">
            <thead><tr><th>{{ colWhen }}</th><th>{{ colWho }}</th><th>{{ colVersion }}</th><th>{{ colReplaced }}</th><th>{{ colNotIn }}</th><th></th></tr></thead>
            <tbody>
              <tr v-for="row in transfer.records" :key="row.id">
                <td class="ab-nowrap" :data-label="colWhen">{{ formatWhen(row.ranAt) }}</td>
                <td class="ab-nowrap" :data-label="colWho">{{ row.userName }}</td>
                <td :data-label="colVersion">{{ versionName(row.fileVersion) }}</td>
                <td :data-label="colReplaced">{{ row.replaced }}</td>
                <td :data-label="colNotIn">{{ row.notIn }}</td>
                <td>
                  <button type="button" class="ab-btn ab-btn--ghost ab-btn--sm" :aria-pressed="transfer.recordId === row.id" @click="onOpenRecord(row.id)">{{ abT('COM_AIBOOST_IMPORT_RECORDS_OPEN') }}</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="record" class="ab-card ab-card--single ab-mt-3" role="region" :aria-label="abT('COM_AIBOOST_IMPORT_RECORD_HEAD', { when: formatWhen(record.ranAt) })">
          <h3 class="ab-fw-bold ab-mb-2">{{ abT('COM_AIBOOST_IMPORT_RECORD_HEAD', { when: formatWhen(record.ranAt) }) }}</h3>
          <p class="ab-help ab-mt-0">{{ abT('COM_AIBOOST_IMPORT_RECORD_META', { who: record.userName, from: versionName(record.fileVersion), to: record.thisVersion }) }}</p>

          <details v-if="record.replaced && record.replaced.length" class="ab-disclose ab-mb-2" open>
            <summary class="ab-disclose__head">{{ abT('COM_AIBOOST_IMPORT_RECORD_REPLACED', { count: record.replaced.length }) }}</summary>
            <div class="ab-table-scope ab-overflow-x-auto">
              <table class="ab-table ab-table--stack">
                <thead><tr><th>{{ colKey }}</th><th>{{ colBefore }}</th><th>{{ colAfter }}</th></tr></thead>
                <tbody>
                  <tr v-for="row in record.replaced" :key="row.key">
                    <td :data-label="colKey"><code class="ab-text-small">{{ row.key }}</code></td>
                    <td :data-label="colBefore">{{ readableAddress(shortValue(row.before)) }}</td>
                    <td :data-label="colAfter">{{ readableAddress(shortValue(row.after)) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </details>
          <p v-else class="ab-help">{{ abT('COM_AIBOOST_IMPORT_RECORD_NOTHING_REPLACED') }}</p>

          <details v-if="record.notRecognised && record.notRecognised.length" class="ab-disclose ab-mb-2">
            <summary class="ab-disclose__head">{{ abT(record.notRecognised.length === 1 ? 'COM_AIBOOST_IMPORT_IGNORED_SUMMARY_ONE' : 'COM_AIBOOST_IMPORT_IGNORED_SUMMARY_MANY', { count: record.notRecognised.length }) }}</summary>
            <ul><li v-for="k in record.notRecognised" :key="k"><code class="ab-text-small">{{ k }}</code></li></ul>
          </details>

          <details v-if="record.cannotBeStored && record.cannotBeStored.length" class="ab-disclose ab-mb-2">
            <summary class="ab-disclose__head">{{ abT('COM_AIBOOST_IMPORT_REFUSED_SUMMARY_DONE', { count: record.cannotBeStored.length }) }}</summary>
            <ul><li v-for="k in record.cannotBeStored" :key="k"><code class="ab-text-small">{{ k }}</code></li></ul>
          </details>

          <ImportAdjustedRows
            v-if="record.adjusted && record.adjusted.length"
            :rows="record.adjusted"
            :head="abT('COM_AIBOOST_IMPORT_ADJUSTED_SUMMARY_DONE', { count: record.adjusted.length })"
          />

          <ImportRetiredRows
            v-if="record.retired && record.retired.length"
            :rows="record.retired"
            :head="abT('COM_AIBOOST_IMPORT_RETIRED_SUMMARY_DONE', { count: record.retired.length })"
          />

          <ImportOtherCmsRows
            v-if="record.otherCms && record.otherCms.rows && record.otherCms.rows.length"
            :rows="record.otherCms.rows"
            :cms="record.otherCms.fromName"
            :head="abT('COM_AIBOOST_IMPORT_OTHER_CMS_SUMMARY_DONE', { count: record.otherCms.rows.length, cms: record.otherCms.fromName })"
          />

          <ImportRecordHeldBackPart :record="record" />

          <ImportRecordRulesPart :record="record" />

          <div class="ab-row ab-mt-3">
            <button type="button" class="ab-btn ab-btn--default" @click="onDownloadRecord">{{ abT('COM_AIBOOST_IMPORT_RECORDS_DOWNLOAD') }}</button>
            <button type="button" class="ab-btn ab-btn--ghost" @click="onCloseRecord">{{ abT('COM_AIBOOST_IMPORT_RECORDS_CLOSE') }}</button>
          </div>
        </div>
      </div>
    </div>

    <div class="ab-section">
      <SectionHeader :number="4" :title="abT('COM_AIBOOST_IMPORT_RESET_SECTION')" />
      <div class="ab-section__body">
        <div class="ab-notice ab-notice--danger ab-mb-3" role="status">
          <span class="ab-notice__ico" aria-hidden="true"><AbIcon name="warn" /></span>
          <span class="ab-notice__msg">
            <b>{{ abT('COM_AIBOOST_IMPORT_RESET_HEAD') }}</b> {{ abT('COM_AIBOOST_IMPORT_RESET_HELP') }}
          </span>
        </div>
    <button type="button" class="ab-btn ab-btn--danger" @click="resetOpen = true">
          {{ abT('COM_AIBOOST_IMPORT_RESET_BTN') }}
        </button>
      </div>
    </div>

    <ResetSettings
      v-if="resetOpen"
      :word="RESET_WORD_OWNER"
      offer-export
      @cancel="resetOpen = false"
    />
  </div>
</template>

<script>
import { computed, onMounted, ref } from 'vue'
import ImportAdjustedRows from './components/ImportAdjustedRows.vue'
import ImportOtherCmsRows from './components/ImportOtherCmsRows.vue'
import ImportRetiredRows from './components/ImportRetiredRows.vue'
import PageHeader from './components/PageHeader.vue'
import ResetSettings from './components/ResetSettings.vue'
import ImportHeldBackCountPart from '#edition/parts/ImportHeldBackCountPart.vue'
import ImportHeldBackPart from '#edition/parts/ImportHeldBackPart.vue'
import ImportRecordHeldBackPart from '#edition/parts/ImportRecordHeldBackPart.vue'
import ImportLeftOutPart from '#edition/parts/ImportLeftOutPart.vue'
import ImportCodePart from '#edition/parts/ImportCodePart.vue'
import ImportRulesPart from '#edition/parts/ImportRulesPart.vue'
import ImportRulesUntouchedPart from '#edition/parts/ImportRulesUntouchedPart.vue'
import ImportRulesWrittenPart from '#edition/parts/ImportRulesWrittenPart.vue'
import ImportRecordRulesPart from '#edition/parts/ImportRecordRulesPart.vue'
import { pageHelpTopic } from './helpTopics.js'
import { t as abT } from './i18n.js'
import { shortValue } from './importValue.js'
import { readableAddress } from './readableAddress.js'
import { RESET_WORD_OWNER } from './resetSettings.js'
import {
  transfer, MODE_REPLACE, MODE_FILL,
  exportConfig, previewConfig, restateConfig, applyConfig, clearTransfer,
  loadRecords, openRecord, closeRecord, downloadRecord,
} from './transferState.js'

export default {
  name: 'ImportPage',
  components: { ImportAdjustedRows, ImportOtherCmsRows, ImportRetiredRows, PageHeader, ResetSettings, ImportHeldBackCountPart, ImportHeldBackPart, ImportRecordHeldBackPart, ImportLeftOutPart,
    ImportCodePart, ImportRulesPart, ImportRulesUntouchedPart, ImportRulesWrittenPart, ImportRecordRulesPart },

  setup() {
    const fileInput = ref(null)
    const resetOpen = ref(false)

    const colKey = computed(() => abT('COM_AIBOOST_IMPORT_COL_KEY'))
    const colCurrent = computed(() => abT('COM_AIBOOST_IMPORT_COL_CURRENT'))
    const colFile = computed(() => abT('COM_AIBOOST_IMPORT_COL_FILE'))
    const colBefore = computed(() => abT('COM_AIBOOST_IMPORT_COL_BEFORE'))
    const colAfter = computed(() => abT('COM_AIBOOST_IMPORT_COL_AFTER'))
    const colWhen = computed(() => abT('COM_AIBOOST_IMPORT_RECORDS_COL_WHEN'))
    const colWho = computed(() => abT('COM_AIBOOST_IMPORT_RECORDS_COL_WHO'))
    const colVersion = computed(() => abT('COM_AIBOOST_IMPORT_RECORDS_COL_VERSION'))
    const colReplaced = computed(() => abT('COM_AIBOOST_IMPORT_RECORDS_COL_REPLACED'))
    const colNotIn = computed(() => abT('COM_AIBOOST_IMPORT_RECORDS_COL_NOT_IN'))
    const record = computed(() => transfer.record)

    onMounted(loadRecords)

    const report = computed(() => transfer.report)
    const rules = computed(() => ({
      inFile: 0, new: 0, changed: 0, unchanged: 0, kept: 0, untouched: 0, refused: 0,
      ...((transfer.report && transfer.report.redirects) || {}),
    }))
    const canEditCode = computed(() => {
      const bs = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
      return bs.canEditCode !== false
    })
    const wroteEverything = computed(() => {
      const r = transfer.report
      return !r || !r.counts || (transfer.written >= r.counts.requested && transfer.rulesWritten >= rules.value.new + rules.value.changed)
    })
    const busy = computed(() => transfer.state === 'reading' || transfer.state === 'applying')

    function chooseFile() {
      if (fileInput.value) fileInput.value.click()
    }

    async function onFileChange(event) {
      const file = event.target.files && event.target.files[0]
      if (!file) return
      const text = await file.text()
      await previewConfig(file.name, text)
      event.target.value = ''
    }

    function onMode(mode) {
      restateConfig(mode)
    }

    async function onApply() {
      await applyConfig()
      if (transfer.state === 'applied') await loadRecords()
    }

    function onCancel() {
      clearTransfer()
    }

    function onExport() {
      exportConfig()
    }

    function onOpenRecord(id) {
      return transfer.recordId === id ? closeRecord() : openRecord(id)
    }

    function onCloseRecord() {
      closeRecord()
    }

    function onDownloadRecord() {
      downloadRecord()
    }

    function versionName(version) {
      return version ? abT('COM_AIBOOST_IMPORT_RECORDS_VERSION', { version }) : abT('COM_AIBOOST_IMPORT_RECORDS_VERSION_UNKNOWN')
    }

    function formatWhen(iso) {
      if (!iso) return ''
      const when = new Date(iso)
      return Number.isNaN(when.getTime())
        ? String(iso)
        : when.toLocaleString('en-GB', { dateStyle: 'long', timeStyle: 'medium' })
    }

    return {
      abT, readableAddress, helpTopic: pageHelpTopic('import'),
      transfer, report, rules, busy, fileInput, wroteEverything, canEditCode,
      resetOpen, RESET_WORD_OWNER,
      MODE_REPLACE, MODE_FILL,
      colKey, colCurrent, colFile, colBefore, colAfter,
      colWhen, colWho, colVersion, colReplaced, colNotIn, record,
      chooseFile, onFileChange, onMode, onApply, onCancel, onExport,
      onOpenRecord, onCloseRecord, onDownloadRecord, versionName,
      shortValue, formatWhen,
    }
  },
}
</script>
