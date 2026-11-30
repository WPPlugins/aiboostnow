<template>
  <div class="ab-screen">
    <PageHeader :title="abT('COM_AIBOOST_NAV_AI_ACCESS')">
      <button type="button" class="ab-btn ab-btn--primary"
        :disabled="ai.loading" :aria-busy="ai.loading" @click="runAiAccess">
        {{ abT('COM_AIBOOST_AUDIT_AI_RUN') }}
      </button>
      <HelpButton :topic="helpTopic" />
    </PageHeader>

    <HelpPanel :topic="helpTopic" />

    <div v-if="ai.error" class="ab-alert ab-alert--danger ab-alert--block ab-mb-4">
      <div class="ab-alert__body">{{ ai.error }}</div>
    </div>

    <section class="ab-section">
      <SectionHeader :number="1" :title="abT('COM_AIBOOST_AUDIT_AI_HEAD')" />
      <div class="ab-section__body">
        <p class="ab-sub ab-sub--measure ab-mb-3">{{ abT('COM_AIBOOST_AUDIT_AI_INTRO') }}</p>

        <BusyState
          v-if="ai.loading && !ai.readAt"
          :label="abT('COM_AIBOOST_AUDIT_AI_BUSY')"
          :note="abT('COM_AIBOOST_AUDIT_AI_BUSY_NOTE')"
        />
        <BusyState v-else-if="ai.loading" inline :label="abT('COM_AIBOOST_AUDIT_AI_BUSY_RELOAD')" />

        <template v-if="ai.readAt">
          <div class="ab-row ab-mb-3">
            <TransText class="ab-stamp" :text="abT('COM_AIBOOST_AUDIT_AI_CHECKED_STAMP', { when: aiReadAt })">
              <template #url><span class="ab-mono">{{ readableAddress(ai.url) }}</span></template>
            </TransText>
          </div>

          <div class="ab-stats">
            <div v-for="card in statCards" :key="card.level" class="ab-stat" :class="card.cls">
              <span class="v">{{ card.count }}</span>
              <span class="k">{{ abT(card.labelKey) }}</span>
            </div>
          </div>
        </template>

        <div v-else-if="!ai.loading" class="ab-empty">
          <div class="ab-empty__text">{{ abT('COM_AIBOOST_AUDIT_AI_NOT_RUN') }}</div>
        </div>
      </div>
    </section>

    <template v-if="ai.readAt">
      <section class="ab-section">
        <SectionHeader :number="2" :title="abT('COM_AIBOOST_AUDIT_AI_SIGNALS_HEAD')" />
        <div class="ab-section__body">
          <div v-for="row in ai.checks" :key="row.id" class="ab-check">
            <AbIcon :name="levelIcon(row.level)" :class="['ab-check__ico', levelIconTone(row.level)]" aria-hidden="true" />
            <div class="ab-check__body">
              <h5>{{ abT(rowTitleKey(row)) }}</h5>
              <p>{{ rowSentence(row) }}</p>
              <p v-if="rowNoteKey(row)">{{ abT(rowNoteKey(row)) }}</p>
              <div v-for="(line, i) in checkEvidence(row)" :key="i" class="ab-evidence">{{ line }}</div>
              <RootRobotsLines v-if="linesToCopy(row)" :lines="linesToCopy(row)" />
            </div>
            <span class="ab-check__verdict ab-badge" :class="levelBadge(row.level)">{{ abT(levelWordKey(row.level)) }}</span>
          </div>
        </div>
      </section>

      <section v-if="!robotsUnread" id="ab-sec-ai-crawlers" class="ab-section">
        <SectionHeader :number="3" :title="abT('COM_AIBOOST_AUDIT_AI_BOTS_HEAD')" />
        <div class="ab-section__body">
          <p class="ab-sub"><b>{{ summaryLead }}</b>{{ namesSuffix(summary) }}</p>

          <div class="ab-table-scope">
            <table class="ab-table ab-table--stack ab-table--openable ab-table--disclose">
              <thead>
                <tr>
                  <th>{{ colVerdict }}</th>
                  <th>{{ colCrawler }}</th>
                  <th>{{ colDetail }}</th>
                </tr>
              </thead>
              <tbody>
                <template v-for="row in ai.crawlers" :key="row.id">
                  <tr :data-ab-bot="row.id" v-bind="rowBind(row)">
                    <td :data-label="colVerdict">
                      <span class="ab-badge" :class="levelBadge(crawlerLevel(row))">
                        {{ abT(crawlerWordKey(row)) }}
                      </span>
                    </td>
                    <td :data-label="colCrawler">
                      <span class="ab-fw-semibold">{{ row.userAgent }}</span> <span class="ab-muted">{{ row.vendor }}</span>
                    </td>
                    <td class="ab-table__open" :data-label="colDetail">
                      <span class="ab-table__open-say">
                        <span class="ab-table__open-word">{{ abT(discloseSay(isOpen(row))) }}</span>
                        <AbIcon name="chevron" />
                      </span>
                    </td>
                  </tr>
                  <tr v-if="isOpen(row)" class="is-detail">
                    <td colspan="3">
                      <p class="ab-help">{{ crawlerSentence(row) }}</p>
                      <p v-if="rowNoteKey(row)" class="ab-help">{{ abT(rowNoteKey(row)) }}</p>
                      <div v-for="(line, i) in crawlerEvidence(row)" :key="i" class="ab-evidence">{{ line }}</div>
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </template>
  </div>
