const dateFormat = new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium' })

export function formatDate(value) {
  if (!value) return ''
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? '' : dateFormat.format(date)
}

const roleNames = { student: 'Student', supervisor: 'Supervisor', industry_expert: 'Industry expert', admin: 'Admin' }

export function roleLabel(role) {
  return roleNames[role] ?? ''
}

export function slugify(text) {
  return String(text).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '')
}

// The API may wrap a list or an item in a key; accept the common shapes.
export function asList(data, key) {
  if (Array.isArray(data)) return data
  return data?.data ?? data?.[key] ?? data?.items ?? []
}

export function asItem(data) {
  return data?.data ?? data?.item ?? data?.news ?? data
}

const dateTimeFormat = new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium', timeStyle: 'short' })

export function formatDateTime(value) {
  if (!value) return ''
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? '' : dateTimeFormat.format(date)
}
