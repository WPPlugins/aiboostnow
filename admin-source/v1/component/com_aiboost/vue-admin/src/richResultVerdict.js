const TONE = { unknown: 'ab-badge--info', missing: 'ab-badge--warning', eligible: 'ab-badge--success', aiOnly: '' }

const WORD = {
  unknown: 'COM_AIBOOST_AUDIT_ELIG_UNKNOWN',
  missing: 'COM_AIBOOST_AUDIT_ELIG_NO',
  eligible: 'COM_AIBOOST_AUDIT_ELIG_YES',
  aiOnly: 'COM_AIBOOST_AUDIT_ELIG_AI_READS',
}

export function verdictOf(eligibility) {
  if (!eligibility.recognised) return 'unknown'
  if (!eligibility.eligible) return 'missing'
  return eligibility.aiOnly === true ? 'aiOnly' : 'eligible'
}

export function verdictTone(eligibility) {
  return TONE[verdictOf(eligibility)]
}

export function verdictWordKey(eligibility) {
  return WORD[verdictOf(eligibility)]
}

export function retiredMarkKey(eligibility) {
  return eligibility.retired === true ? 'COM_AIBOOST_RICHRESULT_RETIRED' : ''
}
