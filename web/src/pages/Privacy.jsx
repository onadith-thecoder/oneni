import useFetch from '../lib/useFetch.js'
import { formatDate, slugify } from '../lib/format.js'
import Alert from '../components/ui/Alert.jsx'
import Card from '../components/ui/Card.jsx'
import Markdown from '../components/Markdown.jsx'

export default function Privacy() {
  const result = useFetch('/privacy-policy')
  const policy = result.state === 'ok' ? result.data : null
  const headings = policy ? [...policy.markdown.matchAll(/^## (.+)$/gm)].map((m) => m[1].trim()) : []

  return (
    <div className="mx-auto max-w-3xl">
      {result.state === 'loading' && <p role="status" className="text-slate">Loading the policy...</p>}
      {result.state === 'error' && <Alert kind="error" title="Could not load the Privacy Policy">{result.message}</Alert>}
      {policy && (
        <>
          <p className="text-sm text-slate">Version {policy.version} · Last reviewed {formatDate(policy.last_reviewed)}</p>
          <Card className="mt-4">
            <h2 className="font-bold">Contents</h2>
            <ol className="mt-2 grid gap-1 text-sm sm:grid-cols-2">
              {headings.map((h) => (
                <li key={h}><a href={`#${slugify(h)}`} className="font-semibold text-teal-text underline">{h}</a></li>
              ))}
            </ol>
          </Card>
          <article className="mt-6 pb-10"><Markdown>{policy.markdown}</Markdown></article>
        </>
      )}
    </div>
  )
}
