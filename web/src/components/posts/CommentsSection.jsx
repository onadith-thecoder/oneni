import { useState } from 'react'
import useAuth from '../../context/useAuth.js'
import useFetch from '../../lib/useFetch.js'
import { asList } from '../../lib/format.js'
import { pageInfo } from '../../lib/rooms.js'
import Alert from '../ui/Alert.jsx'
import Pagination from '../Pagination.jsx'
import CommentForm from './CommentForm.jsx'
import CommentItem from './CommentItem.jsx'

export default function CommentsSection({ postId, canComment, onCountChange }) {
  const { user } = useAuth()
  const [page, setPage] = useState(1)
  const [reload, setReload] = useState(0)
  const result = useFetch(`/posts/${postId}/comments?page=${page}`, reload)

  const changed = () => { setReload((n) => n + 1); onCountChange?.() }
  // The author may delete their own comment. The room's supervisor may delete any (the API decides).
  const canDelete = (c) => c.is_mine || user.role === 'supervisor'

  return (
    <section aria-labelledby="comments-heading" className="space-y-4">
      <h2 id="comments-heading" className="text-xl font-bold">Comments</h2>
      {canComment
        ? <CommentForm postId={postId} onSaved={() => { setPage(1); changed() }} />
        : <Alert kind="info">Comments are closed because this room is archived.</Alert>}
      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load the comments">{result.message}</Alert>}
      {result.state === 'ok' && (() => {
        const comments = asList(result.data, 'comments')
        const info = pageInfo(result.data)
        if (comments.length === 0) return <p className="text-slate">No comments yet.</p>
        return (
          <>
            <ul className="space-y-4" aria-label="Comments">
              {comments.map((c) => (
                <li key={c.id}>
                  <CommentItem comment={c} postId={postId} canDelete={canDelete} canReply={canComment} onChanged={changed} />
                </li>
              ))}
            </ul>
            <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />
          </>
        )
      })()}
    </section>
  )
}
