import { useState } from 'react'
import { reportCategories } from '../../lib/moderation.js'
import { hasTags } from '../../lib/posts.js'
import Button from '../ui/Button.jsx'
import Select from '../ui/Select.jsx'
import Textarea from '../ui/Textarea.jsx'

// Removing a chat message needs a reason category. The author gets an email with it and how to ask for a review.
export default function RemoveMessageForm({ defaultCategory, busy, onSubmit, onCancel }) {
  const [category, setCategory] = useState(defaultCategory ?? '')
  const [note, setNote] = useState('')
  const [categoryError, setCategoryError] = useState(null)
  const [noteError, setNoteError] = useState(null)

  function submit(event) {
    event.preventDefault()
    const text = note.trim()
    setCategoryError(category ? null : 'Choose a reason.')
    const noteBad = text.length > 300 ? 'The note can have up to 300 characters.' : hasTags(text) ? 'Please do not use < > tags.' : null
    setNoteError(noteBad)
    if (!category || noteBad) return
    onSubmit({ category, note: text || undefined })
  }

  return (
    <form onSubmit={submit} noValidate aria-label="Remove this message" className="w-full space-y-3 rounded-lg border border-danger p-3">
      <p className="text-sm font-semibold">Remove this message</p>
      <p className="text-xs text-slate">The author will be told by email that it was removed, the reason, and how to ask for a review. They will not be told who reported it.</p>
      <Select label="Reason for removal" value={category} onChange={(e) => setCategory(e.target.value)} error={categoryError}>
        <option value="">Choose a reason</option>
        {reportCategories.map((c) => <option key={c.value} value={c.value}>{c.label}</option>)}
      </Select>
      <Textarea label="Note to the author (optional)" rows={2} value={note} onChange={(e) => setNote(e.target.value)} maxLength={300} error={noteError} hint={`${note.length} / 300 characters`} />
      <div className="flex flex-wrap gap-3">
        <Button type="submit" variant="danger" disabled={busy}>{busy ? 'Working...' : 'Remove message and tell the author'}</Button>
        <Button variant="outline" onClick={onCancel} disabled={busy}>Cancel</Button>
      </div>
    </form>
  )
}
