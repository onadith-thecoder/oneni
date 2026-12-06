import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { hasTags } from '../../lib/posts.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import ChoiceGroup from '../ui/ChoiceGroup.jsx'
import Input from '../ui/Input.jsx'

const MAX_BYTES = 10 * 1024 * 1024
const EXT = /\.(pdf|docx|pptx|xlsx|txt|png|jpe?g)$/i

export default function ResourceForm({ roomId, onAdded }) {
  const [type, setType] = useState('file')
  const [title, setTitle] = useState('')
  const [url, setUrl] = useState('')
  const [file, setFile] = useState(null)
  const [fileKey, setFileKey] = useState(0)
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState(null)
  const [busy, setBusy] = useState(false)

  async function submit(event) {
    event.preventDefault()
    const found = {}
    const t = title.trim()
    if (t.length < 3) found.title = 'The title needs at least 3 characters.'
    else if (t.length > 150) found.title = 'The title can have up to 150 characters.'
    else if (hasTags(t)) found.title = 'Please do not use < > tags.'
    if (type === 'link') {
      if (!/^https:\/\//i.test(url.trim())) found.url = 'The link must start with https://'
    } else if (!file) found.file = 'Choose a file.'
    else if (!EXT.test(file.name)) found.file = 'Allowed: PDF, DOCX, PPTX, XLSX, TXT, PNG, JPG.'
    else if (file.size > MAX_BYTES) found.file = 'The file is bigger than 10 MB.'
    setErrors(found); setFormError(null)
    if (Object.keys(found).length > 0) return

    const body = new FormData()
    body.append('title', t)
    body.append('type', type)
    if (type === 'link') body.append('url', url.trim())
    else body.append('file', file)

    setBusy(true)
    try {
      await api.post(`/rooms/${roomId}/resources`, body, { timeout: 120000 })
      setTitle(''); setUrl(''); setFile(null); setFileKey((k) => k + 1)
      onAdded()
    } catch (err) {
      const e = apiError(err)
      setErrors(e.fields)
      setFormError(Object.keys(e.fields).length === 0 ? e.message : null)
    }
    setBusy(false)
  }

  return (
    <form onSubmit={submit} className="space-y-4 rounded-lg border border-slate/15 bg-white p-4" noValidate>
      <h2 className="text-lg font-bold">Add a resource</h2>
      {formError && <Alert kind="error" title="Could not add it">{formError}</Alert>}
      <ChoiceGroup legend="Type" name="resource-type" value={type} onChange={setType} options={[{ value: 'file', label: 'File' }, { value: 'link', label: 'Web link' }]} />
      <Input label="Title" value={title} onChange={(e) => setTitle(e.target.value)} maxLength={150} error={errors.title} />
      {type === 'link' ? (
        <Input label="Link" type="url" value={url} onChange={(e) => setUrl(e.target.value)} placeholder="https://" error={errors.url} />
      ) : (
        <Input key={fileKey} label="File" type="file" accept=".pdf,.docx,.pptx,.xlsx,.txt,.png,.jpg,.jpeg" onChange={(e) => setFile(e.target.files?.[0] ?? null)} error={errors.file} hint="PDF, DOCX, PPTX, XLSX, TXT, PNG or JPG, up to 10 MB." />
      )}
      <Button type="submit" variant="gold" disabled={busy}>{busy ? 'Adding...' : 'Add resource'}</Button>
    </form>
  )
}
