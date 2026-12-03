import { Link } from 'react-router-dom'
import useAuth from '../context/useAuth.js'
import useFetch from '../lib/useFetch.js'
import { asList } from '../lib/format.js'
import Alert from '../components/ui/Alert.jsx'
import Card from '../components/ui/Card.jsx'
import ButtonLink from '../components/ui/ButtonLink.jsx'
import NewsCard from '../components/NewsCard.jsx'
import ReviewCard from '../components/ReviewCard.jsx'

const steps = [
  ['1', 'Join a room', 'Your supervisor creates a research room. You join with the room code once your account is approved.'],
  ['2', 'Share your research', 'Post your idea with images and an abstract. Edits are reviewed by your supervisor before they go live.'],
  ['3', 'Get feedback', 'Classmates comment, like and your supervisor rates your work, so you learn what to improve.'],
  ['4', 'Be seen', 'The best posts are shared to the public dashboard. Industry experts can ask your supervisor to introduce you.'],
]

const features = [
  ['Supervisor-led rooms', 'Private rooms for each class or batch, owned by one verified supervisor.'],
  ['Versioned posts', 'Every edit becomes a new version that the supervisor approves, so work is never lost.'],
  ['Feedback and ratings', 'Comments, likes and a 0 to 10 rating from the supervisor.'],
  ['Monthly top 10', 'Each room publishes its best posts of the month.'],
  ['Public dashboard', 'Excellent work reaches students, supervisors and industry experts.'],
  ['Safe introductions', 'Experts contact the supervisor first. Emails stay hidden until the supervisor agrees.'],
  ['Room resources and chat', 'Share notes, links and files, and talk inside the room.'],
  ['Privacy by design', 'Verified accounts, consent you control, and the right to download or delete your data.'],
]

function Stat({ value, label }) {
  return (
    <Card className="text-center">
      <p className="text-3xl font-extrabold text-ink">{value}</p>
      <p className="mt-1 text-sm text-slate">{label}</p>
    </Card>
  )
}

export default function Home() {
  const { user } = useAuth()
  const landing = useFetch('/public/landing')
  const data = landing.state === 'ok' ? landing.data : null
  const stats = data?.stats
  const news = asList(data?.news, 'news').slice(0, 3)
  const reviews = asList(data?.reviews, 'reviews').slice(0, 6)

  return (
    <div className="space-y-14">
      <section className="rounded-2xl bg-ink px-6 py-12 text-white sm:px-10">
        <p className="text-sm font-semibold text-teal">Think | Research | Grow</p>
        <h1 className="mt-2 max-w-2xl text-3xl font-extrabold leading-tight sm:text-4xl">
          Share your research. Learn with a supervisor who guides you.
        </h1>
        <p className="mt-3 max-w-2xl text-white/80">
          ONENI helps school students and university freshers build real research skills in safe, supervisor-led rooms.
        </p>
        <div className="mt-6 flex flex-wrap gap-3">
          {user ? (
            <ButtonLink to="/app" variant="gold">Go to my area</ButtonLink>
          ) : (
            <>
              <ButtonLink to="/register" variant="gold">Create an account</ButtonLink>
              <ButtonLink to="/login" variant="outline">Log in</ButtonLink>
            </>
          )}
          <ButtonLink to="/about" variant="outline">Learn more</ButtonLink>
        </div>
      </section>

      {landing.state === 'error' && (
        <Alert kind="warning" title="Live numbers unavailable">{landing.message}</Alert>
      )}

      <section aria-labelledby="how">
        <h2 id="how" className="text-2xl font-bold">How ONENI works</h2>
        <ol className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {steps.map(([n, title, text]) => (
            <li key={n}>
              <Card className="h-full">
                <span className="flex h-9 w-9 items-center justify-center rounded-full bg-teal font-bold text-ink" aria-hidden="true">{n}</span>
                <h3 className="mt-3 font-bold">{title}</h3>
                <p className="mt-1 text-sm text-slate">{text}</p>
              </Card>
            </li>
          ))}
        </ol>
      </section>

      {stats && (
        <section aria-labelledby="numbers">
          <h2 id="numbers" className="text-2xl font-bold">ONENI in numbers</h2>
          <div className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <Stat value={stats.students} label="Students" />
            <Stat value={stats.supervisors} label="Supervisors" />
            <Stat value={stats.industry_experts} label="Industry experts" />
            <Stat value={stats.posts} label="Research posts" />
            <Stat value={stats.reviews_count > 0 ? `${Number(stats.average_rating).toFixed(1)} / 5` : '-'} label="Average rating" />
          </div>
        </section>
      )}

      <section aria-labelledby="news">
        <div className="flex items-end justify-between gap-3">
          <h2 id="news" className="text-2xl font-bold">News and updates</h2>
          <Link to="/news" className="text-sm font-semibold text-teal-text underline">All news</Link>
        </div>
        {news.length > 0 ? (
          <div className="mt-5 grid gap-4 md:grid-cols-3">{news.map((n) => <NewsCard key={n.id} item={n} />)}</div>
        ) : (
          <p className="mt-4 text-slate">No news yet. Check back soon.</p>
        )}
      </section>

      <section aria-labelledby="reviews">
        <h2 id="reviews" className="text-2xl font-bold">What members say</h2>
        {reviews.length > 0 ? (
          <div className="mt-5 grid gap-4 md:grid-cols-3">{reviews.map((r, i) => <ReviewCard key={r.id ?? i} review={r} />)}</div>
        ) : (
          <p className="mt-4 text-slate">Reviews from approved members will appear here.</p>
        )}
      </section>

      <section aria-labelledby="features">
        <h2 id="features" className="text-2xl font-bold">What you can do on ONENI</h2>
        <ul className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {features.map(([title, text]) => (
            <li key={title}>
              <Card className="h-full">
                <h3 className="font-bold">{title}</h3>
                <p className="mt-1 text-sm text-slate">{text}</p>
              </Card>
            </li>
          ))}
        </ul>
      </section>

      <Card highlight>
        <h2 className="text-xl font-bold">Your data is protected</h2>
        <p className="mt-2 text-slate">
          We collect only what ONENI needs, keep verification files for 30 days, and never use advertising trackers.
          You can read the full policy, download your data or delete your account at any time.
        </p>
        <Link to="/privacy" className="mt-3 inline-block font-semibold text-violet-text underline">Read the Privacy Policy</Link>
      </Card>
    </div>
  )
}
