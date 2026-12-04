import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import useAuth from '../../context/useAuth.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Input from '../ui/Input.jsx'
import Modal from '../ui/Modal.jsx'

export default function DeleteAccount({ role }) {
  const { logout } = useAuth()
  const [open, setOpen] = useState(false)
  const [password, setPassword] = useState('')
  const [typed, setTyped] = useState('')
  const [error, setError] = useState(null)
  const [fieldError, setFieldError] = useState(null)
  const [busy, setBusy] = useState(false)

  function close() { setOpen(false); setPassword(''); setTyped(''); setError(null); setFieldError(null) }

  async function confirm(event) {
    event.preventDefault()
    setError(null); setFieldError(null)
    if (typed.trim().toUpperCase() !== 'DELETE') { setError('Type DELETE to confirm.'); return }
    if (!password) { setFieldError('Enter your password.'); return }
    setBusy(true)
    try {
      await api.delete('/me', { data: { password, reason: 'delete_account' } })
      await logout()
    } catch (err) {
      const e = apiError(err)
      if (e.fields.password) setFieldError(e.fields.password)
      else setError(e.message)
      setBusy(false)
    }
  }

  return (
    <div className="mt-4 space-y-3">
      <p className="text-slate">
        This closes your account and erases your personal data: your name, email, documents, video, likes and reviews. Your posts are removed. Messages and comments stay in the room but show as [deleted]. This cannot be undone.
      </p>
      {role === 'supervisor' && <Alert kind="warning" title="Supervisors">Archive your active rooms first, or the account cannot be closed.</Alert>}
      <Button variant="danger" onClick={() => setOpen(true)}>Delete my account</Button>

      <Modal open={open} onClose={close} title="Delete your account?">
        <form onSubmit={confirm} className="mt-3 space-y-4" noValidate>
          <p className="text-sm text-slate">Your personal data will be erased and you will be logged out. This cannot be undone.</p>
          {error && <Alert kind="error" title="Could not delete">{error}</Alert>}
          <Input label="Your password" type="password" autoComplete="current-password" value={password} onChange={(e) => setPassword(e.target.value)} error={fieldError} />
          <Input label="Type DELETE to confirm" value={typed} onChange={(e) => setTyped(e.target.value)} autoComplete="off" />
          <div className="flex flex-wrap gap-3">
            <Button type="submit" variant="danger" disabled={busy}>{busy ? 'Deleting...' : 'Delete my account'}</Button>
            <Button variant="outline" onClick={close} disabled={busy}>Cancel</Button>
          </div>
        </form>
      </Modal>
    </div>
  )
}
