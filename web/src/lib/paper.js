// Rules for sending a full paper to the supervisor. The API checks them again.
export const PAPER_MAX_BYTES = 10 * 1024 * 1024
const DRIVE = /^https:\/\/(drive|docs)\.google\.com\//i

export const paperMethods = [
  { value: 'attachment', label: 'PDF or Word file', hint: 'PDF, DOC or DOCX, up to 10 MB' },
  { value: 'zip', label: 'ZIP file', hint: 'A .zip file, up to 10 MB' },
  { value: 'drive_link', label: 'Google Drive link', hint: 'For files that are too big' },
]

export function methodLabel(method) {
  return paperMethods.find((m) => m.value === method)?.label ?? String(method)
}

export function isDriveLink(url) {
  return typeof url === 'string' && DRIVE.test(url)
}

// Returns { file?, drive_link? } with the messages to show, or {} when everything is fine.
export function checkPaper(method, file, link) {
  const found = {}
  if (method === 'drive_link') {
    const text = link.trim()
    if (!text) found.drive_link = 'Paste the Google Drive link.'
    else if (text.length > 500) found.drive_link = 'The link can have up to 500 characters.'
    else if (!isDriveLink(text)) found.drive_link = 'Use a link that starts with https://drive.google.com/ or https://docs.google.com/'
    return found
  }
  if (!file) { found.file = 'Choose a file.'; return found }
  const pattern = method === 'zip' ? /\.zip$/i : /\.(pdf|docx?)$/i
  if (!pattern.test(file.name)) found.file = method === 'zip' ? 'The file must be a .zip file.' : 'The file must be a PDF, DOC or DOCX file.'
  else if (file.size > PAPER_MAX_BYTES) found.file = 'The file is bigger than 10 MB. Use a Google Drive link instead.'
  return found
}
