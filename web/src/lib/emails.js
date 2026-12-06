// Turns pasted text into a clean list of email addresses.
const EMAIL = /^[^\s@,;]+@[^\s@,;]+\.[^\s@,;]+$/
export const MAX_EMAILS = 200

export function parseEmails(text) {
  const parts = text.split(/[\s,;]+/).map((p) => p.trim().toLowerCase()).filter(Boolean)
  const valid = []
  const invalid = []
  const seen = new Set()
  for (const p of parts) {
    if (seen.has(p)) continue
    seen.add(p)
    if (EMAIL.test(p) && p.length <= 255) valid.push(p)
    else invalid.push(p)
  }
  return { valid, invalid }
}
