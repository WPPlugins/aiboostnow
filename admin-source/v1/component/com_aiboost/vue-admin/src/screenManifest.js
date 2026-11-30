import { isFieldActive, seedValues } from './screenState.js'

/**
 * @param {string} screen the manifest screen id — `org`, `titles`, `social`, …
 *        It is the SCREEN, not the manifest tab: two screens may draw one tab
 *        (`org` and `schema` are both `box1`) and each serves only its own
 *        sections. See `Screens::SCREENS` on the server.
 * @returns {Object} a Vue mixin exposing `servedKeys`, `serves()`, `manifestField()`
 */
export function screenManifestMixin(screen) {
  return {
    computed: {
      servedKeys() {
        const out = {}
        for (const f of manifestFields(screen)) out[f.key] = true
        return out
      },
    },

    methods: {
      serves(key) {
        return this.servedKeys[key] === true
      },

      isActive(key) {
        const fields = manifestFields(screen)
        const field = fields.find((f) => f.key === key)
        return field ? isFieldActive(fields, this.s || {}, field, savedFieldElsewhere) : true
      },

      manifestField(key) {
        const found = manifestFields(screen).find((f) => f.key === key)
        return found || {
          key,
          type: 'text',
          default: '',
          labelKey: key,
          descriptionKey: '',
          hintKey: '',
          options: {},
          picks: '',
          multi: false,
          dependsOn: null,
          dependsOnValue: null,
          dependsOnOr: null,
        }
      },
    },
  }
}

export function manifestFields(screen) {
  const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
  const entry = (boot.manifest || {})[screen]
  return (entry && Array.isArray(entry.fields)) ? entry.fields : []
}

/**
 * @param {string} key a `dependsOn` parent drawn by another screen
 * @returns {?{field:Object,value:string|string[]}} its declaration from the screen that owns it,
 *          and its saved value
 */
export function savedFieldElsewhere(key) {
  const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
  const settings = boot.settings || {}

  for (const entry of Object.values(boot.manifest || {})) {
    const field = ((entry && entry.fields) || []).find((f) => f.key === key)
    if (field) return { field, value: seedValues([field], settings)[key] }
  }

  return null
}

export function displacementNoteKey(key) {
  const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
  return (boot.displacedBy || {})[key] || ''
}
