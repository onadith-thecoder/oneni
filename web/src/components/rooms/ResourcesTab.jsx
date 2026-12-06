import { useState } from 'react'
import useFetch from '../../lib/useFetch.js'
import { api, apiError } from '../../lib/api.js'
import { formatDate } from '../../lib/format.js'
import { isSafeHttps } from '../../lib/rooms.js'
import Alert from '../ui/Alert.jsx'
import ConfirmButton from '../ui/ConfirmButton.jsx'
import ResourceForm from './ResourceForm.jsx'

export default function ResourcesTab({ roomId, isOwner = false }) {
  const [reload, setReload] = useState(0)
  const [removing, setRemoving] = useState(null)
  const [error, setError] = useState(null)
  const result = useFetch(`/rooms/${roomId}/resources`, reload)

  async function remove(item) {
    setRemoving(item.id); setError(null)
    try {
      await api.delete(`/rooms/${roomId}/resources/${item.id}`)
      setReload((n) => n + 1)
    } catch (err) {
      setError(apiError(err).message)
    }
    setRemoving(null)
  }

  const items = result.state === 'ok' ? (result.data.resources ?? []) : []

  return (
    <div className="space-y-5">
      {isOwner && <ResourceForm roomId={roomId} onAdded={() => setReload((n) => n + 1)} />}
      {error && <Alert kind="error" title="Could not remove">{error}</Alert>}
      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load the resources">{result.message}</Alert>}
      {result.state === 'ok' && items.length === 0 && <Alert kind="info" title="No resources yet">{isOwner ? 'Add a file or a link above.' : 'Your supervisor can add files and links for the room.'}</Alert>}
      {items.length > 0 && (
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
                {isOwner && <ConfirmButton label="Delete" question="Delete this resource?" confirmLabel="Yes, delete" busy={removing === r.id} onConfirm={() => remove(r)} />}
              </li>
            )
          })}
        </ul>
      )}
    </div>
  )
}
