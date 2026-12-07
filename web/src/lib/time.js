// All dates and times on screen are shown in Sri Lanka time (IST, UTC+5:30), whatever the visitor's device is set to.
export const APP_TIME_ZONE = 'Asia/Colombo'

const ZONE_AT_END = /(Z|[+-]\d{2}:?\d{2})$/i
const HAS_TIME = /^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}/

// The API sends UTC. If a timestamp ever arrives without a zone ("2026-12-06 08:30:00") it is read as UTC too,
// instead of the browser guessing it is local time.
export function parseApiDate(value) {
  if (value instanceof Date) return Number.isNaN(value.getTime()) ? null : value
  if (typeof value !== 'string' && typeof value !== 'number') return null
  let text = typeof value === 'string' ? value.trim() : value
  if (typeof text === 'string' && HAS_TIME.test(text) && !ZONE_AT_END.test(text)) text = `${text.replace(' ', 'T')}Z`
  const date = new Date(text)
  return Number.isNaN(date.getTime()) ? null : date
}

const make = (options) => new Intl.DateTimeFormat('en-GB', { timeZone: APP_TIME_ZONE, ...options })
const dateFormat = make({ dateStyle: 'medium' })
const dateTimeFormat = make({ dateStyle: 'medium', timeStyle: 'short', hourCycle: 'h23' })
const chatFormat = make({ day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })
const partsFormat = make({ year: 'numeric', month: '2-digit' })

export function formatDate(value) {
  const date = parseApiDate(value)
  return date ? dateFormat.format(date) : ''
}

export function formatDateTime(value) {
  const date = parseApiDate(value)
  return date ? dateTimeFormat.format(date) : ''
}

// "7 Dec, 19:14"
export function formatChatTime(value) {
  const date = parseApiDate(value)
  return date ? chatFormat.format(date) : ''
}

// The current year and month in Sri Lanka, for the monthly boards.
export function currentYearMonth(now = new Date()) {
  const parts = Object.fromEntries(partsFormat.formatToParts(now).map((p) => [p.type, p.value]))
  return { year: Number(parts.year), month: Number(parts.month) }
}

// "5 minutes ago", "3 h ago", "2 d ago", then a date.
export function timeAgo(value, now = new Date()) {
  const date = parseApiDate(value)
  if (!date) return ''
  const seconds = Math.max(0, Math.round((now.getTime() - date.getTime()) / 1000))
  if (seconds < 60) return 'Just now'
  const minutes = Math.floor(seconds / 60)
  if (minutes < 60) return `${minutes} min ago`
  const hours = Math.floor(minutes / 60)
  if (hours < 24) return `${hours} h ago`
  const days = Math.floor(hours / 24)
  if (days < 7) return `${days} d ago`
  return dateFormat.format(date)
}
