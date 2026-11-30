<template>
  <div class="ab-settings-tab ab-schema-tab ab-screen">

    <template v-if="section === 'content'">

      <div class="ab-section">
        <SectionHeader :number="contentSectionNumbers.website" :title="abT('COM_AIBOOST_SCHEMA_WEBSITE_HEAD')" />
        <div class="ab-section__body">
          <ToggleRow v-model="s.website_schema_enabled" field="website_schema_enabled"
            :label="abT('COM_AIBOOST_SCHEMA_WEBSITE_ENABLE')">
            <template #help><TransText :text="abT('COM_AIBOOST_SCHEMA_WEBSITE_HELP')">
              <template #entity><span class="ab-mono">WebSite</span></template>
            </TransText></template>
          </ToggleRow>
        </div>
      </div>

      <div v-if="serves('webpage_schema_enabled')" class="ab-section">
        <SectionHeader :number="contentSectionNumbers.webpage" :title="abT('COM_AIBOOST_SCHEMA_WEBPAGE_HEAD')" />
        <div class="ab-section__body">
          <ToggleRow v-model="s.webpage_schema_enabled" field="webpage_schema_enabled"
            :label="abT('COM_AIBOOST_SCHEMA_WEBPAGE_ENABLE')">
            <template #help><TransText :text="abT('COM_AIBOOST_SCHEMA_WEBPAGE_HELP')">
              <template #entity><span class="ab-mono">WebPage</span></template>
            </TransText></template>
          </ToggleRow>
        </div>
      </div>

      <div v-if="serves('breadcrumb_schema_enabled')" class="ab-section">
        <SectionHeader :number="contentSectionNumbers.breadcrumb" :title="abT('COM_AIBOOST_SCHEMA_BREADCRUMB_HEAD')" />
        <div class="ab-section__body">
          <ToggleRow v-model="s.breadcrumb_schema_enabled" field="breadcrumb_schema_enabled"
            :label="abT('COM_AIBOOST_SCHEMA_BREADCRUMB_ENABLE')">
            <template #help><TransText :text="abT('COM_AIBOOST_SCHEMA_BREADCRUMB_HELP')">
              <template #entity><span class="ab-mono">BreadcrumbList</span></template>
            </TransText></template>
          </ToggleRow>
        </div>
      </div>

      <div class="ab-section">
        <SectionHeader :number="contentSectionNumbers.article" :title="abT('COM_AIBOOST_SCHEMA_ARTICLE_HEAD')" />
        <div class="ab-section__body">
          <ToggleRow v-model="s.article_schema_enabled" field="article_schema_enabled"
            :label="abT('COM_AIBOOST_SCHEMA_ARTICLE_ENABLE')">
            <template #help><TransText :text="abT('COM_AIBOOST_SCHEMA_ARTICLE_HELP')">
              <template #article><span class="ab-mono">Article</span></template>
              <template #published><span class="ab-mono">datePublished</span></template>
              <template #modified><span class="ab-mono">dateModified</span></template>
            </TransText></template>
          </ToggleRow>

          <SchemaArticleFieldsPart v-if="!wordPress" />
          <p v-else class="ab-help">{{ abT('COM_AIBOOST_WHERE_VALUES_POST') }}</p>
        </div>
      </div>

      <SchemaAuthorPart :s="s" :number="contentSectionNumbers.author" />

    </template>

    <template v-if="section === 'business'">

      <FeatureOffStrip v-if="s.enable_schema !== '1'" field="enable_schema" text-key="COM_AIBOOST_FEATURE_OFF_SCHEMA"
        :where="abT('COM_AIBOOST_SCHEMA_MASTER_HEAD')" anchor="ab-sec-schema-master" />

      <div class="ab-section" id="ab-sec-schema-master">
        <SectionHeader :number="businessSectionNumbers.master" :title="abT('COM_AIBOOST_SCHEMA_MASTER_HEAD')" />
        <div class="ab-section__body">
          <div class="ab-help">{{ abT('COM_AIBOOST_SCHEMA_MASTER_HELP') }}</div>
          <ToggleRow v-model="s.enable_schema" field="enable_schema"
            :label="abT('COM_AIBOOST_SCHEMA_MASTER_ENABLE')" />
        </div>
      </div>

      <div class="ab-section">
        <SectionHeader :number="businessSectionNumbers.type" :title="abT('COM_AIBOOST_SCHEMA_TYPE_HEAD')" />
        <div class="ab-section__body">
          <SchemaTypePart>
            <div class="ab-field-grid">
              <div class="ab-field">
                <label class="ab-label" for="ab-f-schema_category">{{ abT('COM_AIBOOST_SCHEMA_TYPE_CATEGORY') }}</label>
                <select id="ab-f-schema_category" v-model="schemaCategory" @change="onSchemaCategoryChange" class="ab-select">
                  <option v-for="cat in schemaCategories" :key="cat.label" :value="cat.label">{{ cat.label }}</option>
                </select>
              </div>
              <div class="ab-field">
                <label class="ab-label" :data-ab-field="'schema_type'" for="ab-f-schema_type">{{ abT('COM_AIBOOST_SCHEMA_TYPE_LABEL') }}</label>
                <select id="ab-f-schema_type" v-model="s.schema_type" data-ab-field="schema_type" class="ab-select">
                  <option v-if="unsetTypeLabel" value="">{{ unsetTypeLabel }}</option>
                  <option
                    v-for="opt in categoryTypes"
                    :key="opt.value"
                    :value="opt.value"
                    :disabled="typeHeldBack(opt.value)"
                  >{{ opt.label }}{{ typeSuffix(opt.value) }}</option>
                </select>
              </div>
            </div>
          </SchemaTypePart>
          <SchemaPriceRangePart v-if="hasPriceRange">
            <div class="ab-field" data-ab-field="specific_price_range">
              <label class="ab-label" for="ab-f-specific_price_range">{{ abT('COM_AIBOOST_SCHEMA_PRICE_RANGE') }}</label>
              <select id="ab-f-specific_price_range" v-model="s.specific_price_range" data-ab-field="specific_price_range" class="ab-select ab-input--sm">
                <option value="">{{ abT('COM_AIBOOST_SCHEMA_NOT_SPECIFIED') }}</option>
                <option value="$">{{ abT('COM_AIBOOST_SCHEMA_PRICE_BUDGET') }}</option>
                <option value="$$">{{ abT('COM_AIBOOST_SCHEMA_PRICE_MODERATE') }}</option>
                <option value="$$$">{{ abT('COM_AIBOOST_SCHEMA_PRICE_UPSCALE') }}</option>
                <option value="$$$$">{{ abT('COM_AIBOOST_SCHEMA_PRICE_LUXURY') }}</option>
              </select>
            </div>
          </SchemaPriceRangePart>
          <div v-if="selectedTypeMeta" class="ab-schema-type-panel">
            <div class="ab-schema-type-panel__intro">
              <strong>{{ selectedTypeMeta.title }}</strong>
              <p>{{ selectedTypeMeta.description }}</p>
            </div>
            <div class="ab-schema-type-panel__grid">
              <div v-for="field in selectedTypeMeta.fields" :key="field.label" class="ab-schema-type-hint">
                <AbIcon name="check" />
                <span>
                  <strong>{{ field.label }}</strong>
                  <small>{{ field.text }}</small>
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <SchemaVenuePart :s="s" :business-section-numbers="businessSectionNumbers" />

      <SchemaServicesPart :s="s" :business-section-numbers="businessSectionNumbers" />

      <SchemaBusinessDetailsPart v-if="hasBusinessDetails">
      <SchemaMedicalPart :s="s" :business-section-numbers="businessSectionNumbers" />

      <template v-if="hasAreaServed">
        <div class="ab-section">
          <SectionHeader :number="businessSectionNumbers.serviceArea" :title="abT('COM_AIBOOST_SCHEMA_AREA_HEAD')" />
          <div class="ab-section__body">
            <div class="ab-field">
              <label class="ab-label" for="ab-f-specific_area_served">{{ areaServedLabel }}</label>
              <input id="ab-f-specific_area_served" v-model="s.specific_area_served" data-ab-field="specific_area_served" type="text" class="ab-input ab-input--md"
                :placeholder="areaServedPlaceholder">
            </div>
          </div>
        </div>
      </template>

      <div v-if="hasBusinessOperations" class="ab-section">
        <SectionHeader :number="businessSectionNumbers.businessOperations" :title="operationsLabel" />
        <div class="ab-section__body">
          <div class="ab-field-grid">
            <div v-if="hasPaymentAccepted" class="ab-field">
              <label class="ab-label" for="ab-f-specific_payment_accepted">{{ abT('COM_AIBOOST_SCHEMA_OPS_PAYMENT') }}<HintButton :text="abT('COM_AIBOOST_SCHEMA_HELP_PAYMENT', { prop: 'paymentAccepted' })" id-base="schema-payment-accepted" /></label>
              <input id="ab-f-specific_payment_accepted" v-model="s.specific_payment_accepted" data-ab-field="specific_payment_accepted" type="text" class="ab-input"
                :placeholder="abT('COM_AIBOOST_SCHEMA_OPS_PAYMENT_PH')">
            </div>
            <div v-if="hasCurrencies" class="ab-field">
              <label class="ab-label" for="ab-f-specific_currencies_accepted">{{ abT('COM_AIBOOST_SCHEMA_OPS_CURRENCIES') }}<HintButton :text="abT('COM_AIBOOST_SCHEMA_HELP_CURRENCIES', { prop: 'currenciesAccepted' })" id-base="schema-currencies-accepted" /></label>
              <input id="ab-f-specific_currencies_accepted" v-model="s.specific_currencies_accepted" data-ab-field="specific_currencies_accepted" type="text" class="ab-input"
                :placeholder="abT('COM_AIBOOST_SCHEMA_OPS_CURRENCIES_PH')">
            </div>
            <SchemaAmenityPart :s="s" />
          </div>
        </div>
      </div>

      <SchemaExpertisePart :s="s" :business-section-numbers="businessSectionNumbers" />
      </SchemaBusinessDetailsPart>

      <SchemaMoreDetailsPart v-if="hasMoreDetails">
        <div class="ab-section" :data-ab-field="MORE_DETAILS_FIELD || null">
          <SectionHeader :number="businessSectionNumbers.moreDetails">
            {{ abT('COM_AIBOOST_SCHEMA_MORE_HEAD') }}
            <SchemaTagPart />
          </SectionHeader>
          <div class="ab-section__body">
            <div class="ab-help">{{ abT('COM_AIBOOST_SCHEMA_MORE_HELP') }}</div>
            <div class="ab-field-grid">
              <SchemaMoreDetailsFirstPart :s="s" />
              <div v-if="hasEmployees" class="ab-field">
                <label class="ab-label" for="ab-f-specific_number_of_employees">{{ abT('COM_AIBOOST_SCHEMA_MORE_EMPLOYEES') }}</label>
                <input id="ab-f-specific_number_of_employees" v-model="s.specific_number_of_employees" data-ab-field="specific_number_of_employees" type="number" min="1" class="ab-input ab-input--narrow"
                  :placeholder="abT('COM_AIBOOST_SCHEMA_MORE_EMPLOYEES_PH')">
              </div>
              <SchemaMoreDetailsSecondPart :s="s" />
              <div v-if="hasSlogan" class="ab-field ab-span-2">
                <label class="ab-label" for="ab-f-specific_slogan">{{ abT('COM_AIBOOST_SCHEMA_MORE_SLOGAN') }}</label>
                <input id="ab-f-specific_slogan" v-model="s.specific_slogan" data-ab-field="specific_slogan" type="text" class="ab-input"
                  :placeholder="abT('COM_AIBOOST_SCHEMA_MORE_SLOGAN_PH')">
                <TranslationRowsPart field-key="specific_slogan" />
              </div>
              <div v-if="hasAward" class="ab-field ab-span-2">
                <label class="ab-label" for="ab-f-specific_award">{{ abT('COM_AIBOOST_SCHEMA_MORE_AWARDS') }}<HintButton :text="abT('COM_AIBOOST_SCHEMA_HELP_AWARD', { prop: 'award' })" id-base="schema-award" /></label>
                <input id="ab-f-specific_award" v-model="s.specific_award" data-ab-field="specific_award" type="text" class="ab-input"
                  :placeholder="abT('COM_AIBOOST_SCHEMA_MORE_AWARDS_PH')">
                <TranslationRowsPart field-key="specific_award" />
              </div>
            </div>
          </div>
        </div>
      </SchemaMoreDetailsPart>

      <SchemaPersonNewsPart :s="s" :business-section-numbers="businessSectionNumbers" />

    </template>

    <template v-if="section === 'hours'">

      <div class="ab-section">
        <SectionHeader :number="1" :title="hoursLabel" />
        <div class="ab-section__body">
          <div v-if="!hasOpeningHours" class="ab-help">{{ abT('COM_AIBOOST_SCHEMA_HOURS_NO_PLACE') }}</div>
          <div v-else class="ab-help">{{ abT('COM_AIBOOST_SCHEMA_HOURS_HELP') }}</div>
          <div class="ab-eyebrow">{{ abT('COM_AIBOOST_SCHEMA_HOURS_WEEKLY') }}</div>
          <div class="ab-bh-quickset" :inert="!hasOpeningHours || null">
            <button type="button" class="ab-btn ab-btn--sm ab-btn--default" :disabled="!hasOpeningHours" @click="setAllDays(true)">{{ abT('COM_AIBOOST_SCHEMA_HOURS_ALL_ON') }}</button>
            <button type="button" class="ab-btn ab-btn--sm ab-btn--default" :disabled="!hasOpeningHours" @click="setAllDays(false)">{{ abT('COM_AIBOOST_SCHEMA_HOURS_ALL_OFF') }}</button>
            <button type="button" class="ab-btn ab-btn--sm ab-btn--default" :disabled="!hasOpeningHours" @click="setWeekdaysOnly">{{ abT('COM_AIBOOST_SCHEMA_HOURS_WEEKDAYS') }}</button>
          </div>
          <div class="ab-field ab-field--state" :class="{ 'is-inactive': !hasOpeningHours }" :inert="!hasOpeningHours || null">
            <div class="ab-bh-table">
              <div v-for="day in weekDays" :key="day.key" class="ab-bh-row"
                :class="{ 'is-unset': isDayUnset(day.key) }" :data-ab-field="'hours_' + day.key + '_opens'">
                <div class="ab-bh-day">{{ day.label }}</div>
                <div class="ab-bh-closed">
                  <OnOffSwitch hide-text :aria-label="day.label"
                    :model-value="!isDayClosed(day.key) && !isDayUnset(day.key)"
                    @update:model-value="(open) => toggleDay(day.key, open)" />
                  <span class="ab-bh-status">{{ dayStatus(day.key) }}</span>
                </div>
                <div v-if="!isDayClosed(day.key)" class="ab-bh-times">
                  <input v-model="s['hours_' + day.key + '_opens']" type="time" class="ab-input ab-bh-time"
                    :data-ab-field="'hours_' + day.key + '_opens'"
                    :title="abT('COM_AIBOOST_SCHEMA_HOURS_OPENS_TITLE')" :aria-label="day.label + ' — ' + abT('COM_AIBOOST_SCHEMA_HOURS_OPENS_TITLE')">
                  <span class="ab-bh-sep">–</span>
                  <input v-model="s['hours_' + day.key + '_closes']" type="time" class="ab-input ab-bh-time"
                    :data-ab-field="'hours_' + day.key + '_closes'"
                    :title="abT('COM_AIBOOST_SCHEMA_HOURS_CLOSES_TITLE')" :aria-label="day.label + ' — ' + abT('COM_AIBOOST_SCHEMA_HOURS_CLOSES_TITLE')">
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="ab-section" data-ab-field="schema_special_hours">
        <SectionHeader :number="2" :title="abT('COM_AIBOOST_SCHEMA_SPECIAL_HEAD')" />
        <div class="ab-section__body">
          <div class="ab-help">{{ abT('COM_AIBOOST_SCHEMA_SPECIAL_HELP') }}</div>
          <div class="ab-field ab-field--state" :class="{ 'is-inactive': !hasOpeningHours }" :inert="!hasOpeningHours || null">
            <div v-for="(row, idx) in specialHourRows" :key="idx" class="ab-special-hour-row"
              :class="{ 'is-unset': isSpecialUnset(row) }">
              <input v-model="row.label" type="text" class="ab-input ab-sh-label"
                :aria-label="abT('COM_AIBOOST_SCHEMA_SPECIAL_LABEL_PH')"
                :placeholder="abT('COM_AIBOOST_SCHEMA_SPECIAL_LABEL_PH')">
              <input v-model="row.from" type="date" class="ab-input ab-sh-date"
                :title="abT('COM_AIBOOST_SCHEMA_SPECIAL_FROM_TITLE')" :aria-label="abT('COM_AIBOOST_SCHEMA_SPECIAL_FROM_TITLE')">
              <span class="ab-bh-sep">→</span>
              <input v-model="row.to" type="date" class="ab-input ab-sh-date"
                :title="abT('COM_AIBOOST_SCHEMA_SPECIAL_TO_TITLE')" :aria-label="abT('COM_AIBOOST_SCHEMA_SPECIAL_TO_TITLE')">
              <span class="ab-sh-closed">
                <OnOffSwitch hide-text :aria-label="abT('COM_AIBOOST_SCHEMA_SPECIAL_OPEN_ON_DATE')"
                  :model-value="!row.closed && !isSpecialUnset(row)"
                  @update:model-value="(open) => openSpecialHour(row, open)" />
                <span class="ab-bh-status">{{ specialStatus(row) }}</span>
              </span>
              <span class="ab-sh-times" :class="{ 'is-shut': row.closed }">
                <input v-model="row.opens" type="time" class="ab-input ab-bh-time"
                  :title="abT('COM_AIBOOST_SCHEMA_HOURS_OPENS_TITLE')" :aria-label="abT('COM_AIBOOST_SCHEMA_HOURS_OPENS_TITLE')">
                <span class="ab-bh-sep">–</span>
                <input v-model="row.closes" type="time" class="ab-input ab-bh-time"
                  :title="abT('COM_AIBOOST_SCHEMA_HOURS_CLOSES_TITLE')" :aria-label="abT('COM_AIBOOST_SCHEMA_HOURS_CLOSES_TITLE')">
              </span>
              <button type="button" class="ab-btn ab-btn--square ab-btn--ghost ab-btn--danger-ghost"
                :title="abT('COM_AIBOOST_SCHEMA_SPECIAL_REMOVE')"
                :aria-label="abT('COM_AIBOOST_SCHEMA_SPECIAL_REMOVE')"
                @click="removeSpecialHour(idx)">×</button>
            </div>
          </div>
          <button type="button" class="ab-btn ab-btn--secondary ab-svc-add" :disabled="!hasOpeningHours" @click="addSpecialHour">{{ abT('COM_AIBOOST_SCHEMA_SPECIAL_ADD') }}</button>
        </div>
      </div>

    </template>

    <template v-if="section === 'locations'">
      <SchemaLocationsPart :s="s" />
    </template>

    <template v-if="section === 'faqevents'">
      <SchemaFaqPart :s="s" />

      <SchemaEventsPart :s="s" />
    </template>

  </div>
