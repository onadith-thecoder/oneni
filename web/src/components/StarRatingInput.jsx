import { useRef, useState } from 'react'
import { StarShape } from './Stars.jsx'

// Pick 1 to 5 stars, like a Google review. Hover shows a preview, click picks, and the arrow keys work too.
// It is a radio group for screen readers: "1 star" ... "5 stars".
export default function StarRatingInput({ legend = 'Your rating', value, onChange, error }) {
  const [hover, setHover] = useState(0)
  const refs = useRef([])
  const current = Number(value) || 0
  const shown = hover || current

  function onKey(event, n) {
    let next = null
    if (event.key === 'ArrowRight' || event.key === 'ArrowUp') next = Math.min(5, n + 1)
    if (event.key === 'ArrowLeft' || event.key === 'ArrowDown') next = Math.max(1, n - 1)
    if (event.key === 'Home') next = 1
    if (event.key === 'End') next = 5
    if (next === null) return
    event.preventDefault()
    onChange(String(next))
    refs.current[next - 1]?.focus()
  }

  return (
    <div>
      <p id="rating-legend" className="mb-1 block text-sm font-semibold text-ink">{legend}</p>
      <div role="radiogroup" aria-labelledby="rating-legend" aria-invalid={error ? 'true' : undefined} className="flex w-fit gap-1 rounded-2xl bg-white p-2 ring-1 ring-slate/20" onMouseLeave={() => setHover(0)}>
        {[1, 2, 3, 4, 5].map((n) => (
          <button
            key={n}
            ref={(el) => { refs.current[n - 1] = el }}
            type="button"
            role="radio"
            aria-checked={current === n}
            aria-label={`${n} ${n === 1 ? 'star' : 'stars'}`}
            tabIndex={current === n || (current === 0 && n === 1) ? 0 : -1}
            onClick={() => onChange(String(n))}
            onKeyDown={(e) => onKey(e, n)}
            onMouseEnter={() => setHover(n)}
            onFocus={() => setHover(0)}
            className={`rounded-lg p-1 transition hover:scale-110 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-violet-text ${n <= shown ? 'scale-105' : ''}`}
          >
            <StarShape filled={n <= shown} className="h-10 w-10 sm:h-12 sm:w-12" />
          </button>
        ))}
      </div>
      {error && (
        <p className="mt-1 text-sm font-medium text-danger" role="alert"><span aria-hidden="true">✕ </span>{error}</p>
      )}
    </div>
  )
}
