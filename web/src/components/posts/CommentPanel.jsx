import { useState } from 'react'
import useAuth from '../../context/useAuth.js'
import useFetch from '../../lib/useFetch.js'
import { api, apiError } from '../../lib/api.js'
import { asList } from '../../lib/format.js'
import { pageInfo } from '../../lib/rooms.js'
import { formatDateTime, timeAgo } from '../../lib/time.js'
import { hasTags } from '../../lib/posts.js'
import Avatar from '../ui/Avatar.jsx'
import IconButton from '../ui/IconButton.jsx'
import Pagination from '../Pagination.jsx'
import ReportButton from './ReportButton.jsx'

// The comments of one post, inside the post card: a scrollable list, and a "Type a comment" box fixed at the bottom.
// The same box also writes replies. Same API as the full comment section of the post page.
export default function CommentPanel({ id, postId, basePath, canComment, closedText = 'Comments are closed because this room is archived.', onAdded, onRemoved }) {
  const { user } = useAuth()
  const [page, setPage] = useState(1)
  const [reload, setReload] = useState(0)
  const [replyTo, setReplyTo] = useState(null)
  const result = useFetch(`${basePath}/${postId}/comments?page=${page}`, reload)
  const refresh = () => setReload((n) => n + 1)
  const mayDelete = (c) => c.is_mine || (basePath === '/posts' && user.role === 'supervisor')

  return (
    <section id={id} aria-label="Comments" className="border-t border-slate/10 bg-page/80">
      <div className="max-h-80 overflow-y-auto px-4 py-3" tabIndex={0} aria-label="Comments, scrollable">
        {result.state === 'loading' && <p role="status" className="py-4 text-center text-sm text-slate">Loading...</p>}
        {result.state === 'error' && <p role="alert" className="py-4 text-center text-sm font-medium text-danger">Could not load the comments. {result.message}</p>}
        {result.state === 'ok' && (() => {
          const comments = asList(result.data, 'comments')
          const info = pageInfo(result.data)
          if (comments.length === 0) return <p className="py-4 text-center text-sm text-slate">No comments yet. Be the first.</p>
          return (
            <>
              <ul className="space-y-4" aria-label="Comments">
                {comments.map((c) => (
                  <li key={c.id}>
                    <PanelComment comment={c} canReply={canComment} mayDelete={mayDelete} onReply={setReplyTo} onChanged={refresh} onRemoved={onRemoved} />
                  </li>
                ))}
              </ul>
              <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />
            </>
          )
        })()}
      </div>
      {canComment
        ? <Composer key={replyTo?.id ?? 'new'} postId={postId} basePath={basePath} replyTo={replyTo} onCancelReply={() => setReplyTo(null)} onSaved={() => { setReplyTo(null); setPage(1); refresh(); onAdded?.() }} />
        : <p className="border-t border-slate/10 px-4 py-3 text-sm text-slate">{closedText}</p>}
    </section>
  )
}

