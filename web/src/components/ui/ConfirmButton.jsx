import { useState } from 'react'
import Button from './Button.jsx'

// A button that asks "are you sure?" in place, without a pop-up dialog.
export default function ConfirmButton({ label, question, confirmLabel = 'Yes', onConfirm, busy = false }) {
  const [asking, setAsking] = useState(false)
  if (!asking) return <Button variant="outline" onClick={() => setAsking(true)} disabled={busy}>{label}</Button>
  return (
    <span className="inline-flex flex-wrap items-center gap-2">
      <span className="text-sm font-semibold">{question}</span>
      <Button variant="danger" onClick={async () => { await onConfirm(); setAsking(false) }} disabled={busy}>{busy ? 'Working...' : confirmLabel}</Button>
      <Button variant="outline" onClick={() => setAsking(false)} disabled={busy}>No</Button>
    </span>
  )
}
