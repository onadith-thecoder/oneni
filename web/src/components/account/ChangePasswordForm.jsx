import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Input from '../ui/Input.jsx'
import PasswordRules from '../PasswordRules.jsx'

export default function ChangePasswordForm() {
  const [current, setCurrent] = useState('')
  const [password, setPassword] = useState('')
  const [confirm, setConfirm] = useState('')
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState(null)
  const [success, setSuccess] = useState(null)
  const [busy, setBusy] = useState(false)

  async function handleSubmit(event) {
    event.preventDefault()
    const found = {}
    if (!current) found.current_password = 'Enter your current password.'
    if (password.length < 10 || !/[A-Za-z]/.test(password) || !/\d/.test(password)) found.password = 'Use at least 10 characters with letters and numbers.'
    if (confirm !== password) found.password_confirmation = 'The two passwords do not match.'
    setErrors(found); setFormError(null); setSuccess(null)
    if (Object.keys(found).length > 0) return

    setBusy(true)
    try {
      const { data } = await api.post('/change-password', { current_password: current, password, password_confirmation: confirm })
      setSuccess(data.message ?? 'Password changed.')
      setCurrent(''); setPassword(''); setConfirm('')
    } catch (err) {
      const e = apiError(err)
      setErrors(e.fields)
      setFormError(Object.keys(e.fields).length === 0 ? e.message : null)
    }
    setBusy(false)
  }

  return (
    <form onSubmit={handleSubmit} className="mt-4 space-y-4" noValidate>
      {formError && <Alert kind="error" title="Could not change the password">{formError}</Alert>}
      {success && <Alert kind="success" title="Password changed">{success}</Alert>}
      <Input label="Current password" type="password" autoComplete="current-password" value={current} onChange={(e) => setCurrent(e.target.value)} error={errors.current_password} />
      <div>
        <Input label="New password" type="password" autoComplete="new-password" value={password} onChange={(e) => setPassword(e.target.value)} error={errors.password} />
        <PasswordRules value={password} />
      </div>
      <Input label="Confirm new password" type="password" autoComplete="new-password" value={confirm} onChange={(e) => setConfirm(e.target.value)} error={errors.password_confirmation} />
      <Button type="submit" disabled={busy}>{busy ? 'Saving...' : 'Change password'}</Button>
    </form>
  )
}
