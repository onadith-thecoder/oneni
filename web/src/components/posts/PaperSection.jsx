import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { formatDateTime } from '../../lib/format.js'
import { checkPaper, isDriveLink, methodLabel, paperMethods } from '../../lib/paper.js'
import useFetch from '../../lib/useFetch.js'
import StatusBadge from '../admin/StatusBadge.jsx'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Card from '../ui/Card.jsx'
import ChoiceGroup from '../ui/ChoiceGroup.jsx'
import Input from '../ui/Input.jsx'

// The author emails the full paper to the supervisor. The file is not kept on ONENI: only its name and the date are logged.
export default function PaperSection({ postId, isAuthor }) {
  const [reload, setReload] = useState(0)
  const [notice, setNotice] = useState(null)
  const result = useFetch(`/posts/${postId}/paper-submissions`, reload)
  const refresh = () => setReload((n) => n + 1)
  const rows = result.state === 'ok' ? (result.data.submissions ?? []) : []

  return (
    <section aria-labelledby="paper-heading" className="space-y-4">
      <h2 id="paper-heading" className="text-xl font-bold">{isAuthor ? 'Send your full paper' : 'Papers sent to you'}</h2>
      {isAuthor && <PaperForm postId={postId} onSent={() => { setNotice('Sent. Your supervisor received the paper by email.'); refresh() }} onFailed={() => { setNotice(null); refresh() }} />}
      {notice && <Alert kind="success" title="Done">{notice}</Alert>}

      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load the paper log">{result.message}</Alert>}
      {result.state === 'ok' && rows.length === 0 && <p className="text-slate">{isAuthor ? 'You have not sent a paper yet.' : 'The student has not sent a paper yet.'}</p>}
      {rows.length > 0 && (
        <ul className="divide-y divide-slate/15 rounded-lg border border-slate/15 bg-white" aria-label="Paper log">
          {rows.map((r) => (
            <li key={r.id} className="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
              <div className="min-w-0">
                <p className="font-semibold">{methodLabel(r.method)}</p>
                <p className="break-words text-sm text-slate">
                  {r.file_name ?? (isDriveLink(r.drive_link)
                    ? <a href={r.drive_link} target="_blank" rel="noopener noreferrer" className="font-semibold text-teal-text underline">Open the Drive link<span className="sr-only"> (opens in a new tab)</span></a>
                    : '')}
                </p>
                <p className="text-xs text-slate">{formatDateTime(r.sent_at)}</p>
              </div>
              <StatusBadge status={r.delivery_status} />
            </li>
          ))}
        </ul>
      )}
    </section>
  )
}

function PaperForm({ postId, onSent, onFailed }) {
  const [method, setMethod] = useState('attachment')
  const [file, setFile] = useState(null)
  const [fileKey, setFileKey] = useState(0)
  const [link, setLink] = useState('')
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState(null)
  const [busy, setBusy] = useState(false)

  function chooseMethod(value) {
    setMethod(value); setFile(null); setFileKey((k) => k + 1); setErrors({}); setFormError(null)
  }

  async function submit(event) {
    event.preventDefault()
    const found = checkPaper(method, file, link)
    setErrors(found); setFormError(null)
    if (Object.keys(found).length > 0) return

    const body = new FormData()
    body.append('method', method)
    if (method === 'drive_link') body.append('drive_link', link.trim())
    else body.append('file', file)

    setBusy(true)
    try {
      await api.post(`/posts/${postId}/paper`, body, { timeout: 120000 })
      setFile(null); setLink(''); setFileKey((k) => k + 1)
      onSent()
    } catch (err) {
      const e = apiError(err)
      setErrors(e.fields)
      setFormError(Object.keys(e.fields).length === 0 ? e.message : null)
      // A 502 means the email failed but a "Not sent" row was saved, so the log must be reloaded.
      if (e.status === 502 || e.status === 0) onFailed()
    }
    setBusy(false)
  }

  return (
    <Card>
      <form onSubmit={submit} className="space-y-4" noValidate>
        <p className="text-sm text-slate">Your supervisor receives the paper by email, with your name and email address. ONENI does not keep the file: only its name, the method and the date stay in this log.</p>
        {formError && <Alert kind="error" title="Could not send the paper">{formError}</Alert>}
        <ChoiceGroup legend="How do you want to send it?" name="paper-method" value={method} onChange={chooseMethod} options={paperMethods} />
        {method === 'drive_link' ? (
          <Input label="Google Drive link" type="url" value={link} onChange={(e) => setLink(e.target.value)} placeholder="https://drive.google.com/..." maxLength={500} error={errors.drive_link} hint="Share the file with your supervisor first, then paste the link." />
        ) : (
          <Input key={fileKey} label="File" type="file" accept={method === 'zip' ? '.zip' : '.pdf,.doc,.docx'} onChange={(e) => setFile(e.target.files?.[0] ?? null)} error={errors.file} hint={method === 'zip' ? 'A .zip file, up to 10 MB.' : 'PDF, DOC or DOCX, up to 10 MB.'} />
        )}
        <Button type="submit" variant="gold" disabled={busy}>{busy ? 'Sending...' : 'Send to my supervisor'}</Button>
      </form>
    </Card>
  )
}
