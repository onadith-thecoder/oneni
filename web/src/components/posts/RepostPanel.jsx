import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api, apiError } from '../../lib/api.js'
import { formatDate } from '../../lib/format.js'
import { hasTags } from '../../lib/posts.js'
import useProbe from '../../lib/useProbe.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Card from '../ui/Card.jsx'
import ConfirmButton from '../ui/ConfirmButton.jsx'
import Textarea from '../ui/Textarea.jsx'

// The room's supervisor puts an approved post on the public dashboard, or takes it off again.
// The author only sees a notice. Whether a post is on the dashboard is found by asking the public endpoint.
export default function RepostPanel({ postId, canManage }) {
  const [reload, setReload] = useState(0)
  const probe = useProbe(`/public/posts/${postId}`, reload)
  const refresh = () => setReload((n) => n + 1)

  if (probe.state === 'loading' || probe.state === 'error') return null
  const post = probe.state === 'found' ? probe.data.post : null

  if (!canManage) {
    if (!post) return null
    return <Alert kind="info" title="This post is on the public dashboard">Approved ONENI members can read it and comment. Only your display name is shown, never your email.</Alert>
  }
  return post ? <OnDashboard postId={postId} post={post} onChanged={refresh} /> : <OffDashboard postId={postId} onChanged={refresh} />
}

function OnDashboard({ postId, post, onChanged }) {
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)

  async function withdraw() {
    setBusy(true); setError(null)
    try {
      await api.delete(`/posts/${postId}/repost`)
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusy(false); onChanged()
  }

  return (
    <Card>
      <h2 className="text-lg font-bold">On the public dashboard</h2>
      <p className="mt-1 text-sm text-slate">Since {formatDate(post.reposted_at)}{post.note ? ` · Your note: "${post.note}"` : ''}</p>
      {error && <div className="mt-3"><Alert kind="error" title="Could not take it off">{error}</Alert></div>}
      <div className="mt-3 flex flex-wrap items-center gap-3">
        <Link to={`/app/public/${postId}`} className="font-semibold text-teal-text underline">Open the public view</Link>
        <ConfirmButton label="Take off the dashboard" question="Take it off? Its contact requests are removed too." confirmLabel="Yes, take it off" busy={busy} onConfirm={withdraw} />
      </div>
    </Card>
  )
}

function OffDashboard({ postId, onChanged }) {
  const [note, setNote] = useState('')
  const [noteError, setNoteError] = useState(null)
  const [error, setError] = useState(null)
  const [asking, setAsking] = useState(false)
  const [busy, setBusy] = useState(false)

  function ask(event) {
    event.preventDefault()
    if (note.length > 200) { setNoteError('The note can have up to 200 characters.'); return }
    if (hasTags(note)) { setNoteError('Please do not use < > tags.'); return }
    setNoteError(null); setAsking(true)
  }

  async function publish() {
    setBusy(true); setError(null)
    try {
      await api.post(`/posts/${postId}/repost`, { note: note.trim() || null })
      onChanged()
    } catch (err) {
      const e = apiError(err)
      if (e.fields.note) { setNoteError(e.fields.note); setAsking(false) } else { setError(e.message) }
      setBusy(false)
    }
  }

  return (
    <Card>
      <form onSubmit={ask} className="space-y-3" noValidate>
        <h2 className="text-lg font-bold">Share on the public dashboard</h2>
        <p className="text-sm text-slate">Approved ONENI members, including industry experts, can then read this post, like it and comment. Your room name, institute, batch and room code stay private.</p>
        {error && <Alert kind="error" title="Could not share">{error}</Alert>}
        <Textarea label="A short note for visitors (optional)" rows={2} value={note} onChange={(e) => { setNote(e.target.value); setAsking(false) }} maxLength={200} error={noteError} hint={`${note.length} / 200 characters`} />
        {!asking ? (
          <Button type="submit" variant="gold">Put on the public dashboard</Button>
        ) : (
          <div className="flex flex-wrap items-center gap-3">
            <span className="text-sm font-semibold">Share this post with all approved members?</span>
            <Button variant="gold" onClick={publish} disabled={busy}>{busy ? 'Sharing...' : 'Yes, share it'}</Button>
            <Button variant="outline" onClick={() => setAsking(false)} disabled={busy}>No</Button>
          </div>
        )}
      </form>
    </Card>
  )
}
