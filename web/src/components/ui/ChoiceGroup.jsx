// A group of radio buttons drawn as cards. Uses real radio inputs, so keyboard and screen readers work.
export default function ChoiceGroup({ legend, name, options, value, onChange, error }) {
  return (
    <fieldset>
      <legend className="mb-1 block text-sm font-semibold text-ink">{legend}</legend>
      <div className="flex flex-wrap gap-2">
        {options.map((o) => (
          <label
            key={o.value}
            className="flex cursor-pointer items-center gap-2 rounded-lg border border-slate/40 bg-white px-3 py-2 text-sm has-[:checked]:border-ink has-[:checked]:ring-2 has-[:checked]:ring-ink"
          >
            <input
              type="radio"
              name={name}
              value={o.value}
              checked={value === o.value}
              onChange={() => onChange(o.value)}
              aria-invalid={error ? 'true' : undefined}
              className="accent-ink"
            />
            <span>
              <span className="font-semibold">{o.label}</span>
              {o.hint && <span className="block text-xs text-slate">{o.hint}</span>}
            </span>
          </label>
        ))}
      </div>
      {error && (
        <p className="mt-1 text-sm font-medium text-danger" role="alert">
          <span aria-hidden="true">✕ </span>{error}
        </p>
      )}
    </fieldset>
  )
}
