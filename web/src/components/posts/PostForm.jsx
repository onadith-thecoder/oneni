import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { checkAbstract, checkImages, firstFieldError, hasTags } from '../../lib/posts.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Input from '../ui/Input.jsx'
import Textarea from '../ui/Textarea.jsx'

// One form for a new post (images and abstract required) and for a new version of a post (files optional).
export default function PostForm({ url, initial, isNew, submitLabel, onSaved, onCancel }) {
  const [title, setTitle] = useState(initial?.title ?? '')
  const [description, setDescription] = useState(initial?.short_description ?? '')
  const [images, setImages] = useState([])
  const [abstract, setAbstract] = useState(null)
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState(null)
  const [busy, setBusy] = useState(false)

  async function handleSubmit(event) {
    event.preventDefault()
    const found = {}
    if (!title.trim()) found.title = 'Enter a title.'
    else if (title.length > 150) found.title = 'The title can have up to 150 characters.'
    else if (hasTags(title)) found.title = 'Please do not use < > tags.'
    if (!description.trim()) found.short_description = 'Write a short description.'
    else if (description.length > 1000) found.short_description = 'The description can have up to 1000 characters.'
    else if (hasTags(description)) found.short_description = 'Please do not use < > tags.'
    const imageError = checkImages(images, isNew)
    if (imageError) found.images = imageError
    const abstractError = checkAbstract(abstract, isNew)
    if (abstractError) found.abstract = abstractError
    setErrors(found); setFormError(null)
    if (Object.keys(found).length > 0) return

    const body = new FormData()
    body.append('title', title.trim())
    body.append('short_description', description.trim())
    images.forEach((file) => body.append('images[]', file))
    if (abstract) body.append('abstract', abstract)

    setBusy(true)
    try {
      const { data } = await api.post(url, body, { timeout: 120000 })
      onSaved(data)
    } catch (err) {
      const e = apiError(err)
      setErrors({
        title: e.fields.title,
        short_description: e.fields.short_description,
        images: firstFieldError(e.fields, 'images'),
        abstract: e.fields.abstract,
      })
      const hasField = Object.keys(e.fields).length > 0
      setFormError(hasField ? null : e.message)
      setBusy(false)
    }
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-4" noValidate>
      {formError && <Alert kind="error" title="Could not send">{formError}</Alert>}
      <Input label="Title" value={title} onChange={(e) => setTitle(e.target.value)} maxLength={150} error={errors.title} />
      <Textarea label="Short description" value={description} onChange={(e) => setDescription(e.target.value)} maxLength={1000} error={errors.short_description} hint={`${description.length} / 1000 characters. Plain text only.`} />
      <Input
        label={isNew ? 'Images (1 to 3)' : 'New images (optional, 1 to 3)'}
        type="file"
        multiple
        accept=".jpg,.jpeg,.png,image/jpeg,image/png"
        onChange={(e) => setImages(Array.from(e.target.files ?? []))}
        error={errors.images}
        hint="JPG or PNG, up to 3 MB each."
      />
      <Input
        label={isNew ? 'Abstract' : 'New abstract (optional)'}
        type="file"
        accept=".pdf,.doc,.docx"
        onChange={(e) => setAbstract(e.target.files?.[0] ?? null)}
        error={errors.abstract}
        hint="PDF or Word file, up to 5 MB."
      />
      {!isNew && <p className="text-sm text-slate">If you leave the files empty, the earlier images and abstract stay. Your edit goes to the supervisor for approval before it replaces the current version.</p>}
      <div className="flex flex-wrap gap-3">
        <Button type="submit" variant="gold" disabled={busy}>{busy ? 'Sending...' : submitLabel}</Button>
        <Button variant="outline" onClick={onCancel} disabled={busy}>Cancel</Button>
      </div>
    </form>
  )
}
