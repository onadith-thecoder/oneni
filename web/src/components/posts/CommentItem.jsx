import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { formatDate } from '../../lib/format.js'
import Button from '../ui/Button.jsx'
import IconButton from '../ui/IconButton.jsx'
import ReportButton from './ReportButton.jsx'
import CommentForm from './CommentForm.jsx'

// Comment text is shown as plain text. React never turns it into HTML.
export default function CommentItem({ comment, postId, canDelete, canReply, onChanged, basePath = '/posts' }) {
  const [replying, setReplying] = useState(false)
  const [confirming, setConfirming] = useState(false)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)

  async function remove() {
    setBusy(true); setError(null)
    try {
      await api.delete(`/comments/${comment.id}`)
      onChanged()
    } catch (err) {
      setError(apiError(err).message)
      setBusy(false)
    }
  }

  const mayDelete = canDelete(comment)

  return (
    <div>
      <div className="rounded-lg border border-slate/15 bg-white p-4">
        <p className="text-sm">
          <span className="font-semibold">{comment.author.display_name}</span>
          {comment.is_supervisor && <span className="ml-2 rounded-full border border-ink px-2 py-0.5 text-xs font-semibold">Supervisor</span>}
          <span className="ml-2 text-xs text-slate">{formatDate(comment.created_at)}</span>
        </p>
        <p className="mt-2 whitespace-pre-line break-words">{comment.body}</p>
        {error && <p role="alert" className="mt-2 text-sm font-medium text-danger">{error}</p>}
        <div className="mt-3 flex flex-wrap items-center gap-2">
          {canReply && !comment.parent_id && !replying && <IconButton icon="reply" label="Reply" onClick={() => setReplying(true)} className="text-slate hover:text-violet-text" />}
          {!comment.is_mine && <ReportButton targetType="comment" targetId={comment.id} iconOnly />}
          {mayDelete && !confirming && <IconButton icon="trash" label="Delete" onClick={() => setConfirming(true)} className="text-slate hover:text-danger" />}
          {confirming && (
            <>
              <span className="text-sm font-semibold">Delete this comment{!comment.parent_id ? ' and its replies' : ''}?</span>
              <Button variant="danger" onClick={remove} disabled={busy}>{busy ? 'Deleting...' : 'Yes, delete'}</Button>
              <Button variant="outline" onClick={() => setConfirming(false)} disabled={busy}>No</Button>
            </>
          )}
        </div>
      </div>
      {replying && (
        <div className="ml-6 mt-3">
          <CommentForm postId={postId} basePath={basePath} parentId={comment.id} label="Your reply" onSaved={() => { setReplying(false); onChanged() }} onCancel={() => setReplying(false)} />
        </div>
      )}
      {comment.replies?.length > 0 && (
        <ul className="ml-6 mt-3 space-y-3 border-l-2 border-slate/15 pl-4" aria-label="Replies">
          {comment.replies.map((r) => (
            <li key={r.id}>
              <CommentItem comment={r} postId={postId} basePath={basePath} canDelete={canDelete} canReply={false} onChanged={onChanged} />
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}
