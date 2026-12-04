import { useCallback, useEffect, useRef, useState } from 'react'
import { api, apiError } from '../../lib/api.js'
import { formatClock, pickRecorderType } from '../../lib/verification.js'
import Alert from '../ui/Alert.jsx'
import Button from '../ui/Button.jsx'
import Checkbox from '../ui/Checkbox.jsx'
import StepCard from '../ui/StepCard.jsx'

const MAX_SECONDS = 20

function stopTracks(streamRef) {
  streamRef.current?.getTracks().forEach((track) => track.stop())
  streamRef.current = null
}

// Records a short video in the browser (MediaRecorder, no paid tools). The person says a one-time sentence
// so the admin can see that the person who sent the documents is really there.
export default function VideoStep({ canRecord, video, onSubmitted }) {
  const [challenge, setChallenge] = useState(null)
  const [now, setNow] = useState(() => Date.now())
  const [phase, setPhase] = useState('idle') // idle | camera | recording | recorded | uploading
  const [consent, setConsent] = useState(false)
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)
  const [elapsed, setElapsed] = useState(0)
  const [previewUrl, setPreviewUrl] = useState(null)

  const streamRef = useRef(null)
  const recorderRef = useRef(null)
  const chunksRef = useRef([])
  const blobRef = useRef(null)
  const timerRef = useRef(null)

  const active = challenge ?? video?.challenge ?? null
  const expired = Boolean(active) && now >= Date.parse(active.expires_at)
  const submitted = Boolean(video) && video.status !== 'challenged' && !challenge
  const open = Boolean(active) && !expired

  useEffect(() => {
    if (!active) return undefined
    const id = setInterval(() => setNow(Date.now()), 1000)
    return () => clearInterval(id)
  }, [active])

  // Switch the camera off if the person leaves the page.
  useEffect(() => () => {
    clearInterval(timerRef.current)
    stopTracks(streamRef)
  }, [])

  useEffect(() => () => { if (previewUrl) URL.revokeObjectURL(previewUrl) }, [previewUrl])

  const attachLive = useCallback((el) => {
    if (el && streamRef.current) el.srcObject = streamRef.current
  }, [])

  function discard() {
    clearInterval(timerRef.current)
    stopTracks(streamRef)
    blobRef.current = null
    setPreviewUrl(null)
    setElapsed(0)
    setPhase('idle')
  }

  async function getCode() {
    setBusy(true); setError(null)
    discard()
    try {
      const { data } = await api.post('/verification-video/challenge')
      setChallenge(data.video.challenge)
      setNow(Date.now())
      setConsent(false)
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusy(false)
  }

  async function startCamera() {
    setError(null)
    if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
      setError('This browser cannot record video. Please use a recent Chrome, Edge, Firefox or Safari.')
      return
    }
    try {
      streamRef.current = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
        audio: true,
      })
      setPhase('camera')
    } catch {
      setError('We could not use your camera and microphone. Allow access in the browser (the lock icon next to the address), then try again.')
    }
  }

  function stopRecording() {
    clearInterval(timerRef.current)
    if (recorderRef.current && recorderRef.current.state !== 'inactive') recorderRef.current.stop()
  }

  function startRecording() {
    setError(null)
    const type = pickRecorderType()
    const recorder = new MediaRecorder(streamRef.current, {
      ...(type ? { mimeType: type } : {}),
      videoBitsPerSecond: 800000,
      audioBitsPerSecond: 64000,
    })
    chunksRef.current = []
    recorder.ondataavailable = (e) => { if (e.data.size > 0) chunksRef.current.push(e.data) }
    recorder.onstop = () => {
      const blob = new Blob(chunksRef.current, { type: recorder.mimeType || type || 'video/webm' })
      blobRef.current = blob
      setPreviewUrl(URL.createObjectURL(blob))
      stopTracks(streamRef)
      setPhase('recorded')
    }
    recorderRef.current = recorder
    recorder.start()
    const startedAt = Date.now()
    setElapsed(0)
    setPhase('recording')
    timerRef.current = setInterval(() => {
      const seconds = (Date.now() - startedAt) / 1000
      setElapsed(seconds)
      if (seconds >= MAX_SECONDS) stopRecording()
    }, 250)
  }

  async function upload() {
    const blob = blobRef.current
    if (!blob) return
    if (!consent) { setError('Please tick the box to agree before you send the video.'); return }
    setError(null)
    setPhase('uploading')
    const mime = blob.type.split(';')[0] || 'video/webm'
    const body = new FormData()
    body.append('video', new File([blob], `verification.${mime.includes('mp4') ? 'mp4' : 'webm'}`, { type: mime }))
    body.append('consent', '1')
    try {
      await api.post('/verification-video', body, { timeout: 120000 })
      discard()
      setChallenge(null)
      onSubmitted()
    } catch (err) {
      const e = apiError(err)
      setError(e.fields.video || e.fields.consent || e.message)
      setPhase('recorded')
    }
  }

  const remaining = open ? (Date.parse(active.expires_at) - now) / 1000 : 0
  const showLive = phase === 'camera' || phase === 'recording'

  return (
    <StepCard number={3} title="Record a short video" done={submitted} locked={!canRecord}>
      {!canRecord ? (
        <p className="text-slate">Verify your email first. Then you can record the video.</p>
      ) : (
        <div className="space-y-4">
          <p className="text-slate">
            The admin needs to see that the person who sent the documents is really there. You will get a one-time sentence to say out loud. The video is about 20 seconds, only the admin can watch it, and it is deleted after the decision.
          </p>

          {error && <Alert kind="error" title="Problem">{error}</Alert>}

          {submitted && phase === 'idle' && (
            <Alert kind="success" title="Video received">Thank you. The admin will review it with your documents.</Alert>
          )}

          {(!open || phase === 'idle') && (
            <div className="flex flex-wrap items-center gap-3">
              {expired && <p role="status" className="text-sm font-semibold text-danger">Your code expired.</p>}
              {!open && (
                <Button variant="gold" onClick={getCode} disabled={busy}>
                  {submitted ? 'Record a new video' : expired ? 'Get a new code' : 'Get my code'}
                </Button>
              )}
              {submitted && !open && <span className="text-sm text-slate">A new video replaces the earlier one.</span>}
            </div>
          )}

          {open && (
            <div className="space-y-4">
              <div className="rounded-lg border-2 border-ink bg-page p-4 text-center">
                <p className="text-sm font-semibold text-slate">Say this sentence out loud:</p>
                <p className="mt-1 text-2xl font-bold tracking-wide">{active.phrase}</p>
                <p className="mt-2 text-sm text-slate">
                  Code valid for <span className="font-semibold text-ink">{formatClock(remaining)}</span>
                </p>
              </div>

              <ul className="list-disc space-y-1 pl-5 text-sm text-slate">
                <li>Show your face clearly, in a bright place.</li>
                <li>Say the whole sentence, slowly.</li>
                <li>Recording stops by itself after {MAX_SECONDS} seconds.</li>
              </ul>

              {showLive && (
                <video ref={attachLive} muted playsInline autoPlay aria-label="Live camera preview" className="w-full max-w-md rounded-lg bg-ink" />
              )}
              {phase === 'recorded' && previewUrl && (
                <video src={previewUrl} controls playsInline aria-label="Your recorded video" className="w-full max-w-md rounded-lg bg-ink" />
              )}
              {phase === 'recording' && (
                <p role="status" className="text-sm font-semibold text-danger">● Recording {formatClock(elapsed)} / {formatClock(MAX_SECONDS)}</p>
              )}

              {phase === 'recorded' && (
                <Checkbox checked={consent} onChange={(e) => setConsent(e.target.checked)}>
                  I agree that the ONENI admin may watch this video to check my identity, and that it will be deleted after the decision.
                </Checkbox>
              )}

              <div className="flex flex-wrap gap-3">
                {phase === 'idle' && <Button onClick={startCamera}>Start camera</Button>}
                {phase === 'camera' && <Button variant="highlight" onClick={startRecording}>Start recording</Button>}
                {phase === 'recording' && <Button variant="danger" onClick={stopRecording}>Stop recording</Button>}
                {phase === 'recorded' && (
                  <>
                    <Button variant="gold" onClick={upload}>Send video</Button>
                    <Button variant="outline" onClick={() => { discard(); startCamera() }}>Record again</Button>
                  </>
                )}
                {phase === 'uploading' && <p role="status" className="text-slate">Sending your video...</p>}
                {(phase === 'camera' || phase === 'recorded') && <Button variant="outline" onClick={discard}>Cancel</Button>}
              </div>
            </div>
          )}
        </div>
      )}
    </StepCard>
  )
}
