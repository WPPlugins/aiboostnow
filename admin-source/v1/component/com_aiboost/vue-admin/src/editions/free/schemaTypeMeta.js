import { t as abT } from '../../i18n.js'

let _areaServedMeta = null
export function areaServedMeta() {
  if (_areaServedMeta) return _areaServedMeta
  _areaServedMeta = {
    LocalBusiness: {
      label: abT('COM_AIBOOST_SCHEMA_AREAMETA_LOCAL_BUSINESS_LABEL'),
      ph:    abT('COM_AIBOOST_SCHEMA_AREAMETA_LOCAL_BUSINESS_PH'),
    },
  }
  return _areaServedMeta
}

let _typeMeta = null
export function typeMeta() {
  if (_typeMeta) return _typeMeta
  _typeMeta = {
    Organization: {
      title: abT('COM_AIBOOST_SCHEMA_TM_ORGANIZATION_TITLE'),
      description: abT('COM_AIBOOST_SCHEMA_TM_ORGANIZATION_DESC'),
      fields: [
        { label: abT('COM_AIBOOST_SCHEMA_TM_ORGANIZATION_F1_LABEL'), text: abT('COM_AIBOOST_SCHEMA_TM_ORGANIZATION_F1_TEXT') },
        { label: abT('COM_AIBOOST_SCHEMA_TM_ORGANIZATION_F2_LABEL'), text: abT('COM_AIBOOST_SCHEMA_TM_ORGANIZATION_F2_TEXT') },
        { label: abT('COM_AIBOOST_SCHEMA_TM_ORGANIZATION_F3_LABEL'), text: abT('COM_AIBOOST_SCHEMA_TM_ORGANIZATION_F3_TEXT') },
      ],
    },
    LocalBusiness: {
      title: abT('COM_AIBOOST_SCHEMA_TM_LOCAL_BUSINESS_TITLE'),
      description: abT('COM_AIBOOST_SCHEMA_TM_LOCAL_BUSINESS_DESC'),
      fields: [
        { label: abT('COM_AIBOOST_SCHEMA_TM_LOCAL_BUSINESS_F1_LABEL'), text: abT('COM_AIBOOST_SCHEMA_TM_LOCAL_BUSINESS_F1_TEXT') },
        { label: abT('COM_AIBOOST_SCHEMA_TM_LOCAL_BUSINESS_F2_LABEL'), text: abT('COM_AIBOOST_SCHEMA_TM_LOCAL_BUSINESS_F2_TEXT') },
        { label: abT('COM_AIBOOST_SCHEMA_TM_LOCAL_BUSINESS_F3_LABEL'), text: abT('COM_AIBOOST_SCHEMA_TM_LOCAL_BUSINESS_F3_TEXT') },
      ],
    },
  }
  return _typeMeta
}

export function hoursLabels() {
  return {
    LocalBusiness: abT('COM_AIBOOST_SCHEMA_HOURSLABEL_LOCAL_BUSINESS'),
  }
}

export function operationsLabels() {
  return {
    LocalBusiness: abT('COM_AIBOOST_SCHEMA_OPSLABEL_LOCAL_BUSINESS'),
  }
}
