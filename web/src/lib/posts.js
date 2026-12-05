// Helpers for post and comment screens.

const MB = 1024 * 1024
export const LIMITS = { image: 3 * MB, abstract: 5 * MB, images: 3 }
const TAGS = /<[^>]*>/

// The API rejects text that looks like an HTML tag. Say so before sending.
export function hasTags(text) {
  return TAGS.test(text)
}

export function checkImages(files, required) {
  if (files.length === 0) return required ? 'Add at least one image (JPG or PNG).' : null
  if (files.length > LIMITS.images) return 'You can add up to 3 images.'
  for (const f of files) {
    if (!/\.(jpe?g|png)$/i.test(f.name)) return 'Images must be JPG or PNG.'
    if (f.size > LIMITS.image) return `"${f.name}" is bigger than 3 MB.`
  }
  return null
}

export function checkAbstract(file, required) {
  if (!file) return required ? 'Add your abstract as a PDF or Word file.' : null
  if (!/\.(pdf|docx?)$/i.test(file.name)) return 'The abstract must be a PDF, DOC or DOCX file.'
  if (file.size > LIMITS.abstract) return 'The abstract is bigger than 5 MB.'
  return null
}

// Server errors for array fields come as "images.0", "images.1"... Show the first one on the field.
export function firstFieldError(fields, name) {
  const key = Object.keys(fields).find((k) => k === name || k.startsWith(`${name}.`))
  return key ? fields[key] : null
}

const versionLabels = {
  approved: 'Approved',
  submitted: 'Waiting for the supervisor',
  rejected: 'Not approved',
}
export function versionLabel(status) {
  return versionLabels[status] ?? status
}
