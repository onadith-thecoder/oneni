import { roleLabel } from '../lib/format.js'
import Card from './ui/Card.jsx'
import Stars from './Stars.jsx'

export default function ReviewCard({ review }) {
  const name = review.display_name ?? review.user?.display_name ?? 'ONENI member'
  const role = roleLabel(review.role ?? review.user?.role)
  return (
    <Card>
      <Stars value={review.rating} />
      <p className="mt-2 text-sm leading-relaxed">{review.body}</p>
      <p className="mt-3 text-sm font-semibold">
        {name}{role && <span className="font-normal text-slate">, {role}</span>}
      </p>
    </Card>
  )
}
