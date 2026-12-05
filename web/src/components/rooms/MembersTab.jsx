import { useState } from 'react'
import useFetch from '../../lib/useFetch.js'
import { asList, formatDate } from '../../lib/format.js'
import { memberName, pageInfo } from '../../lib/rooms.js'
import Alert from '../ui/Alert.jsx'
import Pagination from '../Pagination.jsx'

export default function MembersTab({ roomId }) {
  const [page, setPage] = useState(1)
  const result = useFetch(`/rooms/${roomId}/members?page=${page}`)

  if (result.state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (result.state === 'error') return <Alert kind="error" title="Could not load the members">{result.message}</Alert>

  const members = asList(result.data, 'members')
  const info = pageInfo(result.data)
  if (members.length === 0) return <Alert kind="info" title="No students yet">Students appear here after they join with the room code.</Alert>

  return (
    <div>
      <ul className="divide-y divide-slate/15 rounded-lg border border-slate/15 bg-white" aria-label="Members">
        {members.map((m, i) => (
          <li key={m.id ?? i} className="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
            <span className="font-semibold">{memberName(m)}</span>
            {(m.joined_at || m.pivot?.joined_at) && <span className="text-sm text-slate">Joined {formatDate(m.joined_at ?? m.pivot?.joined_at)}</span>}
          </li>
        ))}
      </ul>
      <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />
    </div>
  )
}
