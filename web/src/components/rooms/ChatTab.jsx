import { useCallback, useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import useAuth from '../../context/useAuth.js'
import { api, apiError } from '../../lib/api.js'
import { PAGE_SIZE, POLL_MS, mergeMessages } from '../../lib/chat.js'
import { hasTags } from '../../lib/posts.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Textarea from '../ui/Textarea.jsx'
import ChatMessage from './ChatMessage.jsx'

// Chat by polling: every few seconds ask only for messages newer than the last one we have.
export default function ChatTab({ roomId }) {
  const { user } = useAuth()
  const [messages, setMessages] = useState([])
  const [roomStatus, setRoomStatus] = useState('active')
  const [state, setState] = useState('loading') // loading | ok | error
  const [loadError, setLoadError] = useState(null)
  const [hasEarlier, setHasEarlier] = useState(false)
  const [text, setText] = useState('')
  const [textError, setTextError] = useState(null)
  const [sending, setSending] = useState(false)
  const [loadingEarlier, setLoadingEarlier] = useState(false)

  const lastIdRef = useRef(0)
  const logRef = useRef(null)
  const stickRef = useRef(true)

  // first load
  useEffect(() => {
    let cancelled = false
    api.get(`/rooms/${roomId}/messages`, { params: { limit: PAGE_SIZE } })
      .then(({ data }) => {
        if (cancelled) return
        setMessages(data.messages)
        setRoomStatus(data.room_status)
        setHasEarlier(data.messages.length >= PAGE_SIZE)
        setState('ok')
      })
      .catch((err) => {
        if (cancelled) return
        setLoadError(apiError(err).message)
        setState('error')
      })
    return () => { cancelled = true }
  }, [roomId])

  useEffect(() => {
    lastIdRef.current = messages.length > 0 ? messages[messages.length - 1].id : 0
  }, [messages])

  // polling: skipped while the browser tab is hidden, slower after "too many requests"
  useEffect(() => {
    if (state !== 'ok') return undefined
    let stopped = false
    let timer
    async function poll(delay) {
      timer = setTimeout(async () => {
        let next = POLL_MS
        if (!document.hidden) {
          try {
            const { data } = await api.get(`/rooms/${roomId}/messages`, { params: { after_id: lastIdRef.current } })
            if (stopped) return
            setRoomStatus(data.room_status)
            if (data.messages.length > 0) setMessages((m) => mergeMessages(m, data.messages))
          } catch (err) {
            if (apiError(err).status === 429) next = POLL_MS * 4
          }
        }
        if (!stopped) poll(next)
      }, delay)
    }
    poll(POLL_MS)
    return () => { stopped = true; clearTimeout(timer) }
  }, [roomId, state])

  // keep the view at the newest message, unless the person scrolled up to read
  useEffect(() => {
    const el = logRef.current
    if (el && stickRef.current) el.scrollTop = el.scrollHeight
  }, [messages])

  const onScroll = useCallback(() => {
    const el = logRef.current
    if (el) stickRef.current = el.scrollHeight - el.scrollTop - el.clientHeight < 60
  }, [])

  async function loadEarlier() {
    setLoadingEarlier(true)
    try {
      const { data } = await api.get(`/rooms/${roomId}/messages`, { params: { before_id: messages[0].id, limit: PAGE_SIZE } })
      stickRef.current = false
      setMessages((m) => mergeMessages(m, data.messages))
      setHasEarlier(data.messages.length >= PAGE_SIZE)
    } catch (err) {
      setTextError(apiError(err).message)
    }
    setLoadingEarlier(false)
  }

  async function send(event) {
    event.preventDefault()
    const body = text.trim()
    if (!body) return
    if (body.length > 1000) { setTextError('A message can have up to 1000 characters.'); return }
    if (hasTags(body)) { setTextError('Please do not use < > tags.'); return }
    setTextError(null); setSending(true)
    try {
      const { data } = await api.post(`/rooms/${roomId}/messages`, { message: body })
      stickRef.current = true
      setMessages((m) => mergeMessages(m, [data.message]))
      setText('')
    } catch (err) {
      const e = apiError(err)
      setTextError(e.fields.message || e.message)
    }
    setSending(false)
  }

  const removeLocal = (id) => setMessages((m) => m.filter((x) => x.id !== id))
  const archived = roomStatus === 'archived'

  if (state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (state === 'error') return <Alert kind="error" title="Could not load the chat">{loadError}</Alert>

  return (
    <div className="space-y-3">
      {hasEarlier && <Button variant="outline" onClick={loadEarlier} disabled={loadingEarlier}>{loadingEarlier ? 'Loading...' : 'Load earlier messages'}</Button>}
      <div
        ref={logRef}
        onScroll={onScroll}
        role="log"
        aria-live="polite"
        aria-label="Room chat"
        tabIndex={0}
        className="h-96 overflow-y-auto rounded-lg border border-slate/20 bg-page p-3"
      >
        {messages.length === 0 ? (
          <p className="text-slate">No messages yet. Say hello.</p>
        ) : (
          <ul className="space-y-3">
            {messages.map((m) => (
              <ChatMessage key={m.id} roomId={roomId} message={m} canDelete={m.mine || user.role === 'supervisor'} onDeleted={removeLocal} />
            ))}
          </ul>
        )}
      </div>

      <p className="text-xs text-slate">
        Be kind in this chat. Any member can report a message with the flag button. The ONENI administrator cannot browse this chat:
        they can read only a message that was reported, and up to two messages before and after it.{' '}
        <Link to="/privacy" className="font-semibold text-teal-text underline">Privacy Policy</Link>
      </p>

      {archived ? (
        <Alert kind="info">This room is archived, so the chat is read-only.</Alert>
      ) : (
        <form onSubmit={send} className="space-y-2" noValidate>
          <Textarea label="Your message" rows={2} value={text} onChange={(e) => setText(e.target.value)} maxLength={1000} error={textError} hint={`${text.length} / 1000 characters. New messages appear every few seconds.`} />
          <Button type="submit" variant="gold" disabled={sending || !text.trim()}>{sending ? 'Sending...' : 'Send'}</Button>
        </form>
      )}
    </div>
  )
}
