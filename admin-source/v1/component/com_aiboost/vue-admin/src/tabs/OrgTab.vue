<template>
  <div class="ab-settings-tab ab-screen">

    <div class="ab-subtab-nav" role="tablist">
      <button
        v-for="sec in visibleOrgSections" :key="sec.id"
        type="button" role="tab"
        :class="['ab-subtab-nav__btn', { 'is-active': orgSection === sec.id }]"
        :aria-selected="orgSection === sec.id ? 'true' : 'false'"
        @click="orgSection = sec.id"
      >{{ sec.label }}</button>
      <router-link
        v-if="orgSection !== 'identity'"
        class="ab-btn ab-btn--sm ab-btn--default ab-subtab-nav__action"
        :to="homeCheckLink"
      >{{ abT('COM_AIBOOST_SCHEMA_NAV_CHECK_HOME') }}</router-link>
    </div>

    <template v-if="orgSection === 'identity'">
      <div class="ab-section">
        <SectionHeader :number="1" :title="abT('COM_AIBOOST_ORG_BUSINESS_HEAD')" />
        <div class="ab-section__body">
          <div class="ab-field-grid">
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_name">{{ abT('COM_AIBOOST_ORG_NAME') }}</label>
              <input id="ab-f-org_name" v-model="s.org_name" data-ab-field="org_name" type="text" class="ab-input" :placeholder="abT('COM_AIBOOST_ORG_NAME_PH')">
              <TranslationPart field-key="org_name" />
            </div>
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_legal_name">{{ abT('COM_AIBOOST_ORG_LEGAL_NAME') }} <span class="ab-muted">{{ abT('COM_AIBOOST_OPTIONAL') }}</span><HintButton :text="abT('COM_AIBOOST_ORG_LEGAL_NAME_HINT')" id-base="org-legal-name" /></label>
              <input id="ab-f-org_legal_name" v-model="s.org_legal_name" data-ab-field="org_legal_name" type="text" class="ab-input" :placeholder="abT('COM_AIBOOST_ORG_NAME_PH')">
            </div>
            <div class="ab-field ab-span-2">
              <label class="ab-label" for="ab-f-org_description">{{ abT('COM_AIBOOST_ORG_DESCRIPTION') }}</label>
              <textarea id="ab-f-org_description" v-model="s.org_description" data-ab-field="org_description" class="ab-input" rows="3"
                :placeholder="abT('COM_AIBOOST_ORG_DESCRIPTION_PH')"></textarea>
              <DisplacedNote field="org_description" />
              <TranslationPart field-key="org_description" />
            </div>
            <div class="ab-field" data-ab-field="org_logo">
              <label class="ab-label" for="ab-f-org_logo">{{ abT('COM_AIBOOST_ORG_LOGO') }}<HintButton :text="abT('COM_AIBOOST_ORG_LOGO_RECOMMENDED') + ' ' + abT('COM_AIBOOST_ORG_LOGO_HINT')" id-base="org-logo" /></label>
              <MediaPicker v-model="s.org_logo" input-id="ab-f-org_logo" field-key="org_logo" :label="abT('COM_AIBOOST_ORG_LOGO_PICKER')"
                placeholder="https://example.com/images/logo.png" />
              <TranslationPart field-key="org_logo" field-type="media" />
              <div class="ab-field ab-mt-3">
                <label class="ab-label" for="ab-f-org_logo_alt">{{ abT('COM_AIBOOST_ORG_LOGO_ALT') }}<HintButton :text="abT('COM_AIBOOST_ORG_LOGO_ALT_HINT')" id-base="org-logo-alt" /></label>
                <input id="ab-f-org_logo_alt" v-model="s.org_logo_alt" data-ab-field="org_logo_alt" type="text" class="ab-input"
                  :placeholder="abT('COM_AIBOOST_ORG_LOGO_ALT_PH')">
                <TranslationPart field-key="org_logo_alt" />
              </div>
            </div>
            <div class="ab-field" data-ab-field="org_image">
              <label class="ab-label" for="ab-f-org_image">{{ abT('COM_AIBOOST_ORG_IMAGE') }} <span class="ab-muted">{{ abT('COM_AIBOOST_OPTIONAL') }}</span><HintButton :text="abT('COM_AIBOOST_ORG_IMAGE_RECOMMENDED') + ' ' + abT('COM_AIBOOST_ORG_IMAGE_HINT')" id-base="org-image" /></label>
              <MediaPicker v-model="s.org_image" input-id="ab-f-org_image" field-key="org_image" :label="abT('COM_AIBOOST_ORG_IMAGE_PICKER')"
                placeholder="https://example.com/images/storefront.jpg" />
            </div>
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_founding_date">{{ abT('COM_AIBOOST_ORG_FOUNDING_DATE') }}<HintButton :text="abT('COM_AIBOOST_ORG_FOUNDING_DATE_HINT')" id-base="org-founding-date" /></label>
              <input id="ab-f-org_founding_date" v-model="s.org_founding_date" data-ab-field="org_founding_date" type="text" class="ab-input" placeholder="1998 or 1998-03-15">
            </div>
          </div>
        </div>
      </div>

      <div class="ab-section">
        <SectionHeader :number="2" :title="abT('COM_AIBOOST_ORG_CONTACT_HEAD')" />
        <div class="ab-section__body">
          <div class="ab-field-grid">
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_url">{{ abT('COM_AIBOOST_ORG_URL') }}<HintButton :text="abT('COM_AIBOOST_ORG_URL_HINT')" id-base="org-url" /></label>
              <input id="ab-f-org_url" v-model="s.org_url" data-ab-field="org_url" type="url" class="ab-input" placeholder="https://example.com">
              <BoxRule field="org_url" />
            </div>
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_email">{{ abT('COM_AIBOOST_ORG_EMAIL') }}</label>
              <input id="ab-f-org_email" v-model="s.org_email" data-ab-field="org_email" type="email" class="ab-input" placeholder="info@example.com">
            </div>
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_phone">{{ abT('COM_AIBOOST_ORG_PHONE') }}<HintButton :text="phoneHint" id-base="org-phone" /></label>
              <input id="ab-f-org_phone" v-model="s.org_phone" data-ab-field="org_phone" type="tel" class="ab-input" placeholder="+1 212 555 0123">
            </div>
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_vat_id">{{ abT('COM_AIBOOST_ORG_VAT_ID') }} <span class="ab-muted">{{ abT('COM_AIBOOST_OPTIONAL') }}</span><HintButton :text="abT('COM_AIBOOST_ORG_VAT_ID_HINT')" id-base="org-vat-id" /></label>
              <input id="ab-f-org_vat_id" v-model="s.org_vat_id" data-ab-field="org_vat_id" type="text" class="ab-input" placeholder="DE123456789">
            </div>
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_map_url">{{ abT('COM_AIBOOST_ORG_MAP_URL') }}</label>
              <input id="ab-f-org_map_url" v-model="s.org_map_url" data-ab-field="org_map_url" type="url" class="ab-input" placeholder="https://maps.google.com/...">
            </div>
          </div>
        </div>
      </div>

      <div class="ab-section">
        <SectionHeader :number="3" :title="abT('COM_AIBOOST_ORG_ADDRESS_HEAD')" />
        <div class="ab-section__body">
          <div class="ab-field-grid">
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_address_street">{{ abT('COM_AIBOOST_ORG_ADDRESS_STREET') }}</label>
              <input id="ab-f-org_address_street" v-model="s.org_address_street" data-ab-field="org_address_street" type="text" class="ab-input" :placeholder="abT('COM_AIBOOST_ORG_ADDRESS_STREET_PH')">
              <TranslationPart field-key="org_address_street" />
            </div>
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_address_city">{{ abT('COM_AIBOOST_ORG_ADDRESS_CITY') }}</label>
              <input id="ab-f-org_address_city" v-model="s.org_address_city" data-ab-field="org_address_city" type="text" class="ab-input" :placeholder="abT('COM_AIBOOST_ORG_ADDRESS_CITY_PH')">
              <TranslationPart field-key="org_address_city" />
            </div>
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_address_state">{{ abT('COM_AIBOOST_ORG_ADDRESS_STATE') }}</label>
              <input id="ab-f-org_address_state" v-model="s.org_address_state" data-ab-field="org_address_state" type="text" class="ab-input" :placeholder="abT('COM_AIBOOST_ORG_ADDRESS_STATE_PH')">
            </div>
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_address_zip">{{ abT('COM_AIBOOST_ORG_ADDRESS_ZIP') }}</label>
              <input id="ab-f-org_address_zip" v-model="s.org_address_zip" data-ab-field="org_address_zip" type="text" class="ab-input" :placeholder="abT('COM_AIBOOST_ORG_ADDRESS_ZIP_PH')">
            </div>
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_address_country">{{ abT('COM_AIBOOST_ORG_ADDRESS_COUNTRY') }}<HintButton :text="abT('COM_AIBOOST_ORG_ADDRESS_COUNTRY_HINT')" id-base="org-address-country" /></label>
              <input id="ab-f-org_address_country" v-model="s.org_address_country" data-ab-field="org_address_country" type="text" class="ab-input" placeholder="US" maxlength="2">
            </div>
          </div>
        </div>
      </div>

      <div class="ab-section">
        <SectionHeader :number="4" :title="abT('COM_AIBOOST_ORG_GEO_HEAD')" />
        <div class="ab-section__body">
          <div class="ab-field-grid">
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_latitude">{{ abT('COM_AIBOOST_ORG_LATITUDE') }}</label>
              <input id="ab-f-org_latitude" v-model="s.org_latitude" data-ab-field="org_latitude" type="text" class="ab-input" placeholder="40.7128">
              <BoxRule field="org_latitude" />
            </div>
            <div class="ab-field">
              <label class="ab-label" for="ab-f-org_longitude">{{ abT('COM_AIBOOST_ORG_LONGITUDE') }}</label>
              <input v-model="s.org_longitude" id="ab-f-org_longitude" data-ab-field="org_longitude" type="text" class="ab-input" placeholder="-74.0060">
              <BoxRule field="org_longitude" />
            </div>
          </div>
          <div class="ab-help">
            <TransText :text="abT('COM_AIBOOST_ORG_GEO_HELP')">
              <template #osm><a :href="osmUrl" target="_blank" rel="noopener" class="ab-link">{{ abT('COM_AIBOOST_ORG_GEO_OSM') }}</a></template>
              <template #gmaps><a :href="gmapsUrl" target="_blank" rel="noopener" class="ab-link">{{ abT('COM_AIBOOST_ORG_GEO_GMAPS') }}</a></template>
            </TransText>
          </div>
        </div>
      </div>


      <div class="ab-section">
        <SectionHeader :number="5" :title="abT('COM_AIBOOST_ORG_SOCIAL_HEAD')" />
        <div class="ab-section__body">
          <div class="ab-help">{{ abT('COM_AIBOOST_ORG_SOCIAL_HELP') }}</div>
          <div class="ab-field-grid">
            <div v-for="(meta, key) in socialPlatforms" :key="key" class="ab-field">
              <label class="ab-label" :for="'ab-f-social_' + key">{{ meta.label }}</label>
              <input v-model="s['social_' + key]" :data-ab-field="'social_' + key" :id="'ab-f-social_' + key" type="url" class="ab-input"
                :placeholder="key === 'twitter' ? 'https://x.com/yourprofile' : 'https://' + key + '.com/yourprofile'">
            </div>
          </div>
        </div>
      </div>
    </template>

    <SchemaTab v-else :s="s" :section="orgSection" />

  </div>
