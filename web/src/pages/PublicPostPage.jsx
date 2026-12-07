import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import useAuth from '../context/useAuth.js'
import useFetch from '../lib/useFetch.js'
import { formatDate } from '../lib/format.js'
import StatusBadge from '../components/admin/StatusBadge.jsx'
import CommentsSection from '../components/posts/CommentsSection.jsx'
import LikeButton from '../components/posts/LikeButton.jsx'
import ReportButton from '../components/posts/ReportButton.jsx'
import ContactRequestForm from '../components/public/ContactRequestForm.jsx'
import Alert from '../components/ui/Alert.jsx'
import Card from '../components/ui/Card.jsx'

export default function PublicPostPage() {
  const { postId } = useParams()
  const [reload, setReload] = useState(0)
  const result = useFetch(`/public/posts/${postId}`, reload)

  if (result.state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (result.state === 'error') {
    return (
      <Card className="mx-auto max-w-lg">
        <h1 className="text-2xl font-bold">Post not available</h1>
        <div className="mt-3"><Alert kind="error" title="Could not open this post">{result.message}</Alert></div>
        <Link to="/app/public" className="mt-4 inline-block font-semibold text-teal-text underline">Back to the public dashboard</Link>
      </Card>
    )
  }
  return <PublicPostView post={result.data.post} onReload={() => setReload((n) => n + 1)} />
}

function PublicPostView({ post, onReload }) {
  const { user } = useAuth()
  const v = post.version
  const isExpert = user.role === 'industry_expert'

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <Link to="/app/public" className="text-sm font-semibold text-teal-text underline">Back to the public dashboard</Link>

      <article>
        <h1 className="text-3xl font-bold">{v?.title ?? 'Untitled'}</h1>
        <p className="mt-1 text-sm text-slate">
          By <span className="font-semibold text-ink">{post.author}</span> · {post.subject} · shared by {post.reposted_by} on {formatDate(post.reposted_at)}
        </p>
        {post.note && <p className="mt-3 rounded-lg border-l-4 border-gold bg-white p-3 italic">"{post.note}"</p>}
        {v && (
          <>
            <p className="mt-4 whitespace-pre-line break-words text-lg">{v.short_description}</p>
            {v.images?.length > 0 && (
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
              <p className="mt-4"><a href={v.abstract_url} target="_blank" rel="noopener noreferrer" className="font-semibold text-teal-text underline">Open the abstract<span className="sr-only"> (opens in a new tab)</span></a></p>
            ) : null}
          </>
        )}
      </article>

      {isExpert && (
        post.my_contact_request ? (
          <Card>
            <h2 className="text-lg font-bold">Your contact request</h2>
            <p className="mt-2 flex items-center gap-2"><StatusBadge status={post.my_contact_request} /></p>
            <p className="mt-2 text-sm text-slate">{post.my_contact_request === 'accepted' ? 'The supervisor accepted. Their email address is in your contact requests.' : post.my_contact_request === 'declined' ? 'The supervisor declined this request.' : 'The supervisor has not answered yet. You will get an email.'}</p>
            <Link to="/app/contact-requests" className="mt-2 inline-block font-semibold text-teal-text underline">Open my contact requests</Link>
          </Card>
        ) : (
          <ContactRequestForm postId={post.id} onSent={onReload} />
        )
      )}

      <div className="flex flex-wrap items-center gap-4">
        <LikeButton key={post.id} postId={post.id} basePath="/public/posts" initialLiked={post.liked_by_me} initialCount={post.likes_count} isMine={post.is_mine} />
        {!post.is_mine && <ReportButton targetType="post" targetId={post.id} label="Report this post" />}
      </div>

      <CommentsSection postId={post.id} basePath="/public/posts" canComment onCountChange={onReload} />
    </div>
  )
}
