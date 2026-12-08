import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { formatTime } from '../../lib/chat.js'
import Button from '../ui/Button.jsx'
import ReportMessageButton from './ReportMessageButton.jsx'

// Message text is plain text. React never turns it into HTML.
export default function ChatMessage({ roomId, message, canDelete, onDeleted }) {
  const [confirming, setConfirming] = useState(false)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)

  async function remove() {
    setBusy(true); setError(null)
    try {
      await api.delete(`/rooms/${roomId}/messages/${message.id}`)
      onDeleted(message.id)
    } catch (err) {
      setError(apiError(err).message)
      setBusy(false)
    }
  }

  return (
    <li className={`flex ${message.mine ? 'justify-end' : 'justify-start'}`}>
      <div className={`max-w-[85%] rounded-lg border p-3 ${message.mine ? 'border-teal-text bg-teal/15' : 'border-slate/20 bg-white'}`}>
        <p className="text-xs text-slate">
          <span className="font-semibold text-ink">{message.mine ? 'You' : message.user.display_name}</span>
          {message.user.role === 'supervisor' && !message.mine && <span className="ml-2 rounded-full border border-ink px-1.5 py-0.5 font-semibold text-ink">Supervisor</span>}
          <span className="ml-2">{formatTime(message.sent_at)}</span>
        </p>
        <p className="mt-1 whitespace-pre-line break-words">{message.message}</p>
        {error && <p role="alert" className="mt-1 text-sm font-medium text-danger">{error}</p>}
        {(canDelete || !message.mine) && (
          <div className="mt-2 flex flex-wrap items-center gap-2">
            {!message.mine && <ReportMessageButton roomId={roomId} messageId={message.id} />}
            {canDelete && (!confirming ? (
              <button type="button" onClick={() => setConfirming(true)} className="text-xs font-semibold text-slate underline">Delete</button>
            ) : (
              <>
                <span className="text-xs font-semibold">Delete this message?</span>
                <Button variant="danger" onClick={remove} disabled={busy}>{busy ? 'Deleting...' : 'Yes'}</Button>
                <Button variant="outline" onClick={() => setConfirming(false)} disabled={busy}>No</Button>
              </>
            ))}
          </div>
        )}
      </div>
    </li>
  )
}
