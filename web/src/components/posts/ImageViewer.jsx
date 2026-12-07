import { useEffect, useRef } from 'react'
import Icon from '../ui/Icon.jsx'

// A full-screen image viewer. The page behind is blurred. Left and right arrows (or the arrow keys, or a swipe)
// move between the images. Esc, the close button or a click outside the picture closes it.
export default function ImageViewer({ images, index, title, onIndex, onClose }) {
  const ref = useRef(null)
  const swipe = useRef(null)
  const open = index !== null
  const count = images.length

  useEffect(() => {
    const dialog = ref.current
    if (!dialog) return
    if (open && !dialog.open) dialog.showModal()
    if (!open && dialog.open) dialog.close()
  }, [open])

  // Load the next and previous picture in the background, so the switch feels instant.
  useEffect(() => {
    if (!open || count < 2) return
    for (const step of [1, -1]) {
      const img = new Image()
      img.src = images[(index + step + count) % count].url
    }
  }, [open, index, count, images])

  const go = (step) => onIndex((index + step + count) % count)

  function onKeyDown(event) {
    if (count < 2) return
    if (event.key === 'ArrowRight') { event.preventDefault(); go(1) }
    if (event.key === 'ArrowLeft') { event.preventDefault(); go(-1) }
  }

  function onPointerUp(event) {
    const start = swipe.current
    swipe.current = null
    if (start === null || count < 2) return
    const moved = event.clientX - start
    if (Math.abs(moved) > 50) go(moved < 0 ? 1 : -1)
  }

  const current = open ? images[index] : null

  return (
    <dialog
      ref={ref}
      aria-label={`Pictures of ${title}`}
      onClose={onClose}
      onKeyDown={onKeyDown}
      className="viewer fixed inset-0 m-0 h-full max-h-none w-full max-w-none bg-transparent p-0 text-white"
    >
      {open && (
        <div
          className="relative flex h-full w-full items-center justify-center p-4 sm:p-10"
          onClick={(e) => { if (e.target === e.currentTarget) onClose() }}
        >
          <button type="button" onClick={onClose} aria-label="Close" title="Close" className="viewer-button absolute right-3 top-3 z-10 sm:right-6 sm:top-6">
            <Icon name="close" className="h-6 w-6" />
          </button>

          {count > 1 && (
            <button type="button" onClick={() => go(-1)} aria-label="Previous image" title="Previous image" className="viewer-button absolute left-2 top-1/2 z-10 -translate-y-1/2 sm:left-6">
              <Icon name="left" className="h-7 w-7" />
            </button>
          )}

          <img
            key={index}
            src={current.url}
            alt={`Image ${index + 1} of ${count}, ${title}`}
            draggable="false"
            onPointerDown={(e) => { swipe.current = e.clientX }}
            onPointerUp={onPointerUp}
            className="viewer-image max-h-[82vh] max-w-full touch-pan-y select-none rounded-2xl object-contain shadow-2xl ring-1 ring-white/20"
          />

          {count > 1 && (
            <button type="button" onClick={() => go(1)} aria-label="Next image" title="Next image" className="viewer-button absolute right-2 top-1/2 z-10 -translate-y-1/2 sm:right-6">
              <Icon name="right" className="h-7 w-7" />
            </button>
          )}

          {count > 1 && (
            <div className="absolute bottom-4 left-1/2 z-10 flex -translate-x-1/2 items-center gap-3 rounded-full bg-ink/60 px-4 py-2 backdrop-blur">
              <p className="text-sm font-semibold" role="status">{index + 1} / {count}</p>
              <div className="flex gap-1.5" aria-hidden="true">
                {images.map((img, i) => <span key={img.id ?? i} className={`h-2 rounded-full transition-all ${i === index ? 'w-5 bg-gold' : 'w-2 bg-white/50'}`} />)}
              </div>
            </div>
          )}
        </div>
      )}
    </dialog>
  )
}
