import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { api, apiError } from '../lib/api.js'
import Alert from '../components/ui/Alert.jsx'
import Button from '../components/ui/Button.jsx'
import Card from '../components/ui/Card.jsx'
import Checkbox from '../components/ui/Checkbox.jsx'

// The API says 'consented' right after the guardian agrees, and 'already_consented' when the link is used again.
const isDone = (status) => status === 'consented' || status === 'already_consented'

export default function GuardianConsent() {
  const [params] = useSearchParams()
  const token = params.get('token') ?? ''
  const [view, setView] = useState({ token: null })
  const [accepted, setAccepted] = useState(false)
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState(null)

  useEffect(() => {
    if (!token) return undefined
    const controller = new AbortController()
    api
      .get(`/guardian-consent/${encodeURIComponent(token)}`, { signal: controller.signal })
      .then(({ data }) => setView({ token, state: 'ok', data }))
      .catch((err) => {
        if (err.code === 'ERR_CANCELED') return
        const e = apiError(err)
        setView({ token, state: e.status === 410 ? 'expired' : e.status === 404 ? 'invalid' : 'error', message: e.message })
      })
    return () => controller.abort()
  }, [token])

  async function handleConsent() {
    setSubmitting(true)
    setError(null)
    try {
      const { data } = await api.post(`/guardian-consent/${encodeURIComponent(token)}`, { accept: true })
      // If another tab already gave consent, show the "already given" message instead of "thank you".
      setView((v) => ({ ...v, state: 'ok', data: { ...v.data, status: data.status }, justNow: data.status === 'consented' }))
    } catch (err) {
      const e = apiError(err)
      if (e.status === 410) setView((v) => ({ ...v, state: 'expired' }))
      else setError(e.message)
      setSubmitting(false)
    }
  }

  const state = !token ? 'invalid' : view.token === token ? view.state : 'loading'
  const child = view.data?.child_first_name ?? 'your child'

  return (
    <Card className="mx-auto max-w-xl">
      <h1 className="text-2xl font-bold">Parent or guardian consent</h1>

      {state === 'loading' && <p role="status" className="mt-4 text-slate">Checking your link...</p>}
      {state === 'invalid' && (
        <div className="mt-4"><Alert kind="error" title="This link is not valid">Please use the link in the email we sent you. If you need a new one, ask your child to contact the ONENI team.</Alert></div>
      )}
      {state === 'expired' && (
        <div className="mt-4"><Alert kind="warning" title="This link has expired">Links work for 7 days. Please ask your child to contact the ONENI team for a new one.</Alert></div>
      )}
      {state === 'error' && <div className="mt-4"><Alert kind="error" title="Something went wrong">{view.message}</Alert></div>}

      {state === 'ok' && isDone(view.data?.status) && view.justNow && (
        <div className="mt-4 space-y-3">
          <Alert kind="success" title="Thank you">Your consent has been recorded. Your child's account can now be reviewed by the ONENI admin.</Alert>
          <Link to="/" className="inline-block font-semibold text-teal-text underline">Go to the ONENI home page</Link>
        </div>
      )}

      {state === 'ok' && isDone(view.data?.status) && !view.justNow && (
        <div className="mt-4 space-y-3">
          <Alert kind="success" title="Consent already given">Thank you. This account has already been approved by a parent or guardian, and nothing more is needed.</Alert>
          <Link to="/" className="inline-block font-semibold text-teal-text underline">Go to the ONENI home page</Link>
        </div>
      )}

      {state === 'ok' && !isDone(view.data?.status) && (
        <div className="mt-4 space-y-4">
          <p><strong>{child}</strong> wants to join <strong>ONENI</strong>, a supervised platform where students share research and get feedback from verified supervisors.</p>
          <p>Under Sri Lanka's Personal Data Protection Act, a child under 16 needs a parent or legal guardian to consent to how their data is used.</p>
          <ul className="list-disc space-y-1 pl-6 text-sm">
            <li>We keep only what the platform needs. We never show a child's email address to other users.</li>
            <li>Verification documents and video can be seen only by the ONENI admin and are deleted 30 days after the decision.</li>
            <li>No advertising, no tracking, no selling of data.</li>
            <li>You can ask us at any time to show, export or delete your child's data.</li>
          </ul>
          <p className="text-sm">
            <a href="/privacy" target="_blank" rel="noopener noreferrer" className="font-semibold text-teal-text underline">Read the full Privacy Policy (opens in a new tab)</a>
          </p>
          {error && <Alert kind="error" title="Could not save your consent">{error}</Alert>}
          <div className="rounded-lg bg-page p-4">
            <Checkbox checked={accepted} onChange={(e) => setAccepted(e.target.checked)}>
              I am the parent or legal guardian of {child}, I have read the Privacy Policy, and I consent to ONENI using my child's data as described.
            </Checkbox>
          </div>
          <Button variant="gold" onClick={handleConsent} disabled={!accepted || submitting}>
            {submitting ? 'Saving...' : 'I consent'}
          </Button>
        </div>
      )}
    </Card>
  )
}
