import Card from '../components/ui/Card.jsx'

export default function ComingSoon({ title, phase }) {
  return (
    <Card className="mx-auto max-w-lg text-center">
      <h1 className="text-2xl font-bold">{title}</h1>
      <p className="mt-2 text-slate">This screen is built in phase {phase}.</p>
    </Card>
  )
}
