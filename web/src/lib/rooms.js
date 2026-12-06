// Small helpers for the room screens.

// The API returns a paginated list either as { data: [...], meta: { current_page, last_page, total } }
// or (admin lists) as { data: [...], current_page, last_page, total }. Both are read here.
export function pageInfo(data) {
  const meta = data?.meta ?? data ?? {}
  return { page: meta.current_page ?? 1, lastPage: meta.last_page ?? 1, total: meta.total ?? null }
}

export function memberName(member) {
  if (member?.display_name) return member.display_name
  const full = `${member?.first_name ?? ''} ${member?.last_name ?? ''}`.trim()
  return full || 'Member'
}

// Only https links are shown as links. The API checks this too; this is a second guard.
export function isSafeHttps(url) {
  return typeof url === 'string' && /^https:\/\//i.test(url)
}

export function roomSummary(room) {
  return [room.subject, room.institute, room.batch, room.class_name].filter(Boolean).join(' · ')
}
