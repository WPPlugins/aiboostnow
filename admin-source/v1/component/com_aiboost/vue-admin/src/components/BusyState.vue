<!--
  AI Boost — BusyState (order 0302)

  The ONE busy state in this admin. It goes WHERE THE RESULT WILL GO, so an
  area that is waiting is never blank: a blank pause reads as broken, and this
  product's whole positioning is that it tells the truth about what it is doing.

  Two rules it exists to enforce:

    1. A wait is NAMED. "Reading the page…" beats a bare spinner — it tells the
       reader the product knows what it is doing, and a named wait feels
       shorter. `label` is required for exactly that reason.
    2. A wait that is genuinely slow says why (`note`), so 20 seconds of
       fetching a live page does not read as a hang.

  Failure is NOT this component's job — a request that fails must say so where
  the result would have been (an .ab-alert--danger), never by a spinner that
  simply stops. See api.js for the timeout that guarantees this can always end.

  Usage:
    <BusyState label="Reading the page…" note="We fetch the page from your server." />
    <BusyState label="Saving…" inline />

  Registered globally in main.js, so no per-file import is needed.
-->
<template>
  <div :class="['ab-busy', { 'ab-busy--inline': inline }]" role="status" aria-live="polite">
    <span :class="['ab-spinner', inline ? 'ab-spinner--sm' : 'ab-spinner--lg']" aria-hidden="true"></span>
    <span class="ab-busy__label">
      {{ label }}
      <span v-if="note" class="ab-busy__note">{{ note }}</span>
    </span>
  </div>
</template>

<script>
export default {
  name: 'BusyState',
  props: {
    label:  { type: String, required: true },
    note:   { type: String, default: '' },
    inline: { type: Boolean, default: false },
  },
}
</script>
