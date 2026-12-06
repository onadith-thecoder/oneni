import { useState } from 'react'
import useFetch from '../../lib/useFetch.js'
import { api, apiError } from '../../lib/api.js'
import { MAX_EMAILS, parseEmails } from '../../lib/emails.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import ConfirmButton from '../ui/ConfirmButton.jsx'
import Textarea from '../ui/Textarea.jsx'

// Only students whose email is on this list can join the room with its code.
export default function ApprovedEmailsTab({ roomId }) {
  const [reload, setReload] = useState(0)
  const [text, setText] = useState('')
  const [error, setError] = useState(null)
  const [formError, setFormError] = useState(null)
  const [success, setSuccess] = useState(null)
  const [busy, setBusy] = useState(false)
  const [removing, setRemoving] = useState(null)
  const result = useFetch(`/rooms/${roomId}/approved-emails`, reload)

  async function add(event) {
    event.preventDefault()
    setError(null); setFormError(null); setSuccess(null)
    const { valid, invalid } = parseEmails(text)
    if (valid.length === 0 && invalid.length === 0) { setError('Paste at least one email address.'); return }
    if (invalid.length > 0) { setError(`These do not look like email addresses: ${invalid.slice(0, 5).join(', ')}${invalid.length > 5 ? ` and ${invalid.length - 5} more` : ''}. Fix them and try again.`); return }
    if (valid.length > MAX_EMAILS) { setError(`You can add up to ${MAX_EMAILS} emails at a time.`); return }
    setBusy(true)
    try {
      const { data } = await api.post(`/rooms/${roomId}/approved-emails`, { emails: valid })
      setSuccess(`Added ${data.added}. Skipped ${data.skipped} (already on the list).`)
      setText('')
      setReload((n) => n + 1)
    } catch (err) {
      const e = apiError(err)
      const first = Object.entries(e.fields)[0]
      if (first) setError(first[1])
      else setFormError(e.message)
    }
    setBusy(false)
  }

  async function remove(item) {
    setRemoving(item.id); setFormError(null)
    try {
      await api.delete(`/rooms/${roomId}/approved-emails/${item.id}`)
      setReload((n) => n + 1)
    } catch (err) {
      setFormError(apiError(err).message)
    }
    setRemoving(null)
  }

  const items = result.state === 'ok' ? (result.data.approved_emails ?? []) : []

  return (
    <div className="space-y-5">
      <form onSubmit={add} className="space-y-3" noValidate>
        <Textarea
          label="Add student emails"
          rows={4}
          value={text}
          onChange={(e) => setText(e.target.value)}
          error={error}
          hint={`Paste up to ${MAX_EMAILS} emails. Separate them with commas, spaces or new lines.`}
        />
        {formError && <Alert kind="error" title="Could not do that">{formError}</Alert>}
        {success && <Alert kind="success" title="Done">{success}</Alert>}
        <Button type="submit" variant="gold" disabled={busy}>{busy ? 'Adding...' : 'Add to the approved list'}</Button>
      </form>

      <div>
        <h2 className="text-lg font-bold">Approved emails{result.state === 'ok' ? ` (${result.data.count ?? items.length})` : ''}</h2>
        <p className="mt-1 text-sm text-slate">Removing an email does not remove a student who already joined. To do that, remove them on the Members tab.</p>
        {result.state === 'loading' && <p role="status" className="mt-3 text-slate">Loading...</p>}
        {result.state === 'error' && <div className="mt-3"><Alert kind="error" title="Could not load the list">{result.message}</Alert></div>}
        {result.state === 'ok' && items.length === 0 && <div className="mt-3"><Alert kind="info" title="No emails yet">Add the emails of the students who may join.</Alert></div>}
        {items.length > 0 && (
          <ul className="mt-3 divide-y divide-slate/15 rounded-lg border border-slate/15 bg-white" aria-label="Approved emails">
            {items.map((item) => (
              <li key={item.id} className="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                <div>
                  <span className="break-all font-semibold">{item.email}</span>
                  <span className={`ml-3 rounded-full border px-2 py-0.5 text-xs font-semibold ${item.joined ? 'border-teal-text text-teal-text' : 'border-slate text-slate'}`}>
                    {item.joined ? 'Joined' : 'Not joined yet'}
                  </span>
                </div>
                <ConfirmButton label="Remove" question="Remove this email?" confirmLabel="Yes, remove" busy={removing === item.id} onConfirm={() => remove(item)} />
              </li>
            ))}
          </ul>
        )}
      </div>
    </div>
  )
}
