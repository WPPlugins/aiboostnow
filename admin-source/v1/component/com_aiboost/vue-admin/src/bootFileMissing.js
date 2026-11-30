export function bootFileArrived(boot) {
  return !!boot && boot.bootFileLoaded === true
}

export function drawMissingBootFile(el, boot) {
  el.className = 'ab-alert ab-alert--danger ab-alert--block'
  el.textContent = (boot && boot.bootFileMissingNotice) || ''
}
