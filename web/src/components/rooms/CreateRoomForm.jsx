import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { api, apiError } from '../../lib/api.js'
import useAuth from '../../context/useAuth.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Card from '../ui/Card.jsx'
import Input from '../ui/Input.jsx'

const LIMITS = { name: 100, institute: 150, batch: 50, class_name: 50, subject: 100 }

export default function CreateRoomForm() {
  const { user } = useAuth()
  const navigate = useNavigate()
  const [open, setOpen] = useState(false)
  const [form, setForm] = useState({ name: '', institute: user.institution_name ?? '', batch: '', class_name: '', subject: '' })
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState(null)
  const [busy, setBusy] = useState(false)

  const set = (key) => (e) => setForm((f) => ({ ...f, [key]: e.target.value }))

  async function handleSubmit(event) {
    event.preventDefault()
    const found = {}
    for (const key of ['name', 'institute', 'batch', 'subject']) {
      if (!form[key].trim()) found[key] = 'This field is required.'
    }
    setErrors(found); setFormError(null)
    if (Object.keys(found).length > 0) return

    setBusy(true)
    try {
      const body = { ...form, class_name: form.class_name.trim() || null }
      const { data } = await api.post('/rooms', body)
      navigate(`/app/rooms/${data.room.id}`)
    } catch (err) {
      const e = apiError(err)
      setErrors(e.fields)
      setFormError(Object.keys(e.fields).length === 0 ? e.message : null)
      setBusy(false)
    }
  }

  if (!open) return <Button variant="gold" onClick={() => setOpen(true)}>Create a room</Button>

  return (
    <Card>
      <h2 className="text-lg font-bold">Create a room</h2>
      <form onSubmit={handleSubmit} className="mt-4 space-y-4" noValidate>
        {formError && <Alert kind="error" title="Could not create the room">{formError}</Alert>}
        <Input label="Room name" value={form.name} onChange={set('name')} maxLength={LIMITS.name} error={errors.name} />
        <Input label="School or institute" value={form.institute} onChange={set('institute')} maxLength={LIMITS.institute} error={errors.institute} />
        <div className="grid gap-4 sm:grid-cols-2">
          <Input label="Batch" hint="For example 2026 A/L" value={form.batch} onChange={set('batch')} maxLength={LIMITS.batch} error={errors.batch} />
          <Input label="Class (optional)" value={form.class_name} onChange={set('class_name')} maxLength={LIMITS.class_name} error={errors.class_name} />
        </div>
        <Input label="Subject" value={form.subject} onChange={set('subject')} maxLength={LIMITS.subject} error={errors.subject} />
        <div className="flex flex-wrap gap-3">
          <Button type="submit" variant="gold" disabled={busy}>{busy ? 'Creating...' : 'Create room'}</Button>
          <Button variant="outline" onClick={() => setOpen(false)} disabled={busy}>Cancel</Button>
        </div>
      </form>
    </Card>
  )
}
