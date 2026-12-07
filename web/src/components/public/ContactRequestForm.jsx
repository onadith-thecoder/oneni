import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { hasTags } from '../../lib/posts.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Card from '../ui/Card.jsx'
import Textarea from '../ui/Textarea.jsx'

// An industry expert asks the supervisor to be put in touch. The student's email is never shared.
export default function ContactRequestForm({ postId, onSent }) {
  const [message, setMessage] = useState('')
  const [error, setError] = useState(null)
  const [formError, setFormError] = useState(null)
  const [busy, setBusy] = useState(false)

  async function submit(event) {
    event.preventDefault()
    const text = message.trim()
    setFormError(null)
    if (text.length < 20) { setError('Please write at least 20 characters, so the supervisor knows why you are asking.'); return }
    if (text.length > 1000) { setError('The message can have up to 1000 characters.'); return }
    if (hasTags(text)) { setError('Please do not use < > tags.'); return }
    setError(null); setBusy(true)
    try {
      await api.post(`/public/posts/${postId}/contact-requests`, { message: text })
      onSent()
    } catch (err) {
      const e = apiError(err)
      if (e.fields.message) setError(e.fields.message)
      else { setFormError(e.message); if (e.status === 422) onSent() }
      setBusy(false)
    }
  }

  return (
    <Card highlight>
      <form onSubmit={submit} className="space-y-3" noValidate>
        <h2 className="text-lg font-bold">Ask to get in touch</h2>
        <p className="text-sm text-slate">Your request goes to the supervisor who shared this post. If the supervisor accepts, you receive their email address. The student's email is never shared.</p>
        {formError && <Alert kind="error" title="Could not send">{formError}</Alert>}
        <Textarea label="Your message" rows={4} value={message} onChange={(e) => setMessage(e.target.value)} maxLength={1000} error={error} hint={`${message.length} / 1000 characters. At least 20.`} />
        <Button type="submit" variant="gold" disabled={busy}>{busy ? 'Sending...' : 'Send request'}</Button>
      </form>
    </Card>
  )
}
