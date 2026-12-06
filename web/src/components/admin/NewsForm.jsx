import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { hasTags } from '../../lib/posts.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Card from '../ui/Card.jsx'
import Input from '../ui/Input.jsx'
import Textarea from '../ui/Textarea.jsx'

const RULES = {
  title: { label: 'Title', min: 3, max: 150 },
  summary: { label: 'Short summary', min: 10, max: 300 },
  body: { label: 'Text', min: 10, max: 5000 },
}

// Creates a draft, or edits an existing item. Publishing is a separate button on the list.
export default function NewsForm({ item, onSaved, onCancel }) {
  const [values, setValues] = useState({ title: item?.title ?? '', summary: item?.summary ?? '', body: item?.body ?? '' })
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState(null)
  const [busy, setBusy] = useState(false)

  const set = (name) => (event) => setValues((v) => ({ ...v, [name]: event.target.value }))

  async function save(event) {
    event.preventDefault()
    const found = {}
    for (const [name, rule] of Object.entries(RULES)) {
      const text = values[name].trim()
      if (text.length < rule.min) found[name] = `${rule.label} needs at least ${rule.min} characters.`
      else if (text.length > rule.max) found[name] = `${rule.label} can have up to ${rule.max} characters.`
      else if (hasTags(text)) found[name] = 'Please do not use < > tags.'
    }
    setErrors(found); setFormError(null)
    if (Object.keys(found).length > 0) return
    setBusy(true)
    const payload = { title: values.title.trim(), summary: values.summary.trim(), body: values.body.trim() }
    try {
      if (item) await api.put(`/admin/news/${item.id}`, payload)
      else await api.post('/admin/news', payload)
      onSaved(Boolean(item))
    } catch (err) {
      const e = apiError(err)
      setErrors(e.fields)
      setFormError(Object.keys(e.fields).length === 0 ? e.message : null)
      setBusy(false)
    }
  }

  return (
    <Card highlight>
      <form onSubmit={save} className="space-y-4" noValidate>
        <h2 className="text-lg font-bold">{item ? 'Edit news item' : 'New news item'}</h2>
        {formError && <Alert kind="error" title="Could not save">{formError}</Alert>}
        <Input label="Title" value={values.title} onChange={set('title')} maxLength={150} error={errors.title} />
        <Textarea label="Short summary" rows={2} value={values.summary} onChange={set('summary')} maxLength={300} error={errors.summary} hint={`${values.summary.length} / 300 characters. Shown in the news list.`} />
        <Textarea label="Text" rows={8} value={values.body} onChange={set('body')} maxLength={5000} error={errors.body} hint={`${values.body.length} / 5000 characters. Plain text; line breaks are kept.`} />
        <div className="flex flex-wrap gap-3">
          <Button type="submit" variant="gold" disabled={busy}>{busy ? 'Saving...' : item ? 'Save changes' : 'Save as draft'}</Button>
          <Button variant="outline" onClick={onCancel} disabled={busy}>Cancel</Button>
        </div>
      </form>
    </Card>
  )
}
