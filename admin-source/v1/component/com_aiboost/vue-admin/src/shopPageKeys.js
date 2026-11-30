import { isWordPress } from './cms.js'

export const SHOP_PAGE_WHY_KEYS = isWordPress() ? { shop_page: 'COM_AIBOOST_PAGES_WHY_SHOP_PAGE' } : {}
export const SHOP_REASON_KEYS = isWordPress() ? { shop_page: 'COM_AIBOOST_AUDIT_IDX_REASON_USER' } : {}
export const SHOP_HEADING_KEYS = isWordPress() ? { shop_page: 'COM_AIBOOST_AUDIT_IDX_GROUP_SHOP' } : {}
