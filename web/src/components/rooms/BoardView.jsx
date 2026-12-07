import { Link } from 'react-router-dom'
import { formatDate } from '../../lib/format.js'
import useFetch from '../../lib/useFetch.js'
import Alert from '../ui/Alert.jsx'

// One published board. Scores are in the API answer only for the room's supervisor.
export default function BoardView({ boardId }) {
  const result = useFetch(`/boards/${boardId}`)
  if (result.state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (result.state === 'error') return <Alert kind="error" title="Could not load the board">{result.message}</Alert>
  const board = result.data.board
  const entries = [...(board.entries ?? [])].sort((a, b) => a.rank - b.rank)

  return (
    <div className="space-y-2">
      <p className="text-xs text-slate">Published {formatDate(board.published_at)}{board.published_by ? ` by ${board.published_by}` : ''}</p>
      <ol className="space-y-2" aria-label="Ranked posts">
        {entries.map((e) => (
          <li key={e.rank} className="flex flex-wrap items-center gap-3 rounded-lg border border-slate/15 bg-white px-4 py-3">
            <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gold font-bold text-ink" aria-label={`Rank ${e.rank}`}>{e.rank}</span>
            <div className="min-w-0 flex-1">
              {e.post.removed
                ? <p className="text-slate">This post was removed.</p>
                : (
                  <>
                    <Link to={`/app/posts/${e.post.id}`} className="font-semibold text-teal-text underline">{e.post.title ?? 'Untitled'}</Link>
                    <p className="text-sm text-slate">by {e.post.author}</p>
                  </>
                )}
            </div>
            {e.score != null && <span className="text-sm font-semibold">{e.score} / 10</span>}
          </li>
        ))}
      </ol>
    </div>
  )
}
