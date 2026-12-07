import { useState } from 'react'
import useAuth from '../../context/useAuth.js'
import useFetch from '../../lib/useFetch.js'
import { asList } from '../../lib/format.js'
import { pageInfo } from '../../lib/rooms.js'
import Alert from '../ui/Alert.jsx'
import ButtonLink from '../ui/ButtonLink.jsx'
import Pagination from '../Pagination.jsx'
import PostCard from '../posts/PostCard.jsx'

export default function PostsTab({ roomId, archived }) {
  const { user } = useAuth()
  const [page, setPage] = useState(1)
  const result = useFetch(`/rooms/${roomId}/posts?page=${page}`)
  const canPost = user.role === 'student' && !archived

  return (
    <div className="space-y-4">
      {canPost && <ButtonLink to={`/app/rooms/${roomId}/posts/new`} variant="gold">Share a research post</ButtonLink>}
      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load the posts">{result.message}</Alert>}
      {result.state === 'ok' && (() => {
        const posts = asList(result.data, 'posts')
        const info = pageInfo(result.data)
        if (posts.length === 0) {
          return <Alert kind="info" title="No posts yet">{user.role === 'student' ? 'Be the first to share your research.' : 'Students will share their research here.'}</Alert>
        }
        return (
          <>
            <ul className="mx-auto max-w-2xl space-y-6" aria-label="Posts">
              {posts.map((p) => <li key={p.id}><PostCard post={p} archived={archived} /></li>)}
            </ul>
            <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />
          </>
        )
      })()}
    </div>
  )
}
