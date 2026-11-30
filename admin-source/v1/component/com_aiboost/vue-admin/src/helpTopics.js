import { abUrl } from './outboundLinks.js'
import { HELP_TOPICS, SCREEN_TOPICS, PAGE_TOPICS, EXTENSION_TOPICS } from '#edition/helpTopicList.js'

export { HELP_TOPICS, SCREEN_TOPICS, PAGE_TOPICS, EXTENSION_TOPICS }

export function helpTopicIds() {
  return Object.keys(HELP_TOPICS)
}

export function isHelpTopic(id) {
  return Object.prototype.hasOwnProperty.call(HELP_TOPICS, id)
}

export function helpTopicLabelKey(id) {
  return HELP_TOPICS[id] || ''
}

export function helpTopicPageUrl(id) {
  const docs = abUrl('docs')
  return isHelpTopic(id) ? docs + '/' + id : docs
}

export function screenHelpTopic(screen) {
  return Object.prototype.hasOwnProperty.call(SCREEN_TOPICS, screen) ? SCREEN_TOPICS[screen] : ''
}

export function pageHelpTopic(page) {
  return Object.prototype.hasOwnProperty.call(PAGE_TOPICS, page) ? PAGE_TOPICS[page] : ''
}

export function extensionHelpTopic(extension) {
  return Object.prototype.hasOwnProperty.call(EXTENSION_TOPICS, extension) ? EXTENSION_TOPICS[extension] : ''
}
