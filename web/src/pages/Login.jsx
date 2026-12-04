import { useState } from 'react'
import { Link, Navigate, useLocation } from 'react-router-dom'
import useAuth from '../context/useAuth.js'
import { apiError } from '../lib/api.js'
import { homePath } from '../lib/nav.js'
import Alert from '../components/ui/Alert.jsx'
import Button from '../components/ui/Button.jsx'
import Card from '../components/ui/Card.jsx'
import Input from '../components/ui/Input.jsx'

export default function Login() {
  const { user, login } = useAuth()
  const location = useLocation()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState(null)

  const notice = typeof location.state?.notice === 'string' ? location.state.notice : null

  // Only go back to a page inside the app, never to an outside address.
  const from = typeof location.state?.from === 'string' && location.state.from.startsWith('/app') ? location.state.from : null
  if (user) return <Navigate to={from ?? homePath(user)} replace />

  async function handleSubmit(event) {
    event.preventDefault()
    setSubmitting(true)
    setError(null)
    try {
      await login(email.trim(), password)
    } catch (err) {
      setError(apiError(err).message)
      setSubmitting(false)
    }
  }

  return (
    <Card className="mx-auto max-w-md">
      <h1 className="text-2xl font-bold">Log in</h1>
      <p className="mt-1 text-sm text-slate">Welcome back to ONENI.</p>

      <form onSubmit={handleSubmit} className="mt-6 space-y-4" noValidate>
        {notice && !error && <Alert kind="success" title="Done">{notice}</Alert>}
        {error && <Alert kind="error" title="Could not log in">{error}</Alert>}
        <Input label="Email address" type="email" autoComplete="email" required value={email} onChange={(e) => setEmail(e.target.value)} />
        <Input label="Password" type="password" autoComplete="current-password" required value={password} onChange={(e) => setPassword(e.target.value)} />
        <Button type="submit" className="w-full" disabled={submitting || !email || !password}>
          {submitting ? 'Logging in...' : 'Log in'}
        </Button>
      </form>

      <p className="mt-4 text-sm">
        <Link to="/forgot-password" className="font-semibold text-teal-text underline">Forgot your password?</Link>
      </p>
      <p className="mt-2 text-sm text-slate">
        New to ONENI? <Link to="/register" className="font-semibold text-teal-text underline">Create an account</Link>
      </p>
    </Card>
  )
}
