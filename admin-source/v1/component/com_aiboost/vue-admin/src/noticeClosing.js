export function afterClosing(gone, notice) {
  const { key, mark } = notice.closing || { key: notice.id, mark: true }
  return { ...(gone || {}), [key]: mark }
}
