export default function PasswordRules({ value }) {
  const rules = [
    ['At least 10 characters', value.length >= 10],
    ['Contains letters', /[A-Za-z]/.test(value)],
    ['Contains numbers', /\d/.test(value)],
  ]
  return (
    <ul className="mt-1 space-y-0.5 text-xs" aria-label="Password rules">
      {rules.map(([text, met]) => (
        <li key={text} className={met ? 'font-semibold text-teal-text' : 'text-slate'}>
          <span aria-hidden="true">{met ? '✓ ' : '○ '}</span>{text}{met && <span className="sr-only"> (done)</span>}
        </li>
      ))}
    </ul>
  )
}