</template>

<script>
// v1/lib/src/Core/Box1/OpeningHours.php
const DAY_KEYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']
const DAY_LABEL_KEYS = {
  mon: 'COM_AIBOOST_SCHEMA_HOURS_DAY_MON',
  tue: 'COM_AIBOOST_SCHEMA_HOURS_DAY_TUE',
  wed: 'COM_AIBOOST_SCHEMA_HOURS_DAY_WED',
  thu: 'COM_AIBOOST_SCHEMA_HOURS_DAY_THU',
  fri: 'COM_AIBOOST_SCHEMA_HOURS_DAY_FRI',
  sat: 'COM_AIBOOST_SCHEMA_HOURS_DAY_SAT',
  sun: 'COM_AIBOOST_SCHEMA_HOURS_DAY_SUN',
}
const WEEKDAY_KEYS = ['mon', 'tue', 'wed', 'thu', 'fri']

const USUAL_OPENS = '09:00'
const USUAL_CLOSES = '17:00'

function parseSpecialHours(raw) {
  try {
    const rows = JSON.parse(raw || '[]')
    if (Array.isArray(rows)) {
      return rows
        .filter(r => r && typeof r === 'object')
        .map(r => ({
          label:  String(r.label || ''),
          from:   String(r.from || ''),
          to:     String(r.to || ''),
          closed: r.closed === true || r.closed === '1' || r.closed === 1,
          opens:  String(r.opens || ''),
          closes: String(r.closes || ''),
        }))
    }
  } catch { }
  return []
}

