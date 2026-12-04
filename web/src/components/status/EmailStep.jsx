import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import useAuth from '../../context/useAuth.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import StepCard from '../ui/StepCard.jsx'

export default function EmailStep({ user }) {
  const { refresh } = useAuth()
  const [busy, setBusy] = useState(false)
  const [message, setMessage] = useState(null)
  const [error, setError] = useState(null)

  async function resend() {
    setBusy(true); setMessage(null); setError(null)
    try {
      await api.post('/email/verification-notification')
      setMessage('We sent a new link. It can take a minute to arrive. Check your spam folder too.')
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusy(false)
  }

  async function check() {
    setBusy(true); setMessage(null); setError(null)
    try {
      await refresh()
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusy(false)
  }

  return (
    <StepCard number={1} title="Verify your email" done={user.email_verified}>
      {user.email_verified ? (
        <p className="text-slate">Your email address <strong className="text-ink">{user.email}</strong> is verified.</p>
      ) : (
        <div className="space-y-3">
          <p className="text-slate">We sent a link to <strong className="text-ink">{user.email}</strong>. Open it to confirm that this address is yours.</p>
          {message && <Alert kind="success" title="Sent">{message}</Alert>}
          {error && <Alert kind="error" title="Could not do that">{error}</Alert>}
          <div className="flex flex-wrap gap-3">
            <Button onClick={resend} disabled={busy}>Send the link again</Button>
            <Button variant="outline" onClick={check} disabled={busy}>I have verified, check again</Button>
          </div>
        </div>
      )}
    </StepCard>
  )
}
