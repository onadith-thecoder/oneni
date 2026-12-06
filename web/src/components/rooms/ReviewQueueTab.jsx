import { useState } from 'react'
import useFetch from '../../lib/useFetch.js'
import { asList } from '../../lib/format.js'
import { pageInfo } from '../../lib/rooms.js'
import Alert from '../ui/Alert.jsx'
import Pagination from '../Pagination.jsx'
import VersionReviewCard from '../posts/VersionReviewCard.jsx'

export default function ReviewQueueTab({ roomId }) {
  const [page, setPage] = useState(1)
  const [reload, setReload] = useState(0)
  const [done, setDone] = useState(null)
  const result = useFetch(`/rooms/${roomId}/pending-versions?page=${page}`, reload)

  if (result.state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (result.state === 'error') return <Alert kind="error" title="Could not load the review queue">{result.message}</Alert>

  const versions = asList(result.data, 'versions')
  const info = pageInfo(result.data)

  return (
    <div className="space-y-4">
      {done && <Alert kind="success" title="Done">{done === 'approve' ? 'The version was approved and is now the current version.' : 'The version was sent back. The student was told by email.'}</Alert>}
      {versions.length === 0 ? (
        <Alert kind="info" title="Nothing to review">When a student sends an edit, it appears here.</Alert>
      ) : (
        <ul className="space-y-4" aria-label="Edits waiting for review">
          {versions.map((v) => (
            <li key={v.id}>
              <VersionReviewCard version={v} showOpenPost onDone={(action) => { setDone(action); setReload((n) => n + 1) }} onRefresh={() => setReload((n) => n + 1)} />
            </li>
          ))}
        </ul>
      )}
      <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />
    </div>
  )
}
