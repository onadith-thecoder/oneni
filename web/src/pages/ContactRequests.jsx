import { useState } from 'react'
import { Link } from 'react-router-dom'
import useAuth from '../context/useAuth.js'
import useFetch from '../lib/useFetch.js'
import { api, apiError } from '../lib/api.js'
import { queryString } from '../lib/admin.js'
import { asList, formatDate } from '../lib/format.js'
import { pageInfo } from '../lib/rooms.js'
import FilterTabs from '../components/admin/FilterTabs.jsx'
import StatusBadge from '../components/admin/StatusBadge.jsx'
import Pagination from '../components/Pagination.jsx'
import Alert from '../components/ui/Alert.jsx'
import Button from '../components/ui/Button.jsx'
import Card from '../components/ui/Card.jsx'

const tabs = [
  { value: '', label: 'All' },
  { value: 'pending', label: 'Waiting' },
  { value: 'accepted', label: 'Accepted' },
  { value: 'declined', label: 'Declined' },
]

export default function ContactRequests() {
  const { user } = useAuth()
  const isSupervisor = user.role === 'supervisor'
  const [status, setStatus] = useState('')
  const [page, setPage] = useState(1)
  const [reload, setReload] = useState(0)
  const [notice, setNotice] = useState(null)
  const result = useFetch(`/contact-requests${queryString({ status, page })}`, reload)
  const requests = result.state === 'ok' ? asList(result.data, 'contact_requests') : []
  const info = result.state === 'ok' ? pageInfo(result.data) : { page, lastPage: 1 }

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <div>
        <h1 className="text-2xl font-bold">Contact requests</h1>
        <p className="mt-1 text-slate">
          {isSupervisor
            ? 'Industry experts who want to get in touch about a post you shared. Accepting shares your email address with them.'
            : 'Requests you sent to supervisors. When a supervisor accepts, their email address appears here.'}
        </p>
      </div>
      <FilterTabs label="Show requests that are" options={tabs} value={status} onChange={(v) => { setStatus(v); setPage(1); setNotice(null) }} />
      {notice && <Alert kind="success" title="Done">{notice}</Alert>}
      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load the requests">{result.message}</Alert>}
      {result.state === 'ok' && requests.length === 0 && (
        <Alert kind="info" title="No requests">
          {isSupervisor ? 'When an expert asks about one of your shared posts, it appears here.' : <>Open a post on the <Link to="/app/public" className="font-semibold underline">public dashboard</Link> to ask a supervisor to get in touch.</>}
        </Alert>
      )}
      <ul className="space-y-4" aria-label="Contact requests">
        {requests.map((r) => (
          <li key={r.id}>
            <RequestCard request={r} isSupervisor={isSupervisor} onAnswered={(text) => { setNotice(text); setReload((n) => n + 1) }} onStale={() => setReload((n) => n + 1)} />
          </li>
        ))}
      </ul>
      <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />
    </div>
  )
}

function RequestCard({ request: r, isSupervisor, onAnswered, onStale }) {
  const [asking, setAsking] = useState(null) // null | 'accept' | 'decline'
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const postLink = isSupervisor ? `/app/posts/${r.post.id}` : `/app/public/${r.post.id}`
  const other = isSupervisor ? r.requester : r.supervisor

  async function answer(action) {
    setBusy(true); setError(null)
    try {
      await api.post(`/contact-requests/${r.id}/${action}`)
      onAnswered(action === 'accept' ? 'Accepted. The expert received your email address.' : 'Declined. The expert was told.')
    } catch (err) {
      const e = apiError(err)
      setError(e.message)
      if (e.status === 422 || e.status === 409) onStale()
      setBusy(false); setAsking(null)
    }
  }

  return (
    <Card>
      <div className="flex flex-wrap items-start justify-between gap-2">
        <div>
          <p className="font-semibold">{isSupervisor ? r.requester.display_name : `To ${r.supervisor.display_name}`}</p>
          {isSupervisor && <p className="text-sm text-slate">{[r.requester.institution_name, r.requester.institution_type].filter(Boolean).join(' · ')}</p>}
          <p className="text-xs text-slate">Sent {formatDate(r.created_at)}{r.responded_at ? ` · Answered ${formatDate(r.responded_at)}` : ''}</p>
        </div>
        <StatusBadge status={r.status} />
      </div>
      <p className="mt-2 text-sm">About: <Link to={postLink} className="font-semibold text-teal-text underline">{r.post.title ?? 'a post'}</Link></p>
      <p className="mt-3 whitespace-pre-line break-words">{r.message}</p>

      {r.status === 'accepted' && other.email && (
        <p className="mt-3 rounded-lg border border-teal-text bg-teal/15 p-3 text-sm">
          <span className="font-semibold">{isSupervisor ? 'Their email:' : 'Supervisor email:'}</span>{' '}
          <a href={`mailto:${other.email}`} className="font-semibold underline">{other.email}</a>
        </p>
      )}
      {error && <div className="mt-3"><Alert kind="error" title="Could not save your answer">{error}</Alert></div>}

      {isSupervisor && r.status === 'pending' && (
        <div className="mt-4 flex flex-wrap items-center gap-3">
          {!asking ? (
            <>
              <Button variant="gold" onClick={() => setAsking('accept')}>Accept<span className="sr-only"> request from {r.requester.display_name}</span></Button>
              <Button variant="outline" onClick={() => setAsking('decline')}>Decline<span className="sr-only"> request from {r.requester.display_name}</span></Button>
            </>
          ) : (
            <>
              <span className="text-sm font-semibold">{asking === 'accept' ? `Share your email address with ${r.requester.display_name}?` : 'Decline this request?'}</span>
              <Button variant={asking === 'accept' ? 'gold' : 'danger'} onClick={() => answer(asking)} disabled={busy}>{busy ? 'Saving...' : asking === 'accept' ? 'Yes, accept' : 'Yes, decline'}</Button>
              <Button variant="outline" onClick={() => setAsking(null)} disabled={busy}>No</Button>
            </>
          )}
        </div>
      )}
    </Card>
  )
}
