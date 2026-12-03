import Card from '../components/ui/Card.jsx'

const built = [
  'REST API with Laravel and MySQL, tested with an automated test suite',
  'Verified accounts: documents, a short video and admin approval',
  'Research rooms, versioned posts, comments, likes and ratings',
  'Public dashboard, industry contact requests and a monthly top 10',
  'Privacy features: consent records, guardian consent, data export and account erasure',
  'This React and Tailwind front end',
]

export default function Developer() {
  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <h1 className="text-3xl font-extrabold">The developer</h1>
      <Card>
        <h2 className="text-xl font-bold">Venuka Onadith</h2>
        <p className="mt-2">
          Final-year student of B.Eng (Hons) Software Engineering at Canterbury Christ Church University, Saegis Campus, Sri Lanka.
          ONENI is the final-year project, supervised by Mr. Udaya Perera.
        </p>
      </Card>
      <Card>
        <h2 className="text-xl font-bold">What was built</h2>
        <ul className="mt-2 list-disc space-y-1 pl-6">
          {built.map((b) => <li key={b}>{b}</li>)}
        </ul>
      </Card>
      <Card>
        <h2 className="text-xl font-bold">Technology</h2>
        <p className="mt-2">Laravel, Sanctum, MySQL, React, Vite, Tailwind CSS, Postman, Git and GitHub.</p>
      </Card>
    </div>
  )
}
