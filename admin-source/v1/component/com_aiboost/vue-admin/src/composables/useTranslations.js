import { ref, reactive } from 'vue'
import { multilangRows, multilangSave } from '../api.js'
import { createAutosave } from '../autosave.js'

/** @type {import('vue').Ref<Array<{tag:string,title:string,sef:string}>>} */
export const languages = ref([])

/** @type {Record<string, Record<string, string>>} */
export const translations = reactive({})

const failures = reactive({})

const pair = (fieldKey, langCode) => fieldKey + '|' + langCode

let loading = null

const autosave = createAutosave({
  payload: (keys) => {
    const rows = {}
    for (const key of keys) {
      const [fieldKey, langCode] = key.split('|')
      rows[fieldKey] = rows[fieldKey] || {}
      rows[fieldKey][langCode] = getT(fieldKey, langCode)
    }
    return rows
  },
  write: async (keys, rows) => {
    const answer = await multilangSave(rows)
    return { written: answer.written, values: answer.rows }
  },
  onResult: ({ written, failed, stored, error }) => {
    if (!error) holdRows(stored, written)
    for (const key of written) delete failures[key]
    for (const key of failed) failures[key] = true
  },
})

function holdRows(rows, only) {
  for (const key of only) {
    const [fieldKey, langCode] = key.split('|')
    if (!translations[fieldKey]) translations[fieldKey] = {}
    translations[fieldKey][langCode] = ((rows || {})[fieldKey] || {})[langCode] || ''
  }
}

export function loadTranslationData() {
  const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
  languages.value = Array.isArray(boot.offeredLanguages) ? boot.offeredLanguages : []
  if (loading) return loading
  loading = multilangRows().then((rows) => {
    for (const [fieldKey, langMap] of Object.entries(rows)) {
      translations[fieldKey] = { ...langMap }
    }
  }).catch(() => { loading = null })
  return loading
}

export function getT(fieldKey, langCode) {
  return (translations[fieldKey] || {})[langCode] || ''
}

export function setT(fieldKey, langCode, value) {
  if (!translations[fieldKey]) translations[fieldKey] = {}
  translations[fieldKey][langCode] = value
  autosave.note([pair(fieldKey, langCode)])
}

export function rowFailed(fieldKey, langCode) {
  return failures[pair(fieldKey, langCode)] === true
}

export function flushTranslations() {
  return autosave.flushNow()
}

export function forgetTranslations() {
  for (const fieldKey of Object.keys(translations)) delete translations[fieldKey]
  loading = null
}
