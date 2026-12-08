import { tokenStore } from './api.js'

// "Remind me later" is remembered for the current login only. Every login makes a new token,
// so the notice comes back at the next login and does not repeat inside one session.
const SNOOZE_KEY = 'oneni_policy_snooze'

export const CHECK_MS = 120000 // ask the server again every two minutes while the tab is open

const marker = (updateId) => `${updateId}:${tokenStore.get() ?? ''}`

export function isSnoozed(updateId) {
  try { return localStorage.getItem(SNOOZE_KEY) === marker(updateId) } catch { return false }
}

export function snooze(updateId) {
  try { localStorage.setItem(SNOOZE_KEY, marker(updateId)) } catch { /* storage blocked: it may show again, which is safe */ }
}
