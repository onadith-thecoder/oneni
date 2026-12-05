import { Link } from 'react-router-dom'

// Tabs are links, so the address shows which tab is open and the back button works.
export default function RoomTabs({ roomId, tabs, current }) {
  return (
    <nav aria-label="Room sections" className="flex flex-wrap gap-2 border-b border-slate/20 pb-2">
      {tabs.map((t) => {
        const active = t.key === current
        return (
          <Link
            key={t.key}
            to={`/app/rooms/${roomId}?tab=${t.key}`}
            aria-current={active ? 'page' : undefined}
            className={`rounded-lg px-3 py-2 text-sm font-semibold ${active ? 'bg-ink text-white' : 'text-ink hover:bg-white'}`}
          >
            {t.label}
          </Link>
        )
      })}
    </nav>
  )
}
