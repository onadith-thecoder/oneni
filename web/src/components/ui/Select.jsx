import { useId } from 'react'

export default function Select({ label, error, children, className = '', ...props }) {
  const id = useId()
  const errorId = `${id}-error`
  return (
    <div className={className}>
      <label htmlFor={id} className="mb-1 block text-sm font-semibold text-ink">{label}</label>
      <select
        id={id}
        aria-invalid={error ? 'true' : undefined}
        aria-describedby={error ? errorId : undefined}
        className={`w-full rounded-lg border bg-white px-3 py-2.5 text-ink ${error ? 'border-danger' : 'border-slate/40'}`}
        {...props}
      >
        {children}
      </select>
      {error && (
        <p id={errorId} className="mt-1 text-sm font-medium text-danger">
          <span aria-hidden="true">✕ </span>{error}
        </p>
      )}
    </div>
  )
}