</template>

<script>
import AbIcon from './components/AbIcon.vue'
import BusyState from './components/BusyState.vue'
import PageHeader from './components/PageHeader.vue'
import SectionHeader from './components/SectionHeader.vue'
import TransText from './components/TransText.vue'
import RootRobotsLines from './components/RootRobotsLines.vue'
import { linesToCopy } from './siteReach.js'
import { computed } from 'vue'
import { aiAccessRun } from './api.js'
import {
  blockedSummary, checkEvidence, crawlerDisclosure, crawlerEvidence, crawlerLevel,
  crawlerWordKey, discloseSay, levelBadge, levelIcon, levelIconTone, levelWordKey,
  namesSuffix, rowNoteKey, rowTitleKey, sentenceKey, sourceSentence, statCards,
} from './aiAccessView.js'
import { pageHelpTopic } from './helpTopics.js'
import { aiAccessState, readAiAccess, readAtLabel } from './previewState.js'
import { t as abT } from './i18n.js'
import { readableAddress } from './readableAddress.js'

export default {
  name: 'AiAccessPage',
  components: { AbIcon, BusyState, PageHeader, SectionHeader, TransText, RootRobotsLines },

  setup() {
    const disclosure = crawlerDisclosure()
    const aiReadAt = computed(() => readAtLabel(aiAccessState.readAt))
    const cards = computed(() => statCards(aiAccessState.checks))
    const summary = computed(() => blockedSummary(aiAccessState.crawlers))
    const robotsUnread = computed(() => (aiAccessState.checks || []).some((row) => row.unread === true))

    const summaryLead = computed(() => {
      const { blocked, total } = summary.value

      return blocked === 0
        ? abT('COM_AIBOOST_AUDIT_AI_BOTS_ALL_OK', { total })
        : abT('COM_AIBOOST_AUDIT_AI_BOTS_SOME_BLOCKED', { blocked, total })
    })

    function rowSentence(row) {
      const { key, params } = sentenceKey(row)

      return abT(key, params)
    }

    function crawlerSentence(row) {
      const { key, params } = sourceSentence(row)

      return abT(key, params)
    }

    function runAiAccess() {
      return readAiAccess(() => aiAccessRun())
    }

    return {
      abT,
      readableAddress,
      helpTopic: pageHelpTopic('ai-access'),
      ai: aiAccessState,
      aiReadAt, runAiAccess,
      statCards: cards, summary, robotsUnread, summaryLead, namesSuffix, rowSentence, crawlerSentence,
      checkEvidence, crawlerEvidence, linesToCopy, crawlerLevel, crawlerWordKey, discloseSay,
      levelBadge, levelIcon, levelIconTone, levelWordKey, rowNoteKey, rowTitleKey,

      colVerdict: computed(() => abT('COM_AIBOOST_AUDIT_AI_COL_VERDICT')),
      colCrawler: computed(() => abT('COM_AIBOOST_AUDIT_AI_COL_CRAWLER')),
      colDetail: computed(() => abT('COM_AIBOOST_AUDIT_AI_COL_DETAIL')),

      isOpen: (row) => disclosure.isOpen(row),
      rowBind: (row) => disclosure.bind(row),
    }
  },
}
</script>
