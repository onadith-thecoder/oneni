import { useState } from 'react'
import useFetch from '../../lib/useFetch.js'
import { api, apiError } from '../../lib/api.js'
import { asList, formatDate, roleLabel } from '../../lib/format.js'
import { pageInfo } from '../../lib/rooms.js'
import FilterTabs from '../../components/admin/FilterTabs.jsx'
import StatusBadge from '../../components/admin/StatusBadge.jsx'
import Pagination from '../../components/Pagination.jsx'
import Stars from '../../components/Stars.jsx'
import Alert from '../../components/ui/Alert.jsx'
import Button from '../../components/ui/Button.jsx'
import Card from '../../components/ui/Card.jsx'

const tabs = [
  { value: 'pending', label: 'Waiting' },
  { value: 'approved', label: 'Approved' },
  { value: 'rejected', label: 'Rejected' },
]

export default function Reviews() {
  const [status, setStatus] = useState('pending')
  const [page, setPage] = useState(1)
  const [reload, setReload] = useState(0)
  const [busyId, setBusyId] = useState(null)
  const [notice, setNotice] = useState(null)
  const [error, setError] = useState(null)
  const result = useFetch(`/admin/reviews?status=${status}&page=${page}`, reload)

  async function decide(review, action) {
    setBusyId(review.id); setError(null); setNotice(null)
    try {
      await api.post(`/admin/reviews/${review.id}/${action}`)
      setNotice(action === 'approve' ? 'The review is approved and can appear on the home page.' : 'The review is rejected and hidden.')
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusyId(null); setReload((n) => n + 1)
  }

  const reviews = result.state === 'ok' ? asList(result.data, 'reviews') : []
  const info = result.state === 'ok' ? pageInfo(result.data) : { page, lastPage: 1 }

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <div>
        <h1 className="text-2xl font-bold">Platform reviews</h1>
        <p className="mt-1 text-slate">Only approved reviews are shown on the public home page. You can change an earlier decision.</p>
      </div>
      <FilterTabs label="Show reviews that are" options={tabs} value={status} onChange={(v) => { setStatus(v); setPage(1); setNotice(null); setError(null) }} />

      {notice && <Alert kind="success" title="Done">{notice}</Alert>}
      {error && <Alert kind="error" title="Could not do that">{error}</Alert>}
      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load the reviews">{result.message}</Alert>}
      {result.state === 'ok' && reviews.length === 0 && <Alert kind="info" title="Nothing here">No reviews in this list.</Alert>}

      <ul className="space-y-4" aria-label="Reviews">
        {reviews.map((r) => (
          <li key={r.id}>
            <Card>
              <div className="flex flex-wrap items-center justify-between gap-2">
                <p><Stars value={r.rating} /> <span className="ml-2 font-semibold">{r.user?.display_name}</span> <span className="text-sm text-slate">{roleLabel(r.user?.role)} · {formatDate(r.created_at)}</span></p>
                <StatusBadge status={r.status} />
              </div>
              <p className="mt-3 whitespace-pre-line break-words">{r.body}</p>
              <div className="mt-4 flex flex-wrap gap-3">
                {r.status !== 'approved' && <Button variant="gold" onClick={() => decide(r, 'approve')} disabled={busyId === r.id}>Approve<span className="sr-only"> this review</span></Button>}
                {r.status !== 'rejected' && <Button variant="outline" onClick={() => decide(r, 'reject')} disabled={busyId === r.id}>Reject<span className="sr-only"> this review</span></Button>}
              </div>
            </Card>
          </li>
        ))}
      </ul>
      <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />
    </div>
  )
}
