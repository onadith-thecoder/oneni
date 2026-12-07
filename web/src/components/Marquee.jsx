import { useState } from 'react'

const PHRASE = 'THINK . RESEARCH . GROW'
const ITEMS = Array.from({ length: 10 }, (_, i) => i)

function Half() {
  return (
    <div className="flex shrink-0 items-center">
      {ITEMS.map((i) => (
        <span key={i} className="flex items-center whitespace-nowrap px-6 text-sm font-extrabold tracking-[0.25em]">
          {PHRASE}
          <span className="ml-12" aria-hidden="true">★</span>
        </span>
      ))}
    </div>
  )
}

// A moving banner: right to left, forever. The pause button satisfies WCAG 2.2.2 (moving content must be stoppable),
// and the animation is switched off completely for people who asked their device for reduced motion.
export default function Marquee() {
  const [paused, setPaused] = useState(false)

  return (
    <div role="region" aria-label="ONENI motto" className="relative bg-gold text-ink">
      <p className="sr-only">Think, Research, Grow</p>
      <div className="overflow-hidden py-2.5" aria-hidden="true">
        <div className="marquee-track flex w-max" style={{ animationPlayState: paused ? 'paused' : 'running' }}>
          <Half />
          <Half />
        </div>
      </div>
      <button
        type="button"
        onClick={() => setPaused((p) => !p)}
        aria-pressed={paused}
        className="absolute right-2 top-1/2 -translate-y-1/2 rounded bg-ink px-2.5 py-1 text-xs font-semibold text-white"
      >
        {paused ? 'Play' : 'Pause'}
        <span className="sr-only"> the moving banner</span>
      </button>
    </div>
  )
}
