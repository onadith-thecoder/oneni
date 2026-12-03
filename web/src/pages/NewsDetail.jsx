import { Link, useParams } from 'react-router-dom'
import useFetch from '../lib/useFetch.js'
import { asItem, formatDate } from '../lib/format.js'
import Alert from '../components/ui/Alert.jsx'
import Card from '../components/ui/Card.jsx'

export default function NewsDetail() {
  const { id } = useParams()
  const result = useFetch(`/public/news/${encodeURIComponent(id)}`)
  const item = result.state === 'ok' ? asItem(result.data) : null

  return (
    <div className="mx-auto max-w-3xl space-y-4">
      <Link to="/news" className="text-sm font-semibold text-teal-text underline">Back to all news</Link>
      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="News item not found">{result.message}</Alert>}
      {item && (
        <Card>
          <p className="text-xs font-semibold text-slate">{formatDate(item.published_at ?? item.created_at)}</p>
          <h1 className="mt-1 text-2xl font-extrabold">{item.title}</h1>
          {/* Plain text only: shown as text, never as HTML */}
          <p className="mt-4 whitespace-pre-line leading-relaxed">{item.body}</p>
        </Card>
      )}
    </div>
  )
}
