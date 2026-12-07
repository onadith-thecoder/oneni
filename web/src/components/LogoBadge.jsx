import { NavLink } from 'react-router-dom'

// The logo in a frosted-glass tile. While the pointer moves over it, a coloured light follows the cursor
// and the tile tilts a little towards it. The values go straight to CSS variables (no React re-render per move).
function track(event) {
  if (event.pointerType === 'touch') return
  const tile = event.currentTarget
  const box = tile.getBoundingClientRect()
  const x = (event.clientX - box.left) / box.width
  const y = (event.clientY - box.top) / box.height
  tile.style.setProperty('--mx', `${(x * 100).toFixed(1)}%`)
  tile.style.setProperty('--my', `${(y * 100).toFixed(1)}%`)
  tile.style.setProperty('--ry', `${((x - 0.5) * 16).toFixed(2)}deg`)
  tile.style.setProperty('--rx', `${((0.5 - y) * 12).toFixed(2)}deg`)
}

function reset(event) {
  const tile = event.currentTarget
  for (const name of ['--mx', '--my', '--rx', '--ry']) tile.style.removeProperty(name)
}

export default function LogoBadge() {
  return (
    <NavLink
      to="/"
      aria-label="ONENI, Think | Research | Grow, home"
      className="glass-logo"
      onPointerMove={track}
      onPointerLeave={reset}
    >
      <img src="/brand/oneni-lockup.png" alt="" width="159" height="56" className="relative z-10 h-14 w-auto" />
    </NavLink>
  )
}
