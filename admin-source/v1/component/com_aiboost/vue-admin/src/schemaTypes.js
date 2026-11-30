import { t as abT } from './i18n.js'

function businessTypesTablePublishedByTheServer(name) {
  const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
  const tables = boot.businessTypes || {}
  return tables[name] || null
}

export function schemaCategories() {
  return (businessTypesTablePublishedByTheServer('categories') || []).map((cat) => ({
    label: abT(cat.labelKey),
    anchor: cat.anchor,
    types: (cat.types || []).map((type) => ({ value: type.value, label: abT(type.labelKey) })),
  }))
}

export function schemaTypeOptions() {
  return schemaCategories().flatMap((c) => c.types)
}

/**
 * @param {string} value
 * @returns {string}
 */
export function typeLabel(value) {
  const opt = schemaTypeOptions().find((o) => o.value === value)
  return opt ? opt.label : (value || 'Organization')
}

/**
 * @returns {string} empty when the manifest offers no unset option
 */
export function unsetTypeLabel() {
  const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
  for (const screen of Object.values(boot.manifest || {})) {
    for (const field of (screen && screen.fields) || []) {
      if (field.key === 'schema_type' && field.options && field.options['']) {
        return abT(field.options[''])
      }
    }
  }
  return ''
}
