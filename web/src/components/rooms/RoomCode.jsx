import { useState } from 'react'
import Button from '../ui/Button.jsx'

// Shown only to the room's supervisor (the API sends room_code only to the owner).
export default function RoomCode({ code }) {
  const [copied, setCopied] = useState(false)

  async function copy() {
    try {
      await navigator.clipboard.writeText(code)
      setCopied(true)
      setTimeout(() => setCopied(false), 2000)
    } catch {
      setCopied(false)
    }
  }

  return (
    <div className="flex flex-wrap items-center gap-3 rounded-lg border-2 border-ink bg-page p-3">
      <div>
        <p className="text-xs font-semibold text-slate">Room code (share it with your students)</p>
        <p className="font-mono text-xl font-bold tracking-widest">{code}</p>
      </div>
      <Button variant="outline" onClick={copy}>{copied ? 'Copied' : 'Copy code'}</Button>
      <span role="status" className="sr-only">{copied ? 'Room code copied' : ''}</span>
    </div>
  )
}
