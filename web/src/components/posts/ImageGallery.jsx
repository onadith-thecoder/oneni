import { useState } from 'react'
import ImageViewer from './ImageViewer.jsx'

const MAX_SHOWN = 4

// The pictures of a post, laid out like a social feed: 1 big, 2 side by side, 3 with one tall, 4 in a grid.
// More than 4: the last tile shows "+N". Clicking any picture opens the viewer on the same page.
export default function ImageGallery({ images, title, tall = false }) {
  const [index, setIndex] = useState(null)
  if (!images || images.length === 0) return null

  const shown = images.slice(0, MAX_SHOWN)
  const extra = images.length - MAX_SHOWN
  const n = shown.length

  const layout = {
    1: 'grid-cols-1',
    2: 'grid-cols-2',
    3: 'grid-cols-2 grid-rows-2',
    4: 'grid-cols-2 grid-rows-2',
  }[n]
  const height = n === 1 ? (tall ? 'h-80 sm:h-[26rem]' : 'h-64 sm:h-80') : 'h-64 sm:h-80'

  return (
    <>
      <ul className={`grid gap-1 overflow-hidden ${layout} ${height}`} aria-label="Pictures">
        {shown.map((img, i) => (
          <li key={img.id ?? i} className={`min-h-0 ${n === 3 && i === 0 ? 'row-span-2' : ''}`}>
            <button
              type="button"
              onClick={() => setIndex(i)}
              aria-label={`Open picture ${i + 1} of ${images.length}`}
              className="group/pic relative block h-full w-full overflow-hidden bg-ink/5 focus-visible:outline-4 focus-visible:-outline-offset-4 focus-visible:outline-violet-text"
            >
              <img src={img.url} alt="" loading="lazy" className="h-full w-full object-cover transition duration-300 group-hover/pic:scale-105" />
              {extra > 0 && i === MAX_SHOWN - 1 && (
                <span className="absolute inset-0 flex items-center justify-center bg-ink/60 text-3xl font-extrabold text-white backdrop-blur-[2px]">+{extra}</span>
              )}
            </button>
          </li>
        ))}
      </ul>
      <ImageViewer images={images} index={index} title={title} onIndex={setIndex} onClose={() => setIndex(null)} />
    </>
  )
}
