import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import Button from '../ui/Button.jsx'

export default function LikeButton({ postId, initialLiked, initialCount, isMine, basePath = '/posts' }) {
  const [liked, setLiked] = useState(initialLiked)
  const [count, setCount] = useState(initialCount)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)

  async function toggle() {
    setBusy(true); setError(null)
    try {
      const { data } = liked ? await api.delete(`${basePath}/${postId}/like`) : await api.put(`${basePath}/${postId}/like`)
      setLiked(data.liked)
      setCount(data.likes_count)
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusy(false)
  }

  return (
    <div className="flex flex-wrap items-center gap-3">
      <Button variant="outline" onClick={toggle} disabled={busy || isMine} aria-pressed={liked}>
        <span aria-hidden="true">{liked ? '♥' : '♡'}</span> {liked ? 'Liked' : 'Like'} · {count}
      </Button>
      {isMine && <span className="text-sm text-slate">You cannot like your own post.</span>}
      {error && <span role="alert" className="text-sm font-medium text-danger">{error}</span>}
    </div>
  )
}
