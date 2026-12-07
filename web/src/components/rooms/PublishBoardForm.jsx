import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { MAX_BOARD_ENTRIES, monthLabel, monthOptions } from '../../lib/boards.js'
import useFetch from '../../lib/useFetch.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Card from '../ui/Card.jsx'
import Select from '../ui/Select.jsx'

// The supervisor picks a month, chooses up to 10 rated posts and puts them in order. One step publishes the board.
export default function PublishBoardForm({ roomId, takenMonths, onPublished }) {
  const [now] = useState(() => new Date())
  const options = monthOptions(now, takenMonths)
  const [month, setMonth] = useState('')
  const chosenMonth = options.some((o) => o.value === month) ? month : (options[0]?.value ?? '')

  return (
    <Card>
      <h2 className="text-lg font-bold">Publish a monthly board</h2>
      <p className="mt-1 text-sm text-slate">Pick the best rated posts of a month. Everyone in the room can see the ranking. Scores stay private to you.</p>
      {options.length === 0 ? (
        <div className="mt-3"><Alert kind="info" title="All recent months have a board">Delete a board first if you need to publish it again.</Alert></div>
      ) : (
        <div className="mt-4 space-y-4">
          <Select label="Month" value={chosenMonth} onChange={(e) => setMonth(e.target.value)}>
            {options.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
          </Select>
          <Picker key={chosenMonth} roomId={roomId} month={chosenMonth} onPublished={onPublished} />
        </div>
      )}
    </Card>
  )
}

function Picker({ roomId, month, onPublished }) {
  const result = useFetch(`/rooms/${roomId}/board-candidates?month=${month}`)
  const [chosen, setChosen] = useState([]) // post ids in rank order
  const [asking, setAsking] = useState(false)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)

  if (result.state === 'loading') return <p role="status" className="text-slate">Loading the posts of {monthLabel(month)}...</p>
  if (result.state === 'error') return <Alert kind="error" title="Could not load the posts">{result.message}</Alert>

  const candidates = result.data.candidates ?? []
  const byId = new Map(candidates.map((c) => [c.post_id, c]))
  const available = candidates.filter((c) => !chosen.includes(c.post_id))

  function move(index, delta) {
    const next = [...chosen]
    const target = index + delta
    if (target < 0 || target >= next.length) return
    ;[next[index], next[target]] = [next[target], next[index]]
    setChosen(next); setAsking(false)
  }

  async function publish() {
    setBusy(true); setError(null)
    try {
      await api.post(`/rooms/${roomId}/boards`, { month, entries: chosen.map((id, i) => ({ post_id: id, rank: i + 1 })) })
      onPublished(monthLabel(month))
    } catch (err) {
      const e = apiError(err)
      setError(e.fields.entries ?? e.fields.month ?? e.message)
      setBusy(false); setAsking(false)
    }
  }

  if (candidates.length === 0) {
    return <Alert kind="info" title={`No rated posts in ${monthLabel(month)}`}>Only active posts that you rated, and that were created in this month, can be on a board. Open a post and use "Rate this post" first.</Alert>
  }

  return (
    <div className="space-y-4">
      {error && <Alert kind="error" title="Could not publish">{error}</Alert>}

      <div>
        <h3 className="font-semibold">Posts to choose from (best score first)</h3>
        {available.length === 0 ? <p className="mt-1 text-sm text-slate">All posts are chosen.</p> : (
          <ul className="mt-2 space-y-2" aria-label="Posts to choose from">
            {available.map((c) => (
              <li key={c.post_id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate/15 px-3 py-2">
                <span><span className="font-semibold">{c.title ?? 'Untitled'}</span> <span className="text-sm text-slate">by {c.author} · {c.score} / 10</span></span>
                <Button variant="outline" onClick={() => { setChosen([...chosen, c.post_id]); setAsking(false) }} disabled={chosen.length >= MAX_BOARD_ENTRIES}>Add<span className="sr-only"> {c.title}</span></Button>
              </li>
            ))}
          </ul>
        )}
      </div>

      <div>
        <h3 className="font-semibold">Your board ({chosen.length} of {MAX_BOARD_ENTRIES})</h3>
        {chosen.length === 0 ? <p className="mt-1 text-sm text-slate">Add posts above. The first one is rank 1.</p> : (
          <ol className="mt-2 space-y-2" aria-label="Your board">
            {chosen.map((id, i) => (
              <li key={id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-ink px-3 py-2">
                <span><span className="mr-2 font-bold">{i + 1}.</span>{byId.get(id)?.title ?? 'Untitled'}</span>
                <span className="flex gap-2">
                  <Button variant="outline" onClick={() => move(i, -1)} disabled={i === 0}>Up<span className="sr-only"> {byId.get(id)?.title}</span></Button>
                  <Button variant="outline" onClick={() => move(i, 1)} disabled={i === chosen.length - 1}>Down<span className="sr-only"> {byId.get(id)?.title}</span></Button>
                  <Button variant="outline" onClick={() => { setChosen(chosen.filter((x) => x !== id)); setAsking(false) }}>Remove<span className="sr-only"> {byId.get(id)?.title}</span></Button>
                </span>
              </li>
            ))}
          </ol>
        )}
      </div>

      {!asking ? (
        <Button variant="gold" onClick={() => setAsking(true)} disabled={chosen.length === 0 || busy}>Publish the board</Button>
      ) : (
        <div className="flex flex-wrap items-center gap-3">
          <span className="text-sm font-semibold">Publish the {monthLabel(month)} board for the whole room?</span>
          <Button variant="gold" onClick={publish} disabled={busy}>{busy ? 'Publishing...' : 'Yes, publish'}</Button>
          <Button variant="outline" onClick={() => setAsking(false)} disabled={busy}>No</Button>
        </div>
      )}
    </div>
  )
}
