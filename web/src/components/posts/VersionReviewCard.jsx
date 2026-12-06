import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api, apiError } from '../../lib/api.js'
import { formatDate } from '../../lib/format.js'
import { hasTags } from '../../lib/posts.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Card from '../ui/Card.jsx'
import Textarea from '../ui/Textarea.jsx'

// The supervisor reads an edit and approves it or sends it back with a reason.
export default function VersionReviewCard({ version, showOpenPost = false, onDone, onRefresh }) {
  const [rejecting, setRejecting] = useState(false)
  const [reason, setReason] = useState('')
  const [reasonError, setReasonError] = useState(null)
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)
  const base = `/posts/${version.post_id}/versions/${version.id}`

  async function act(action, body) {
    setBusy(true); setError(null)
    try {
      // The server sends an email while it saves, which can be slow, so wait longer than usual.
      await api.post(`${base}/${action}`, body, { timeout: 60000 })
      onDone(action)
    } catch (err) {
      const e = apiError(err)
      if (e.fields.reason) {
        setReasonError(e.fields.reason)
      } else if (e.status === 0 || e.status >= 500) {
        // We do not know if the decision was saved, so show the real state instead of guessing.
        setError('The answer did not arrive, so the decision may already be saved. The page is being refreshed to show the real state.')
        onRefresh?.()
      } else {
        setError(e.message)
        // A refusal like "only versions waiting for review" means this card is out of date.
        if (e.status === 409 || e.status === 422 || e.status === 403) onRefresh?.()
      }
      setBusy(false)
    }
  }

  function reject(event) {
    event.preventDefault()
    const text = reason.trim()
    if (!text) { setReasonError('Tell the student what to improve.'); return }
    if (text.length > 500) { setReasonError('The reason can have up to 500 characters.'); return }
    if (hasTags(text)) { setReasonError('Please do not use < > tags.'); return }
    setReasonError(null)
    act('reject', { reason: text })
  }

  return (
    <Card>
      <div className="flex flex-wrap items-start justify-between gap-2">
        <div>
          <h3 className="text-lg font-bold">{version.title}</h3>
          <p className="text-xs text-slate">
            Version {version.version_no}{version.author ? ` by ${version.author}` : ''} · sent {formatDate(version.submitted_at)}
          </p>
        </div>
        {showOpenPost && <Link to={`/app/posts/${version.post_id}`} className="text-sm font-semibold text-teal-text underline">Open the post to compare</Link>}
      </div>
      <p className="mt-3 whitespace-pre-line break-words">{version.short_description}</p>
      {version.images?.length > 0 && (
        <ul className="mt-3 flex flex-wrap gap-2" aria-label="Images in this version">
          {version.images.map((img, i) => (
            <li key={img.id}>
              <a href={img.url} target="_blank" rel="noopener noreferrer">
                <img src={img.url} alt={`Image ${i + 1} of this version`} className="h-24 w-24 rounded-lg border border-slate/15 object-cover" loading="lazy" />
              </a>
            </li>
          ))}
        </ul>
      )}
      {/^https?:\/\//.test(version.abstract_url ?? '') && (
        <p className="mt-3"><a href={version.abstract_url} target="_blank" rel="noopener noreferrer" className="font-semibold text-teal-text underline">Open the abstract<span className="sr-only"> (opens in a new tab)</span></a></p>
      )}

      {error && <div className="mt-3"><Alert kind="error" title="Could not save the decision">{error}</Alert></div>}

      {!rejecting ? (
        <div className="mt-4 flex flex-wrap gap-3">
          <Button variant="gold" onClick={() => act('approve')} disabled={busy}>{busy ? 'Saving...' : 'Approve this version'}</Button>
          <Button variant="outline" onClick={() => setRejecting(true)} disabled={busy}>Send back with a reason</Button>
        </div>
      ) : (
        <form onSubmit={reject} className="mt-4 space-y-3" noValidate>
          <Textarea label="Reason for the student" rows={3} value={reason} onChange={(e) => setReason(e.target.value)} maxLength={500} error={reasonError} hint={`${reason.length} / 500 characters. The student gets this by email.`} />
          <div className="flex flex-wrap gap-3">
            <Button type="submit" variant="danger" disabled={busy}>{busy ? 'Saving...' : 'Send back'}</Button>
            <Button variant="outline" onClick={() => setRejecting(false)} disabled={busy}>Cancel</Button>
          </div>
        </form>
      )}
    </Card>
  )
}
