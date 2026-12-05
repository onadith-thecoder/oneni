import { useState } from 'react'
import useAuth from '../context/useAuth.js'
import useFetch from '../lib/useFetch.js'
import { asList } from '../lib/format.js'
import { pageInfo } from '../lib/rooms.js'
import Alert from '../components/ui/Alert.jsx'
import Pagination from '../components/Pagination.jsx'
import CreateRoomForm from '../components/rooms/CreateRoomForm.jsx'
import JoinRoomForm from '../components/rooms/JoinRoomForm.jsx'
import RoomCard from '../components/rooms/RoomCard.jsx'

export default function Rooms() {
  const { user } = useAuth()
  const [page, setPage] = useState(1)
  const result = useFetch(`/rooms?page=${page}`)
  const isSupervisor = user.role === 'supervisor'
  const rooms = result.state === 'ok' ? asList(result.data, 'rooms') : []
  const info = result.state === 'ok' ? pageInfo(result.data) : { page, lastPage: 1 }

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <h1 className="text-2xl font-bold">My rooms</h1>

      {isSupervisor ? <CreateRoomForm /> : <JoinRoomForm />}

      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load your rooms">{result.message}</Alert>}
      {result.state === 'ok' && rooms.length === 0 && (
        <Alert kind="info" title="No rooms yet">
          {isSupervisor ? 'Create your first room, then share its code with your students.' : 'Ask your supervisor for a room code and join your first room above.'}
        </Alert>
      )}
      {rooms.length > 0 && (
        <ul className="space-y-4" aria-label="Rooms">
          {rooms.map((room) => (
            <li key={room.id}><RoomCard room={room} showSupervisor={!isSupervisor} /></li>
          ))}
        </ul>
      )}
      <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />
    </div>
  )
}
