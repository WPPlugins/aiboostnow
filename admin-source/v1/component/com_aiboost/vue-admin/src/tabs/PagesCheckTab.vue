<template>
  <div id="ab-pages-check" class="ab-screen ab-pages-check">
    <section class="ab-section">
      <SectionHeader :number="1" :title="abT('COM_AIBOOST_PAGES_CHECK_SECTION_HEAD')" />
      <div class="ab-section__body">
        <div class="ab-field">
          <label class="ab-label" for="ab-pages-check-url">{{ abT('COM_AIBOOST_PAGES_CHECK_LABEL') }}</label>
          <div class="ab-cluster">
            <input
              id="ab-pages-check-url" v-model="check.url" type="text"
              class="ab-input ab-input--wide"
              :placeholder="abT('COM_AIBOOST_PAGES_CHECK_PLACEHOLDER')"
              @keyup.enter="runCheck()"
            >
            <button
              type="button" class="ab-btn ab-btn--primary"
              :disabled="checkBusy || !check.url.trim()" :aria-busy="checkBusy" @click="runCheck()"
            >
              {{ abT('COM_AIBOOST_PAGES_CHECK_RUN') }}
            </button>
          </div>
        </div>

        <BusyState
          v-if="checkBusy && !check.readUrl" class="ab-mt-3"
          :label="abT('COM_AIBOOST_PAGES_CHECK_BUSY')" :note="abT('COM_AIBOOST_PAGES_CHECK_BUSY_NOTE')"
        />
        <template v-else>
          <BusyState
            v-if="checkBusy" inline class="ab-mt-3"
            :label="abT('COM_AIBOOST_PAGES_CHECK_BUSY_ONE', { url: check.asking })"
          />

          <div v-if="check.readUrl" id="ab-pages-check-result" class="ab-mt-3">
            <p class="ab-mb-1 ab-mono ab-pages-check__read">{{ readableAddress(check.readUrl) }}</p>
            <p v-if="editUrl" class="ab-mb-1">
              <a class="ab-link" :href="editUrl" target="_blank" rel="noopener">{{ abT('COM_AIBOOST_ANALYZER_EDIT_ARTICLE') }}</a>
            </p>
            <p class="ab-help ab-mb-3">{{ abT('COM_AIBOOST_PAGES_CHECK_READ_AT', { time: readAt }) }}</p>

            <div v-if="previewUnreadable" class="ab-alert ab-alert--warning ab-alert--block ab-mb-4">
              <div class="ab-alert__body">
                <div class="ab-alert__title">{{ abT('COM_AIBOOST_AUDIT_UNREADABLE_TITLE') }}</div>
                <p class="ab-mb-0">{{ previewUnreadableWhy }}</p>
              </div>
            </div>

            <div id="ab-pages-check-panes" class="ab-screen">
              <div class="ab-pills ab-pills--tabs" role="tablist" :aria-label="abT('COM_AIBOOST_PAGES_PAGETAB_STRIP_LABEL')">
                <button
                  v-for="one in panes" :key="one.id"
                  type="button" role="tab"
                  :class="['ab-pill', { 'is-active': pane === one.id }]"
                  :aria-selected="pane === one.id ? 'true' : 'false'"
                  @click="pane = one.id"
                >{{ one.label }}</button>
              </div>

              <section v-show="pane === 'problems'" class="ab-section__body">
                <div v-if="analysis.error" class="ab-alert ab-alert--danger ab-alert--block">
                  <div class="ab-alert__body">{{ analysis.error }}</div>
                </div>
                <PageAnalysisResult v-else-if="analysis.readAt" :result="analysis" section="problems" />
                <p v-else class="ab-help">{{ abT('COM_AIBOOST_PAGES_ROW_NO_DIAGNOSIS') }}</p>
              </section>

              <section v-show="pane === 'serp'" class="ab-section__body">
                <div v-if="preview.error" class="ab-alert ab-alert--danger ab-alert--block">
                  <div class="ab-alert__body">{{ preview.error }}</div>
                </div>
                <template v-else-if="preview.readAt">
                  <div class="ab-alert ab-alert--info ab-alert--block">
                    <div class="ab-alert__body">{{ abT('COM_AIBOOST_AUDIT_HONESTY') }}</div>
                  </div>
                  <PageOutputResult :result="preview" section="serp" />
                </template>
                <p v-else class="ab-help">{{ abT('COM_AIBOOST_PAGES_ROW_NO_PREVIEW') }}</p>
              </section>

              <section v-show="pane === 'share'" class="ab-section__body">
                <div v-if="preview.error" class="ab-alert ab-alert--danger ab-alert--block">
                  <div class="ab-alert__body">{{ preview.error }}</div>
                </div>
                <template v-else-if="preview.readAt">
                  <div class="ab-alert ab-alert--info ab-alert--block">
                    <div class="ab-alert__body">{{ abT('COM_AIBOOST_AUDIT_HONESTY') }}</div>
                  </div>
                  <PageOutputResult :result="preview" section="share" />
                </template>
                <p v-else class="ab-help">{{ abT('COM_AIBOOST_PAGES_ROW_NO_PREVIEW') }}</p>
              </section>

              <section v-show="pane === 'address'" class="ab-section__body">
                <div v-if="single.error" class="ab-alert ab-alert--danger ab-alert--block">
                  <div class="ab-alert__body">{{ single.error }}</div>
                </div>
                <UrlStatusRow v-else-if="single.result" :row="single.result" wide section="address" />
                <p v-else class="ab-help">{{ abT('COM_AIBOOST_PAGES_PAGETAB_NO_ADDRESS') }}</p>
              </section>

              <section v-show="pane === 'elig'" class="ab-section__body">
                <div v-if="preview.error" class="ab-alert ab-alert--danger ab-alert--block">
                  <div class="ab-alert__body">{{ preview.error }}</div>
                </div>
                <PageOutputResult v-else-if="preview.readAt" :result="preview" section="elig" />
                <p v-else class="ab-help">{{ abT('COM_AIBOOST_PAGES_ROW_NO_PREVIEW') }}</p>
              </section>

              <section v-show="pane === 'code'" class="ab-section__body">
                <div v-if="preview.error" class="ab-alert ab-alert--danger ab-alert--block">
                  <div class="ab-alert__body">{{ preview.error }}</div>
                </div>
                <PageOutputResult v-else-if="preview.readAt" :result="preview" section="code" />
                <p v-else class="ab-help">{{ abT('COM_AIBOOST_PAGES_ROW_NO_PREVIEW') }}</p>
              </section>
            </div>
          </div>
        </template>

        <UrlListCheckPanel />
      </div>
    </section>
  </div>
