import { Link } from 'react-router-dom'
import { roomSummary } from '../../lib/rooms.js'
import Card from '../ui/Card.jsx'

export default function RoomCard({ room, showSupervisor }) {
  const archived = room.status === 'archived'
  return (
    <Card>
      <div className="flex flex-wrap items-start justify-between gap-2">
        <h2 className="text-lg font-bold">
          <Link to={`/app/rooms/${room.id}`} className="underline decoration-teal decoration-2 underline-offset-4 hover:text-teal-text">{room.name}</Link>
        </h2>
        {archived && <span className="rounded-full border border-slate px-2 py-0.5 text-xs font-semibold text-slate">Archived</span>}
      </div>
      <p className="mt-1 text-sm text-slate">{roomSummary(room)}</p>
      <p className="mt-2 text-sm text-slate">
        {showSupervisor && room.supervisor && <>Supervisor: <span className="font-semibold text-ink">{room.supervisor}</span> · </>}
        {room.members_count ?? 0} {room.members_count === 1 ? 'member' : 'members'}
      </p>
    </Card>
  )
}
