import { useState } from 'react'
import { Link, useParams, useSearchParams } from 'react-router-dom'
import useAuth from '../context/useAuth.js'
import useFetch from '../lib/useFetch.js'
import { api, apiError } from '../lib/api.js'
import { roomSummary } from '../lib/rooms.js'
import Alert from '../components/ui/Alert.jsx'
import Button from '../components/ui/Button.jsx'
import Card from '../components/ui/Card.jsx'
import BoardsTab from '../components/rooms/BoardsTab.jsx'
import ApprovedEmailsTab from '../components/rooms/ApprovedEmailsTab.jsx'
import ReviewQueueTab from '../components/rooms/ReviewQueueTab.jsx'
import ChatTab from '../components/rooms/ChatTab.jsx'
import PostsTab from '../components/rooms/PostsTab.jsx'
import MembersTab from '../components/rooms/MembersTab.jsx'
import ResourcesTab from '../components/rooms/ResourcesTab.jsx'
import RoomCode from '../components/rooms/RoomCode.jsx'
import RoomTabs from '../components/rooms/RoomTabs.jsx'

const TABS = [
  { key: 'overview', label: 'Overview' },
  { key: 'posts', label: 'Posts' },
  { key: 'queue', label: 'Review queue', ownerOnly: true },
  { key: 'boards', label: 'Monthly boards' },
  { key: 'chat', label: 'Chat' },
  { key: 'members', label: 'Members' },
  { key: 'resources', label: 'Resources' },
  { key: 'emails', label: 'Approved emails', ownerOnly: true },
]

export default function RoomPage() {
  const { roomId } = useParams()
  const { user } = useAuth()
  const [query] = useSearchParams()
  const [reload, setReload] = useState(0)
  const [busy, setBusy] = useState(false)
  const [actionError, setActionError] = useState(null)
  const result = useFetch(`/rooms/${roomId}`, reload)

  if (result.state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (result.state === 'error') {
    return (
      <Card className="mx-auto max-w-lg">
        <h1 className="text-2xl font-bold">Room not available</h1>
        <div className="mt-3"><Alert kind="error" title="Could not open this room">{result.message}</Alert></div>
        <Link to="/app/rooms" className="mt-4 inline-block font-semibold text-teal-text underline">Back to my rooms</Link>
      </Card>
    )
  }

  const room = result.data.room
  const archived = room.status === 'archived'
  const isOwner = user.role === 'supervisor' && Boolean(room.room_code)
  const tabs = TABS.filter((t) => !t.ownerOnly || isOwner)
  const tab = tabs.some((t) => t.key === query.get('tab')) ? query.get('tab') : 'overview'

  async function setStatus(action) {
    setBusy(true); setActionError(null)
    try {
      await api.post(`/rooms/${room.id}/${action}`)
      setReload((n) => n + 1)
    } catch (err) {
      setActionError(apiError(err).message)
    }
    setBusy(false)
  }

  return (
    <div className="mx-auto max-w-3xl space-y-5">
      <Link to="/app/rooms" className="text-sm font-semibold text-teal-text underline">All rooms</Link>
      <div>
        <div className="flex flex-wrap items-center gap-3">
          <h1 className="text-2xl font-bold">{room.name}</h1>
          {archived && <span className="rounded-full border border-slate px-2 py-0.5 text-xs font-semibold text-slate">Archived</span>}
        </div>
        <p className="mt-1 text-slate">{roomSummary(room)}</p>
      </div>

      <RoomTabs roomId={room.id} tabs={tabs} current={tab} />

      {tab === 'overview' && (
        <div className="space-y-4">
          {archived && <Alert kind="warning" title="This room is archived">Nothing new can be added until the supervisor makes it active again.</Alert>}
          <Card>
            <dl className="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-2 text-sm">
              <dt className="font-semibold text-slate">Supervisor</dt><dd>{room.supervisor ?? '-'}</dd>
              <dt className="font-semibold text-slate">School or institute</dt><dd>{room.institute}</dd>
              <dt className="font-semibold text-slate">Batch</dt><dd>{room.batch}</dd>
              {room.class_name && (<><dt className="font-semibold text-slate">Class</dt><dd>{room.class_name}</dd></>)}
              <dt className="font-semibold text-slate">Subject</dt><dd>{room.subject}</dd>
              <dt className="font-semibold text-slate">Members</dt><dd>{room.members_count ?? 0}</dd>
            </dl>
          </Card>
          {isOwner && (
            <>
              <RoomCode code={room.room_code} />
              {actionError && <Alert kind="error" title="Could not change the room">{actionError}</Alert>}
              <div>
                {archived
                  ? <Button variant="outline" onClick={() => setStatus('unarchive')} disabled={busy}>Make the room active again</Button>
                  : <Button variant="outline" onClick={() => setStatus('archive')} disabled={busy}>Archive this room</Button>}
              </div>
            </>
          )}
        </div>
      )}
      {tab === 'posts' && <PostsTab roomId={room.id} archived={archived} />}
      {tab === 'boards' && <BoardsTab roomId={room.id} isOwner={isOwner} />}
      {tab === 'chat' && <ChatTab roomId={room.id} />}
      {tab === 'queue' && <ReviewQueueTab roomId={room.id} />}
      {tab === 'members' && <MembersTab roomId={room.id} isOwner={isOwner} />}
      {tab === 'resources' && <ResourcesTab roomId={room.id} isOwner={isOwner} />}
      {tab === 'emails' && <ApprovedEmailsTab roomId={room.id} />}
    </div>
  )
}
