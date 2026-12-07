import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { monthLabel } from '../../lib/boards.js'
import { formatDate } from '../../lib/format.js'
import useFetch from '../../lib/useFetch.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import ConfirmButton from '../ui/ConfirmButton.jsx'
import BoardView from './BoardView.jsx'
import PublishBoardForm from './PublishBoardForm.jsx'

export default function BoardsTab({ roomId, isOwner }) {
  const [reload, setReload] = useState(0)
  const [openId, setOpenId] = useState(null)
  const [notice, setNotice] = useState(null)
  const [error, setError] = useState(null)
  const [busyId, setBusyId] = useState(null)
  const result = useFetch(`/rooms/${roomId}/boards`, reload)

  async function remove(board) {
    setBusyId(board.id); setError(null); setNotice(null)
    try {
      await api.delete(`/boards/${board.id}`)
      setNotice(`The ${monthLabel(board.month)} board was deleted.`)
      setOpenId(null)
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusyId(null); setReload((n) => n + 1)
  }

  if (result.state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (result.state === 'error') return <Alert kind="error" title="Could not load the boards">{result.message}</Alert>
  const boards = result.data.boards ?? []

  return (
    <div className="space-y-5">
      {notice && <Alert kind="success" title="Done">{notice}</Alert>}
      {error && <Alert kind="error" title="Could not do that">{error}</Alert>}

      {isOwner && (
        <PublishBoardForm
          key={boards.map((b) => b.month).join(',')}
          roomId={roomId}
          takenMonths={boards.map((b) => b.month)}
          onPublished={(label) => { setNotice(`The ${label} board is published. Everyone in the room can see it.`); setReload((n) => n + 1) }}
        />
      )}

      {boards.length === 0 ? (
        <Alert kind="info" title="No boards yet">{isOwner ? 'Publish the first board above.' : 'The supervisor publishes a board of the best posts each month.'}</Alert>
      ) : (
        <ul className="space-y-3" aria-label="Published boards">
          {boards.map((b) => (
            <li key={b.id} className="rounded-xl border border-slate/15 bg-white p-4">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <h3 className="font-bold">{monthLabel(b.month)}</h3>
                  <p className="text-xs text-slate">{b.entries_count} {b.entries_count === 1 ? 'post' : 'posts'} · published {formatDate(b.published_at)}</p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                  <Button variant="outline" aria-expanded={openId === b.id} onClick={() => setOpenId(openId === b.id ? null : b.id)}>
                    {openId === b.id ? 'Hide' : 'View'}<span className="sr-only"> the {monthLabel(b.month)} board</span>
                  </Button>
                  {isOwner && <ConfirmButton label="Delete" question="Delete this board?" confirmLabel="Yes, delete" busy={busyId === b.id} onConfirm={() => remove(b)} />}
                </div>
              </div>
              {openId === b.id && <div className="mt-3"><BoardView boardId={b.id} /></div>}
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}