import FeatureOffStrip from '../components/FeatureOffStrip.vue'
import BoxRule from '../components/BoxRule.vue'
import ManifestField from '../components/ManifestField.vue'
import { screenManifestMixin } from '../screenManifest.js'
import OnOffSwitch from '../components/OnOffSwitch.vue'
import HintButton from '../components/HintButton.vue'
import SchemaArticleFieldsPart from '#edition/parts/SchemaArticleFieldsPart.vue'
import SchemaAuthorPart from '#edition/parts/SchemaAuthorPart.vue'
import SchemaTypePart from '#edition/parts/SchemaTypePart.vue'
import SchemaPriceRangePart from '#edition/parts/SchemaPriceRangePart.vue'
import SchemaVenuePart from '#edition/parts/SchemaVenuePart.vue'
import SchemaServicesPart from '#edition/parts/SchemaServicesPart.vue'
import SchemaLocationsPart from '#edition/parts/SchemaLocationsPart.vue'
import SchemaBusinessDetailsPart from '#edition/parts/SchemaBusinessDetailsPart.vue'
import SchemaMedicalPart from '#edition/parts/SchemaMedicalPart.vue'
import SchemaAmenityPart from '#edition/parts/SchemaAmenityPart.vue'
import SchemaExpertisePart from '#edition/parts/SchemaExpertisePart.vue'
import SchemaMoreDetailsPart from '#edition/parts/SchemaMoreDetailsPart.vue'
import SchemaMoreDetailsFirstPart from '#edition/parts/SchemaMoreDetailsFirstPart.vue'
import SchemaMoreDetailsSecondPart from '#edition/parts/SchemaMoreDetailsSecondPart.vue'
import SchemaPersonNewsPart from '#edition/parts/SchemaPersonNewsPart.vue'
import SchemaFaqPart from '#edition/parts/SchemaFaqPart.vue'
import SchemaEventsPart from '#edition/parts/SchemaEventsPart.vue'
import SchemaTagPart from '#edition/parts/SchemaTagPart.vue'
import TranslationRowsPart from '#edition/parts/TranslationRowsPart.vue'
import { SCHEMA_BUSINESS_SECTIONS, MORE_DETAILS_FIELD } from '#edition/schemaBusinessSections.js'
import { typeHeldBack, typeSuffix } from '#edition/schemaTypeOffer.js'
import { areaServedMeta, hoursLabels, operationsLabels, typeMeta } from '#edition/schemaTypeMeta.js'
import { schemaDetailsMixin } from '../schemaDetails.js'
import { t as abT } from '../i18n.js'
import { isWordPress } from '../cms.js'

