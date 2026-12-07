import { useState } from 'react'
import useFetch from '../lib/useFetch.js'
import { api, apiError } from '../lib/api.js'
import { hasTags } from '../lib/posts.js'
import Alert from '../components/ui/Alert.jsx'
import Button from '../components/ui/Button.jsx'
import Card from '../components/ui/Card.jsx'
import StarRatingInput from '../components/StarRatingInput.jsx'
import Textarea from '../components/ui/Textarea.jsx'

const statusText = {
  pending: 'Waiting for the admin to check it.',
  approved: 'Approved. It can appear on the ONENI home page.',
  rejected: 'Not approved by the admin.',
}

export default function ReviewPlatform() {
  const [reload, setReload] = useState(0)
  // The message lives here, not in the form: the form is rebuilt when the saved review comes back, and would lose it.
  const [notice, setNotice] = useState(null)
  const result = useFetch('/my-review', reload)
  if (result.state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (result.state === 'error') return <Alert kind="error" title="Could not load your review">{result.message}</Alert>
  const review = result.data.review
  return <ReviewForm key={review ? `${review.updated_at}` : 'new'} review={review} notice={notice} onChanged={(message) => { setNotice(message ?? null); setReload((n) => n + 1) }} onEdit={() => setNotice(null)} />
}

function ReviewForm({ review, notice, onChanged, onEdit }) {
  const [rating, setRating] = useState(review ? String(review.rating) : '')
  const [body, setBody] = useState(review?.body ?? '')
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState(null)
  const [busy, setBusy] = useState(false)
  const [confirming, setConfirming] = useState(false)

  async function save(event) {
    event.preventDefault()
    const found = {}
    if (!rating) found.rating = 'Choose 1 to 5 stars.'
    const text = body.trim()
    if (text.length < 10) found.body = 'Write at least 10 characters.'
    else if (text.length > 600) found.body = 'A review can have up to 600 characters.'
    else if (hasTags(text)) found.body = 'Please do not use < > tags.'
    setErrors(found); setFormError(null); onEdit()
    if (Object.keys(found).length > 0) return
    setBusy(true)
    try {
      await api.put('/my-review', { rating: Number(rating), body: text })
      onChanged('Thank you. Your review was saved and will be checked by the admin.')
    } catch (err) {
      const e = apiError(err)
      setErrors(e.fields)
      setFormError(Object.keys(e.fields).length === 0 ? e.message : null)
    }
    setBusy(false)
  }

  async function remove() {
    setBusy(true); setFormError(null)
    try {
      await api.delete('/my-review')
      setConfirming(false)
      setRating(''); setBody('')
      onChanged('Your review was deleted.')
    } catch (err) {
      setFormError(apiError(err).message)
    }
    setBusy(false)
  }

  return (
    <div className="mx-auto max-w-2xl space-y-5">
      <h1 className="text-2xl font-bold">Review ONENI</h1>
      <p className="text-slate">Tell others how ONENI helped you. The admin checks every review before it can appear on the home page. If you change your review, it is checked again.</p>

      {review && <Alert kind={review.status === 'approved' ? 'success' : review.status === 'rejected' ? 'warning' : 'info'} title={`Your review: ${review.status}`}>{statusText[review.status] ?? ''}</Alert>}

      <Card>
        <form onSubmit={save} className="space-y-4" noValidate>
          {formError && <Alert kind="error" title="Could not save">{formError}</Alert>}
          {notice && <Alert kind="success" title="Done">{notice}</Alert>}
          <StarRatingInput value={rating} onChange={setRating} error={errors.rating} />
          <Textarea label="Your review" rows={5} value={body} onChange={(e) => setBody(e.target.value)} maxLength={600} error={errors.body} hint={`${body.length} / 600 characters. Plain text only. Your name may be shown next to it.`} />
          <div className="flex flex-wrap gap-3">
            <Button type="submit" variant="gold" disabled={busy}>{busy ? 'Saving...' : review ? 'Update my review' : 'Send my review'}</Button>
            {review && !confirming && <Button variant="outline" onClick={() => setConfirming(true)} disabled={busy}>Delete my review</Button>}
            {confirming && (
              <>
                <span className="self-center text-sm font-semibold">Delete your review?</span>
                <Button variant="danger" onClick={remove} disabled={busy}>Yes, delete</Button>
                <Button variant="outline" onClick={() => setConfirming(false)} disabled={busy}>No</Button>
              </>
            )}
          </div>
        </form>
      </Card>
    </div>
  )
}
