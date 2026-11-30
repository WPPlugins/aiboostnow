<template>
  <div class="ab-toast-stack" role="region" aria-live="polite" :aria-label="abT('COM_AIBOOST_TOAST_REGION')"
       :class="{ 'ab-toast-stack--under-help': place }" :style="place">
    <transition-group name="ab-toast" tag="div">
      <div v-for="t in toasts" :key="t.id"
           :class="['ab-toast', 'ab-toast--' + t.severity]"
           role="alert">
        <AbIcon class="ab-toast__icon" :name="iconName(t.severity)" />
        <div class="ab-toast__body">{{ t.message }}</div>
        <button type="button" class="ab-toast__close"
                :aria-label="abT('COM_AIBOOST_TOAST_DISMISS')" @click="dismiss(t.id)">×</button>
      </div>
    </transition-group>
  </div>
</template>

<script>
import { ref, watch, onMounted, onBeforeUnmount } from 'vue'
import { useToast, stackPlace } from '../composables/useToast.js'
import { useMobileDrawer } from '../composables/useMobileDrawer.js'
import AbIcon from './AbIcon.vue'

export default {
  name: 'ToastStack',
  components: { AbIcon },

  setup () {
    const { toasts, dismiss } = useToast()
    const { isMobile } = useMobileDrawer()
    const place = ref(null)

    function measure () {
      const box = (sel) => {
        const el = document.querySelector(sel)
        return el ? el.getBoundingClientRect() : null
      }
      place.value = stackPlace({
        narrow: isMobile.value,
        anchor: box('#ab-app .ab-help-btn') || box('#ab-app .ab-pagehead__row'),
        column: box('#ab-app .ab-page'),
        scrollY: window.scrollY,
        viewportWidth: document.documentElement.clientWidth,
      })
    }
    function onResize () {
      if (toasts.length) measure()
    }

    watch(() => toasts.length, (now, before) => {
      if (now > (before || 0)) measure()
    })
    onMounted(() => window.addEventListener('resize', onResize))
    onBeforeUnmount(() => window.removeEventListener('resize', onResize))

    function iconName (sev) {
      switch (sev) {
        case 'error':   return 'err'
        case 'warning': return 'warn'
        case 'success': return 'ok'
        default:        return 'info'
      }
    }
    return { toasts, dismiss, iconName, place }
  },
}
</script>

<style>
.ab-toast-stack {
  position: fixed;
  top: var(--ab-toast-top, 1rem);
  right: 1rem;
  z-index: var(--ab-z-toast);
  display: flex;
  flex-direction: column;
  gap: .5rem;
  max-width: min(420px, calc(100vw - 2rem));
  pointer-events: none;
}
.ab-toast-stack--under-help { margin-top: .5rem; }

.ab-toast__close {
  flex: 0 0 auto;
  background: transparent;
  border: 0;
  font-size: 1.25rem;
  line-height: 1;
  padding: 0 .15rem;
  cursor: pointer;
  color: inherit;
  opacity: .55;
}
.ab-toast__close:hover { opacity: 1; }

.ab-toast--error   { border-left-color: var(--ab-danger);  background-image: linear-gradient(var(--ab-danger-soft),  var(--ab-danger-soft)); }
.ab-toast--warning { border-left-color: var(--ab-warning); background-image: linear-gradient(var(--ab-warning-soft), var(--ab-warning-soft)); }
.ab-toast--success { border-left-color: var(--ab-success); background-image: linear-gradient(var(--ab-success-soft), var(--ab-success-soft)); }
.ab-toast--info    { border-left-color: var(--ab-info);    background-image: linear-gradient(var(--ab-info-soft),    var(--ab-info-soft)); }

/* The glyph, the size and the four colours are argued at .ab-toast__icon in v1/component/com_aiboost/media/css/ab-components.css */
.ab-toast .ab-toast__icon { width: 1.1rem; height: 1.1rem; }

.ab-toast--error   .ab-toast__icon { color: var(--ab-danger); }
.ab-toast--warning .ab-toast__icon { color: var(--ab-warning); }
.ab-toast--success .ab-toast__icon { color: var(--ab-success); }
.ab-toast--info    .ab-toast__icon { color: var(--ab-info); }

.ab-toast-enter-from { opacity: 0; transform: translateX(16px); }
.ab-toast-enter-active,
.ab-toast-leave-active { transition: opacity .18s ease, transform .18s ease; }
.ab-toast-leave-to   { opacity: 0; transform: translateX(16px); }
</style>
