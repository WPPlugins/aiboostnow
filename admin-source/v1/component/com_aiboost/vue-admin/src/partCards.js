import { declaredGroups, settingsTo } from './navigation.js'
import { OUTPUT_GROUPS } from './switchedOffGroups.js'
import { PER_ARTICLE, ownCards, partLines } from '#edition/partCardLines.js'

const GROUP = Object.fromEntries(OUTPUT_GROUPS.map((group) => [group.group, group]))
const MENU_ORDER = declaredGroups().flatMap((group) => group.items).map((item) => item.id)
const menuPlace = (card) => {
  const place = MENU_ORDER.indexOf((GROUP[card.id] || {}).tab || card.id)
  return place < 0 ? MENU_ORDER.length : place
}

const USAGE_SIGNAL = {
  needs: 'enable_robots',
  answers: ['content_signal_search', 'content_signal_ai_input', 'content_signal_ai_train'],
  noneKey: 'COM_AIBOOST_DASH_CARD_USAGE_NONE',
}

const INDEXNOW_SENDING = {
  keyed: 'indexnow_key',
  keyShape: /^[A-Za-z0-9\-]{8,128}$/,
  sends: 'indexnow_auto_submit',
  noKeyKey: 'COM_AIBOOST_DASH_CARD_INDEXNOW_NO_KEY',
  notSendingKey: 'COM_AIBOOST_DASH_CARD_INDEXNOW_AUTO_OFF',
}

const LINES = partLines({ usageSignal: USAGE_SIGNAL, indexNowSending: INDEXNOW_SENDING })

/**
 * @param {{manifest?: Record<string, {fields?: Array<{key:string, default:*}>}>,
 *          coreDefaults?: Record<string,string>}} boot `window.aiBoostBootstrap`
 * @returns {Record<string,string>} every manifest default the page carries
 */
export function settingDefaults(boot) {
  const out = {}
  for (const screen of Object.values((boot && boot.manifest) || {})) {
    for (const field of (screen && screen.fields) || []) out[field.key] = String(field.default ?? '')
  }
  return { ...out, ...((boot && boot.coreDefaults) || {}) }
}

/**
 * @param {{rows: Array<{group:string, titleKey:string, on:boolean, contestedBy:boolean}>,
 *          settings: Record<string,string>, defaults: Record<string,string>,
 *          customFields?: Record<string, {states?: Record<string,string>}>,
 *          held?: {keys: string[], wordKey: string}|null}} input `settings` as published; `held` names the keys
 *          the lock holds, whose line or card draws the padlock in place of On or Off, `wordKey` its tooltip
 * @returns {Array<{id:string, titleKey:string, to:*, on:boolean, tone:'on'|'off'|'contested', heldKey?:string,
 *                  lines: Array<{key:string, labelKey:string, on:boolean, carriers?:string[], noneKey?:string, heldKey?:string}>}>}
 */
export function partCards({ rows, settings, defaults, customFields, held }) {
  const holds = (key) => Boolean(held) && held.keys.includes(key)
  const value = (key) => String((settings || {})[key] ?? (defaults || {})[key] ?? '')
  const isOn = (key) => value(key) === '1'
  const carrying = (carriers) => carriers
    .filter(([key, , shape, ids]) => ids(value(key)).some((id) => shape.test(id)))
    .map(([, labelKey]) => labelKey)
  const answered = (key) => ['yes', 'no'].includes(value(key).trim().toLowerCase())
  const writing = (key, labelKey, { needs, answers, noneKey }) => {
    if (!isOn(needs)) return { key, labelKey, on: false }
    return answers.some(answered) ? { key, labelKey, on: true } : { key, labelKey, on: false, noneKey }
  }
  const phpTrim = (text) => text.replace(/^[ \t\n\r\0\x0B]+|[ \t\n\r\0\x0B]+$/g, '')
  const sending = (key, labelKey, { keyed, keyShape, sends, noKeyKey, notSendingKey }) => {
    if (!keyShape.test(phpTrim(value(keyed)))) return { key, labelKey, on: false, noneKey: noKeyKey }
    return isOn(sends) ? { key, labelKey, on: true } : { key, labelKey, on: false, noneKey: notSendingKey }
  }
  const hidden = PER_ARTICLE.sets.some((set) =>
    Object.values(((customFields || {})[set] || {}).states || {}).includes('unpublished'))
  const lines = (spec) => spec.map(([key, labelKey, carriers, written]) => {
    if (holds(key)) return { key, labelKey, on: false, heldKey: held.wordKey }
    if (key === PER_ARTICLE.key && hidden && isOn(key)) return { key, labelKey, on: false, noneKey: PER_ARTICLE.waitingKey }
    if (carriers && isOn(key)) return { key, labelKey, on: true, carriers: carrying(carriers) }
    if (written && isOn(key)) return written.sends ? sending(key, labelKey, written) : writing(key, labelKey, written)
    return { key, labelKey, on: isOn(key) }
  })

  const heldWhole = (card) => holds((GROUP[card.id] || {}).switch)
    || (card.lines.length > 0 && card.lines.every((line) => line.heldKey))
  const cards = (rows || []).map((row) => ({
    id: row.group,
    titleKey: row.titleKey,
    to: settingsTo(row.group),
    on: row.on === true,
    tone: row.contestedBy === true ? 'contested' : row.on ? 'on' : 'off',
    lines: lines(LINES[row.group] || []),
  }))

  for (const own of ownCards) {
    const drawn = lines(own.lines)
    const on = drawn.some((line) => line.on)
    cards.push({ id: own.id, titleKey: own.titleKey, to: own.to, on, tone: on ? 'on' : 'off', lines: drawn })
  }

  for (const card of cards) if (heldWhole(card)) card.heldKey = held.wordKey

  return cards.sort((a, b) => menuPlace(a) - menuPlace(b))
}
