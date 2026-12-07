// Helpers for room chat.

export const POLL_MS = 5000
export const PAGE_SIZE = 50

// Adds new messages to the list. A message that is already there (same id) is not added twice.
export function mergeMessages(existing, incoming) {
  const seen = new Set(existing.map((m) => m.id))
  const fresh = incoming.filter((m) => !seen.has(m.id))
  if (fresh.length === 0) return existing
  return [...existing, ...fresh].sort((a, b) => a.id - b.id)
}

export { formatChatTime as formatTime } from './time.js'
