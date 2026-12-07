import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { hasTags } from '../../lib/posts.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import IconButton from '../ui/IconButton.jsx'
import Modal from '../ui/Modal.jsx'
import Textarea from '../ui/Textarea.jsx'

// Lets someone tell the admin about a post or comment that breaks the rules.
export default function ReportButton({ targetType, targetId, label = 'Report', iconOnly = false, small = false }) {
  const [open, setOpen] = useState(false)
  const [reason, setReason] = useState('')
  const [error, setError] = useState(null)
  const [formError, setFormError] = useState(null)
  const [busy, setBusy] = useState(false)
  const [done, setDone] = useState(null)

  function close() { setOpen(false); setError(null); setFormError(null) }

  async function submit(event) {
    event.preventDefault()
    const text = reason.trim()
    setFormError(null)
    if (text.length < 10) { setError('Please explain in at least 10 characters.'); return }
    if (text.length > 500) { setError('The reason can have up to 500 characters.'); return }
    if (hasTags(text)) { setError('Please do not use < > tags.'); return }
    setError(null); setBusy(true)
    try {
      const { data } = await api.post('/reports', { target_type: targetType, target_id: targetId, reason: text })
      setDone(data.message)
      setReason('')
      close()
    } catch (err) {
      const e = apiError(err)
      if (e.fields.reason) setError(e.fields.reason)
      else setFormError(e.message)
    }
    setBusy(false)
  }

  return (
    <>
      {iconOnly
        ? <IconButton icon="flag" label={label} small={small} onClick={() => { setDone(null); setOpen(true) }} className="text-slate hover:text-pink-text" />
        : <Button variant="outline" onClick={() => { setDone(null); setOpen(true) }}>{label}</Button>}
      {done && <span role="status" className="text-sm font-semibold text-teal-text">{done}</span>}
      <Modal open={open} onClose={close} title={`Report this ${targetType}`}>
        <form onSubmit={submit} className="mt-3 space-y-4" noValidate>
          <p className="text-sm text-slate">Tell the administrator what is wrong. Only the administrator will read your report.</p>
          {formError && <Alert kind="error" title="Could not send the report">{formError}</Alert>}
          <Textarea label="Reason" rows={4} value={reason} onChange={(e) => setReason(e.target.value)} maxLength={500} error={error} hint={`${reason.length} / 500 characters`} />
          <div className="flex flex-wrap gap-3">
            <Button type="submit" variant="danger" disabled={busy}>{busy ? 'Sending...' : 'Send report'}</Button>
            <Button variant="outline" onClick={close} disabled={busy}>Cancel</Button>
          </div>
        </form>
      </Modal>
    </>
  )
}
