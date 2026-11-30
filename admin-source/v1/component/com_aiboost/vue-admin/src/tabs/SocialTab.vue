<template>
  <div class="ab-settings-tab ab-screen">

    <div class="ab-subtab-nav" role="tablist">
      <button
        v-for="sec in visibleSocialSections" :key="sec.id"
        type="button" role="tab"
        :class="['ab-subtab-nav__btn', { 'is-active': socialSection === sec.id }]"
        :aria-selected="socialSection === sec.id ? 'true' : 'false'"
        @click="socialSection = sec.id"
      >{{ sec.label }}</button>

      <a class="ab-btn ab-btn--sm ab-btn--default ab-subtab-nav__action"
         href="#/pages"
         :title="abT('COM_AIBOOST_SOCIAL_SEE_LIVE_TITLE')">
        {{ abT('COM_AIBOOST_SOCIAL_SEE_LIVE_LINK') }}
      </a>
    </div>

    <template v-if="socialSection === 'defaults'">
      <FeatureOffStrip v-if="s.enable_opengraph !== '1'" field="enable_opengraph"
        text-key="COM_AIBOOST_FEATURE_OFF_SOCIAL" :where="abT('COM_AIBOOST_SOCIAL_OG_HEAD')" anchor="ab-sec-social-og" />

      <div class="ab-section" id="ab-sec-social-og">
        <SectionHeader :number="1" :title="abT('COM_AIBOOST_SOCIAL_OG_HEAD')" />
        <div class="ab-section__body">
          <ToggleRow v-model="s.enable_opengraph" field="enable_opengraph"
            :label="abT('COM_AIBOOST_SOCIAL_OG_ENABLE')"
            :help="abT('COM_AIBOOST_SOCIAL_OG_ENABLE_HELP')" />
          <div class="ab-field-cols">
            <div class="ab-field-cols__col">
              <div class="ab-field" data-ab-field="site_name">
                <label class="ab-label" for="ab-f-site_name">{{ abT('COM_AIBOOST_SOCIAL_SITE_NAME') }}</label>
                <input id="ab-f-site_name" v-model="s.site_name" data-ab-field="site_name" type="text" class="ab-input"
                  :placeholder="abT('COM_AIBOOST_SOCIAL_SITE_NAME_PH')">
                <TranslationPart field-key="site_name" />
              </div>
              <div class="ab-field">
                <label class="ab-label" for="ab-f-og_description_override">{{ abT('COM_AIBOOST_SOCIAL_OG_DESC') }}<HintButton :text="abT('COM_AIBOOST_SOCIAL_OG_DESC_HELP')" id-base="social-og-description" /></label>
                <textarea id="ab-f-og_description_override" v-ab-grow v-model="s.og_description_override" data-ab-field="og_description_override"
                  class="ab-input ab-grow" rows="4"
                  :placeholder="abT('COM_AIBOOST_SOCIAL_OG_DESC_PH')"></textarea>
                <TranslationPart field-key="og_description_override" field-type="textarea" />
              </div>
            </div>
            <div class="ab-field-cols__col">
              <div class="ab-field">
                <label class="ab-label" for="ab-f-default_og_image">{{ abT('COM_AIBOOST_SOCIAL_OG_IMAGE') }}<HintButton :text="abT('COM_AIBOOST_SOCIAL_OG_IMAGE_HELP') + ' ' + abT('COM_AIBOOST_SOCIAL_OG_IMAGE_SIZE')" id-base="social-og-image" /></label>
                <MediaPicker
                  input-id="ab-f-default_og_image"
                  v-model="s.default_og_image" data-ab-field="default_og_image"
                  field-key="default_og_image"
                  :label="abT('COM_AIBOOST_SOCIAL_OG_IMAGE_PICKER')"
                  placeholder="https://example.com/og.png"
                />
                <TranslationPart field-key="default_og_image" field-type="media" />
              </div>
              <div class="ab-field">
                <label class="ab-label" for="ab-f-default_og_image_alt">{{ abT('COM_AIBOOST_SOCIAL_OG_IMAGE_ALT') }}<HintButton :text="abT('COM_AIBOOST_SOCIAL_OG_IMAGE_ALT_HELP', { tag: 'og:image:alt' })" id-base="social-og-image-alt" /></label>
                <input id="ab-f-default_og_image_alt" v-model="s.default_og_image_alt" data-ab-field="default_og_image_alt" type="text" class="ab-input ab-input--wide"
                  :placeholder="abT('COM_AIBOOST_SOCIAL_OG_IMAGE_ALT_PH')">
                <TranslationPart field-key="default_og_image_alt" />
              </div>
            </div>
          </div>
          <div v-if="noDefaultImage" class="ab-alert ab-alert--warning ab-alert--block ab-social-noimg">
            <TransText :text="abT('COM_AIBOOST_SOCIAL_NO_DEFAULT_IMAGE')">
              <template #size>1200×630&nbsp;px</template>
            </TransText>
          </div>
        </div>
      </div>

      <SocialPerArticlePart :s="s" />

      <p class="ab-help ab-mt-2 ab-mb-4">
        {{ abT('COM_AIBOOST_SOCIAL_SEE_LIVE_HELP') }}
      </p>
    </template>

    <template v-if="socialSection === 'networks'">
      <div class="ab-section">
        <SectionHeader :number="1">
          {{ abT('COM_AIBOOST_SOCIAL_LOCALE_HEAD') }}
          <SectionTagPart />
        </SectionHeader>
        <div class="ab-section__body">
          <SocialLocalePart :s="s" />
          <div class="ab-field">
            <label class="ab-label" for="ab-f-fb_app_id">{{ abT('COM_AIBOOST_SOCIAL_FB_APP_ID') }} <span class="ab-muted">{{ abT('COM_AIBOOST_SOCIAL_OPTIONAL') }}</span><HintButton :text="abT('COM_AIBOOST_SOCIAL_FB_APP_ID_HELP', { tag: 'fb:app_id' })" id-base="social-fb-app-id" /></label>
            <input id="ab-f-fb_app_id" v-model="s.fb_app_id" data-ab-field="fb_app_id" type="text" class="ab-input ab-input--mono ab-input--lg"
              placeholder="123456789012345">
          </div>
        </div>
      </div>

      <div class="ab-section">
        <SectionHeader :number="2" :title="abT('COM_AIBOOST_SOCIAL_TWITTER_HEAD')" />
        <div class="ab-section__body">
          <ToggleRow v-model="s.enable_twitter_cards" field="enable_twitter_cards"
            :label="abT('COM_AIBOOST_SOCIAL_TWITTER_ENABLE')"
            :help="abT('COM_AIBOOST_SOCIAL_TWITTER_ENABLE_HELP')" />
          <SocialTwitterPart>
            <div class="ab-field">
              <label class="ab-label" for="ab-f-twitter_site_handle">{{ abT('COM_AIBOOST_SOCIAL_TWITTER_HANDLE') }} <span class="ab-muted">{{ abT('COM_AIBOOST_SOCIAL_OPTIONAL') }}</span><HintButton :text="abT('COM_AIBOOST_SOCIAL_TWITTER_HANDLE_HELP', { tag: 'twitter:site' })" id-base="social-twitter-handle" /></label>
              <input id="ab-f-twitter_site_handle" v-model="s.twitter_site_handle" data-ab-field="twitter_site_handle" type="text" class="ab-input ab-input--lg"
                placeholder="@yourhandle">
            </div>
          </SocialTwitterPart>
        </div>
      </div>
    </template>

  </div>
