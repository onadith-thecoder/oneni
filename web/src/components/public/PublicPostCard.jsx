import { useState } from 'react'
import useAuth from '../../context/useAuth.js'
import SocialPostCard from '../posts/SocialPostCard.jsx'
import StatusBadge from '../admin/StatusBadge.jsx'
import ContactRequestForm from './ContactRequestForm.jsx'

// A shared post on the public dashboard, as a social-feed card. Only industry experts get the "ask to get in touch" icon.
export default function PublicPostCard({ post }) {
  const { user } = useAuth()
  const isExpert = user.role === 'industry_expert'
  const [sent, setSent] = useState(false)
  const v = post.version
  const request = sent ? 'pending' : post.my_contact_request

  const chips = []
  if (post.subject) chips.push({ text: post.subject, tone: 'teal' })
  chips.push({ text: `Shared by ${post.reposted_by}`, tone: 'violet' })

  const extras = []
  if (isExpert && !request) {
    extras.push({
      key: 'contact',
      icon: 'mail',
      label: 'Ask to get in touch',
      panel: (close) => <ContactRequestForm postId={post.id} onSent={() => { setSent(true); close() }} />,
    })
  }

  return (
    <SocialPostCard
      title={v?.title ?? 'Untitled'}
      to={`/app/public/${post.id}`}
      author={post.author}
      date={post.reposted_at}
      chips={chips}
      note={post.note}
      description={v?.short_description}
      images={v?.images ?? []}
      like={{ postId: post.id, basePath: '/public/posts', liked: post.liked_by_me, count: post.likes_count, isMine: post.is_mine }}
      comments={{ postId: post.id, basePath: '/public/posts', count: post.comments_count, canComment: true }}
      extras={extras}
      reportId={post.is_mine ? undefined : post.id}
    >
      {isExpert && request && (
        <p className="mt-3 flex items-center gap-2 text-sm font-semibold">Your contact request: <StatusBadge status={request} /></p>
      )}
    </SocialPostCard>
  )
}