</template>

<script>
import BusyState from '../components/BusyState.vue'
import PageAnalysisResult from '../components/PageAnalysisResult.vue'
import PageOutputResult from '../components/PageOutputResult.vue'
import SectionHeader from '../components/SectionHeader.vue'
import UrlListCheckPanel from '../components/UrlListCheckPanel.vue'
import UrlStatusRow from '../components/UrlStatusRow.vue'
import { computed } from 'vue'
import { readAtLabel } from '../previewState.js'
import { unreadableSaid } from '../analyzerView.js'
import { checkAddress, checkAnalysis, checkPreview, checkState, checkStatus } from '../pagesState.js'
import { t as abT } from '../i18n.js'
import { readableAddress } from '../readableAddress.js'

export default {
  name: 'PagesCheckTab',
  components: {
    BusyState, PageAnalysisResult, PageOutputResult, SectionHeader,
    UrlListCheckPanel, UrlStatusRow,
  },

  setup() {
    const drawn = {
      abT,
      readableAddress,
      panes: computed(() => [
        { id: 'problems', label: abT('COM_AIBOOST_PAGES_ROW_DIAGNOSIS') },
        { id: 'serp', label: abT('COM_AIBOOST_AUDIT_SERP_HEAD') },
        { id: 'share', label: abT('COM_AIBOOST_AUDIT_SHARE_HEAD') },
        { id: 'address', label: abT('COM_AIBOOST_PAGES_CHECK_ADDRESS_HEAD') },
        { id: 'elig', label: abT('COM_AIBOOST_AUDIT_ELIG_HEAD') },
        { id: 'code', label: abT('COM_AIBOOST_AUDIT_CODE_HEAD') },
      ]),
      check: checkState,
      analysis: checkAnalysis,
      preview: checkPreview,
      single: checkStatus,
      checkBusy: computed(() => checkAnalysis.loading || checkPreview.loading || checkStatus.loading),
      readAt: computed(() => readAtLabel(checkState.readAt)),
      editUrl: computed(() => checkPreview.editUrl || checkAnalysis.editUrl),
      previewUnreadable: computed(
        () => checkPreview.readAt !== '' && !checkPreview.error && !checkPreview.fetched
      ),
      previewUnreadableWhy: computed(() => {
        const why = unreadableSaid(checkPreview)
        return abT(why.key, why.params)
      }),
      runCheck: () => checkAddress(checkState.url),
    }

    drawn.pane = computed({
      get: () => {
        const ids = drawn.panes.value.map((one) => one.id)
        return ids.includes(checkState.pane) ? checkState.pane : ids[0]
      },
      set: (id) => { checkState.pane = id },
    })

    return drawn
  },
}
</script>
