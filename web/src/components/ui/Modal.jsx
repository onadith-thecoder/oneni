import { useEffect, useId, useRef } from 'react'

// Uses the browser's own modal dialog: it traps keyboard focus, closes with Esc and blocks the page behind it.
export default function Modal({ open, onClose, title, children }) {
  const ref = useRef(null)
  const titleId = useId()

  useEffect(() => {
    const dialog = ref.current
    if (!dialog) return
    if (open && !dialog.open) dialog.showModal()
    if (!open && dialog.open) dialog.close()
  }, [open])

  return (
    <dialog
      ref={ref}
      aria-labelledby={titleId}
      onClose={onClose}
      className="m-auto w-[min(92vw,36rem)] rounded-xl bg-white p-0 text-ink shadow-xl backdrop:bg-ink/60"
    >
      {open && (
        <div className="max-h-[85vh] overflow-y-auto p-6">
          <h2 id={titleId} className="text-xl font-bold">{title}</h2>
          {children}
        </div>
      )}
    </dialog>
  )
}
