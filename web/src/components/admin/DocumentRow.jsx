import { useEffect, useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { fileKind } from '../../lib/admin.js'
import { docLabel } from '../../lib/verification.js'
import { formatDate } from '../../lib/format.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import StatusBadge from './StatusBadge.jsx'

// One submitted document. The file is fetched with the admin's login (a plain link could not send it)
// and shown from a temporary address that only exists in this browser tab.
export default function DocumentRow({ doc }) {
  const [view, setView] = useState({ phase: 'idle' })
  const [url, setUrl] = useState(null)
  const label = docLabel(doc.doc_type)

  useEffect(() => () => { if (url) URL.revokeObjectURL(url) }, [url])

  async function open() {
    setView({ phase: 'loading' })
    try {
      const res = await api.get(`/admin/documents/${doc.id}`, { responseType: 'blob', timeout: 60000 })
      setUrl(URL.createObjectURL(res.data))
      setView({ phase: 'ready', kind: fileKind(res.data.type) })
    } catch (err) {
      const message = err.response?.status === 404 ? 'The file is missing on the server.' : apiError(err).message
      setView({ phase: 'error', message })
    }
  }

  function close() {
    setUrl(null)
    setView({ phase: 'idle' })
  }

  return (
    <li className="rounded-lg border border-slate/15 p-4">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div>
          <p className="font-semibold">{label}</p>
          <p className="text-xs text-slate">Sent {formatDate(doc.submitted_at)}</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <StatusBadge status={doc.status} />
          {view.phase === 'ready'
            ? <Button variant="outline" onClick={close}>Close</Button>
            : <Button variant="outline" onClick={open} disabled={view.phase === 'loading'}>{view.phase === 'loading' ? 'Opening...' : `View ${label.toLowerCase()}`}</Button>}
        </div>
      </div>
      {view.phase === 'error' && <div className="mt-3"><Alert kind="error" title="Could not open the file">{view.message}</Alert></div>}
      {view.phase === 'ready' && url && (
        <div className="mt-3">
          {view.kind === 'image' && <img src={url} alt={`${label} submitted by the applicant`} className="max-h-[32rem] w-full rounded-lg border border-slate/15 object-contain" />}
          {view.kind === 'pdf' && <iframe src={url} title={`${label} (PDF)`} className="h-[32rem] w-full rounded-lg border border-slate/15" />}
          {view.kind === 'other' && <Alert kind="warning" title="This file cannot be shown here"><a href={url} download className="font-semibold underline">Download it to check it</a></Alert>}
          {view.kind !== 'other' && <p className="mt-2 text-sm"><a href={url} target="_blank" rel="noopener noreferrer" className="font-semibold text-teal-text underline">Open in a new tab<span className="sr-only"> (opens in a new tab)</span></a></p>}
        </div>
      )}
    </li>
  )
}
