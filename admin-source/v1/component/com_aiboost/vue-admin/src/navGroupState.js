export function seedOpenGroups(groups, stored) {
  const state = {}
  for (const group of groups) {
    state[group.id] = Object.prototype.hasOwnProperty.call(stored, group.id)
      ? !!stored[group.id]
      : group.defaultOpen !== false
  }
  return state
}

export function storeToggle(stored, id, open) {
  return { ...stored, [id]: !!open }
}
