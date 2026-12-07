import useFetch from '../lib/useFetch.js'
import { asList } from '../lib/format.js'
import Alert from '../components/ui/Alert.jsx'
import NewsCard from '../components/NewsCard.jsx'

export default function News() {
  const result = useFetch('/public/news')
  const items = result.state === 'ok' ? asList(result.data, 'news') : []

  return (
    <div className="space-y-6">
      <h1 className="text-3xl font-extrabold">News and updates</h1>
      {result.state === 'loading' && <p role="status" className="text-slate">Loading...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load the news">{result.message}</Alert>}
      {result.state === 'ok' && items.length === 0 && <p className="text-slate">No news yet. Check back soon.</p>}
      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        {items.map((n) => <NewsCard key={n.id} item={n} heading="h2" />)}
      </div>
    </div>
  )
}
