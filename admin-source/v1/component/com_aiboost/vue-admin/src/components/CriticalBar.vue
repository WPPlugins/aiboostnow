<template>
  <div v-if="criticals.length || collapsed.length" class="ab-notices-block">
    <div v-for="c in criticals" :key="c.id" :data-ab-notice="c.id"
         class="ab-alert ab-d-flex ab-items-center ab-justify-between ab-flex-wrap ab-gap-2"
         :class="toneClass(c.tone)"
         :role="c.tone === 'info' ? 'status' : 'alert'">
      <span class="ab-d-flex ab-items-center ab-gap-2">
        <span class="ab-alert__icon" aria-hidden="true"><AbIcon :name="icon(c.tone)" /></span>
        <span><strong>{{ c.title }}</strong> {{ c.message }}</span>
      </span>
      <span class="ab-rowactions ab-d-flex ab-items-center ab-gap-2">
        <router-link v-if="offersAction(c)" :to="c.route" class="ab-btn ab-btn--primary">{{ c.actionLabel }}</router-link>
        <button v-else-if="c.reveal" type="button" class="ab-btn ab-btn--primary" @click="c.reveal()">{{ c.actionLabel }}</button>
        <button v-if="c.dismissible" type="button" class="ab-btn ab-btn--ghost" @click="dismiss(c)">{{ abT('COM_AIBOOST_CRITICAL_DISMISS') }}</button>
      </span>
    </div>

    <div v-if="collapsed.length" class="ab-notices" :class="{ 'is-open': open }">
      <button type="button" class="ab-notices__bar" :aria-expanded="open ? 'true' : 'false'"
              :aria-controls="listId" @click="open = !open">
        <span class="ab-notices__ico" aria-hidden="true"><AbIcon name="info" /></span>
        <span class="ab-notices__ttl">{{ abT('COM_AIBOOST_NOTICES_BAR_TITLE') }}</span>
        <span class="ab-notices__n">{{ collapsed.length }}</span>
        <span class="ab-notices__act">
          <span class="lbl">{{ open ? abT('COM_AIBOOST_NOTICES_BAR_HIDE') : abT('COM_AIBOOST_NOTICES_BAR_OPEN') }}</span>
          <AbIcon name="chevron" />
        </span>
      </button>
      <div :id="listId" class="ab-notices__list">
        <div v-for="c in collapsed" :key="c.id" :data-ab-notice="c.id" class="ab-notice"
             :class="noticeToneClass(c.tone)" role="status">
          <span class="ab-notice__ico" aria-hidden="true"><AbIcon :name="icon(c.tone)" /></span>
          <span class="ab-notice__msg"><b>{{ c.title }}</b> {{ c.message }}</span>
          <span class="ab-notice__acts">
            <router-link v-if="offersAction(c)" :to="c.route" class="ab-btn ab-btn--sm ab-btn--default">{{ c.actionLabel }}</router-link>
            <button v-else-if="c.reveal" type="button" class="ab-btn ab-btn--sm ab-btn--default" @click="c.reveal()">{{ c.actionLabel }}</button>
            <button v-if="c.dismissible" type="button" class="ab-notice__x"
                    :aria-label="abT('COM_AIBOOST_CRITICAL_DISMISS')" @click="dismiss(c)">&times;</button>
          </span>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { computed, onUnmounted, ref, useId } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AbIcon from './AbIcon.vue'
import { splitNotices } from '../noticeSplit.js'
import { saveFailures, saveFailureNotice } from '../saveFailures.js'
import { unsetFields } from '../setupIncomplete.js'
import { switchedOffGroups } from '../switchedOffGroups.js'
import { settingsRoute, atRoute } from '../navigation.js'
import { outputSilencedReason } from '../healthState.js'
import { masterSilent } from '../publishingState.js'
import { afterClosing } from '../noticeClosing.js'
import { noticesBeforeTheGroups, noticesAtTheEnd } from '#edition/notices.js'
import { t } from '../i18n.js'

const DISMISS_LS_KEY = 'aiboost.criticalBar.dismissed'

function loadDismissed() {
  try {
    const raw = window.localStorage.getItem(DISMISS_LS_KEY)
    const parsed = raw ? JSON.parse(raw) : {}
    return parsed && typeof parsed === 'object' ? parsed : {}
  } catch { return {} }
}

