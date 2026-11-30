export const PER_ARTICLE = {
  key: '',
  sets: [],
  waitingKey: '',
}

export function partLines({ usageSignal, indexNowSending }) {
  return {
    titles: [
      ['enable_canonical', 'COM_AIBOOST_DASH_CARD_CANONICAL'],
      ['noindex_search', 'COM_AIBOOST_DASH_CARD_NOINDEX_SEARCH'],
      ['noindex_tag', 'COM_AIBOOST_DASH_CARD_NOINDEX_TAG'],
    ],
    schema: [
      ['website_schema_enabled', 'COM_AIBOOST_DASH_CARD_WEBSITE'],
      ['webpage_schema_enabled', 'COM_AIBOOST_DASH_CARD_WEBPAGE'],
      ['article_schema_enabled', 'COM_AIBOOST_DASH_CARD_ARTICLE'],
      ['breadcrumb_schema_enabled', 'COM_AIBOOST_DASH_CARD_BREADCRUMBS'],
    ],
    social: [
      ['enable_opengraph', 'COM_AIBOOST_DASH_CARD_OPEN_GRAPH'],
      ['enable_twitter_cards', 'COM_AIBOOST_DASH_CARD_X_CARDS'],
    ],
    sitemap: [
      ['sitemap_articles', 'COM_AIBOOST_DASH_CARD_ARTICLES'],
      ['sitemap_categories', 'COM_AIBOOST_DASH_CARD_CATEGORY_PAGES'],
      ['sitemap_menu_items', 'COM_AIBOOST_DASH_CARD_MENU_PAGES'],
      ['sitemap_tags', 'COM_AIBOOST_DASH_CARD_TAG_PAGES'],
    ],
    aeo: [
      ['enable_llms', 'COM_AIBOOST_DASH_CARD_SITE_GUIDE'],
      ['enable_indexnow', 'COM_AIBOOST_DASH_CARD_INDEXNOW', null, indexNowSending],
    ],
    crawlers: [
      ['enable_robots', 'COM_AIBOOST_DASH_CARD_ROBOTS_LINES'],
      ['enable_content_signals', 'COM_AIBOOST_DASH_CARD_USAGE_SIGNAL', null, usageSignal],
    ],
  }
}

export const ownCards = []
