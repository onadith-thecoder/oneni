// Helpers for the document and video steps.

export function docLabel(type) {
  const text = String(type).replace(/_/g, ' ')
  return text.charAt(0).toUpperCase() + text.slice(1)
}

// Reads GET /documents/requirements without depending on one exact shape.
export function readRequirements(data) {
  const list = (value) => (Array.isArray(value) ? value.filter((v) => typeof v === 'string') : [])
  const required = list(data?.required)
  const anyOf = list(data?.any_of)
  let allowed = list(data?.allowed)
  if (allowed.length === 0) allowed = [...new Set([...required, ...anyOf])]
  return { allowed, required, anyOf, note: typeof data?.message === 'string' ? data.message : null }
}

export function documentsComplete(requirements, documents) {
  const have = new Set(documents.map((d) => d.doc_type))
  if (have.size === 0) return false
  if (requirements.required.some((t) => !have.has(t))) return false
  if (requirements.anyOf.length > 0 && !requirements.anyOf.some((t) => have.has(t))) return false
  return true
}

// Safari records MP4, Chrome/Edge/Firefox record WebM. The API accepts both.
export function pickRecorderType() {
  if (typeof MediaRecorder === 'undefined') return ''
  const options = ['video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/webm', 'video/mp4']
  return options.find((t) => MediaRecorder.isTypeSupported(t)) ?? ''
}

export function formatClock(totalSeconds) {
  const s = Math.max(0, Math.floor(totalSeconds))
  return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`
}
