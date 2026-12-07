// A row of stars for showing a rating. Gold fill with a dark outline, so it can be seen on white.
export function StarShape({ filled, className = 'h-5 w-5' }) {
  return (
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" className={className} strokeWidth="1.5" strokeLinejoin="round"
      fill={filled ? 'var(--color-gold)' : 'white'} stroke={filled ? 'var(--color-ink)' : 'rgb(58 69 89 / 0.45)'}>
      <path d="M12 2.5l2.94 5.96 6.58.96-4.76 4.64 1.12 6.55L12 17.52l-5.88 3.09 1.12-6.55L2.48 9.42l6.58-.96L12 2.5z" />
    </svg>
  )
}

export default function Stars({ value, className = 'h-5 w-5' }) {
  const n = Math.max(0, Math.min(5, Math.round(Number(value) || 0)))
  return (
    <span role="img" aria-label={`${n} out of 5 stars`} className="inline-flex gap-0.5 align-middle">
      {[1, 2, 3, 4, 5].map((i) => <StarShape key={i} filled={i <= n} className={className} />)}
    </span>
  )
}
