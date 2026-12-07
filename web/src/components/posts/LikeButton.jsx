import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import Icon from '../ui/Icon.jsx'

// A heart. Empty before, filled red after the click. The screen answers at once and goes back if the server says no.
export default function LikeButton({ postId, initialLiked, initialCount, isMine, basePath = '/posts', compact = false }) {
  const [liked, setLiked] = useState(Boolean(initialLiked))
  const [count, setCount] = useState(initialCount ?? 0)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)

  async function toggle() {
    const wasLiked = liked
    const was = count
    setLiked(!wasLiked); setCount(was + (wasLiked ? -1 : 1)); setBusy(true); setError(null)
    try {
      const { data } = wasLiked ? await api.delete(`${basePath}/${postId}/like`) : await api.put(`${basePath}/${postId}/like`)
      setLiked(data.liked)
      setCount(data.likes_count)
    } catch (err) {
      setLiked(wasLiked); setCount(was)
      setError(apiError(err).message)
    }
    setBusy(false)
  }

  const name = `${liked ? 'Liked' : 'Like'} · ${count}`
  const note = 'You cannot like your own post.'

  return (
    <div className="flex flex-wrap items-center gap-2">
      <button
        type="button"
        onClick={toggle}
        disabled={busy || isMine}
        aria-pressed={liked}
        aria-label={name}
        title={isMine ? note : liked ? 'Unlike' : 'Like'}
        className={`inline-flex min-h-11 items-center gap-1.5 rounded-full px-3 text-sm font-semibold transition hover:bg-heart/10 disabled:cursor-not-allowed disabled:opacity-60 ${liked ? 'text-heart' : 'text-slate hover:text-heart'}`}
      >
        <Icon key={String(liked)} name="heart" filled={liked} className={`h-6 w-6 ${liked ? 'heart-pop' : ''}`} />
        <span aria-hidden="true">{count}</span>
      </button>
      {isMine && (compact ? <span className="sr-only">{note}</span> : <span className="text-sm text-slate">{note}</span>)}
      {error && <span role="alert" className="text-sm font-medium text-danger">{error}</span>}
    </div>
  )
}
