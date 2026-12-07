// Helpers for the monthly boards.
import { currentYearMonth } from './time.js'

const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']

// "2026-11" -> "November 2026"
export function monthLabel(value) {
  const [year, month] = String(value).split('-').map(Number)
  return MONTHS[month - 1] ? `${MONTHS[month - 1]} ${year}` : String(value)
}

// The current month (Sri Lanka time) and the 11 before it, newest first, without months that already have a board.
export function monthOptions(now, taken = [], count = 12) {
  const out = []
  let { year, month } = currentYearMonth(now)
  for (let i = 0; i < count; i++) {
    const value = `${year}-${String(month).padStart(2, '0')}`
    if (!taken.includes(value)) out.push({ value, label: monthLabel(value) })
    month -= 1
    if (month === 0) { month = 12; year -= 1 }
  }
  return out
}

export const MAX_BOARD_ENTRIES = 10
