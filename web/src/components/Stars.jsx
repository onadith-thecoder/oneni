export default function Stars({ value }) {
  const n = Math.max(0, Math.min(5, Math.round(Number(value) || 0)))
  return (
    <span role="img" aria-label={`${n} out of 5 stars`} className="text-gold">
      {'★'.repeat(n)}<span className="text-slate/30">{'★'.repeat(5 - n)}</span>
    </span>
  )
}
