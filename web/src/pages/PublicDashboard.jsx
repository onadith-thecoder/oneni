import { useState } from 'react'
import useAuth from '../context/useAuth.js'
import useFetch from '../lib/useFetch.js'
import { queryString } from '../lib/admin.js'
import { asList } from '../lib/format.js'
import { pageInfo } from '../lib/rooms.js'
import PublicPostCard from '../components/public/PublicPostCard.jsx'
import Pagination from '../components/Pagination.jsx'
import Alert from '../components/ui/Alert.jsx'
import Button from '../components/ui/Button.jsx'
import Input from '../components/ui/Input.jsx'

export default function PublicDashboard() {
  const { user } = useAuth()
  const [draft, setDraft] = useState({ q: '', subject: '' })
  const [filters, setFilters] = useState({ q: '', subject: '' })
  const [page, setPage] = useState(1)
  const result = useFetch(`/public/posts${queryString({ ...filters, page })}`)
  const posts = result.state === 'ok' ? asList(result.data, 'posts') : []
  const info = result.state === 'ok' ? pageInfo(result.data) : { page, lastPage: 1 }
  const filtered = Boolean(filters.q || filters.subject)

  function search(event) {
    event.preventDefault()
    setFilters({ q: draft.q.trim(), subject: draft.subject.trim() }); setPage(1)
  }

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <div>
        <h1 className="text-2xl font-bold">Public dashboard</h1>
        <p className="mt-1 text-slate">Research that supervisors chose to share with all approved members. Newest first.</p>
      </div>

      <form onSubmit={search} role="search" aria-label="Find posts" className="grid gap-3 rounded-xl border border-slate/15 bg-white p-4 sm:grid-cols-[2fr_1fr_auto] sm:items-end">
        <Input label="Search titles and descriptions" value={draft.q} onChange={(e) => setDraft({ ...draft, q: e.target.value })} maxLength={100} />
        <Input label="Subject (for example Biology)" value={draft.subject} onChange={(e) => setDraft({ ...draft, subject: e.target.value })} maxLength={100} />
        <Button type="submit">Search</Button>
      </form>

      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load the dashboard">{result.message}</Alert>}
      {result.state === 'ok' && posts.length === 0 && (
        <Alert kind="info" title={filtered ? 'No posts match' : 'Nothing is shared yet'}>
          {filtered ? 'Try different words or clear the subject.' : 'When a supervisor shares a post, it appears here.'}
        </Alert>
      )}
      <ul className="space-y-4" aria-label="Shared posts">
        {posts.map((p) => (
          <li key={p.id}><PublicPostCard post={p} showMyRequest={user.role === 'industry_expert'} /></li>
        ))}
      </ul>
      <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />
    </div>
  )
}
