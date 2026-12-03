export default function Card({ highlight = false, className = '', children }) {
  const edge = highlight ? 'ring-2 ring-violet' : 'border border-slate/15'
  return <div className={`rounded-xl bg-white p-6 shadow-sm ${edge} ${className}`}>{children}</div>
}
