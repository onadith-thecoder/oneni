import { useEffect } from 'react'
import useAuth from '../context/useAuth.js'
import Alert from '../components/ui/Alert.jsx'
import ButtonLink from '../components/ui/ButtonLink.jsx'
import Card from '../components/ui/Card.jsx'

// The API verifies the address when the email link is opened, then sends the browser here.
export default function EmailVerified() {
  const { user, loading, refresh } = useAuth()
  const loggedIn = Boolean(user)

  useEffect(() => {
    if (loggedIn) refresh().catch(() => { /* the status page will ask again */ })
  }, [loggedIn, refresh])

  return (
    <Card className="mx-auto max-w-lg">
      <h1 className="text-2xl font-bold">Email verified</h1>
      <div className="mt-4 space-y-4">
        <Alert kind="success" title="Thank you">Your email address is now verified.</Alert>
        {loading ? (
          <p role="status" className="text-slate">Loading...</p>
        ) : loggedIn ? (
          <>
            <p className="text-slate">Next, make sure your documents and video are uploaded so the admin can review your account.</p>
            <ButtonLink to="/app" variant="gold">Continue</ButtonLink>
          </>
        ) : (
          <>
            <p className="text-slate">Log in to continue with your account.</p>
            <ButtonLink to="/login" variant="gold">Log in</ButtonLink>
          </>
        )}
      </div>
    </Card>
  )
}
