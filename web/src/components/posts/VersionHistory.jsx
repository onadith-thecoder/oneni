import useFetch from '../../lib/useFetch.js'
import { versionLabel } from '../../lib/posts.js'
import { formatDate } from '../../lib/format.js'
import Alert from '../ui/Alert.jsx'

// Visible to the author and the room's supervisor only (the API enforces it).
export default function VersionHistory({ postId, reloadKey }) {
  const result = useFetch(`/posts/${postId}/versions`, reloadKey)
  if (result.state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (result.state === 'error') return <Alert kind="error" title="Could not load the history">{result.message}</Alert>
  const versions = result.data.versions ?? []
  return (
    <ol className="space-y-3" aria-label="Versions">
      {versions.map((v) => (
        <li key={v.id} className="rounded-lg border border-slate/15 bg-white p-4">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <p className="font-semibold">Version {v.version_no}: {v.title}</p>
            <span className={`rounded-full border px-2 py-0.5 text-xs font-semibold ${v.status === 'approved' ? 'border-teal-text text-teal-text' : v.status === 'rejected' ? 'border-danger text-danger' : 'border-slate text-slate'}`}>
              {versionLabel(v.status)}
            </span>
          </div>
          <p className="mt-1 text-xs text-slate">Sent {formatDate(v.submitted_at)}{v.reviewed_at ? ` · reviewed ${formatDate(v.reviewed_at)}` : ''}</p>
          {v.status === 'rejected' && v.review_note && <p className="mt-2 text-sm"><span className="font-semibold">Supervisor's note:</span> {v.review_note}</p>}
        </li>
      ))}
    </ol>
  )
}
