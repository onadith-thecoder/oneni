import Card from '../components/ui/Card.jsx'

export default function About() {
  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <h1 className="text-3xl font-extrabold">About ONENI</h1>
      <p className="text-lg text-slate">
        ONENI is a supervisor-guided web application that helps school students and university freshers build research skills.
      </p>

      <Card>
        <h2 className="text-xl font-bold">The problem</h2>
        <p className="mt-2">
          Many students leave school and start university without ever having written a research proposal, given or received
          feedback on research, or presented an idea to people who can help. Good research habits are learned by doing, with a
          guide, but most students have no safe place to practise.
        </p>
      </Card>

      <Card>
        <h2 className="text-xl font-bold">Our approach</h2>
        <ul className="mt-2 list-disc space-y-1 pl-6">
          <li>A <strong>verified supervisor</strong> owns every research room, so students learn under guidance.</li>
          <li>Students share their ideas as <strong>posts</strong>, and every edit becomes a new version the supervisor approves.</li>
          <li>Classmates and supervisors give <strong>feedback</strong>, and the best work is shown on a <strong>public dashboard</strong>.</li>
          <li>Industry experts reach students only <strong>through the supervisor</strong>, never directly.</li>
          <li>Accounts are checked with documents and a short video, and personal data is protected by design.</li>
        </ul>
      </Card>

      <Card>
        <h2 className="text-xl font-bold">The name</h2>
        <p className="mt-2">
          ONENI joins the letter <strong>O</strong> from the developer's family name with <strong>නැණ</strong> (<em>neṇa</em>),
          the Sinhala word for knowledge and wisdom. Our promise is three words: <strong>Think | Research | Grow</strong>.
        </p>
      </Card>
    </div>
  )
}
