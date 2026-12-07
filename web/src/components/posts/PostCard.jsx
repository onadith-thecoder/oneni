import useAuth from '../../context/useAuth.js'
import RepostPanel from './RepostPanel.jsx'
import SocialPostCard from './SocialPostCard.jsx'

// A post in a room, as a social-feed card. Only the supervisor gets the extra "share on the public dashboard" icon.
export default function PostCard({ post, archived = false }) {
  const { user } = useAuth()
  const v = post.version
  const active = post.status === undefined || post.status === 'active'

  const chips = []
  if (!v) chips.push({ text: 'Waiting for approval', tone: 'gold' })
  if (post.pending_version) chips.push({ text: 'An edit is waiting for approval', tone: 'gold' })
  if (v?.version_no > 1) chips.push({ text: `Version ${v.version_no}`, tone: 'violet' })

  const extras = []
  if (user.role === 'supervisor' && active && v) {
    extras.push({
      key: 'share',
      icon: 'repost',
      label: 'Share on the public dashboard',
      panel: () => <RepostPanel postId={post.id} canManage />,
    })
  }

  return (
    <SocialPostCard
      title={v?.title ?? 'Waiting for approval'}
      to={`/app/posts/${post.id}`}
      author={post.author.display_name}
      date={post.created_at}
      chips={chips}
      note={v ? null : 'The supervisor has not approved this post yet.'}
      description={v?.short_description}
      images={v?.images ?? []}
      like={{ postId: post.id, basePath: '/posts', liked: post.liked_by_me, count: post.likes_count, isMine: post.is_mine }}
      comments={{ postId: post.id, basePath: '/posts', count: post.comments_count, canComment: !archived && active && Boolean(v) }}
      extras={extras}
      reportId={post.is_mine ? undefined : post.id}
    />
  )
}
