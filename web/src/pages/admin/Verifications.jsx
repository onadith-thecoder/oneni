import { useState } from 'react'
import { Link } from 'react-router-dom'
import useFetch from '../../lib/useFetch.js'
import { asList, formatDate, roleLabel } from '../../lib/format.js'
import { pageInfo } from '../../lib/rooms.js'
import Alert from '../../components/ui/Alert.jsx'
import Pagination from '../../components/Pagination.jsx'

export default function Verifications() {
  const [page, setPage] = useState(1)
  const result = useFetch(`/admin/verifications?page=${page}`)
  const users = result.state === 'ok' ? asList(result.data, 'users') : []
  const info = result.state === 'ok' ? pageInfo(result.data) : { page, lastPage: 1 }

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <div>
        <h1 className="text-2xl font-bold">Account verifications</h1>
        <p className="mt-1 text-slate">People who verified their email and wait for you. The oldest request is first.</p>
      </div>
      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load the queue">{result.message}</Alert>}
      {result.state === 'ok' && users.length === 0 && <Alert kind="success" title="The queue is empty">Nobody is waiting for a decision.</Alert>}
      {users.length > 0 && (
        <ul className="space-y-3" aria-label="Accounts waiting for a decision">
          {users.map((u) => (
            <li key={u.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate/15 bg-white p-4 shadow-sm">
              <div>
                <p className="font-semibold">{u.display_name}</p>
                <p className="text-sm text-slate">{[roleLabel(u.role), u.institution_name].filter(Boolean).join(' · ')}</p>
                <p className="text-xs text-slate">Registered {formatDate(u.created_at)}</p>
              </div>
              <div className="flex flex-wrap items-center gap-3">
                <span className={`rounded-full border px-2.5 py-0.5 text-xs font-semibold ${u.documents_complete ? 'border-teal-text text-teal-text' : 'border-danger text-danger'}`}>
                  <span aria-hidden="true">{u.documents_complete ? '✓ ' : '✕ '}</span>{u.documents_complete ? 'Documents complete' : 'Documents missing'}
                </span>
                <Link to={`/app/admin/verifications/${u.id}`} className="rounded-lg bg-ink px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate">
                  Review<span className="sr-only"> {u.display_name}</span>
                </Link>
              </div>
            </li>
          ))}
        </ul>
      )}
      <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />
    </div>
  )
}
