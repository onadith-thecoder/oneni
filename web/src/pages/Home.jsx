import { useEffect, useState } from 'react'
import { api, apiError } from '../lib/api.js'
import useAuth from '../context/useAuth.js'
import Card from '../components/ui/Card.jsx'
import Alert from '../components/ui/Alert.jsx'
import ButtonLink from '../components/ui/ButtonLink.jsx'

export default function Home() {
  const { user } = useAuth()
  const [status, setStatus] = useState({ state: 'loading' })

  useEffect(() => {
    const controller = new AbortController()
    api
      .get('/public/landing', { signal: controller.signal })
      .then(({ data }) => setStatus({ state: 'ok', data }))
      .catch((err) => {
        if (err.code !== 'ERR_CANCELED') setStatus({ state: 'error', message: apiError(err).message })
      })
    return () => controller.abort()
  }, [])

  return (
    <div className="space-y-8">
      <section className="rounded-2xl bg-ink px-6 py-12 text-white sm:px-10">
        <p className="text-sm font-semibold text-teal">Think | Research | Grow</p>
        <h1 className="mt-2 max-w-2xl text-3xl font-extrabold leading-tight sm:text-4xl">
          Share your research. Learn with a supervisor who guides you.
        </h1>
        <p className="mt-3 max-w-2xl text-white/80">
          ONENI helps school students and university freshers build real research skills in safe, supervisor-led rooms.
        </p>
        <div className="mt-6 flex flex-wrap gap-3">
          {user ? (
            <ButtonLink to="/app" variant="gold">Go to my area</ButtonLink>
          ) : (
            <>
              <ButtonLink to="/register" variant="gold">Create an account</ButtonLink>
              <ButtonLink to="/login" variant="outline">Log in</ButtonLink>
            </>
          )}
        </div>
      </section>

      <Card>
        <h2 className="text-lg font-bold">Connection to the API</h2>
        <div className="mt-3">
          {status.state === 'loading' && <Alert kind="info" title="Checking">Contacting the server...</Alert>}
          {status.state === 'error' && <Alert kind="error" title="Not connected">{status.message}</Alert>}
          {status.state === 'ok' && (
            <Alert kind="success" title="Connected">
              The front end and the API are talking. Sections returned: {Object.keys(status.data).join(', ') || 'none'}.
            </Alert>
          )}
        </div>
      </Card>
    </div>
  )
}
