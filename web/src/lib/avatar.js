// The number of colours an avatar can have, and which one a name gets (the same name always gets the same one).
export const LOOK_COUNT = 4

export function lookIndex(name) {
  let sum = 0
  for (const ch of String(name ?? '')) sum = (sum + ch.codePointAt(0)) % 9973
  return sum % LOOK_COUNT
}

export function initials(name) {
  const parts = String(name ?? '').trim().split(/\s+/).filter(Boolean)
  if (parts.length === 0) return '?'
  return (parts[0][0] + (parts.length > 1 ? parts[parts.length - 1][0] : '')).toUpperCase()
}
