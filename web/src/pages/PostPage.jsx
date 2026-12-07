import { useState } from 'react'
import { Link, useLocation, useParams } from 'react-router-dom'
import useAuth from '../context/useAuth.js'
import useFetch from '../lib/useFetch.js'
import { formatDate } from '../lib/format.js'
import Alert from '../components/ui/Alert.jsx'
import ButtonLink from '../components/ui/ButtonLink.jsx'
import Card from '../components/ui/Card.jsx'
import CommentsSection from '../components/posts/CommentsSection.jsx'
import ReportButton from '../components/posts/ReportButton.jsx'
import RatingForm from '../components/posts/RatingForm.jsx'
import VersionReviewCard from '../components/posts/VersionReviewCard.jsx'
import LikeButton from '../components/posts/LikeButton.jsx'
import PaperSection from '../components/posts/PaperSection.jsx'
import RepostPanel from '../components/posts/RepostPanel.jsx'
import VersionHistory from '../components/posts/VersionHistory.jsx'

export default function PostPage() {
  const { postId } = useParams()
  const [reload, setReload] = useState(0)
  const result = useFetch(`/posts/${postId}`, reload)

  if (result.state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (result.state === 'error') {
    return (
      <Card className="mx-auto max-w-lg">
        <h1 className="text-2xl font-bold">Post not available</h1>
        <div className="mt-3"><Alert kind="error" title="Could not open this post">{result.message}</Alert></div>
        <Link to="/app/rooms" className="mt-4 inline-block font-semibold text-teal-text underline">Back to my rooms</Link>
      </Card>
    )
  }

  return <PostView post={result.data.post} onReload={() => setReload((n) => n + 1)} />
}

function PostView({ post, onReload }) {
  const location = useLocation()
  const { user } = useAuth()
  const room = useFetch(`/rooms/${post.room_id}`)
  const v = post.version
  const archived = room.state === 'ok' && room.data.room?.status === 'archived'
  const privileged = post.is_mine || user.role === 'supervisor'
  const notice = typeof location.state?.notice === 'string' ? location.state.notice : null

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <Link to={`/app/rooms/${post.room_id}?tab=posts`} className="text-sm font-semibold text-teal-text underline">Back to the room</Link>
      {notice && <Alert kind="success" title="Done">{notice}</Alert>}
      {post.status !== 'active' && <Alert kind="warning" title="This post was removed">It is no longer shown to the room.</Alert>}

      <article>
        <h1 className="text-3xl font-bold">{v?.title ?? 'Waiting for approval'}</h1>
        <p className="mt-1 text-sm text-slate">
          By <span className="font-semibold text-ink">{post.author.display_name}</span> · {formatDate(post.created_at)}
          {v && v.version_no > 1 && <> · version {v.version_no}</>}
        </p>

        {v ? (
          <>
            <p className="mt-4 whitespace-pre-line break-words text-lg">{v.short_description}</p>
            {v.images.length > 0 && (
              <ul className="mt-4 grid gap-3 sm:grid-cols-2" aria-label="Images">
                {v.images.map((img, i) => (
                  <li key={img.id}>
                    <a href={img.url} target="_blank" rel="noopener noreferrer">
                      <img src={img.url} alt={`Image ${i + 1} of ${v.title}`} className="w-full rounded-lg border border-slate/15 object-cover" loading="lazy" />
                      <span className="sr-only">Open image {i + 1} in a new tab</span>
                    </a>
                  </li>
                ))}
              </ul>
            )}
            {/^https?:\/\//.test(v.abstract_url ?? '') ? (
              <p className="mt-4">
                <a href={v.abstract_url} target="_blank" rel="noopener noreferrer" className="font-semibold text-teal-text underline">
                  Open the abstract<span className="sr-only"> (opens in a new tab)</span>
                </a>
              </p>
            ) : null}
          </>
        ) : (
          <Alert kind="info" title="Waiting for the supervisor">This post is not visible to the room until the supervisor approves it.</Alert>
        )}
      </article>

      {post.is_mine && post.pending_version && (
        <Alert kind="info" title="Your edit is waiting for approval">The supervisor will review "{post.pending_version.title}". The current version stays visible until then.</Alert>
      )}

      {user.role === 'supervisor' && post.pending_version && (
        <section aria-labelledby="pending-heading" className="space-y-3">
          <h2 id="pending-heading" className="text-xl font-bold">An edit is waiting for your review</h2>
          <VersionReviewCard version={post.pending_version} onDone={onReload} onRefresh={onReload} />
        </section>
      )}

      {user.role === 'supervisor' && post.status === 'active' && <RatingForm postId={post.id} rating={post.rating} onSaved={onReload} />}
      {post.is_mine && post.rating && (
        <Card>
          <h2 className="text-lg font-bold">Supervisor's rating</h2>
          <p className="mt-1 text-2xl font-bold">{post.rating.score} / 10</p>
          {post.rating.feedback && <p className="mt-1 whitespace-pre-line">{post.rating.feedback}</p>}
          <p className="mt-1 text-xs text-slate">Only you and the supervisor can see this.</p>
        </Card>
      )}

      {post.status === 'active' && v && (post.is_mine || user.role === 'supervisor') && (
        <RepostPanel postId={post.id} canManage={user.role === 'supervisor'} />
      )}

      <div className="flex flex-wrap items-center gap-4">
        <LikeButton key={post.id} postId={post.id} initialLiked={post.liked_by_me} initialCount={post.likes_count} isMine={post.is_mine} />
        {!post.is_mine && <ReportButton targetType="post" targetId={post.id} label="Report this post" />}
        {post.is_mine && !archived && post.status === 'active' && user.role === 'student' && (
          <ButtonLink to={`/app/posts/${post.id}/edit`} variant="outline">Edit (send a new version)</ButtonLink>
        )}
      </div>

      {privileged && post.status === 'active' && <PaperSection postId={post.id} isAuthor={post.is_mine && user.role === 'student'} />}

      <CommentsSection postId={post.id} canComment={!archived && post.status === 'active'} onCountChange={onReload} />

      {privileged && (
        <section aria-labelledby="history-heading" className="space-y-3">
          <h2 id="history-heading" className="text-xl font-bold">Version history</h2>
          <VersionHistory postId={post.id} reloadKey={post.updated_at} />
        </section>
      )}
    </div>
  )
}
