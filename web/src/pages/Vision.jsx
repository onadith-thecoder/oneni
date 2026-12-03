import Card from '../components/ui/Card.jsx'

export default function Vision() {
  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <h1 className="text-3xl font-extrabold">Vision and mission</h1>
      <Card highlight>
        <h2 className="text-xl font-bold">Vision</h2>
        <p className="mt-2">
          A Sri Lanka where every student can learn to think critically, research honestly and share ideas with confidence,
          starting at school.
        </p>
      </Card>
      <Card>
        <h2 className="text-xl font-bold">Mission</h2>
        <ul className="mt-2 list-disc space-y-1 pl-6">
          <li>Give students a safe, supervised place to practise research from their first year.</li>
          <li>Help supervisors guide, review and recognise their students' work in one place.</li>
          <li>Connect promising young researchers with industry through trusted supervisors.</li>
          <li>Protect every user's personal data and treat young people's privacy with extra care.</li>
        </ul>
      </Card>
      <Card>
        <h2 className="text-xl font-bold">Values</h2>
        <ul className="mt-2 list-disc space-y-1 pl-6">
          <li><strong>Guidance first:</strong> learning with a mentor, not alone.</li>
          <li><strong>Honesty:</strong> original work, clear feedback, real credit.</li>
          <li><strong>Safety:</strong> verified people, moderated content, no advertising.</li>
          <li><strong>Privacy:</strong> you control your data.</li>
        </ul>
      </Card>
    </div>
  )
}
