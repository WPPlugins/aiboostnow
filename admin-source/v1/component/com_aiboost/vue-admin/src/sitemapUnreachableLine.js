export function unreachableLine(preview, file = '') {
  const http = preview && typeof preview.http === 'number' && preview.http > 0 ? preview.http : null

  if (file) {
    return http === null
      ? { key: 'COM_AIBOOST_SITEMAP_FILE_NO_ANSWER_BODY', params: { file } }
      : { key: 'COM_AIBOOST_SITEMAP_FILE_UNREACHABLE_BODY', params: { file, status: http } }
  }

  return http === null
    ? { key: 'COM_AIBOOST_SITEMAP_NO_ANSWER_BODY', params: {} }
    : { key: 'COM_AIBOOST_SITEMAP_UNREACHABLE_BODY', params: { status: http } }
}
