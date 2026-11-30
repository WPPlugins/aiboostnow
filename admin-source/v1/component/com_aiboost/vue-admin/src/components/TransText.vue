<!--
  TransText — render a translated sentence whose FORMATTING lives in the template.

  Order 0285 run 5, the markup-in-strings rule. Joomla's manual discourages HTML
  inside a language string and says to keep the "HTML syntax outside the language
  strings in the appropriate place". The problem that creates: a sentence like

      Emits a <code>WebSite</code> entity on the homepage to signal site identity.

  has to stay ONE translatable sentence — a translator must be able to move the
  `<code>` token anywhere the target language's word order wants it — while the
  `<code>` itself never enters the string a translator edits.

  So the string keeps a NAMED slot and the template fills it:

      TransText :text="abT('COM_..._HELP')"
        template #entity ... code WebSite /code ... /template
      /TransText

      ...with COM_..._HELP reading, in the .ini:
      "Emits a {entity} entity on the homepage to signal site identity."
      (The example is written without angle brackets on purpose: a live-looking
      tag in this comment reads as a second template to anything that parses
      the file, this guard included.)

  The component splits the RESOLVED text on `{name}` and renders the matching
  slot in place. The slot can therefore appear anywhere in the sentence, in any
  order, and a language that needs it first simply writes it first. A `{name}`
  with no matching slot renders verbatim — which is exactly what the product's
  own brace tokens (`{page_title}`, `{sitename}`) need, so a title-template help
  string cannot be mangled by this component.

  Why named slots and not `%1$s`: this codebase's resolver (`i18n.js::substitute`,
  `HealthCheckService::trf`) already substitutes `{name}`, both were built that
  way in Batch 0 / P1, and a name survives a translator's reordering better than a
  number because it says WHAT it holds. Guard 5 in audit-language-keys.py checks
  `%1$s`, `%s` and `{name}` alike, so either convention is enforced.

  (No @copyright line: no other .vue in this tree carries one, and a bare domain
  literal here fails OutboundLinksSourceOfTruthTest — since order 0279 every
  user-visible URL comes from OutboundLinks, never from a hard-coded string.)
-->
<template>
  <component :is="tag"><template v-for="(part, i) in parts" :key="i"><slot
    v-if="part.slot && $slots[part.name]" :name="part.name"
  /><template v-else>{{ part.text }}</template></template></component>
</template>

<script>
export default {
  name: 'TransText',
  props: {
    text: { type: String, required: true },
    tag: { type: String, default: 'span' },
  },
  computed: {
    parts() {
      const out = []
      const re = /\{([a-z_][a-z0-9_]*)\}/gi
      let last = 0
      let m
      while ((m = re.exec(this.text)) !== null) {
        if (m.index > last) {
          out.push({ slot: false, text: this.text.slice(last, m.index) })
        }
        if (this.$slots[m[1]]) {
          out.push({ slot: true, name: m[1] })
        } else {
          out.push({ slot: false, text: m[0] })
        }
        last = m.index + m[0].length
      }
      if (last < this.text.length) {
        out.push({ slot: false, text: this.text.slice(last) })
      }
      return out
    },
  },
}
</script>
