<!-- Placed once for every settings screen in screens/CarriedScreen.vue, beside <HelpPanel>. -->
<template>
  <button
    type="button"
    class="ab-btn ab-btn--default ab-help-btn"
    :aria-expanded="open ? 'true' : 'false'"
    aria-controls="ab-help-panel"
    @click="onClick"
  >
    <AbIcon name="help" />
    <span class="ab-help-btn__label">
      <span class="ab-help-btn__word" :class="{ 'ab-help-btn__word--off': open }">{{ abT('COM_AIBOOST_HELP_SHOW') }}</span>
      <span class="ab-help-btn__word" :class="{ 'ab-help-btn__word--off': !open }">{{ abT('COM_AIBOOST_HELP_HIDE') }}</span>
    </span>
  </button>
</template>

<script>
import AbIcon from './AbIcon.vue'
import { useHelpPanel } from '../composables/useHelpPanel.js'

export default {
  name: 'HelpButton',
  components: { AbIcon },
  props: {
    /** A `helpTopics.js` id. Passed through so the panel knows what to load. */
    topic: { type: String, required: true },
  },
  setup(props) {
    const { open, toggle, load } = useHelpPanel()

    function onClick() {
      if (!open.value) load(props.topic)
      toggle()
    }

    return { open, onClick }
  },
}
</script>
