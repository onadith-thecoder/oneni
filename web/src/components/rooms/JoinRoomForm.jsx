import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { api, apiError } from '../../lib/api.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Card from '../ui/Card.jsx'
import Input from '../ui/Input.jsx'

export default function JoinRoomForm() {
  const navigate = useNavigate()
  const [code, setCode] = useState('')
  const [error, setError] = useState(null)
  const [needsVerify, setNeedsVerify] = useState(false)
  const [busy, setBusy] = useState(false)

  async function handleSubmit(event) {
    event.preventDefault()
    setError(null); setNeedsVerify(false)
    const clean = code.trim()
    if (!clean) { setError('Enter the room code from your supervisor.'); return }
    setBusy(true)
    try {
      const { data } = await api.post('/rooms/join', { room_code: clean })
      navigate(`/app/rooms/${data.room.id}`)
    } catch (err) {
      const e = apiError(err)
      setNeedsVerify(e.code === 'email_not_verified')
      setError(e.fields.room_code || e.message)
      setBusy(false)
    }
  }

  return (
    <Card>
      <h2 className="text-lg font-bold">Join a room</h2>
      <p className="mt-1 text-sm text-slate">Your supervisor gives you a room code. Your email must be on the room's approved list.</p>
      <form onSubmit={handleSubmit} className="mt-4 space-y-3" noValidate>
        {error && (
          <Alert kind="error" title="Could not join">
            {error}
            {needsVerify && <> <Link to="/app/status" className="font-semibold text-teal-text underline">Go to the account status page</Link></>}
          </Alert>
        )}
        <Input label="Room code" value={code} onChange={(e) => setCode(e.target.value.toUpperCase())} maxLength={12} autoComplete="off" spellCheck="false" className="max-w-xs" />
        <Button type="submit" variant="gold" disabled={busy}>{busy ? 'Joining...' : 'Join room'}</Button>
      </form>
    </Card>
  )
}