</template>


<script>
import FeatureOffStrip from '../components/FeatureOffStrip.vue'
import MediaPicker from '../components/MediaPicker.vue'
import HintButton from '../components/HintButton.vue'
import TranslationPart from '#edition/parts/TranslationPart.vue'
import SectionTagPart from '#edition/parts/SectionTagPart.vue'
import SocialPerArticlePart from '#edition/parts/SocialPerArticlePart.vue'
import SocialLocalePart from '#edition/parts/SocialLocalePart.vue'
import SocialTwitterPart from '#edition/parts/SocialTwitterPart.vue'
import t from '../i18n.js'
import { screenManifestMixin } from '../screenManifest.js'

export default {
  name: 'SocialTab',
  components: { FeatureOffStrip, MediaPicker, HintButton, TranslationPart, SectionTagPart, SocialPerArticlePart, SocialLocalePart, SocialTwitterPart },
  mixins: [screenManifestMixin('social')],
  props: {
    s: { type: Object, required: true },
  },

  data() {
    return {
      socialSection: 'defaults',
    }
  },

  computed: {
    visibleSocialSections() {
      return [
        { id: 'defaults', label: t('COM_AIBOOST_SOCIAL_SUBTAB_DEFAULTS') },
        { id: 'networks', label: t('COM_AIBOOST_SOCIAL_SUBTAB_NETWORKS') },
      ]
    },
    noDefaultImage() {
      return !(this.s.default_og_image && String(this.s.default_og_image).trim())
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
      if (this.visibleSocialSections.some((sec) => sec.id === id)) {
        this.socialSection = id
      }
    },
  },
}
</script>

