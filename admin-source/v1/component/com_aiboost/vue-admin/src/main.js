import { createApp } from 'vue'
import AppShell from './AppShell.vue'
import AbIcon from './components/AbIcon.vue'
import ToggleRow from './components/ToggleRow.vue'
import OnOffSwitch from './components/OnOffSwitch.vue'
import SectionHeader from './components/SectionHeader.vue'
import BusyState from './components/BusyState.vue'
import TransText from './components/TransText.vue'
import HelpButton from './components/HelpButton.vue'
import HelpPanel from './components/HelpPanel.vue'
import ToastStack from './components/ToastStack.vue'
import { abGrow } from './growToFit.js'
import { createSpaRouter } from './router.js'
import { t } from './i18n.js'
import { bootFileArrived, drawMissingBootFile } from './bootFileMissing.js'
import { abUrl } from './outboundLinks.js'
import './shell.css'

/**
 * global called `t` is shadowed by any component that binds a loop variable
 * called `t`, and it would then quietly stop translating in exactly that file.
 */
function installGlobals(app) {
  app.component('AbIcon', AbIcon)
  app.component('ToggleRow', ToggleRow)
  app.component('OnOffSwitch', OnOffSwitch)
  app.component('SectionHeader', SectionHeader)
  app.component('BusyState', BusyState)
  app.component('TransText', TransText)
  app.component('HelpButton', HelpButton)
  app.component('HelpPanel', HelpPanel)
  app.component('ToastStack', ToastStack)
  app.directive('ab-grow', abGrow)
  app.config.globalProperties.abT = t
  app.config.globalProperties.abUrl = abUrl
  return app
}

document.addEventListener('DOMContentLoaded', () => {
  const el = document.getElementById('ab-app')
  if (!el) return
  const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || null
  if (!bootFileArrived(boot)) {
    drawMissingBootFile(el, boot)
    return
  }
  const app = installGlobals(createApp(AppShell))
  app.use(createSpaRouter())
  app.mount(el)
})
