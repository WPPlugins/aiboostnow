<template>
  <div class="ab-screen">
    <PageHeader :title="abT('COM_AIBOOST_PAID_PLUGIN_TITLE')" />

    <section class="ab-card ab-card--single">
      <p class="ab-page-desc">{{ abT('COM_AIBOOST_PAID_PLUGIN_BODY') }}</p>
      <h3 class="ab-fw-bold ab-mb-0">{{ abT('COM_AIBOOST_PAID_PLUGIN_ADDS_HEAD') }}</h3>
      <ul class="ab-list ab-list--measure">
        <li v-for="key in rows" :key="key">{{ abT(key) }}</li>
      </ul>
      <div><a class="ab-link" :href="siteUrl" target="_blank" rel="noopener">{{ abT('COM_AIBOOST_PAID_PLUGIN_LINK') }}</a></div>
    </section>
  </div>
</template>

<script>
import PageHeader from './components/PageHeader.vue'
import { t as abT } from './i18n.js'
import { abUrl } from './outboundLinks.js'

const ROWS = [
  'COM_AIBOOST_PAID_PLUGIN_ADDS_MARKDOWN',
  'COM_AIBOOST_PAID_PLUGIN_ADDS_STRUCTURED_DATA',
  'COM_AIBOOST_PAID_PLUGIN_ADDS_BUSINESS_TYPES',
  'COM_AIBOOST_PAID_PLUGIN_ADDS_LOCATIONS',
  'COM_AIBOOST_PAID_PLUGIN_ADDS_PAGE_SEO',
  'COM_AIBOOST_PAID_PLUGIN_ADDS_NEWS_SITEMAP',
  'COM_AIBOOST_PAID_PLUGIN_ADDS_TRACKING',
  'COM_AIBOOST_PAID_PLUGIN_ADDS_REDIRECTS',
  'COM_AIBOOST_PAID_PLUGIN_ADDS_CUSTOM_CODE',
  'COM_AIBOOST_PAID_PLUGIN_ADDS_EXTENSIONS',
]

export default {
  name: 'PaidPluginPage',
  components: { PageHeader },

  setup() {
    return { abT, rows: ROWS, siteUrl: abUrl('wordpress') }
  },
}
</script>
