<template>
  <section class="ab-section">
    <SectionHeader :number="number" :title="abT('COM_AIBOOST_DASH_PUBLISHING_PARTS_HEAD')" />

    <div class="ab-section__body">
      <BusyState
        v-if="conflicts.state === 'loading'"
        :label="abT('COM_AIBOOST_DASH_PUBLISHING_READING')"
      />

      <p v-else-if="conflicts.state !== 'done'" class="ab-help ab-mt-0">
        {{ abT('COM_AIBOOST_DASH_PUBLISHING_UNREAD') }}
      </p>

      <ul v-if="conflicts.state !== 'loading'" class="ab-statelist ab-mb-0">
        <li v-for="card in cards" :key="card.id" :class="'ab-statelist__part--' + card.tone">
          <router-link :to="card.to" class="ab-link">
            {{ abT('COM_AIBOOST_DASH_PUBLISHING_PART_LINK', { part: abT(card.titleKey) }) }}
          </router-link>
          <span v-if="card.heldKey" class="ab-badge" :title="abT(card.heldKey)">
            <AbIcon name="lock" /><span class="ab-visually-hidden">{{ abT(card.heldKey) }}</span>
          </span>
          <span v-else class="ab-badge" :class="{ 'ab-badge--success': card.on }">
            {{ abT(card.on ? 'COM_AIBOOST_SWITCH_ON' : 'COM_AIBOOST_SWITCH_OFF') }}
          </span>
          <dl v-if="card.lines.length" class="ab-kv ab-mt-0 ab-mb-0">
            <template v-for="line in card.lines" :key="line.key">
              <dt>{{ abT(line.labelKey) }}</dt>
              <dd v-if="line.heldKey" :title="abT(line.heldKey)">
                <AbIcon name="lock" /><span class="ab-visually-hidden">{{ abT(line.heldKey) }}</span>
              </dd>
              <dd v-else-if="line.noneKey" class="ab-statelist__note">{{ abT(line.noneKey) }}</dd>
              <dd v-else>{{ abT(line.on ? 'COM_AIBOOST_SWITCH_ON' : 'COM_AIBOOST_SWITCH_OFF') }}</dd>
              <template v-if="line.carriers">
                <dd class="ab-statelist__carriers">{{ line.carriers.length
                  ? line.carriers.map((key) => abT(key)).join(', ')
                  : abT('COM_AIBOOST_DASH_CARD_NO_ID') }}</dd>
              </template>
            </template>
          </dl>
          <p v-if="card.tone === 'contested'" class="ab-statelist__contested ab-mt-0 ab-mb-0">
            <AbIcon name="warn" />
            {{ abT('COM_AIBOOST_CONFLICTS_ALSO_WRITES') }}
          </p>
        </li>
      </ul>
    </div>
  </section>
</template>

<script>
import SectionHeader from './SectionHeader.vue'
import BusyState from './BusyState.vue'
import { conflicts, ensureConflicts } from '../conflictsState.js'
import { partCards, settingDefaults } from '../partCards.js'
import { publishedSettings } from '#edition/publishedSettings.js'
import { whatTheLockHolds } from '#edition/whatTheLockHolds.js'

export default {
  name: 'PartCards',
  components: { SectionHeader, BusyState },

  props: {
    number: { type: [Number, String], default: null },
  },

  data() {
    return { conflicts }
  },

  computed: {
    cards() {
      const boot = window.aiBoostBootstrap || {}
      return partCards({
        rows: this.conflicts.rows,
        settings: publishedSettings(boot.settings || {}),
        defaults: settingDefaults(boot),
        customFields: boot.customFields,
        held: whatTheLockHolds(),
      })
    },
  },

  mounted() {
    ensureConflicts()
  },
}
</script>
