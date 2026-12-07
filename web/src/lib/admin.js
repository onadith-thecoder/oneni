// Small helpers for the admin screens.
import { hasTags } from './posts.js'

const statusNames = {
  pending: 'Waiting for a decision',
  approved: 'Approved',
  rejected: 'Rejected',
  suspended: 'Suspended',
  open: 'Open',
  resolved: 'Resolved',
  dismissed: 'Dismissed',
  draft: 'Draft',
  published: 'Published',
  removed: 'Removed',
  active: 'Active',
  accepted: 'Accepted',
  declined: 'Declined',
  queued: 'Sending',
  sent: 'Sent',
  failed: 'Not sent',
}

export function statusLabel(status) {
  return statusNames[status] ?? String(status ?? '')
}

// Builds "?a=1&b=2" and skips empty values.
export function queryString(params) {
  const search = new URLSearchParams()
  for (const [key, value] of Object.entries(params)) {
    if (value !== '' && value != null) search.set(key, String(value))
  }
  const text = search.toString()
  return text ? `?${text}` : ''
}

// One check for every "reason" box: returns a message to show, or null when the text is fine.
export function reasonProblem(text, min, max) {
  const value = text.trim()
  if (!value) return 'Write a reason.'
  if (value.length < min) return `The reason needs at least ${min} characters.`
  if (value.length > max) return `The reason can have up to ${max} characters.`
  if (hasTags(value)) return 'Please do not use < > tags.'
  return null
}

// Only these types are shown inside the page. Anything else is offered as a download.
export function fileKind(mime) {
  const type = String(mime ?? '').split(';')[0].trim().toLowerCase()
  if (type === 'image/jpeg' || type === 'image/png') return 'image'
  if (type === 'application/pdf') return 'pdf'
  return 'other'
}

// The automatic video check can come back as text or as a small object. Show simple values only.
export function describeAutoCheck(value) {
  if (value == null || value === '') return []
  if (typeof value === 'string') return [{ label: 'Result', text: value }]
  if (typeof value !== 'object') return [{ label: 'Result', text: String(value) }]
  return Object.entries(value)
    .filter(([, v]) => ['string', 'number', 'boolean'].includes(typeof v))
    .map(([k, v]) => ({ label: k.replace(/_/g, ' '), text: String(v) }))
}

export function fileSize(kb) {
  const n = Number(kb)
  if (!Number.isFinite(n) || n <= 0) return ''
  return n >= 1024 ? `${(n / 1024).toFixed(1)} MB` : `${Math.round(n)} KB`
}