function Composer({ postId, basePath, replyTo, onCancelReply, onSaved }) {
  const [body, setBody] = useState('')
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)

  async function submit(event) {
    event.preventDefault()
    if (busy) return
    const text = body.trim()
    if (!text) { setError('Write something first.'); return }
    if (text.length > 1000) { setError('A comment can have up to 1000 characters.'); return }
    if (hasTags(text)) { setError('Please do not use < > tags.'); return }
    setError(null); setBusy(true)
    try {
      await api.post(`${basePath}/${postId}/comments`, { body: text, parent_id: replyTo?.id ?? null })
      setBody('')
      onSaved()
    } catch (err) {
      const e = apiError(err)
      setError(e.fields.body || e.fields.parent_id || e.message)
    }
    setBusy(false)
  }

  function onKeyDown(event) {
    if (event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); submit(event) }
  }

  return (
    <form onSubmit={submit} noValidate className="border-t border-slate/10 bg-white px-3 py-2.5">
      {replyTo && (
        <p className="mb-2 flex items-center gap-2 rounded-full bg-violet/10 px-3 py-1 text-xs font-semibold text-violet-text">
          <span className="min-w-0 flex-1 truncate">Replying to {replyTo.author.display_name}</span>
          <IconButton icon="close" label="Cancel the reply" small onClick={onCancelReply} />
        </p>
      )}
      <div className="flex items-end gap-2">
        <label htmlFor={`comment-box-${postId}`} className="sr-only">Type a comment</label>
        <textarea
          id={`comment-box-${postId}`}
          rows={1}
          value={body}
          onChange={(e) => setBody(e.target.value)}
          onKeyDown={onKeyDown}
          maxLength={1000}
          placeholder={replyTo ? 'Write a reply...' : 'Type a comment...'}
          aria-invalid={error ? 'true' : undefined}
          className="field-sizing-content max-h-32 min-h-11 flex-1 resize-none rounded-3xl border border-slate/30 bg-page px-4 py-2.5 text-sm focus:bg-white"
        />
        <IconButton icon="send" label="Send comment" type="submit" disabled={busy} className="bg-ink text-white hover:bg-slate" />
      </div>
      {error && <p role="alert" className="mt-1 pl-3 text-xs font-medium text-danger"><span aria-hidden="true">✕ </span>{error}</p>}
    </form>
  )
}

// Comment text is plain text. React never turns it into HTML.
function PanelComment({ comment, canReply, mayDelete, onReply, onChanged, onRemoved, isReply = false }) {
  const [confirming, setConfirming] = useState(false)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)

  async function remove() {
    setBusy(true); setError(null)
    try {
      await api.delete(`/comments/${comment.id}`)
      onRemoved?.(1 + (comment.replies?.length ?? 0))
      onChanged()
    } catch (err) {
      setError(apiError(err).message)
      setBusy(false)
    }
  }

  return (
    <div className="flex gap-2.5">
      <Avatar name={comment.author.display_name} small />
      <div className="min-w-0 flex-1">
        <div className="inline-block max-w-full rounded-2xl bg-white px-3.5 py-2 shadow-sm ring-1 ring-ink/5">
          <p className="text-sm font-bold">
            {comment.author.display_name}
            {comment.is_supervisor && <span className="ml-2 rounded-full bg-ink px-2 py-0.5 text-[0.65rem] font-semibold text-white">Supervisor</span>}
          </p>
          <p className="whitespace-pre-line break-words text-sm">{comment.body}</p>
        </div>
        <div className="mt-0.5 flex flex-wrap items-center gap-1 pl-2 text-xs text-slate">
          <time dateTime={comment.created_at} title={formatDateTime(comment.created_at)}>{timeAgo(comment.created_at)}</time>
          {canReply && !isReply && <IconButton icon="reply" label="Reply" small onClick={() => onReply(comment)} className="hover:text-violet-text" />}
          {mayDelete(comment) && !confirming && <IconButton icon="trash" label="Delete" small onClick={() => setConfirming(true)} className="hover:text-danger" />}
          {!comment.is_mine && <ReportButton targetType="comment" targetId={comment.id} iconOnly small />}
        </div>
        {confirming && (
          <p className="mt-1 flex flex-wrap items-center gap-2 pl-2 text-xs font-semibold">
            Delete this comment{!comment.parent_id ? ' and its replies' : ''}?
            <button type="button" onClick={remove} disabled={busy} className="rounded-full bg-danger px-3 py-1 text-white">{busy ? 'Deleting...' : 'Yes, delete'}</button>
            <button type="button" onClick={() => setConfirming(false)} disabled={busy} className="rounded-full border border-slate px-3 py-1">No</button>
          </p>
        )}
        {error && <p role="alert" className="mt-1 pl-2 text-xs font-medium text-danger">{error}</p>}
        {comment.replies?.length > 0 && (
          <ul className="mt-2 space-y-3" aria-label="Replies">
            {comment.replies.map((r) => (
              <li key={r.id}>
                <PanelComment comment={r} canReply={false} mayDelete={mayDelete} onReply={onReply} onChanged={onChanged} onRemoved={onRemoved} isReply />
              </li>
            ))}
          </ul>
        )}
      </div>
    </div>
  )
}
