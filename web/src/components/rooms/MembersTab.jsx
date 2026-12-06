import { useState } from 'react'
import useFetch from '../../lib/useFetch.js'
import { api, apiError } from '../../lib/api.js'
import { asList, formatDate } from '../../lib/format.js'
import { memberName, pageInfo } from '../../lib/rooms.js'
import Alert from '../ui/Alert.jsx'
import ConfirmButton from '../ui/ConfirmButton.jsx'
import Pagination from '../Pagination.jsx'

export default function MembersTab({ roomId, isOwner = false }) {
  const [page, setPage] = useState(1)
  const [reload, setReload] = useState(0)
  const [removing, setRemoving] = useState(null)
  const [error, setError] = useState(null)
  const result = useFetch(`/rooms/${roomId}/members?page=${page}`, reload)

  async function remove(member) {
    setRemoving(member.id); setError(null)
    try {
      await api.delete(`/rooms/${roomId}/members/${member.id}`)
      setReload((n) => n + 1)
    } catch (err) {
      setError(apiError(err).message)
    }
    setRemoving(null)
  }

  if (result.state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (result.state === 'error') return <Alert kind="error" title="Could not load the members">{result.message}</Alert>

  const members = asList(result.data, 'members')
  const info = pageInfo(result.data)
  if (members.length === 0) return <Alert kind="info" title="No students yet">Students appear here after they join with the room code.</Alert>

  return (
    <div className="space-y-3">
      {error && <Alert kind="error" title="Could not remove">{error}</Alert>}
      {isOwner && <p className="text-sm text-slate">Removing a student also removes their approved email, so they cannot join again unless you add the email again.</p>}
      <ul className="divide-y divide-slate/15 rounded-lg border border-slate/15 bg-white" aria-label="Members">
        {members.map((m, i) => (
          <li key={m.id ?? i} className="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
            <div>
              <p className="font-semibold">{memberName(m)}</p>
              {isOwner && (m.email || m.institution_name) && (
                <p className="text-sm text-slate">{[m.email, m.institution_name].filter(Boolean).join(' · ')}</p>
              )}
              {(m.joined_at || m.pivot?.joined_at) && <p className="text-xs text-slate">Joined {formatDate(m.joined_at ?? m.pivot?.joined_at)}</p>}
            </div>
            {isOwner && m.id != null && (
              <ConfirmButton label="Remove" question="Remove this student?" confirmLabel="Yes, remove" busy={removing === m.id} onConfirm={() => remove(m)} />
            )}
          </li>
        ))}
      </ul>
      <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />
    </div>
  )
}
