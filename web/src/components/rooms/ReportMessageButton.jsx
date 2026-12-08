import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { reportCategories, helplines } from '../../lib/moderation.js'
import { hasTags } from '../../lib/posts.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import ChoiceGroup from '../ui/ChoiceGroup.jsx'
import IconButton from '../ui/IconButton.jsx'
import Modal from '../ui/Modal.jsx'
import Textarea from '../ui/Textarea.jsx'

// Lets a room member report a chat message written by someone else.
export default function ReportMessageButton({ roomId, messageId }) {
  const [open, setOpen] = useState(false)
  const [category, setCategory] = useState('')
  const [details, setDetails] = useState('')
  const [categoryError, setCategoryError] = useState(null)
  const [detailsError, setDetailsError] = useState(null)
  const [formError, setFormError] = useState(null)
  const [busy, setBusy] = useState(false)
  const [done, setDone] = useState(null)

  function close() { setOpen(false); setCategoryError(null); setDetailsError(null); setFormError(null) }

  async function submit(event) {
    event.preventDefault()
    const text = details.trim()
    setFormError(null)
    let bad = false
    if (!category) { setCategoryError('Choose what is wrong.'); bad = true } else setCategoryError(null)
    if (text.length > 500) { setDetailsError('The details can have up to 500 characters.'); bad = true }
    else if (hasTags(text)) { setDetailsError('Please do not use < > tags.'); bad = true }
    else setDetailsError(null)
    if (bad) return
    setBusy(true)
    try {
      const body = { category }
      if (text) body.reason = text
      const { data } = await api.post(`/rooms/${roomId}/messages/${messageId}/report`, body)
      setDone(data.message)
      close()
    } catch (err) {
      const e = apiError(err)
      if (e.fields.category) setCategoryError(e.fields.category)
      else if (e.fields.reason) setDetailsError(e.fields.reason)
      else setFormError(e.message)
    }
    setBusy(false)
  }

  if (done) return <span role="status" className="text-xs font-semibold text-teal-text">✓ {done}</span>

  return (
    <>
      <IconButton icon="flag" label="Report this message" small onClick={() => setOpen(true)} className="text-slate hover:text-pink-text" />
      <Modal open={open} onClose={close} title="Report this message">
        <form onSubmit={submit} className="mt-3 space-y-4" noValidate>
          <p className="text-sm text-slate">
            Tell the ONENI administrator what is wrong. The administrator will read this message and up to two messages
            before and after it, only to decide your report. A person decides, not a program. The author is not told who reported.
          </p>
          {formError && <Alert kind="error" title="Could not send the report">{formError}</Alert>}
          <ChoiceGroup legend="What is the problem?" name="report-category" options={reportCategories} value={category} onChange={setCategory} error={categoryError} />
          {category === 'child_safety' && (
            <Alert kind="attention" title="If a child is in danger right now">
              Call the police on <a href={`tel:${helplines.police}`} className="font-semibold underline">{helplines.police}</a> or
              the National Child Protection Authority child helpline on <a href={`tel:${helplines.childHelpline}`} className="font-semibold underline">{helplines.childHelpline}</a> (24 hours).
              Sending this report does not replace calling for help.
            </Alert>
          )}
          <Textarea label="More details (optional)" rows={3} value={details} onChange={(e) => setDetails(e.target.value)} maxLength={500} error={detailsError} hint={`${details.length} / 500 characters`} />
          <div className="flex flex-wrap gap-3">
            <Button type="submit" variant="danger" disabled={busy}>{busy ? 'Sending...' : 'Send report'}</Button>
            <Button variant="outline" onClick={close} disabled={busy}>Cancel</Button>
          </div>
        </form>
      </Modal>
    </>
  )
}
