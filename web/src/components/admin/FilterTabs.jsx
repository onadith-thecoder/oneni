// A row of buttons that choose which list to show. The chosen one is announced with aria-pressed.
export default function FilterTabs({ label, options, value, onChange }) {
  return (
    <div role="group" aria-label={label} className="flex flex-wrap gap-2">
      {options.map((o) => (
        <button
          key={o.value}
          type="button"
          aria-pressed={value === o.value}
          onClick={() => onChange(o.value)}
          className={`rounded-full border px-4 py-1.5 text-sm font-semibold ${value === o.value ? 'border-ink bg-ink text-white' : 'border-slate bg-white text-ink hover:bg-page'}`}
        >
          {o.label}
        </button>
      ))}
    </div>
  )
}
