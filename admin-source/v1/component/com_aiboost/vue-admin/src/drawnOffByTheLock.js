export const SWITCHES_HELD_OFF = 'abSwitchesHeldOff'

export const drawnOffByTheLock = {
  inject: { switchesHeldOff: { from: SWITCHES_HELD_OFF, default: null } },
  computed: {
    heldOff() { return Boolean(this.switchesHeldOff && this.switchesHeldOff()) },
  },
}
