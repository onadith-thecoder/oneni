import { site } from '../config/site.js'
import Card from '../components/ui/Card.jsx'

export default function Contact() {
  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <h1 className="text-3xl font-extrabold">Contact</h1>
      <Card>
        <h2 className="text-xl font-bold">Questions and support</h2>
        {site.contactEmail ? (
          <p className="mt-2">Email <a className="font-semibold text-teal-text underline" href={`mailto:${site.contactEmail}`}>{site.contactEmail}</a>.</p>
        ) : (
          <p className="mt-2 text-slate">Contact details will be published here before the platform goes live.</p>
        )}
      </Card>
      <Card>
        <h2 className="text-xl font-bold">Privacy requests</h2>
        <p className="mt-2">
          To see, correct, export or delete your data, use <strong>My account</strong> after you log in, or write to us
          {site.privacyEmail ? (
            <> at <a className="font-semibold text-teal-text underline" href={`mailto:${site.privacyEmail}`}>{site.privacyEmail}</a></>
          ) : ' using the contact details above'}.
        </p>
      </Card>
    </div>
  )
}
