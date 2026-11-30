<template>
  <footer class="ab-foot">
    <b>{{ abT('COM_AIBOOST_FOOTER_COPYRIGHT', { year }) }}</b>
    <a :href="docsUrl" target="_blank" rel="noopener">{{ abT('COM_AIBOOST_FOOTER_DOCS') }}</a>
    <a :href="supportUrl" target="_blank" rel="noopener">{{ abT('COM_AIBOOST_FOOTER_SUPPORT') }}</a>
    <span v-if="version" class="ab-foot__version">{{ version }}</span>
  </footer>
</template>

<script>
import { abUrl } from '../outboundLinks.js'
export default {
  name: 'AppFooter',
  setup() {
    const boot = window.aiBoostBootstrap || {}
    const version = boot.version ? ('v' + String(boot.version).replace(/^v/, '')) : ''
    return {
      version,
      year: new Date().getFullYear(),
      docsUrl: abUrl('docs'),
      supportUrl: abUrl('support'),
    }
  },
}
</script>

