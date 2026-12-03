import { Navigate } from 'react-router-dom'
import useAuth from '../context/useAuth.js'
import { homePath } from '../lib/nav.js'

export default function AppHome() {
  const { user } = useAuth()
  return <Navigate to={homePath(user)} replace />
}