</template>

<script>
import BoxRule from '../components/BoxRule.vue'
import DisplacedNote from '../components/DisplacedNote.vue'
import HintButton from '../components/HintButton.vue'
import MediaPicker from '../components/MediaPicker.vue'
import SchemaTab from './SchemaTab.vue'
import TranslationPart from '#edition/parts/TranslationPart.vue'
import { ORG_PANES } from '#edition/orgPanes.js'
import { t as abT } from '../i18n.js'
import { checkAddressLink } from '../pagesTabs.js'
import { siteRootUrl } from '../previewState.js'

export default {
  name: 'OrgTab',
  components: { BoxRule, DisplacedNote, MediaPicker, HintButton, SchemaTab, TranslationPart },
  props: {
    s: { type: Object, required: true },
  },

  data() {
    return {
      socialPlatforms: {
        facebook:  { label: abT('COM_AIBOOST_ORG_SOCIAL_LABEL_FACEBOOK') },
        instagram: { label: abT('COM_AIBOOST_ORG_SOCIAL_LABEL_INSTAGRAM') },
        youtube:   { label: abT('COM_AIBOOST_ORG_SOCIAL_LABEL_YOUTUBE') },
        twitter:   { label: abT('COM_AIBOOST_ORG_SOCIAL_LABEL_TWITTER') },
        linkedin:  { label: abT('COM_AIBOOST_ORG_SOCIAL_LABEL_LINKEDIN') },
        tiktok:    { label: abT('COM_AIBOOST_ORG_SOCIAL_LABEL_TIKTOK') },
      },
      orgSection: 'identity',
    }
  },

  computed: {
    homeCheckLink() {
      return checkAddressLink(siteRootUrl(''), 'elig')
    },
    phoneHint() {
      return abT('COM_AIBOOST_ORG_PHONE_HINT', { format: abT('COM_AIBOOST_ORG_PHONE_FORMAT') })
    },
    osmUrl() {
      const lat = this.s.org_latitude || '0'
      const lng = this.s.org_longitude || '0'
      return 'https://www.openstreetmap.org/?mlat=' + lat + '&mlon=' + lng + '#map=16/' + lat + '/' + lng
    },
    gmapsUrl() {
      const lat = this.s.org_latitude || ''
      const lng = this.s.org_longitude || ''
      return 'https://www.google.com/maps?q=' + lat + ',' + lng
    },
    visibleOrgSections() {
      return ORG_PANES.map(([id, labelKey]) => ({ id, label: abT(labelKey) }))
    },
  },

  watch: {
    '$route.query.section': {
      immediate: true,
      handler(section) {
        this.openSubTab(String(section || ''))
      },
    },
  },

  methods: {
    openSubTab(id) {
      if (this.visibleOrgSections.some((sec) => sec.id === id)) {
        this.orgSection = id
      }
    },
  },
}
</script>
