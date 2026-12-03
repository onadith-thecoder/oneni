// One list drives both the menu and the routes. The API enforces the real permissions;
// these rules only decide what the screen shows.
export const appPages = [
  { path: 'status', label: 'Account status', roles: null, approvedOnly: false, hideWhenApproved: true, phase: 'F4' },
  { path: 'rooms', label: 'Rooms', roles: ['supervisor', 'student'], approvedOnly: true, phase: 'F5' },
  { path: 'public', label: 'Public dashboard', roles: ['supervisor', 'student', 'industry_expert'], approvedOnly: true, phase: 'F8' },
  { path: 'contact-requests', label: 'Contact requests', roles: ['supervisor', 'industry_expert'], approvedOnly: true, phase: 'F8' },
  { path: 'review', label: 'Review ONENI', roles: ['supervisor', 'student', 'industry_expert'], approvedOnly: true, phase: 'F5' },
  { path: 'admin/verifications', label: 'Verifications', roles: ['admin'], approvedOnly: true, phase: 'F7' },
  { path: 'admin/users', label: 'Users', roles: ['admin'], approvedOnly: true, phase: 'F7' },
  { path: 'admin/reports', label: 'Reports', roles: ['admin'], approvedOnly: true, phase: 'F7' },
  { path: 'admin/reviews', label: 'Reviews', roles: ['admin'], approvedOnly: true, phase: 'F7' },
  { path: 'admin/news', label: 'News', roles: ['admin'], approvedOnly: true, phase: 'F7' },
  { path: 'account', label: 'My account', roles: null, approvedOnly: false, phase: 'F4' },
]

export function isApproved(user) {
  return user.account_status === 'approved'
}

export function menuFor(user) {
  return appPages.filter((p) => {
    if (isApproved(user)) return !p.hideWhenApproved && (!p.roles || p.roles.includes(user.role))
    return !p.approvedOnly
  })
}

export function homePath(user) {
  if (!isApproved(user)) return '/app/status'
  if (user.role === 'admin') return '/app/admin/verifications'
  if (user.role === 'industry_expert') return '/app/public'
  return '/app/rooms'
}
