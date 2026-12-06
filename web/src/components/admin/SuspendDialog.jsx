import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { reasonProblem } from '../../lib/admin.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Modal from '../ui/Modal.jsx'
import Textarea from '../ui/Textarea.jsx'

// Asks for a reason, then suspends. A suspended person is logged out everywhere straight away.
export default function SuspendDialog({ person, onClose, onDone }) {
  return (
    <Modal open={Boolean(person)} onClose={onClose} title={person ? `Suspend ${person.display_name}?` : ''}>
      {person && <SuspendForm person={person} onClose={onClose} onDone={onDone} />}
    </Modal>
  )
}

function SuspendForm({ person, onClose, onDone }) {
  const [reason, setReason] = useState('')
  const [reasonError, setReasonError] = useState(null)
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)

  async function submit(event) {
    event.preventDefault()
    const problem = reasonProblem(reason, 5, 300)
    setReasonError(problem)
    if (problem) return
    setBusy(true); setError(null)
    try {
      await api.post(`/admin/users/${person.id}/suspend`, { reason: reason.trim() })
      onDone(person)
    } catch (err) {
      const e = apiError(err)
      if (e.fields.reason) setReasonError(e.fields.reason)
      else setError(e.message)
      setBusy(false)
    }
  }

  return (
    <form onSubmit={submit} className="mt-3 space-y-3" noValidate>
      <p className="text-sm text-slate">They are logged out at once and cannot log in until you unsuspend them.</p>
      {error && <Alert kind="error" title="Could not suspend">{error}</Alert>}
      <Textarea label="Reason (kept in the audit log)" rows={3} value={reason} onChange={(e) => setReason(e.target.value)} maxLength={300} error={reasonError} hint={`${reason.length} / 300 characters.`} />
      <div className="flex flex-wrap gap-3">
        <Button type="submit" variant="danger" disabled={busy}>{busy ? 'Saving...' : 'Suspend'}</Button>
        <Button variant="outline" onClick={onClose} disabled={busy}>Cancel</Button>
      </div>
    </form>
  )
}
