import Button from './ui/Button.jsx'

export default function Pagination({ page, lastPage, onChange }) {
  if (lastPage <= 1) return null
  return (
    <nav aria-label="Pages" className="mt-4 flex items-center justify-between gap-3">
      <Button variant="outline" onClick={() => onChange(page - 1)} disabled={page <= 1}>Previous</Button>
      <span className="text-sm text-slate">Page {page} of {lastPage}</span>
      <Button variant="outline" onClick={() => onChange(page + 1)} disabled={page >= lastPage}>Next</Button>
    </nav>
  )
}
