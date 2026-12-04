// One numbered step of the account check. State is shown with words and a symbol, not colour alone.
export default function StepCard({ number, title, done = false, locked = false, children }) {
  const badge = done ? '✓' : number
  const stateText = done ? 'Done' : locked ? 'Locked' : 'To do'
  return (
    <section aria-labelledby={`step-${number}`} className="rounded-xl border border-slate/15 bg-white p-6 shadow-sm">
      <div className="flex items-center gap-3">
        <span aria-hidden="true" className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold ${done ? 'bg-teal text-ink' : 'bg-ink text-white'}`}>{badge}</span>
        <h2 id={`step-${number}`} className="text-lg font-bold">
          Step {number}: {title}
        </h2>
        <span className={`ml-auto rounded-full border px-2 py-0.5 text-xs font-semibold ${done ? 'border-teal-text text-teal-text' : 'border-slate text-slate'}`}>{stateText}</span>
      </div>
      <div className="mt-4">{children}</div>
    </section>
  )
}
