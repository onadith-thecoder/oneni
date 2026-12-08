import { useState } from 'react'
import useFetch from '../../lib/useFetch.js'
import { api, apiError } from '../../lib/api.js'
import { asList, formatDate } from '../../lib/format.js'
import { pageInfo } from '../../lib/rooms.js'
import FilterTabs from '../../components/admin/FilterTabs.jsx'
import StatusBadge from '../../components/admin/StatusBadge.jsx'
import MessageReportBody from '../../components/admin/MessageReportBody.jsx'
import RemoveMessageForm from '../../components/admin/RemoveMessageForm.jsx'
import Pagination from '../../components/Pagination.jsx'
import Alert from '../../components/ui/Alert.jsx'
import Button from '../../components/ui/Button.jsx'
import Card from '../../components/ui/Card.jsx'
import ConfirmButton from '../../components/ui/ConfirmButton.jsx'

const tabs = [
  { value: 'open', label: 'Open' },
  { value: 'resolved', label: 'Resolved' },
  { value: 'dismissed', label: 'Dismissed' },
]

export default function Reports() {
  const [status, setStatus] = useState('open')
  const [page, setPage] = useState(1)
  const [reload, setReload] = useState(0)
  const [busyId, setBusyId] = useState(null)
  const [removingId, setRemovingId] = useState(null)
  const [notice, setNotice] = useState(null)
  const [error, setError] = useState(null)
  const result = useFetch(`/admin/reports?status=${status}&page=${page}`, reload)

  async function act(report, action, body, doneText) {
    setBusyId(report.id); setError(null); setNotice(null)
    try {
      await api.post(`/admin/reports/${report.id}/${action}`, body)
      setNotice(doneText)
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusyId(null); setReload((n) => n + 1)
  }

  async function removeMessage(report, { category, note }) {
    setBusyId(report.id); setError(null); setNotice(null)
    try {
      const { data } = await api.post(`/admin/reports/${report.id}/resolve`, { remove_content: true, category, note })
      setNotice(data?.message ?? 'The message was removed.')
      setRemovingId(null)
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusyId(null); setReload((n) => n + 1)
  }

  async function restore(report) {
    setBusyId(report.id); setError(null); setNotice(null)
    try {
      await api.post(`/admin/posts/${report.target.id}/restore`)
      setNotice('The post was restored.')
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusyId(null); setReload((n) => n + 1)
  }

  const reports = result.state === 'ok' ? asList(result.data, 'reports') : []
  const info = result.state === 'ok' ? pageInfo(result.data) : { page, lastPage: 1 }

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <div>
        <h1 className="text-2xl font-bold">Reports</h1>
        <p className="mt-1 text-slate">Posts, comments and chat messages that people reported. The reporter's email is never shown. Chat messages are shown only because someone reported them.</p>
      </div>
      <FilterTabs label="Show reports that are" options={tabs} value={status} onChange={(v) => { setStatus(v); setPage(1); setNotice(null); setError(null) }} />

      {notice && <Alert kind="success" title="Done">{notice}</Alert>}
      {error && <Alert kind="error" title="Could not do that">{error}</Alert>}
      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load the reports">{result.message}</Alert>}
      {result.state === 'ok' && reports.length === 0 && <Alert kind="info" title="Nothing here">{status === 'open' ? 'No open reports.' : 'No reports in this list.'}</Alert>}

      <ul className="space-y-4" aria-label="Reports">
        {reports.map((r) => (
          <li key={r.id}>
            <Card>
              <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-sm text-slate">Reported by <span className="font-semibold text-ink">{r.reporter}</span> on {formatDate(r.created_at)}</p>
                <StatusBadge status={r.status} />
              </div>
              {r.target?.type !== 'message' && <p className="mt-3 whitespace-pre-line break-words"><span className="font-semibold">Reason:</span> {r.reason}</p>}
              {r.target?.type === 'message' && r.reason && <p className="mt-3 whitespace-pre-line break-words"><span className="font-semibold">Details from the reporter:</span> {r.reason}</p>}
              {r.target?.type === 'message' && <MessageReportBody report={r} />}

              {r.target?.type !== 'message' && <div className="mt-3 rounded-lg border border-slate/15 bg-page p-3 text-sm">
                {!r.target && <p>The reported content no longer exists.</p>}
                {r.target?.type === 'post' && (
                  <>
                    <p><span className="font-semibold">Post:</span> {r.target.title ?? '(no title)'} <span className="text-slate">by {r.target.author}</span></p>
                    <p className="mt-1"><StatusBadge status={r.target.status} /></p>
                  </>
                )}
                {r.target?.type === 'comment' && (
                  <>
                    <p><span className="font-semibold">Comment</span> <span className="text-slate">by {r.target.author}</span></p>
                    <p className="mt-1 whitespace-pre-line break-words">{r.target.body}</p>
                    {r.target.visibility && <p className="mt-1 text-xs text-slate">Visibility: {r.target.visibility}</p>}
                  </>
                )}
              </div>}

              <div className="mt-4 flex flex-wrap items-center gap-3">
                {r.status === 'open' && (
                  <>
                    <Button variant="outline" onClick={() => act(r, 'dismiss', undefined, 'The report was dismissed.')} disabled={busyId === r.id}>Dismiss (no problem found)</Button>
                    <Button variant="outline" onClick={() => act(r, 'resolve', { remove_content: false }, 'The report was resolved. The content stays.')} disabled={busyId === r.id}>Resolve and keep</Button>
                    {r.target?.type === 'message' && r.target.still_exists && removingId !== r.id && (
                      <Button variant="outline" onClick={() => setRemovingId(r.id)} disabled={busyId === r.id}>Remove the message...</Button>
                    )}
                    {r.target && r.target.type !== 'message' && (
                      <ConfirmButton
                        label="Resolve and remove content"
                        question={r.target.type === 'post' ? 'Remove this post?' : 'Remove this comment?'}
                        confirmLabel="Yes, remove"
                        busy={busyId === r.id}
                        onConfirm={() => act(r, 'resolve', { remove_content: true }, 'The report was resolved and the content was removed.')}
                      />
                    )}
                  </>
                )}
                {r.target?.type === 'post' && r.target.status === 'removed' && (
                  <Button variant="outline" onClick={() => restore(r)} disabled={busyId === r.id}>Restore the post</Button>
                )}
              </div>
              {r.status === 'open' && removingId === r.id && (
                <div className="mt-3">
                  <RemoveMessageForm defaultCategory={r.category} busy={busyId === r.id} onSubmit={(v) => removeMessage(r, v)} onCancel={() => setRemovingId(null)} />
                </div>
              )}
            </Card>
          </li>
        ))}
      </ul>
      <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />
    </div>
  )
}
