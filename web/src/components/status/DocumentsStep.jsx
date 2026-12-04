import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { docLabel } from '../../lib/verification.js'
import { formatDate } from '../../lib/format.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Input from '../ui/Input.jsx'
import Select from '../ui/Select.jsx'
import StepCard from '../ui/StepCard.jsx'

const MAX_BYTES = 5 * 1024 * 1024
const ALLOWED_EXT = /\.(jpe?g|png|pdf)$/i

export default function DocumentsStep({ requirements, documents, complete, canUpload, onUploaded }) {
  const [docType, setDocType] = useState('')
  const [file, setFile] = useState(null)
  const [fileKey, setFileKey] = useState(0)
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState(null)
  const [success, setSuccess] = useState(null)
  const [busy, setBusy] = useState(false)

  const { allowed, required, anyOf, note } = requirements
  const chosen = docType || allowed[0] || ''

  async function handleSubmit(event) {
    event.preventDefault()
    const found = {}
    if (!chosen) found.doc_type = 'Choose the type of document.'
    if (!file) found.file = 'Choose a file.'
    else if (!ALLOWED_EXT.test(file.name)) found.file = 'Use a JPG, PNG or PDF file.'
    else if (file.size > MAX_BYTES) found.file = 'The file is too big. The limit is 5 MB.'
    setErrors(found); setFormError(null); setSuccess(null)
    if (Object.keys(found).length > 0) return

    const body = new FormData()
    body.append('doc_type', chosen)
    body.append('file', file)
    setBusy(true)
    try {
      await api.post('/documents', body, { timeout: 60000 })
      setSuccess(`${docLabel(chosen)} uploaded.`)
      setFile(null)
      setFileKey((k) => k + 1)
      onUploaded()
    } catch (err) {
      const e = apiError(err)
      setErrors(e.fields)
      setFormError(Object.keys(e.fields).length === 0 ? e.message : null)
    }
    setBusy(false)
  }

  return (
    <StepCard number={2} title="Upload your documents" done={complete}>
      <div className="space-y-4">
        {note && <p className="text-slate">{note}</p>}
        {anyOf.length > 0 && (
          <p className="text-slate">Upload at least one of: <strong className="text-ink">{anyOf.map(docLabel).join(', ')}</strong>.</p>
        )}
        {required.length > 0 && (
          <p className="text-slate">Required: <strong className="text-ink">{required.map(docLabel).join(', ')}</strong>.</p>
        )}
        <p className="text-sm text-slate">JPG, PNG or PDF, up to 5 MB each. Only the admin can open your files, and they are deleted after the decision. Uploading the same type again replaces the earlier file.</p>

        {documents.length > 0 && (
          <ul className="divide-y divide-slate/15 rounded-lg border border-slate/15" aria-label="Documents you uploaded">
            {documents.map((d) => (
              <li key={d.id} className="flex flex-wrap items-center justify-between gap-2 px-4 py-2 text-sm">
                <span className="font-semibold">{docLabel(d.doc_type)}</span>
                <span className="text-slate">{d.status} · {formatDate(d.submitted_at)}</span>
              </li>
            ))}
          </ul>
        )}

        {canUpload ? (
          <form onSubmit={handleSubmit} className="space-y-4" noValidate>
            {formError && <Alert kind="error" title="Could not upload">{formError}</Alert>}
            {success && <Alert kind="success" title="Uploaded">{success}</Alert>}
            {allowed.length === 0 ? (
              <Alert kind="warning" title="No document types">The list of accepted documents could not be read. Please reload the page.</Alert>
            ) : (
              <>
                <Select label="Type of document" value={chosen} onChange={(e) => setDocType(e.target.value)} error={errors.doc_type}>
                  {allowed.map((t) => <option key={t} value={t}>{docLabel(t)}</option>)}
                </Select>
                <Input key={fileKey} label="File" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" onChange={(e) => setFile(e.target.files?.[0] ?? null)} error={errors.file} />
                <Button type="submit" variant="gold" disabled={busy}>{busy ? 'Uploading...' : 'Upload document'}</Button>
              </>
            )}
          </form>
        ) : (
          <Alert kind="info">Uploads are closed because your account is not waiting for a check.</Alert>
        )}
      </div>
    </StepCard>
  )
}
