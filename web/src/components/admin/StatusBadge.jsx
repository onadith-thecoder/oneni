import { statusLabel } from '../../lib/admin.js'

const styles = {
  approved: 'border-teal-text text-teal-text',
  published: 'border-teal-text text-teal-text',
  resolved: 'border-teal-text text-teal-text',
  active: 'border-teal-text text-teal-text',
  accepted: 'border-teal-text text-teal-text',
  declined: 'border-slate text-slate',
  sent: 'border-teal-text text-teal-text',
  queued: 'border-slate text-slate',
  failed: 'border-danger text-danger',
  pending: 'border-ink text-ink',
  open: 'border-ink text-ink',
  draft: 'border-slate text-slate',
  dismissed: 'border-slate text-slate',
  rejected: 'border-danger text-danger',
  suspended: 'border-danger text-danger',
  removed: 'border-danger text-danger',
}
const symbols = { sent: '✓', failed: '✕', accepted: '✓', declined: '✕', approved: '✓', published: '✓', resolved: '✓', active: '✓', rejected: '✕', suspended: '✕', removed: '✕' }

// A word and a symbol, never colour alone.
export default function StatusBadge({ status }) {
  return (
    <span className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold ${styles[status] ?? 'border-slate text-slate'}`}>
      <span aria-hidden="true">{symbols[status] ?? '•'}</span>{statusLabel(status)}
    </span>
  )
}
