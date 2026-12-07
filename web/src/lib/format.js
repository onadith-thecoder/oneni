// Dates and times come from time.js, so everything is shown in Sri Lanka time.
export { formatDate, formatDateTime } from './time.js'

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
