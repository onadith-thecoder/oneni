import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { formatDateTime } from '../../lib/time.js'
import { categoryLabel, helplines } from '../../lib/moderation.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'

// A reported chat message. The wider view (2 messages before and after) loads only when asked, and the server logs it.
export default function MessageReportBody({ report }) {
  const target = report.target
  const [state, setState] = useState('idle') // idle | loading | ok | error
  const [messages, setMessages] = useState([])
  const [error, setError] = useState(null)

  async function showAround() {
    setState('loading'); setError(null)
    try {
      const { data } = await api.get(`/admin/reports/${report.id}/context`)
      setMessages(data.messages)
      setState('ok')
    } catch (err) {
      setError(apiError(err).message)
      setState('error')
    }
  }

  return (
    <div className="mt-3 space-y-3">
      <p className="text-sm">
        <span className="font-semibold">Reason given:</span>{' '}
        <span className="rounded-full border border-ink px-2 py-0.5 text-xs font-semibold">{categoryLabel(report.category)}</span>
      </p>

      {report.category === 'child_safety' && report.status === 'open' && (
        <Alert kind="attention" title="Child safety concern: handle this one first">
          Write down report number {report.id} before you do anything else, tell the project supervisor, and if a child may be in danger call the
          police on {helplines.police} or the National Child Protection Authority child helpline on {helplines.childHelpline} (24 hours).
          Do not copy or forward any pictures of a child.
        </Alert>
      )}

      <div className="rounded-lg border border-slate/15 bg-page p-3 text-sm">
        {state !== 'ok' && (
          <>
            <p><span className="font-semibold">Reported message</span> <span className="text-slate">by {target.author ?? 'a former member'}{target.sent_at ? `, ${formatDateTime(target.sent_at)}` : ''}</span></p>
            <p className="mt-1 whitespace-pre-line break-words">{target.body}</p>
            {!target.still_exists && <p className="mt-1 text-xs text-slate">This message was already deleted. The text above is the copy saved when it was reported.</p>}
          </>
        )}
        {state === 'ok' && (
          <ol aria-label="Messages around the reported one" className="space-y-2">
            {messages.map((m) => (
              <li key={m.id} className={`rounded-md p-2 ${m.reported ? 'border-2 border-ink bg-white' : 'border border-slate/20'}`}>
                <p className="text-xs text-slate">
                  <span className="font-semibold text-ink">{m.author ?? 'A former member'}</span>
                  {m.role === 'supervisor' && ' (supervisor)'} · {formatDateTime(m.sent_at)}
                  {m.reported && <span className="ml-2 font-bold text-ink">◀ Reported message</span>}
                </p>
                <p className="mt-1 whitespace-pre-line break-words">{m.text}</p>
              </li>
            ))}
          </ol>
        )}
      </div>

      {report.status === 'open' && state !== 'ok' && (
        <div>
          <Button variant="outline" onClick={showAround} disabled={state === 'loading'}>{state === 'loading' ? 'Loading...' : 'Show surrounding messages'}</Button>
          <p className="mt-1 text-xs text-slate">Shows up to 2 messages before and after, read-only. Opening this is recorded in the audit log.</p>
        </div>
      )}
      {state === 'error' && <Alert kind="error" title="Could not load the messages">{error}</Alert>}

      {report.status !== 'open' && report.content_removed && (
        <p className="text-sm"><span className="font-semibold">Removed:</span> {categoryLabel(report.removal_category)}{report.admin_note ? `. ${report.admin_note}` : ''}</p>
      )}
    </div>
  )
}
