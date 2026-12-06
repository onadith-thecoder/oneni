import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import useFetch from '../../lib/useFetch.js'
import { asList, formatDate, roleLabel } from '../../lib/format.js'
import AccountDecision from '../../components/admin/AccountDecision.jsx'
import DocumentRow from '../../components/admin/DocumentRow.jsx'
import StatusBadge from '../../components/admin/StatusBadge.jsx'
import VideoPanel from '../../components/admin/VideoPanel.jsx'
import Alert from '../../components/ui/Alert.jsx'
import Card from '../../components/ui/Card.jsx'

// A key makes the whole screen start fresh when the admin moves to the next applicant.
export default function ReviewApplicant() {
  const { userId } = useParams()
  return <Applicant key={userId} userId={userId} />
}

function Applicant({ userId }) {
  const [reload, setReload] = useState(0)
  const result = useFetch(`/admin/users/${userId}`, reload)
  const queue = useFetch('/admin/verifications?per_page=50', reload)
  const refresh = () => setReload((n) => n + 1)

  if (result.state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (result.state === 'error') {
    return (
      <div className="mx-auto max-w-3xl space-y-3">
        <Alert kind="error" title="Could not load this applicant">{result.message}</Alert>
        <Link to="/app/admin/verifications" className="font-semibold text-teal-text underline">Back to the queue</Link>
      </div>
    )
  }

  const user = result.data.user
  const documents = asList(user.documents ?? [], 'documents')
  const waiting = queue.state === 'ok' ? asList(queue.data, 'users').filter((u) => String(u.id) !== String(user.id)) : []
  const next = waiting[0]

  return (
    <div className="mx-auto max-w-6xl space-y-6">
      <Link to="/app/admin/verifications" className="text-sm font-semibold text-teal-text underline">Back to the queue</Link>

      <Card>
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h1 className="text-2xl font-bold">{user.display_name}</h1>
            <p className="text-slate">{user.email}</p>
            <p className="mt-1 text-sm text-slate">
              {[roleLabel(user.role), user.institution_name, user.institution_type].filter(Boolean).join(' · ')}
            </p>
            <p className="text-xs text-slate">Registered {formatDate(user.created_at)} · Email {user.email_verified ? 'verified' : 'not verified'}</p>
          </div>
          <StatusBadge status={user.account_status} />
        </div>
        {user.rejection_reason && <p className="mt-3 text-sm"><span className="font-semibold">Reason given:</span> {user.rejection_reason}</p>}
      </Card>

      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <h2 className="text-lg font-bold">Documents</h2>
          {documents.length === 0 ? (
            <div className="mt-3"><Alert kind="warning" title="No documents">This person has not uploaded any document.</Alert></div>
          ) : (
            <ul className="mt-3 space-y-3" aria-label="Submitted documents">
              {documents.map((d) => <DocumentRow key={d.id} doc={d} />)}
            </ul>
          )}
        </Card>
        <Card className="lg:sticky lg:top-4 lg:self-start">
          <h2 className="text-lg font-bold">Verification video</h2>
          <div className="mt-3"><VideoPanel userId={user.id} /></div>
        </Card>
      </div>

      <Card highlight={user.account_status === 'pending'}>
        <h2 className="text-lg font-bold">Decision</h2>
        {user.account_status === 'pending' ? (
          <div className="mt-3"><AccountDecision user={user} onDecided={refresh} onStale={refresh} /></div>
        ) : (
          <div className="mt-3 space-y-3">
            <Alert kind={user.account_status === 'approved' ? 'success' : 'info'} title={user.account_status === 'approved' ? 'This account is approved' : 'A decision was already made'}>
              {user.account_status === 'approved' ? 'The person was told by email.' : 'The status is shown at the top of this page.'}
            </Alert>
            {next ? (
              <Link to={`/app/admin/verifications/${next.id}`} className="inline-block rounded-lg bg-ink px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate">
                Next applicant: {next.display_name}
              </Link>
            ) : (
              <p className="text-sm text-slate">Nobody else is waiting.</p>
            )}
          </div>
        )}
      </Card>
    </div>
  )
}
