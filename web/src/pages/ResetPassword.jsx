import { useState } from 'react'
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom'
import { api, apiError } from '../lib/api.js'
import Alert from '../components/ui/Alert.jsx'
import Button from '../components/ui/Button.jsx'
import Card from '../components/ui/Card.jsx'
import Input from '../components/ui/Input.jsx'
import PasswordRules from '../components/PasswordRules.jsx'

export default function ResetPassword() {
  const params = useParams()
  const [query] = useSearchParams()
  const navigate = useNavigate()
  // The email link may carry the token in the address path or in the query string.
  const token = params.token ?? query.get('token') ?? ''
  const linkEmail = query.get('email') ?? ''

  const [email, setEmail] = useState(linkEmail)
  const [password, setPassword] = useState('')
  const [confirm, setConfirm] = useState('')
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState(null)
  const [submitting, setSubmitting] = useState(false)

  if (!token) {
    return (
      <Card className="mx-auto max-w-md">
        <h1 className="text-2xl font-bold">Reset your password</h1>
        <div className="mt-4 space-y-3">
          <Alert kind="error" title="This link is not complete">Please use the link in the email we sent you, or ask for a new one.</Alert>
          <Link to="/forgot-password" className="inline-block text-sm font-semibold text-teal-text underline">Send me a new link</Link>
        </div>
      </Card>
    )
  }

  async function handleSubmit(event) {
    event.preventDefault()
    const found = {}
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) found.email = 'Enter the email address of your account.'
    if (password.length < 10 || !/[A-Za-z]/.test(password) || !/\d/.test(password)) found.password = 'Use at least 10 characters with letters and numbers.'
    if (confirm !== password) found.password_confirmation = 'The two passwords do not match.'
    setErrors(found)
    setFormError(null)
    if (Object.keys(found).length > 0) return

    setSubmitting(true)
    try {
      await api.post('/reset-password', { token, email: email.trim(), password, password_confirmation: confirm })
      navigate('/login', { replace: true, state: { notice: 'Your password has been reset. Please log in with your new password.' } })
    } catch (err) {
      const e = apiError(err)
      setErrors(e.fields)
      setFormError(Object.keys(e.fields).length === 0 ? e.message : null)
      setSubmitting(false)
    }
  }

  return (
    <Card className="mx-auto max-w-md">
      <h1 className="text-2xl font-bold">Choose a new password</h1>
      <form onSubmit={handleSubmit} className="mt-6 space-y-4" noValidate>
        {formError && (
          <Alert kind="error" title="Could not reset the password">
            {formError} <Link to="/forgot-password" className="font-semibold text-teal-text underline">Send me a new link</Link>
          </Alert>
        )}
        {linkEmail ? (
          <p className="text-sm text-slate">For the account <strong className="text-ink">{linkEmail}</strong></p>
        ) : (
          <Input label="Email address" type="email" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} error={errors.email} />
        )}
        <div>
          <Input label="New password" type="password" autoComplete="new-password" value={password} onChange={(e) => setPassword(e.target.value)} error={errors.password} />
          <PasswordRules value={password} />
        </div>
        <Input label="Confirm new password" type="password" autoComplete="new-password" value={confirm} onChange={(e) => setConfirm(e.target.value)} error={errors.password_confirmation} />
        <Button type="submit" className="w-full" disabled={submitting}>{submitting ? 'Saving...' : 'Reset password'}</Button>
      </form>
    </Card>
  )
}
