import { Link } from 'react-router-dom'
import { formatDate } from '../../lib/format.js'
import StatusBadge from '../admin/StatusBadge.jsx'
import Card from '../ui/Card.jsx'

export default function PublicPostCard({ post, showMyRequest = false }) {
  const v = post.version
  const thumb = v?.images?.[0]?.url
  return (
    <Card>
      <div className="flex gap-4">
        {thumb && <img src={thumb} alt="" className="hidden h-24 w-24 shrink-0 rounded-lg object-cover sm:block" loading="lazy" />}
        <div className="min-w-0 flex-1">
          <h2 className="text-lg font-bold">
            <Link to={`/app/public/${post.id}`} className="underline decoration-teal decoration-2 underline-offset-4 hover:text-teal-text">{v?.title ?? 'Untitled'}</Link>
          </h2>
          {v && <p className="mt-1 line-clamp-2 whitespace-pre-line text-sm text-slate">{v.short_description}</p>}
          <p className="mt-2 text-xs text-slate">
            By <span className="font-semibold text-ink">{post.author}</span> · {post.subject} · shared by {post.reposted_by} on {formatDate(post.reposted_at)}
            {' · '}{post.likes_count} {post.likes_count === 1 ? 'like' : 'likes'} · {post.comments_count} {post.comments_count === 1 ? 'comment' : 'comments'}
          </p>
          {post.note && <p className="mt-2 text-sm italic">"{post.note}"</p>}
          {showMyRequest && post.my_contact_request && (
            <p className="mt-2 flex items-center gap-2 text-sm">Your contact request: <StatusBadge status={post.my_contact_request} /></p>
          )}
        </div>
      </div>
    </Card>
  )
}
