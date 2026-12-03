import { Link, Navigate } from 'react-router-dom'
import useAuth from '../context/useAuth.js'
import { isApproved } from '../lib/nav.js'
import Card from './ui/Card.jsx'

function Forbidden() {
  return (
    <Card className="mx-auto max-w-lg text-center">
      <h1 className="text-2xl font-bold">You do not have access to this page</h1>
      <p className="mt-2 text-slate">This page is for a different type of account.</p>
      <Link to="/app" className="mt-4 inline-block font-semibold text-teal-text underline">Go to my area</Link>
    </Card>
  )
}

// Always used inside <RequireAuth>, so a user exists here.
export default function RequireRole({ roles, approvedOnly = true, children }) {
  const { user } = useAuth()
  if (approvedOnly && !isApproved(user)) return <Navigate to="/app/status" replace />
  if (roles && !roles.includes(user.role)) return <Forbidden />
  return children
}