import {
  schemaCategories, schemaTypeOptions, unsetTypeLabel,
} from '../schemaTypes.js'

function familyAnchorOf(type) {
  const cat = schemaCategories().find(c => c.types.some(x => x.value === type))
  return cat ? cat.anchor : ''
}

export default {
  name: 'SchemaTab',
  components: {
    BoxRule, FeatureOffStrip, OnOffSwitch, ManifestField, HintButton,
    SchemaArticleFieldsPart, SchemaAuthorPart, SchemaTypePart, SchemaPriceRangePart, SchemaVenuePart, SchemaServicesPart, SchemaLocationsPart,
    SchemaBusinessDetailsPart, SchemaMedicalPart, SchemaAmenityPart, SchemaExpertisePart,
    SchemaMoreDetailsPart, SchemaMoreDetailsFirstPart, SchemaMoreDetailsSecondPart,
    SchemaPersonNewsPart, SchemaFaqPart, SchemaEventsPart, SchemaTagPart, TranslationRowsPart,
  },
  mixins: [
    screenManifestMixin('org'),
    schemaDetailsMixin,
  ],
  props: {
    s: { type: Object, required: true },
    section: { type: String, required: true },
  },

  data() {
    return {
      specialHourRows: parseSpecialHours(this.s.schema_special_hours),
      schemaCategory: '',
      wordPress: isWordPress(),
      MORE_DETAILS_FIELD,
    }
  },

  created() {
    const cat = schemaCategories().find(c => c.types.some(t => t.value === this.s.schema_type))
    this.schemaCategory = cat ? cat.label : schemaCategories()[0].label
  },

  watch: {
    specialHourRows: {
      handler(v) { this.s.schema_special_hours = JSON.stringify(v) },
      deep: true,
    },
  },

  computed: {
    schemaTypeOptions() {
      return schemaTypeOptions()
    },
    unsetTypeLabel() {
      return unsetTypeLabel()
    },
    schemaCategories() {
      return schemaCategories()
    },
    categoryTypes() {
      const cat = schemaCategories().find(c => c.label === this.schemaCategory)
      return cat ? cat.types : schemaTypeOptions()
    },

    hasOpeningHours() {
      const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
      const published = boot.businessTypes || {}
      const takesHours = published.hours || {}
      const stored = String(this.s.schema_type ?? '')
      const answer = Object.prototype.hasOwnProperty.call(takesHours, stored)
        ? takesHours[stored]
        : takesHours[published.defaultType]
      return answer === true
    },

    weekDays() {
      return DAY_KEYS.map(key => ({ key, label: abT(DAY_LABEL_KEYS[key]) }))
    },

    hasPriceRange()       { return this.applies('specific_price_range') },
    hasAreaServed()       { return this.applies('specific_area_served') },
    hasPaymentAccepted()  { return this.applies('specific_payment_accepted') },
    hasCurrencies()       { return this.applies('specific_currencies_accepted') },
    hasEmployees()        { return this.applies('specific_number_of_employees') },
    hasSlogan()           { return this.applies('specific_slogan') },
    hasAward()            { return this.applies('specific_award') },

    hasBusinessOperations() { return Boolean(this.businessSectionNumbers.businessOperations) },
    hasMoreDetails()        { return Boolean(this.businessSectionNumbers.moreDetails) },
    hasBusinessDetails() {
      return ['medicalSpecialty', 'serviceArea', 'businessOperations', 'expertise'].some((id) => this.businessSectionNumbers[id])
    },
    contentSectionNumbers() {
      const order = [
        ['website', true],
        ['webpage', this.serves('webpage_schema_enabled')],
        ['breadcrumb', this.serves('breadcrumb_schema_enabled')],
        ['article', true],
        ['author', true],
      ]
      const map = {}
      let n = 0
      for (const [key, visible] of order) {
        if (visible) map[key] = ++n
      }
      return map
    },
    businessSectionNumbers() {
      const map = {}
      let n = 0
      for (const [key, details] of SCHEMA_BUSINESS_SECTIONS) {
        if (details.length === 0 || this.appliesAny(details)) map[key] = ++n
      }
      return map
    },
    selectedTypeMeta() {
      const t = this.s.schema_type
      if (typeMeta()[t]) return typeMeta()[t]
      const cat = schemaCategories().find(c => c.types.some(x => x.value === t))
      return (cat && typeMeta()[cat.anchor]) || typeMeta().Organization
    },
    areaServedLabel() { return (areaServedMeta()[this.s.schema_type] || {}).label || abT('COM_AIBOOST_SCHEMA_AREAMETA_DEFAULT_LABEL') },
    areaServedPlaceholder() { return (areaServedMeta()[this.s.schema_type] || {}).ph || abT('COM_AIBOOST_SCHEMA_AREAMETA_DEFAULT_PH') },
    hoursLabel() {
      const labels = hoursLabels()
      return labels[this.s.schema_type] || labels[familyAnchorOf(this.s.schema_type)] || abT('COM_AIBOOST_SCHEMA_HOURSLABEL_DEFAULT')
    },
    operationsLabel() {
      const labels = operationsLabels()
      return labels[this.s.schema_type] || labels[familyAnchorOf(this.s.schema_type)] || abT('COM_AIBOOST_SCHEMA_OPSLABEL_DEFAULT')
    },
  },

  methods: {
    typeHeldBack,
    typeSuffix,
    onSchemaCategoryChange() {
      const cat = schemaCategories().find(c => c.label === this.schemaCategory)
      if (cat && !cat.types.some(t => t.value === this.s.schema_type)) {
        const first = cat.types.find(t => !this.typeHeldBack(t.value))
        if (first) {
          this.s.schema_type = first.value
        }
      }
    },

    isDayClosed(dayKey) {
      return String(this.s['hours_' + dayKey + '_closed'] ?? '0') === '1'
    },

    isDayUnset(dayKey) {
      if (this.isDayClosed(dayKey)) return false
      const opens = String(this.s['hours_' + dayKey + '_opens'] ?? '').trim()
      const closes = String(this.s['hours_' + dayKey + '_closes'] ?? '').trim()
      return opens === '' || closes === ''
    },

    dayStatus(dayKey) {
      if (this.isDayClosed(dayKey)) return abT('COM_AIBOOST_SCHEMA_HOURS_CLOSED')
      return this.isDayUnset(dayKey)
        ? abT('COM_AIBOOST_SCHEMA_HOURS_UNSET')
        : abT('COM_AIBOOST_SCHEMA_HOURS_OPEN')
    },

    toggleDay(dayKey, open) {
      this.s['hours_' + dayKey + '_closed'] = open ? '0' : '1'
      if (!open) return
      if (String(this.s['hours_' + dayKey + '_opens'] ?? '').trim() === '') {
        this.s['hours_' + dayKey + '_opens'] = USUAL_OPENS
      }
      if (String(this.s['hours_' + dayKey + '_closes'] ?? '').trim() === '') {
        this.s['hours_' + dayKey + '_closes'] = USUAL_CLOSES
      }
    },

    setAllDays(open) {
      DAY_KEYS.forEach(dayKey => this.toggleDay(dayKey, open))
    },

    setWeekdaysOnly() {
      DAY_KEYS.forEach(dayKey => this.toggleDay(dayKey, WEEKDAY_KEYS.indexOf(dayKey) !== -1))
    },

    isSpecialUnset(row) {
      if (row.closed) return false
      return String(row.opens ?? '').trim() === '' || String(row.closes ?? '').trim() === ''
    },

    specialStatus(row) {
      if (row.closed) return abT('COM_AIBOOST_SCHEMA_HOURS_CLOSED')
      return this.isSpecialUnset(row)
        ? abT('COM_AIBOOST_SCHEMA_HOURS_UNSET')
        : abT('COM_AIBOOST_SCHEMA_HOURS_OPEN')
    },

    openSpecialHour(row, open) {
      row.closed = !open
      if (!open) return
      if (String(row.opens ?? '').trim() === '') row.opens = USUAL_OPENS
      if (String(row.closes ?? '').trim() === '') row.closes = USUAL_CLOSES
    },

    addSpecialHour() {
      this.specialHourRows.push({ label: '', from: '', to: '', closed: false, opens: USUAL_OPENS, closes: USUAL_CLOSES })
    },

    removeSpecialHour(idx) {
      this.specialHourRows.splice(idx, 1)
    },
  },
}
</script>

