import { initials, lookIndex } from '../../lib/avatar.js'

// A round badge with the initials of a name. The colour comes from the name, so the same person always looks the same.
const looks = [
  'bg-teal text-ink',
  'bg-gold text-ink',
  'bg-violet-text text-white',
  'bg-pink-text text-white',
]

export default function Avatar({ name, small = false }) {
  const size = small ? 'h-8 w-8 text-xs' : 'h-11 w-11 text-sm'
  return (
    <span aria-hidden="true" className={`flex shrink-0 items-center justify-center rounded-full font-extrabold ring-2 ring-white ${size} ${looks[lookIndex(name)]}`}>
      {initials(name)}
    </span>
  )
}
