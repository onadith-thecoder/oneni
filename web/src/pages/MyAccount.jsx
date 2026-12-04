import useAuth from '../context/useAuth.js'
import { roleLabel } from '../lib/format.js'
import ChangePasswordForm from '../components/account/ChangePasswordForm.jsx'
import DataExport from '../components/account/DataExport.jsx'
import DeleteAccount from '../components/account/DeleteAccount.jsx'
import Card from '../components/ui/Card.jsx'
import { Link } from 'react-router-dom'

export default function MyAccount() {
  const { user } = useAuth()
  const rows = [
    ['Name', user.display_name || `${user.first_name ?? ''} ${user.last_name ?? ''}`.trim()],
    ['Email', user.email],
    ['Role', roleLabel(user.role)],
    ['Institution', user.institution_name || '-'],
    ['Account status', user.account_status],
  ]
  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <h1 className="text-2xl font-bold">My account</h1>

      <Card>
        <h2 className="text-lg font-bold">My details</h2>
        <dl className="mt-3 grid grid-cols-[max-content_1fr] gap-x-6 gap-y-2 text-sm">
          {rows.map(([k, v]) => (
            <div key={k} className="contents">
              <dt className="font-semibold text-slate">{k}</dt>
              <dd className="break-words text-ink">{v}</dd>
            </div>
          ))}
        </dl>
        <p className="mt-4 text-sm text-slate">How we use your data is explained in the <Link to="/privacy" className="font-semibold text-teal-text underline">Privacy Policy</Link>.</p>
      </Card>

      <Card>
        <h2 className="text-lg font-bold">Change password</h2>
        <ChangePasswordForm />
      </Card>

      <Card>
        <h2 className="text-lg font-bold">Download my data</h2>
        <DataExport />
      </Card>

      <Card>
        <h2 className="text-lg font-bold text-danger">Delete my account</h2>
        <DeleteAccount role={user.role} />
      </Card>
    </div>
  )
}
