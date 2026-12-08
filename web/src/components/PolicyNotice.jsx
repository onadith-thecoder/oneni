import { useEffect, useId, useRef, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import useAuth from '../context/useAuth.js'
import { api, apiError } from '../lib/api.js'
import { formatDate } from '../lib/format.js'
import { CHECK_MS, isSnoozed, snooze } from '../lib/policyNotice.js'
import Button from './ui/Button.jsx'

// Tells an approved, logged-in person that the Privacy Policy changed. Asks the server when the page opens,
// when the tab gets focus, and every two minutes, so people who are already working see it too.
export default function PolicyNotice() {
  const { user } = useAuth()
  const { pathname } = useLocation()
  const [status, setStatus] = useState(null)
  const [, rerender] = useState(0)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const ref = useRef(null)
  const titleId = useId()
  const descId = useId()

  const eligible = Boolean(user) && user.account_status === 'approved'
  const update = status?.update
  const show = eligible && status?.needs_notice === true && Boolean(update) && !isSnoozed(update.id) && pathname !== '/privacy'

  useEffect(() => {
    if (!eligible) return undefined
    let stopped = false
    function check() {
      if (document.hidden) return
      api.get('/policy/status')
        .then(({ data }) => { if (!stopped) setStatus(data) })
        .catch(() => { /* a failed check is not worth bothering anyone: it runs again soon */ })
    }
    check()
    const timer = setInterval(check, CHECK_MS)
    window.addEventListener('focus', check)
    document.addEventListener('visibilitychange', check)
    return () => {
      stopped = true
      clearInterval(timer)
      window.removeEventListener('focus', check)
      document.removeEventListener('visibilitychange', check)
    }
  }, [eligible, user?.id])

  useEffect(() => {
    const dialog = ref.current
    if (!dialog) return
    if (show && !dialog.open) dialog.showModal()
    if (!show && dialog.open) dialog.close()
  }, [show])

  function remindLater() {
    if (!update) return
    snooze(update.id)
    setError(null)
    rerender((n) => n + 1)
  }

  async function agree() {
    setBusy(true); setError(null)
    try {
      await api.post('/policy/acknowledge', { update_id: update.id })
      setStatus({ ...status, needs_notice: false })
    } catch (err) {
      setError(apiError(err).message)
    }
    setBusy(false)
  }

  if (!eligible) return null

  return (
    <dialog
      ref={ref}
      aria-labelledby={titleId}
      aria-describedby={descId}
      onClose={() => { if (show) remindLater() }} // Esc counts as "Remind me later"
      className="m-auto w-[min(92vw,34rem)] overflow-hidden rounded-2xl bg-white p-0 text-ink shadow-2xl backdrop:bg-ink/50"
    >
      {show && (
        <>
          <div className="h-1.5 bg-gradient-to-r from-teal via-violet to-pink" aria-hidden="true" />
          <div className="max-h-[85vh] overflow-y-auto p-6 sm:p-8">
            <div className="flex items-start gap-4">
              <span className="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-teal/25" aria-hidden="true">
                <svg viewBox="0 0 24 24" className="h-6 w-6" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
                  <path d="M12 3 5 6v5c0 4.5 2.9 8.2 7 10 4.1-1.8 7-5.5 7-10V6l-7-3Z" />
                  <path d="m9 12 2 2 4-4" />
                </svg>
              </span>
              <div>
                <p className="text-xs font-bold uppercase tracking-wide text-teal-text">Privacy update</p>
                <h2 id={titleId} className="text-xl font-bold">Our Privacy Policy was updated</h2>
                <p className="text-sm text-slate">Updated on {formatDate(update.reviewed)}</p>
              </div>
            </div>

            <p id={descId} className="mt-5 text-sm">
              We changed how ONENI handles personal data. Please read the policy and tell us that you agree. It takes a minute, and it protects you.
            </p>

            {update.summary && (
              <div className="mt-4 rounded-lg border border-slate/15 bg-page p-3 text-sm">
                <p className="font-semibold">What changed</p>
                <p className="mt-1 whitespace-pre-line break-words">{update.summary}</p>
              </div>
            )}

            <Link to="/privacy" target="_blank" rel="noopener" className="mt-4 inline-flex min-h-11 items-center gap-1 font-semibold text-teal-text underline underline-offset-4">
              Privacy Policy <span aria-hidden="true">↗</span><span className="sr-only">(opens in a new tab)</span>
            </Link>

            <p className="mt-3 text-xs text-slate">
              When you press "I agree", ONENI saves the date, time and your device address as proof that you agreed.
              "Remind me later" asks you again the next time you log in.
            </p>

            {error && <p role="alert" className="mt-3 text-sm font-medium text-danger"><span aria-hidden="true">✕ </span>{error}</p>}

            <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
              <Button variant="outline" onClick={remindLater} disabled={busy}>Remind me later</Button>
              <Button variant="gold" onClick={agree} disabled={busy}>{busy ? 'Saving...' : 'I agree'}</Button>
            </div>
          </div>
        </>
      )}
    </dialog>
  )
}
