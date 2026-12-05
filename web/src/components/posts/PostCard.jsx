import { Link } from 'react-router-dom'
import { formatDate } from '../../lib/format.js'
import Card from '../ui/Card.jsx'

export default function PostCard({ post }) {
  const v = post.version
  const thumb = v?.images?.[0]?.url
  return (
    <Card>
      <div className="flex gap-4">
        {thumb && <img src={thumb} alt="" className="hidden h-24 w-24 shrink-0 rounded-lg object-cover sm:block" loading="lazy" />}
        <div className="min-w-0 flex-1">
          <h2 className="text-lg font-bold">
            <Link to={`/app/posts/${post.id}`} className="underline decoration-teal decoration-2 underline-offset-4 hover:text-teal-text">
              {v?.title ?? 'Waiting for approval'}
            </Link>
          </h2>
          {v ? (
            <p className="mt-1 line-clamp-2 whitespace-pre-line text-sm text-slate">{v.short_description}</p>
          ) : (
            <p className="mt-1 text-sm text-slate">The supervisor has not approved this post yet.</p>
          )}
          <p className="mt-2 text-xs text-slate">
            By <span className="font-semibold text-ink">{post.author.display_name}</span> · {formatDate(post.created_at)}
            {' · '}{post.likes_count} {post.likes_count === 1 ? 'like' : 'likes'} · {post.comments_count} {post.comments_count === 1 ? 'comment' : 'comments'}
          </p>
          {post.pending_version && (
            <p className="mt-2 inline-block rounded-full border border-gold px-2 py-0.5 text-xs font-semibold">An edit is waiting for approval</p>
          )}
        </div>
      </div>
    </Card>
  )
}
