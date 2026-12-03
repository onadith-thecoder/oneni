import { Link } from 'react-router-dom'
import Card from '../components/ui/Card.jsx'

export default function NotFound() {
  return (
    <Card className="mx-auto max-w-lg text-center">
      <h1 className="text-2xl font-bold">Page not found</h1>
      <p className="mt-2 text-slate">The page you are looking for does not exist.</p>
      <Link to="/" className="mt-4 inline-block font-semibold text-teal-text underline">Back to the home page</Link>
    </Card>
  )
}
