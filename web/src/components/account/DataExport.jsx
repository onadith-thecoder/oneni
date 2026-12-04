import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'

export default function DataExport() {
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const [done, setDone] = useState(false)

  async function download() {
    setBusy(true); setError(null); setDone(false)
    try {
      const { data } = await api.get('/me/data-export')
      const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' })
      const url = URL.createObjectURL(blob)
      const link = document.createElement('a')
      link.href = url
      link.download = 'oneni-my-data.json'
      document.body.appendChild(link)
      link.click()
      link.remove()
      URL.revokeObjectURL(url)
      setDone(true)
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusy(false)
  }

  return (
    <div className="mt-4 space-y-3">
      <p className="text-slate">Download a copy of the personal data ONENI holds about you, as a JSON file. You can ask for this 3 times per hour.</p>
      {error && <Alert kind="error" title="Could not download">{error}</Alert>}
      {done && <Alert kind="success" title="Downloaded">Your file oneni-my-data.json was saved.</Alert>}
      <Button variant="outline" onClick={download} disabled={busy}>{busy ? 'Preparing...' : 'Download my data'}</Button>
    </div>
  )
}
