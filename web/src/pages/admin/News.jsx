import { useState } from 'react'
import useFetch from '../../lib/useFetch.js'
import { api, apiError } from '../../lib/api.js'
import { queryString } from '../../lib/admin.js'
import { asList, formatDate } from '../../lib/format.js'
import { pageInfo } from '../../lib/rooms.js'
import FilterTabs from '../../components/admin/FilterTabs.jsx'
import NewsForm from '../../components/admin/NewsForm.jsx'
import StatusBadge from '../../components/admin/StatusBadge.jsx'
import Pagination from '../../components/Pagination.jsx'
import Alert from '../../components/ui/Alert.jsx'
import Button from '../../components/ui/Button.jsx'
import Card from '../../components/ui/Card.jsx'
import ConfirmButton from '../../components/ui/ConfirmButton.jsx'

const tabs = [
  { value: '', label: 'All' },
  { value: 'draft', label: 'Drafts' },
  { value: 'published', label: 'Published' },
]

export default function News() {
  const [status, setStatus] = useState('')
  const [page, setPage] = useState(1)
  const [reload, setReload] = useState(0)
  const [form, setForm] = useState(null) // null | 'new' | an item being edited
  const [busyId, setBusyId] = useState(null)
  const [notice, setNotice] = useState(null)
  const [error, setError] = useState(null)
  const result = useFetch(`/admin/news${queryString({ status, page })}`, reload)

  async function run(item, request, doneText) {
    setBusyId(item.id); setError(null); setNotice(null)
    try {
      await request()
      setNotice(doneText)
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusyId(null); setReload((n) => n + 1)
  }

  const items = result.state === 'ok' ? asList(result.data, 'news') : []
  const info = result.state === 'ok' ? pageInfo(result.data) : { page, lastPage: 1 }

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold">News</h1>
          <p className="mt-1 text-slate">A new item is a draft. Only published items are shown to the public.</p>
        </div>
        {!form && <Button variant="gold" onClick={() => { setNotice(null); setError(null); setForm('new') }}>New news item</Button>}
      </div>

      {form && (
        <NewsForm
          key={form === 'new' ? 'new' : form.id}
          item={form === 'new' ? null : form}
          onCancel={() => setForm(null)}
          onSaved={(edited) => { setForm(null); setNotice(edited ? 'The changes were saved.' : 'Saved as a draft. Press Publish when it is ready.'); setReload((n) => n + 1) }}
        />
      )}

      <FilterTabs label="Show news that is" options={tabs} value={status} onChange={(v) => { setStatus(v); setPage(1); setNotice(null); setError(null) }} />
      {notice && <Alert kind="success" title="Done">{notice}</Alert>}
      {error && <Alert kind="error" title="Could not do that">{error}</Alert>}
      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load the news">{result.message}</Alert>}
      {result.state === 'ok' && items.length === 0 && <Alert kind="info" title="No news items">Press "New news item" to write one.</Alert>}

      <ul className="space-y-4" aria-label="News items">
        {items.map((n) => (
          <li key={n.id}>
            <Card>
              <div className="flex flex-wrap items-start justify-between gap-2">
                <h2 className="text-lg font-bold">{n.title}</h2>
                <StatusBadge status={n.status} />
              </div>
              <p className="mt-1 text-xs text-slate">Created {formatDate(n.created_at)}{n.published_at ? ` · Published ${formatDate(n.published_at)}` : ''}</p>
              <p className="mt-2 break-words">{n.summary}</p>
              <div className="mt-4 flex flex-wrap items-center gap-3">
                <Button variant="outline" onClick={() => { setNotice(null); setError(null); setForm(n) }} disabled={busyId === n.id}>Edit<span className="sr-only"> {n.title}</span></Button>
                {n.status === 'draft'
                  ? <Button variant="gold" onClick={() => run(n, () => api.post(`/admin/news/${n.id}/publish`), 'Published. The public can read it now.')} disabled={busyId === n.id}>Publish<span className="sr-only"> {n.title}</span></Button>
                  : <Button variant="outline" onClick={() => run(n, () => api.post(`/admin/news/${n.id}/unpublish`), 'Unpublished. It is a draft again.')} disabled={busyId === n.id}>Unpublish<span className="sr-only"> {n.title}</span></Button>}
                <ConfirmButton label="Delete" question="Delete this item?" confirmLabel="Yes, delete" busy={busyId === n.id} onConfirm={() => run(n, () => api.delete(`/admin/news/${n.id}`), 'The news item was deleted.')} />
              </div>
            </Card>
          </li>
        ))}
      </ul>
      <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />
    </div>
  )
}
