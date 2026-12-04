import { useState } from 'react'
import useAuth from '../context/useAuth.js'
import useFetch from '../lib/useFetch.js'
import { documentsComplete, readRequirements } from '../lib/verification.js'
import { homePath } from '../lib/nav.js'
import { apiError } from '../lib/api.js'
import Alert from '../components/ui/Alert.jsx'
import Button from '../components/ui/Button.jsx'
import ButtonLink from '../components/ui/ButtonLink.jsx'
import Card from '../components/ui/Card.jsx'
import DocumentsStep from '../components/status/DocumentsStep.jsx'
import EmailStep from '../components/status/EmailStep.jsx'
import VideoStep from '../components/status/VideoStep.jsx'

export default function AccountStatus() {
  const { user, refresh } = useAuth()
  const [docsTick, setDocsTick] = useState(0)
  const [videoTick, setVideoTick] = useState(0)
  const [checking, setChecking] = useState(false)
  const [checkError, setCheckError] = useState(null)

  const requirements = useFetch('/documents/requirements')
  const documents = useFetch('/documents', docsTick)
  const video = useFetch('/verification-video', videoTick)

  async function checkAgain() {
    setChecking(true); setCheckError(null)
    try { await refresh() } catch (err) { setCheckError(apiError(err).message) }
    setChecking(false)
  }

  if (user.account_status === 'approved') {
    return (
      <Card className="mx-auto max-w-xl">
        <h1 className="text-2xl font-bold">Account status</h1>
        <div className="mt-4 space-y-4">
          <Alert kind="success" title="Your account is approved">You can now use ONENI.</Alert>
          <ButtonLink to={homePath(user)} variant="gold">Go to my area</ButtonLink>
        </div>
      </Card>
    )
  }

  if (user.account_status === 'suspended') {
    return (
      <Card className="mx-auto max-w-xl">
        <h1 className="text-2xl font-bold">Account status</h1>
        <div className="mt-4">
          <Alert kind="error" title="Your account is suspended">Please contact the administrator if you think this is a mistake.</Alert>
        </div>
      </Card>
    )
  }

  const loaded = requirements.state === 'ok' && documents.state === 'ok'
  const req = readRequirements(requirements.data)
  const docList = documents.state === 'ok' ? (documents.data.documents ?? []) : []
  const docsDone = loaded && documentsComplete(req, docList)
  const videoData = video.state === 'ok' ? (video.data.video ?? null) : null
  const videoDone = Boolean(videoData) && videoData.status !== 'challenged'
  const everythingSent = user.email_verified && docsDone && videoDone
  const rejected = user.account_status === 'rejected'

  return (
    <div className="mx-auto max-w-2xl space-y-5">
      <div>
        <h1 className="text-2xl font-bold">Account status</h1>
        <p className="mt-1 text-slate">Hello {user.display_name || user.first_name}. Three steps, then an admin checks your account.</p>
      </div>

      {rejected && (
        <Alert kind="error" title="Your account was not approved">
          {user.rejection_reason ? <>Reason from the admin: {user.rejection_reason}</> : 'The admin did not give a reason.'}
          {' '}Upload your documents again and record a new video. Your account then goes back to the review queue.
        </Alert>
      )}

      {everythingSent && !rejected && (
        <Alert kind="info" title="Waiting for the admin">
          Everything is sent. You will get an email when the admin has decided.
          <div className="mt-3"><Button variant="outline" onClick={checkAgain} disabled={checking}>{checking ? 'Checking...' : 'Check my status'}</Button></div>
          {checkError && <p className="mt-2 text-danger">{checkError}</p>}
        </Alert>
      )}

      {user.age_declaration === 'under_16' && (
        user.guardian_consented ? (
          <Alert kind="success" title="Your parent or guardian has agreed">The admin can now review your account.</Alert>
        ) : (
          <Alert kind="attention" title="Waiting for your parent or guardian">
            We emailed them a link. The admin can approve your account only after they agree.
          </Alert>
        )
      )}

      <EmailStep user={user} />

      {requirements.state === 'error' || documents.state === 'error' ? (
        <Alert kind="error" title="Could not load your documents">{requirements.message ?? documents.message}</Alert>
      ) : !loaded ? (
        <p role="status" className="text-slate">Loading...</p>
      ) : (
        <DocumentsStep
          requirements={req}
          documents={docList}
          complete={docsDone}
          canUpload={user.account_status === 'pending' || rejected}
          onUploaded={() => { setDocsTick((t) => t + 1); refresh().catch(() => {}) }}
        />
      )}

      {video.state === 'error' ? (
        <Alert kind="error" title="Could not load the video step">{video.message}</Alert>
      ) : video.state === 'loading' ? (
        <p role="status" className="text-slate">Loading...</p>
      ) : (
        <VideoStep
          canRecord={user.email_verified}
          video={videoData}
          onSubmitted={() => setVideoTick((t) => t + 1)}
        />
      )}
    </div>
  )
}
