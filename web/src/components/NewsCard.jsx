import { Link } from 'react-router-dom'
import { formatDate } from '../lib/format.js'
import Card from './ui/Card.jsx'

export default function NewsCard({ item }) {
  return (
    <Card className="flex flex-col">
      <p className="text-xs font-semibold text-slate">{formatDate(item.published_at ?? item.created_at)}</p>
      <h3 className="mt-1 text-lg font-bold">{item.title}</h3>
      {item.summary && <p className="mt-2 flex-1 text-sm text-slate">{item.summary}</p>}
      <Link to={`/news/${item.id}`} className="mt-4 text-sm font-semibold text-teal-text underline">Read more</Link>
    </Card>
  )
}
