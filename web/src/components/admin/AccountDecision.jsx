import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { reasonProblem } from '../../lib/admin.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Checkbox from '../ui/Checkbox.jsx'
import Textarea from '../ui/Textarea.jsx'

// Approve or reject one pending account. The API repeats every check.
export default function AccountDecision({ user, onDecided, onStale }) {
  const [checked, setChecked] = useState(false)
  const [rejecting, setRejecting] = useState(false)
  const [reason, setReason] = useState('')
  const [reasonError, setReasonError] = useState(null)
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)
  const base = `/admin/users/${user.id}`

  async function send(action, body) {
    setBusy(true); setError(null)
    try {
      await api.post(`${base}/${action}`, body, { timeout: 60000 })
      onDecided()
    } catch (err) {
      const e = apiError(err)
      if (e.fields.reason) {
        setReasonError(e.fields.reason)
      } else if (e.status === 0 || e.status >= 500) {
        setError('The answer did not arrive, so the decision may already be saved. The page is being refreshed to show the real state.')
        onStale()
      } else {
        setError(e.message)
        if (e.status === 409 || e.status === 422) onStale()
      }
      setBusy(false)
    }
  }

  function reject(event) {
    event.preventDefault()
    const problem = reasonProblem(reason, 5, 1000)
    setReasonError(problem)
    if (!problem) send('reject', { reason: reason.trim() })
  }

  const canApprove = user.documents_complete && user.email_verified

  return (
    <div className="space-y-4">
      {error && <Alert kind="error" title="Could not save the decision">{error}</Alert>}
      {!user.documents_complete && <Alert kind="warning" title="Documents are missing">This account cannot be approved until the required documents are uploaded.</Alert>}

      {!rejecting ? (
        <>
          <Checkbox checked={checked} onChange={(e) => setChecked(e.target.checked)} disabled={busy}>
            I have checked the documents and the video, and the details match this person.
          </Checkbox>
          <div className="flex flex-wrap gap-3">
            <Button variant="gold" onClick={() => send('approve')} disabled={busy || !checked || !canApprove}>{busy ? 'Saving...' : 'Approve this account'}</Button>
            <Button variant="outline" onClick={() => setRejecting(true)} disabled={busy}>Reject with a reason</Button>
          </div>
        </>
      ) : (
        <form onSubmit={reject} className="space-y-3" noValidate>
          <Textarea label="Reason for the applicant" rows={4} value={reason} onChange={(e) => setReason(e.target.value)} maxLength={1000} error={reasonError} hint={`${reason.length} / 1000 characters. The applicant is told by email.`} />
          <div className="flex flex-wrap gap-3">
            <Button type="submit" variant="danger" disabled={busy}>{busy ? 'Saving...' : 'Reject this account'}</Button>
            <Button variant="outline" onClick={() => setRejecting(false)} disabled={busy}>Cancel</Button>
          </div>
        </form>
      )}
    </div>
  )
}
