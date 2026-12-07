import Icon from './Icon.jsx'

// A round button with an icon, an optional count and always a text label for screen readers and the tooltip.
export default function IconButton({ icon, label, count, filled = false, small = false, className = '', ...props }) {
  const name = count === undefined ? label : `${label} · ${count}`
  const size = small ? 'min-h-8 min-w-8 px-2 text-xs' : 'min-h-11 min-w-11 px-3 text-sm'
  return (
    <button
      type="button"
      aria-label={name}
      title={label}
      className={`inline-flex items-center justify-center gap-1.5 rounded-full font-semibold transition hover:bg-ink/5 disabled:cursor-not-allowed disabled:opacity-50 ${size} ${className}`}
      {...props}
    >
      <Icon name={icon} filled={filled} className={small ? 'h-4 w-4' : 'h-5 w-5'} />
      {count !== undefined && <span aria-hidden="true">{count}</span>}
    </button>
  )
}
