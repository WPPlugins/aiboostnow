import { reactive } from 'vue'

export const SWITCHED_ON_KEY = 'COM_AIBOOST_CRAWLERS_ROBOTS_SWITCHED_ON'

const ROBOTS_SCREEN = 'robots'

export const switchedOnState = reactive({
  robotsSwitchedOn: typeof window !== 'undefined' && (window.aiBoostBootstrap || {}).robotsSwitchedOn === true,
})

export function switchedOnNotice(state) {
  return state && state.robotsSwitchedOn === true ? { key: SWITCHED_ON_KEY } : null
}

export function ownerSavedOnScreen(state, screen, written) {
  if (screen === ROBOTS_SCREEN && Array.isArray(written) && written.length > 0) {
    state.robotsSwitchedOn = false
  }
}
