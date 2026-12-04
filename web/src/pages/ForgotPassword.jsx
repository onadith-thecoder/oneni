import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api, apiError } from '../lib/api.js'
import Alert from '../components/ui/Alert.jsx'
import Button from '../components/ui/Button.jsx'
import Card from '../components/ui/Card.jsx'
import Input from '../components/ui/Input.jsx'

export default function ForgotPassword() {
  const [email, setEmail] = useState('')
  const [submitting, setSubmitting] = useState(false)
  const [sent, setSent] = useState(false)
  const [error, setError] = useState(null)
  const [fieldError, setFieldError] = useState(null)

  async function handleSubmit(event) {
    event.preventDefault()
    setError(null)
    setFieldError(null)
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) {
      setFieldError('Enter a valid email address.')
      return
    }
    setSubmitting(true)
    try {
      await api.post('/forgot-password', { email: email.trim() })
      setSent(true)
    } catch (err) {
      const e = apiError(err)
      if (e.fields.email) setFieldError(e.fields.email)
      else setError(e.message)
    }
    setSubmitting(false)
  }

  return (
    <Card className="mx-auto max-w-md">
      <h1 className="text-2xl font-bold">Forgot your password?</h1>

      {sent ? (
        <div className="mt-4 space-y-3">
          {/* The wording is the same whether or not the account exists, so nobody can use this form to find out who has an account. */}
          <Alert kind="success" title="Check your email">
            If an account exists for that address, we have sent a link to reset the password. It works for 60 minutes. Look in your spam folder too.
          </Alert>
          <Link to="/login" className="inline-block text-sm font-semibold text-teal-text underline">Back to log in</Link>
        </div>
      ) : (
        <>
          <p className="mt-1 text-sm text-slate">Enter your email address and we will send you a link to choose a new password.</p>
          <form onSubmit={handleSubmit} className="mt-6 space-y-4" noValidate>
            {error && <Alert kind="error" title="Could not send the email">{error}</Alert>}
            <Input label="Email address" type="email" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} error={fieldError} />
            <Button type="submit" className="w-full" disabled={submitting}>{submitting ? 'Sending...' : 'Send reset link'}</Button>
          </form>
          <p className="mt-4 text-sm">
            <Link to="/login" className="font-semibold text-teal-text underline">Back to log in</Link>
          </p>
        </>
      )}
    </Card>
  )
}
