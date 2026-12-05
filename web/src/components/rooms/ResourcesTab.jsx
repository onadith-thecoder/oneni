import useFetch from '../../lib/useFetch.js'
import { formatDate } from '../../lib/format.js'
import { isSafeHttps } from '../../lib/rooms.js'
import Alert from '../ui/Alert.jsx'

export default function ResourcesTab({ roomId }) {
  const result = useFetch(`/rooms/${roomId}/resources`)

  if (result.state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (result.state === 'error') return <Alert kind="error" title="Could not load the resources">{result.message}</Alert>

  const items = result.data.resources ?? []
  if (items.length === 0) return <Alert kind="info" title="No resources yet">Your supervisor can add files and links for the room.</Alert>

  return (
    <ul className="divide-y divide-slate/15 rounded-lg border border-slate/15 bg-white" aria-label="Resources">
      {items.map((r) => {
        const href = r.type === 'file' ? r.download_url : (isSafeHttps(r.url) ? r.url : null)
        return (
          <li key={r.id} className="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
            <div>
              {href ? (
                <a href={href} target="_blank" rel="noopener noreferrer" className="font-semibold text-teal-text underline">
                  {r.title}<span className="sr-only"> (opens in a new tab)</span>
                </a>
              ) : (
                <span className="font-semibold">{r.title}</span>
              )}
              <p className="text-xs text-slate">{r.type === 'file' ? 'File' : 'Link'}{r.added_by ? ` · added by ${r.added_by}` : ''}{r.created_at ? ` · ${formatDate(r.created_at)}` : ''}</p>
            </div>
          </li>
        )
      })}
    </ul>
  )
}
