import { useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { describeAutoCheck, fileSize } from '../../lib/admin.js'
import { formatDate } from '../../lib/format.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'

// The video is only requested when the admin presses the button, because every viewing is written to the audit log.
export default function VideoPanel({ userId }) {
  const [state, setState] = useState({ phase: 'idle' })
  const [playFailed, setPlayFailed] = useState(false)

  async function load() {
    setState({ phase: 'loading' }); setPlayFailed(false)
    try {
      const { data } = await api.get(`/admin/users/${userId}/video`)
      setState({ phase: 'ready', video: data.video })
    } catch (err) {
      const e = apiError(err)
      setState(e.status === 404 ? { phase: 'none' } : { phase: 'error', message: e.message })
    }
  }

  if (state.phase === 'none') return <Alert kind="warning" title="No video">This person has not sent a verification video.</Alert>
  if (state.phase === 'error') {
    return (
      <div className="space-y-3">
        <Alert kind="error" title="Could not load the video">{state.message}</Alert>
        <Button variant="outline" onClick={load}>Try again</Button>
      </div>
    )
  }
  if (state.phase !== 'ready') {
    return (
      <div className="space-y-3">
        <p className="text-sm text-slate">Every time a video is opened, it is written to the audit log. The link works for 10 minutes.</p>
        <Button variant="outline" onClick={load} disabled={state.phase === 'loading'}>{state.phase === 'loading' ? 'Loading...' : 'Watch the video'}</Button>
      </div>
    )
  }

  const { video } = state
  const checks = describeAutoCheck(video.auto_check)
  return (
    <div className="space-y-3">
      <video
        key={video.file_url}
        controls
        preload="metadata"
        src={video.file_url}
        onError={() => setPlayFailed(true)}
        aria-label="Verification video"
        className="w-full rounded-lg bg-ink"
      />
      {playFailed && <Alert kind="warning" title="The video did not play">The link may have expired. Press "Get a new link".</Alert>}
      <p className="text-sm text-slate">
        Sent {formatDate(video.submitted_at)}{fileSize(video.size_kb) ? ` · ${fileSize(video.size_kb)}` : ''}{video.mime ? ` · ${video.mime}` : ''}
      </p>
      {video.auto_status && (
        <div className="rounded-lg border border-slate/15 p-3 text-sm">
          <p><span className="font-semibold">Automatic check:</span> {video.auto_status}</p>
          {checks.length > 0 && (
            <dl className="mt-1 grid grid-cols-[auto_1fr] gap-x-3 gap-y-0.5 text-slate">
              {checks.map((c) => (<div key={c.label} className="contents"><dt className="capitalize">{c.label}</dt><dd>{c.text}</dd></div>))}
            </dl>
          )}
          <p className="mt-1 text-xs text-slate">The automatic check only helps. You make the decision.</p>
        </div>
      )}
      <Button variant="outline" onClick={load}>Get a new link</Button>
    </div>
  )
}