function readBoot() {
  const b = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
  return {
    ...b,
    settingsState: b.settingsState,
    outputSilenced: b.outputSilenced === true,
    settings: b.settings || {},
    adminId: Number(b.adminId) || 0,
  }
}

const READABLE_STATES = ['ok', 'not_stored']

export default {
  name: 'CriticalBar',
  components: { AbIcon },
  setup() {
    const dismissed = ref(loadDismissed())

    const boot = ref(readBoot())
    const stopWatching = useRouter().afterEach(() => { boot.value = readBoot() })
    onUnmounted(stopWatching)

    const route = useRoute()

    const allNotices = computed(() => {
      const list = []
      const b = boot.value
      const gone = dismissed.value

      const unsaved = saveFailureNotice(saveFailures)
      if (unsaved) list.push(unsaved)

      if (!READABLE_STATES.includes(b.settingsState)) return list

      const silenced = outputSilencedReason({
        masterOff: masterSilent(),
        bootSilenced: b.outputSilenced === true,
      })

      if (silenced === 'master' && !gone.masterOff) {
        list.push({
          id: 'masterOff',
          sourceKey: 'master_output',
          tone: 'danger',
          title: t('COM_AIBOOST_CRITICAL_MASTER_OFF_TITLE'),
          message: t('COM_AIBOOST_CRITICAL_MASTER_OFF_BODY'),
          route: '/dashboard',
          actionLabel: t('COM_AIBOOST_CRITICAL_MASTER_OFF_CTA'),
          dismissible: true,
          critical: true,
        })
      }

      list.push(...noticesBeforeTheGroups(b, gone))

      for (const off of switchedOffGroups(b.settings)) {
        const id = 'groupOff:' + off.group
        if (gone[id]) continue
        list.push({
          id,
          sourceKey: off.switch,
          tone: 'info',
          title: t('COM_AIBOOST_NOTICE_GROUP_OFF_TITLE', { option: t(off.titleKey) }),
          message: t(off.bodyKey),
          route: settingsRoute(off.tab, off.section),
          actionLabel: t('COM_AIBOOST_NOTICE_GROUP_OFF_ACTION'),
          dismissible: true,
          critical: false,
        })
      }

      const unset = unsetFields(b.settings)
      if (unset.length > 0 && !gone.setupIncomplete) {
        list.push({
          id: 'setupIncomplete',
          sourceKey: 'org_name',
          tone: 'info',
          title: t(unset.length === 1
            ? 'COM_AIBOOST_AUTOPILOT_UNSET_HEAD_ONE'
            : 'COM_AIBOOST_AUTOPILOT_UNSET_HEAD_MANY', { count: String(unset.length) }),
          message: t(unset.length === 1
            ? 'COM_AIBOOST_AUTOPILOT_UNSET_BODY_ONE'
            : 'COM_AIBOOST_AUTOPILOT_UNSET_BODY_MANY'),
          route: settingsRoute(unset[0].tab, unset[0].section),
          actionLabel: t('COM_AIBOOST_NOTICE_OPTIONS_ACTION'),
          dismissible: true,
          critical: false,
        })
      }

      list.push(...noticesAtTheEnd(b, gone))

      return list
    })

    const split = computed(() => splitNotices(allNotices.value))
    const open = ref(false)

    const listId = 'ab-notices-list-' + useId()

    function dismiss(c) {
      dismissed.value = afterClosing(dismissed.value, c)
      try {
        window.localStorage.setItem(DISMISS_LS_KEY, JSON.stringify(dismissed.value))
      } catch { }
    }

    function offersAction(c) {
      return !!c.route && !atRoute(c.route, route.path, route.query)
    }

    function toneClass(tone) {
      if (tone === 'warning') return 'ab-alert--warning'
      if (tone === 'info') return 'ab-alert--info'
      return 'ab-alert--danger'
    }

    function noticeToneClass(tone) {
      if (tone === 'warning') return 'ab-notice--warning'
      if (tone === 'info') return ''
      return 'ab-notice--danger'
    }

    function icon(tone) {
      if (tone === 'warning') return 'warn'
      if (tone === 'info') return 'info'
      return 'err'
    }

    return {
      criticals: computed(() => split.value.critical),
      collapsed: computed(() => split.value.collapsed),
      listId,
      open,
      dismiss,
      offersAction,
      toneClass,
      noticeToneClass,
      icon,
    }
  },
}
</script>
