export const SECTION_ANCHORS = {
  'search-engines': {
    included_content: 'ab-sec-sitemap',
    overview:         'ab-sec-sitemap',
    exclusions:       'ab-sec-sitemap',
    news:             'ab-sec-sitemap-news',
    advanced:         'ab-sec-sitemap-advanced',
  },
  aeo: {
    site_guide:        'ab-sec-aeo-llms',
    llms_full:         'ab-sec-aeo-llms-full',
    url_submission:    'ab-sec-aeo-indexnow',
    plain_text_copies: 'ab-sec-aeo-plain-text',
    machine_readable:  'ab-sec-aeo-plain-text',
  },
  analytics: {
    google:       'ab-sec-analytics-ga4',
    ga4:          'ab-sec-analytics-ga4',
    gtm:          'ab-sec-analytics-gtm',
    pixel:        'ab-sec-analytics-pixel',
    verification: 'ab-sec-analytics-verification',
  },
  robots: {
    file:            'ab-sec-robots-file',
    robots:          'ab-sec-robots-file',
    crawler_rules:   'ab-sec-robots-crawler-rules',
    seo_tools:       'ab-sec-robots-seo-tools',
    scraper:         'ab-sec-robots-seo-tools',
    usage_signals:   'ab-sec-robots-usage-signals',
    content_signals: 'ab-sec-robots-usage-signals',
  },
}

export function anchorForSection(tab, section) {
  const map = SECTION_ANCHORS[tab]
  const asked = String(section || '')
  if (!map || !Object.prototype.hasOwnProperty.call(map, asked)) return ''

  return map[asked]
}

export function scrollToAnchor(anchorId) {
  if (!anchorId || typeof document === 'undefined') return false
  const target = document.getElementById(anchorId)
  if (!target || typeof target.scrollIntoView !== 'function') return false
  target.scrollIntoView({ block: 'start' })

  if (typeof requestAnimationFrame === 'function') {
    requestAnimationFrame(() => requestAnimationFrame(() => {
      if (document.getElementById(anchorId) === target) target.scrollIntoView({ block: 'start' })
    }))
  }

  return true
}

export function scrollToSection(tab, section) {
  return scrollToAnchor(anchorForSection(tab, section))
}
