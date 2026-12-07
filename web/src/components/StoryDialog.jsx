import { useEffect, useId, useRef, useState } from 'react'
import { storyEnding, storyParts, storyTitle } from '../config/story.js'

const SPEED = 32 // pixels per second

// The Story pop-up. The page behind is blurred. The text rolls upwards like the end of a film.
// It can be paused at any time, and "Read at my own pace" turns it into normal scrolling text.
// People whose device asks for reduced motion start in the reading mode.
export default function StoryDialog({ open, onClose }) {
  const ref = useRef(null)
  const titleId = useId()

  useEffect(() => {
    const dialog = ref.current
    if (!dialog) return
    if (open && !dialog.open) dialog.showModal()
    if (!open && dialog.open) dialog.close()
  }, [open])

  return (
    <dialog
      ref={ref}
      aria-labelledby={titleId}
      onClose={onClose}
      className="m-auto h-[min(88vh,42rem)] w-[min(94vw,40rem)] overflow-hidden rounded-2xl bg-ink p-0 text-white shadow-2xl"
    >
      <h2 id={titleId} className="sr-only">{storyTitle}</h2>
      {open && <StoryBody onClose={onClose} />}
    </dialog>
  )
}

function Content() {
  return (
    <div className="mx-auto max-w-lg px-6 text-center">
      <p className="text-sm font-semibold uppercase tracking-[0.3em] text-teal" aria-hidden="true">ONENI</p>
      <p className="mt-2 text-3xl font-extrabold text-gold" aria-hidden="true">{storyTitle}</p>
      {storyParts.map((part) => (
        <section key={part.heading} className="mt-12">
          <h3 className="text-xl font-bold text-teal">{part.heading}</h3>
          {part.paragraphs.map((text) => (
            <p key={text} className="mt-4 text-lg leading-relaxed text-white/90">{text}</p>
          ))}
        </section>
      ))}
      <section className="mb-4 mt-16">
        <p className="text-2xl font-extrabold text-gold">★</p>
        <p className="mt-3 text-2xl font-extrabold">{storyEnding.tagline}</p>
        <p className="mt-3 text-white/80">{storyEnding.credit}</p>
        <p className="mt-10 text-sm font-semibold uppercase tracking-[0.4em] text-teal">The End</p>
      </section>
    </div>
  )
}

function StoryBody({ onClose }) {
  const [reading, setReading] = useState(() => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false)
  const [paused, setPaused] = useState(false)
  const [ended, setEnded] = useState(false)
  const [run, setRun] = useState(0)
  const viewport = useRef(null)
  const track = useRef(null)

  // Measure the text and tell the CSS animation where to start, where to stop and how long to take.
  // The box only gets its size once the dialog is open, so we measure whenever the size changes.
  useEffect(() => {
    if (reading) return
    const box = viewport.current
    const text = track.current
    if (!box || !text) return
    function measure() {
      if (box.clientHeight === 0) return
      const from = box.clientHeight
      const to = -(text.scrollHeight - box.clientHeight * 0.55)
      text.style.setProperty('--story-from', `${from}px`)
      text.style.setProperty('--story-to', `${to}px`)
      text.style.setProperty('--story-time', `${Math.max(10, Math.round((from - to) / SPEED))}s`)
    }
    measure()
    const watcher = new ResizeObserver(measure)
    watcher.observe(box)
    return () => watcher.disconnect()
  }, [reading, run])

  function replay() {
    setEnded(false); setPaused(false); setRun((n) => n + 1)
  }

  return (
    <div className="flex h-full flex-col">
      <div className="relative min-h-0 flex-1">
        {reading ? (
          <div className="h-full overflow-y-auto py-8" tabIndex={0} aria-label="The story, scrollable text">
            <Content />
          </div>
        ) : (
          <div ref={viewport} className="story-fade h-full overflow-hidden">
            <div
              key={run}
              ref={track}
              className="story-roll"
              style={{ animationPlayState: paused ? 'paused' : 'running' }}
              onAnimationEnd={() => setEnded(true)}
            >
              <Content />
            </div>
          </div>
        )}
      </div>
      <div className="flex flex-wrap items-center justify-center gap-2 border-t border-white/15 bg-ink px-4 py-3">
        {!reading && !ended && (
          <button type="button" onClick={() => setPaused((p) => !p)} aria-pressed={paused} className="rounded-lg border border-white/40 px-4 py-2 text-sm font-semibold hover:bg-white/10">
            {paused ? 'Play' : 'Pause'}
          </button>
        )}
        {!reading && ended && (
          <button type="button" onClick={replay} className="rounded-lg border border-white/40 px-4 py-2 text-sm font-semibold hover:bg-white/10">Watch again</button>
        )}
        <button type="button" onClick={() => { setReading((r) => !r); setPaused(false); setEnded(false) }} className="rounded-lg border border-white/40 px-4 py-2 text-sm font-semibold hover:bg-white/10">
          {reading ? 'Watch it roll' : 'Read at my own pace'}
        </button>
        <button type="button" onClick={onClose} className="rounded-lg bg-gold px-4 py-2 text-sm font-semibold text-ink hover:brightness-95">Close</button>
      </div>
    </div>
  )
}
