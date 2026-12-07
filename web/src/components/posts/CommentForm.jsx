import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { hasTags } from '../../lib/posts.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Textarea from '../ui/Textarea.jsx'

export default function CommentForm({ postId, parentId = null, label = 'Add a comment', basePath = '/posts', onSaved, onCancel }) {
  const [body, setBody] = useState('')
  const [error, setError] = useState(null)
  const [formError, setFormError] = useState(null)
  const [busy, setBusy] = useState(false)

  async function handleSubmit(event) {
    event.preventDefault()
    setFormError(null)
    if (!body.trim()) { setError('Write something first.'); return }
    if (body.length > 1000) { setError('A comment can have up to 1000 characters.'); return }
    if (hasTags(body)) { setError('Please do not use < > tags.'); return }
    setError(null)
    setBusy(true)
    try {
      await api.post(`${basePath}/${postId}/comments`, { body: body.trim(), parent_id: parentId })
      setBody('')
      onSaved()
    } catch (err) {
      const e = apiError(err)
      if (e.fields.body || e.fields.parent_id) setError(e.fields.body || e.fields.parent_id)
      else setFormError(e.message)
    }
    setBusy(false)
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-3" noValidate>
      {formError && <Alert kind="error" title="Could not send">{formError}</Alert>}
      <Textarea label={label} rows={3} value={body} onChange={(e) => setBody(e.target.value)} maxLength={1000} error={error} hint={`${body.length} / 1000 characters`} />
      <div className="flex gap-3">
        <Button type="submit" variant="gold" disabled={busy}>{busy ? 'Sending...' : parentId ? 'Send reply' : 'Send comment'}</Button>
        {onCancel && <Button variant="outline" onClick={onCancel} disabled={busy}>Cancel</Button>}
      </div>
    </form>
  )
}
