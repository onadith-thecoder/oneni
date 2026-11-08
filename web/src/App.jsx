import { useEffect, useState } from 'react'
import { api } from './lib/api'

export default function App() {
  const [status, setStatus] = useState('checking...')
  useEffect(() => {
    api.get('/ping').then(r => setStatus(r.data.status)).catch(() => setStatus('API unreachable'))
  }, [])
  return (
    <main className="min-h-screen grid place-items-center bg-brand-navy text-white">
      <div className="text-center">
        <h1 className="text-4xl font-bold">ON<span className="text-brand-gold">ENI</span></h1>
        <p className="mt-2">Think | Research | Grow</p>
        <p className="mt-6 text-sm">API: {status}</p>
      </div>
    </main>
  )
}