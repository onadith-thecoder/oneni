import Card from '../components/ui/Card.jsx'
import Button from '../components/ui/Button.jsx'
import Alert from '../components/ui/Alert.jsx'

const swatches = [
  { name: 'ink', hex: '#1B2232', cls: 'bg-ink', use: 'Text, header, footer, buttons' },
  { name: 'slate', hex: '#3A4559', cls: 'bg-slate', use: 'Secondary text, borders' },
  { name: 'page', hex: '#F7F8FA', cls: 'bg-page border border-slate/20', use: 'Page background' },
  { name: 'teal', hex: '#4CC2B8', cls: 'bg-teal', use: 'Fill with ink text' },
  { name: 'gold', hex: '#DDA640', cls: 'bg-gold', use: 'Fill with ink text, star' },
  { name: 'pink', hex: '#FF3D9A', cls: 'bg-pink', use: 'Highlight: attention' },
  { name: 'violet', hex: '#8B5CF6', cls: 'bg-violet', use: 'Highlight: hover, key cards' },
  { name: 'teal-text', hex: '#16706A', cls: 'bg-teal-text', use: 'Teal text on light' },
  { name: 'violet-text', hex: '#6D3FD9', cls: 'bg-violet-text', use: 'Violet text/buttons' },
  { name: 'pink-text', hex: '#C2105F', cls: 'bg-pink-text', use: 'Pink text on light' },
  { name: 'danger', hex: '#C62828', cls: 'bg-danger', use: 'Errors only' },
]

const contrast = [
  ['ink on page', '14.95:1'], ['slate on page', '9.08:1'], ['ink on teal', '7.35:1'], ['ink on gold', '7.27:1'],
  ['white on violet-text', '6.24:1'], ['white on pink-text', '5.94:1'], ['white on danger', '5.62:1'],
  ['teal-text on page', '5.55:1'], ['pink-text on page', '5.59:1'], ['violet-text on page', '5.88:1'],
  ['gold on ink', '7.27:1'], ['pink on ink', '4.83:1'],
]

export default function Design() {
  return (
    <div className="space-y-8">
      <h1 className="text-2xl font-bold">Design tokens</h1>

      <Card>
        <h2 className="text-lg font-bold">Colours</h2>
        <ul className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {swatches.map((s) => (
            <li key={s.name} className="flex items-center gap-3">
              <span className={`h-12 w-12 shrink-0 rounded-lg ${s.cls}`} aria-hidden="true" />
              <span className="text-sm">
                <strong>{s.name}</strong> <span className="text-slate">{s.hex}</span>
                <br />
                <span className="text-slate">{s.use}</span>
              </span>
            </li>
          ))}
        </ul>
      </Card>

      <Card>
        <h2 className="text-lg font-bold">Buttons</h2>
        <div className="mt-4 flex flex-wrap gap-3">
          <Button>Primary</Button>
          <Button variant="accent">Accent</Button>
          <Button variant="gold">Gold</Button>
          <Button variant="outline">Outline</Button>
          <Button variant="highlight">Highlight</Button>
          <Button variant="danger">Danger</Button>
          <Button disabled>Disabled</Button>
        </div>
      </Card>

      <Card>
        <h2 className="text-lg font-bold">Messages</h2>
        <div className="mt-4 space-y-3">
          <Alert kind="info">Plain information.</Alert>
          <Alert kind="success">Your changes were saved.</Alert>
          <Alert kind="warning">Check this before you continue.</Alert>
          <Alert kind="error">Something went wrong.</Alert>
          <Alert kind="attention">Pay attention to this one.</Alert>
        </div>
      </Card>

      <Card highlight>
        <h2 className="text-lg font-bold">Highlight card</h2>
        <p className="mt-1 text-slate">Used sparingly for important content, with one highlight colour at a time.</p>
      </Card>

      <Card>
        <h2 className="text-lg font-bold">Contrast (WCAG 2.2, minimum 4.5:1 for normal text)</h2>
        <table className="mt-4 w-full text-left text-sm">
          <thead>
            <tr className="border-b border-slate/20"><th className="py-2">Pair</th><th className="py-2">Ratio</th></tr>
          </thead>
          <tbody>
            {contrast.map(([pair, ratio]) => (
              <tr key={pair} className="border-b border-slate/10"><td className="py-2">{pair}</td><td className="py-2">{ratio}</td></tr>
            ))}
          </tbody>
        </table>
      </Card>
    </div>
  )
}
