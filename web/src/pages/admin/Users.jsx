import { useState } from 'react'
import { Link } from 'react-router-dom'
import useAuth from '../../context/useAuth.js'
import useFetch from '../../lib/useFetch.js'
import { api, apiError } from '../../lib/api.js'
import { queryString } from '../../lib/admin.js'
import { asList, formatDate, roleLabel } from '../../lib/format.js'
import { pageInfo } from '../../lib/rooms.js'
import StatusBadge from '../../components/admin/StatusBadge.jsx'
import SuspendDialog from '../../components/admin/SuspendDialog.jsx'
import Pagination from '../../components/Pagination.jsx'
import Alert from '../../components/ui/Alert.jsx'
import Button from '../../components/ui/Button.jsx'
import ConfirmButton from '../../components/ui/ConfirmButton.jsx'
import Input from '../../components/ui/Input.jsx'
import Select from '../../components/ui/Select.jsx'

export default function Users() {
  const { user: me } = useAuth()
  const [draft, setDraft] = useState({ role: '', status: '', q: '' })
  const [filters, setFilters] = useState({ role: '', status: '', q: '' })
  const [page, setPage] = useState(1)
  const [reload, setReload] = useState(0)
  const [suspending, setSuspending] = useState(null)
  const [notice, setNotice] = useState(null)
  const [error, setError] = useState(null)
  const [busyId, setBusyId] = useState(null)
  const result = useFetch(`/admin/users${queryString({ ...filters, page })}`, reload)

  function search(event) {
    event.preventDefault()
    setFilters({ ...draft, q: draft.q.trim() }); setPage(1)
  }

  async function unsuspend(person) {
    setBusyId(person.id); setError(null); setNotice(null)
    try {
      await api.post(`/admin/users/${person.id}/unsuspend`)
      setNotice(`${person.display_name} can log in again.`)
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusyId(null); setReload((n) => n + 1)
  }

  const users = result.state === 'ok' ? asList(result.data, 'users') : []
  const info = result.state === 'ok' ? pageInfo(result.data) : { page, lastPage: 1 }

  return (
    <div className="mx-auto max-w-6xl space-y-6">
      <h1 className="text-2xl font-bold">Users</h1>

      <form onSubmit={search} className="grid gap-3 rounded-xl border border-slate/15 bg-white p-4 sm:grid-cols-[1fr_1fr_2fr_auto] sm:items-end" role="search" aria-label="Find users">
        <Select label="Role" value={draft.role} onChange={(e) => setDraft({ ...draft, role: e.target.value })}>
          <option value="">All roles</option>
          <option value="student">Student</option>
          <option value="supervisor">Supervisor</option>
          <option value="industry_expert">Industry expert</option>
          <option value="admin">Admin</option>
        </Select>
        <Select label="Status" value={draft.status} onChange={(e) => setDraft({ ...draft, status: e.target.value })}>
          <option value="">All statuses</option>
          <option value="pending">Waiting</option>
          <option value="approved">Approved</option>
          <option value="rejected">Rejected</option>
          <option value="suspended">Suspended</option>
        </Select>
        <Input label="Name or email" value={draft.q} onChange={(e) => setDraft({ ...draft, q: e.target.value })} maxLength={100} />
        <Button type="submit" variant="primary">Search</Button>
      </form>

      {notice && <Alert kind="success" title="Done">{notice}</Alert>}
      {error && <Alert kind="error" title="Could not do that">{error}</Alert>}
      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load the users">{result.message}</Alert>}
      {result.state === 'ok' && users.length === 0 && <Alert kind="info" title="No users found">Try other filters.</Alert>}

      {users.length > 0 && (
        <div className="overflow-x-auto rounded-xl border border-slate/15 bg-white">
          <table className="w-full min-w-[44rem] text-left text-sm">
            <caption className="sr-only">Users, newest first</caption>
            <thead className="bg-page text-slate">
              <tr>
                <th scope="col" className="px-4 py-3 font-semibold">Person</th>
                <th scope="col" className="px-4 py-3 font-semibold">Role</th>
                <th scope="col" className="px-4 py-3 font-semibold">Status</th>
                <th scope="col" className="px-4 py-3 font-semibold">Joined</th>
                <th scope="col" className="px-4 py-3 font-semibold">Action</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate/15">
              {users.map((u) => {
                const locked = u.role === 'admin' || u.id === me.id
                return (
                  <tr key={u.id}>
                    <td className="px-4 py-3">
                      <p className="font-semibold">{u.display_name}</p>
                      <p className="text-slate">{u.email}</p>
                      {u.institution_name && <p className="text-xs text-slate">{u.institution_name}</p>}
                    </td>
                    <td className="px-4 py-3">{roleLabel(u.role)}</td>
                    <td className="px-4 py-3">
                      <StatusBadge status={u.account_status} />
                      {!u.email_verified && <p className="mt-1 text-xs text-slate">Email not verified</p>}
                    </td>
                    <td className="px-4 py-3">{formatDate(u.created_at)}</td>
                    <td className="px-4 py-3">
                      {u.account_status === 'pending' && u.email_verified && (
                        <Link to={`/app/admin/verifications/${u.id}`} className="font-semibold text-teal-text underline">Review<span className="sr-only"> {u.display_name}</span></Link>
                      )}
                      {!locked && u.account_status === 'approved' && (
                        <Button variant="outline" onClick={() => { setNotice(null); setError(null); setSuspending(u) }}>Suspend<span className="sr-only"> {u.display_name}</span></Button>
                      )}
                      {!locked && u.account_status === 'suspended' && (
                        <ConfirmButton label="Unsuspend" question="Let them log in again?" confirmLabel="Yes, unsuspend" busy={busyId === u.id} onConfirm={() => unsuspend(u)} />
                      )}
                      {locked && <span className="text-xs text-slate">{u.id === me.id ? 'This is you' : 'Admin account'}</span>}
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        </div>
      )}
      <Pagination page={info.page} lastPage={info.lastPage} onChange={setPage} />

      <SuspendDialog
        person={suspending}
        onClose={() => setSuspending(null)}
        onDone={(person) => { setSuspending(null); setNotice(`${person.display_name} was suspended and logged out.`); setReload((n) => n + 1) }}
      />
    </div>
  )
}
