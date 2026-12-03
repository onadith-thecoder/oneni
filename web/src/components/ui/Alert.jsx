// Colour is never the only signal: every alert has a label and a symbol.
const kinds = {
  info: { label: 'Note', symbol: 'i', box: 'border-slate bg-white', tag: 'text-slate' },
  success: { label: 'Done', symbol: '✓', box: 'border-teal-text bg-teal/15', tag: 'text-teal-text' },
  warning: { label: 'Warning', symbol: '!', box: 'border-gold bg-gold/20', tag: 'text-ink' },
  error: { label: 'Error', symbol: '✕', box: 'border-danger bg-danger/5', tag: 'text-danger' },
  attention: { label: 'Important', symbol: '★', box: 'border-pink bg-pink/10', tag: 'text-pink-text' },
}

export default function Alert({ kind = 'info', title, children }) {
  const k = kinds[kind]
  return (
    <div role={kind === 'error' ? 'alert' : 'status'} className={`rounded-lg border-l-4 p-4 ${k.box}`}>
      <p className={`text-sm font-bold ${k.tag}`}>
        <span aria-hidden="true">{k.symbol} </span>
        {title || k.label}
      </p>
      {children && <div className="mt-1 text-sm text-ink">{children}</div>}
    </div>
  )
}
