import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { hasTags } from '../../lib/posts.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Card from '../ui/Card.jsx'
import Select from '../ui/Select.jsx'
import Textarea from '../ui/Textarea.jsx'

// Score and feedback are private: only the student and the room's supervisor can see them.
export default function RatingForm({ postId, rating, onSaved }) {
  const [score, setScore] = useState(rating ? String(rating.score) : '')
  const [feedback, setFeedback] = useState(rating?.feedback ?? '')
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState(null)
  const [success, setSuccess] = useState(null)
  const [busy, setBusy] = useState(false)

  async function save(event) {
    event.preventDefault()
    const found = {}
    if (score === '') found.score = 'Choose a score from 0 to 10.'
    if (feedback.length > 1000) found.feedback = 'Feedback can have up to 1000 characters.'
    else if (hasTags(feedback)) found.feedback = 'Please do not use < > tags.'
    setErrors(found); setFormError(null); setSuccess(null)
    if (Object.keys(found).length > 0) return
    setBusy(true)
    try {
      await api.put(`/posts/${postId}/rating`, { score: Number(score), feedback: feedback.trim() || null })
      setSuccess('The rating was saved. Only you and the student can see it.')
      onSaved()
    } catch (err) {
      const e = apiError(err)
      setErrors(e.fields)
      setFormError(Object.keys(e.fields).length === 0 ? e.message : null)
    }
    setBusy(false)
  }

  return (
    <Card>
      <h2 className="text-lg font-bold">Rate this post</h2>
      <form onSubmit={save} className="mt-3 space-y-4" noValidate>
        {formError && <Alert kind="error" title="Could not save the rating">{formError}</Alert>}
        {success && <Alert kind="success" title="Done">{success}</Alert>}
        <Select label="Score (0 to 10)" value={score} onChange={(e) => setScore(e.target.value)} error={errors.score} className="max-w-xs">
          <option value="">Choose...</option>
          {Array.from({ length: 11 }, (_, n) => <option key={n} value={String(n)}>{n}</option>)}
        </Select>
        <Textarea label="Feedback for the student (optional)" rows={3} value={feedback} onChange={(e) => setFeedback(e.target.value)} maxLength={1000} error={errors.feedback} hint={`${feedback.length} / 1000 characters`} />
        <Button type="submit" variant="gold" disabled={busy}>{busy ? 'Saving...' : rating ? 'Update rating' : 'Save rating'}</Button>
      </form>
    </Card>
  )
}
