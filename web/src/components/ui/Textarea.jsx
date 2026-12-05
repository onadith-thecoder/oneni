import { useId } from 'react'

export default function Textarea({ label, error, hint, className = '', ...props }) {
  const id = useId()
  const hintId = `${id}-hint`
  const errorId = `${id}-error`
  const describedBy = error ? errorId : hint ? hintId : undefined
  return (
    <div className={className}>
      <label htmlFor={id} className="mb-1 block text-sm font-semibold text-ink">{label}</label>
      <textarea
        id={id}
        rows={4}
        aria-invalid={error ? 'true' : undefined}
        aria-describedby={describedBy}
        className={`w-full rounded-lg border bg-white px-3 py-2.5 text-ink placeholder:text-slate/70 ${error ? 'border-danger' : 'border-slate/40'}`}
        {...props}
      />
      {error && (
        <p id={errorId} className="mt-1 text-sm font-medium text-danger">
          <span aria-hidden="true">✕ </span>{error}
        </p>
      )}
      {!error && hint && <p id={hintId} className="mt-1 text-xs text-slate">{hint}</p>}
    </div>
  )
}
