import { Suspense, useState } from 'react'
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import useAuth from '../context/useAuth.js'
import { menuFor } from '../lib/nav.js'
import Button from './ui/Button.jsx'
import ButtonLink from './ui/ButtonLink.jsx'
import LogoBadge from './LogoBadge.jsx'
import Marquee from './Marquee.jsx'
import PolicyNotice from './PolicyNotice.jsx'
import SocialLinks from './SocialLinks.jsx'
import StoryDialog from './StoryDialog.jsx'

const linkClass = ({ isActive }) =>
  `rounded-full px-3 py-1.5 text-sm font-semibold transition ${isActive ? 'bg-ink text-white' : 'text-ink hover:bg-teal/25'}`

const stripe = 'bg-gradient-to-r from-teal via-violet via-60% to-gold'

const publicLinks = [
  ['/', 'Home', true],
  ['/about', 'About', false],
  ['/vision', 'Vision and mission', false],
  ['/news', 'News', false],
  ['/developer', 'Developer', false],
  ['/contact', 'Contact', false],
]

export default function Layout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [open, setOpen] = useState(false)
  const [storyOpen, setStoryOpen] = useState(false)
  const items = user ? menuFor(user) : []

  async function handleLogout() {
    await logout()
    navigate('/')
  }

  return (
    <div className="relative isolate flex min-h-screen flex-col">
      <div aria-hidden="true" className="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
        <div className="blob absolute -left-32 -top-24 h-[26rem] w-[26rem] rounded-full bg-teal/25 blur-3xl" />
        <div className="blob absolute -right-24 top-[22%] h-[28rem] w-[28rem] rounded-full bg-violet/15 blur-3xl [animation-delay:-8s]" />
        <div className="blob absolute -left-20 top-[58%] h-96 w-96 rounded-full bg-pink/10 blur-3xl [animation-delay:-14s]" />
        <div className="blob absolute -right-16 bottom-10 h-96 w-96 rounded-full bg-gold/20 blur-3xl [animation-delay:-4s]" />
      </div>
      <a
        href="#main"
        className="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-gold focus:px-3 focus:py-2 focus:text-ink"
      >
        Skip to content
      </a>

      <header className="sticky top-0 z-40 bg-gradient-to-r from-white/95 via-teal/10 to-violet/15 shadow-sm backdrop-blur">
        <div className={`h-1 ${stripe}`} aria-hidden="true" />
        <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-2">
          <LogoBadge />

          <button
            type="button"
            className="rounded-lg border border-slate px-3 py-1.5 text-sm font-semibold text-ink lg:hidden"
            aria-expanded={open}
            aria-controls="main-nav"
            onClick={() => setOpen((o) => !o)}
          >
            Menu
          </button>

          <nav
            id="main-nav"
            aria-label="Main"
            onClick={() => setOpen(false)}
            className={`${open ? 'flex' : 'hidden'} w-full flex-col gap-2 lg:flex lg:w-auto lg:flex-row lg:flex-wrap lg:items-center`}
          >
            {!user && publicLinks.map(([to, label, end]) => (
              <NavLink key={to} to={to} end={end} className={linkClass}>{label}</NavLink>
            ))}
            {items.map((p) => (
              <NavLink key={p.path} to={`/app/${p.path}`} className={linkClass}>{p.label}</NavLink>
            ))}

            {user ? (
              <>
                <span className="px-1 text-sm font-semibold text-slate">{user.display_name}</span>
                <Button variant="outline" onClick={handleLogout}>Log out</Button>
              </>
            ) : (
              <>
                <ButtonLink to="/login" variant="outline">Log in</ButtonLink>
                <ButtonLink to="/register" variant="gold">Create account</ButtonLink>
              </>
            )}
          </nav>
        </div>
      </header>

      {location.pathname === '/' && <Marquee />}

      <main id="main" className="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
        {/* Each page is loaded the first time it is opened, so the first visit downloads less. */}
        <Suspense fallback={<p role="status" className="py-10 text-center text-slate">Loading...</p>}>
          <Outlet />
        </Suspense>
      </main>

      <footer className="mt-8 bg-ink text-white">
        <div className={`h-1 ${stripe}`} aria-hidden="true" />
        <div className="mx-auto max-w-6xl px-4 py-8 text-center">
          <nav aria-label="Footer" className="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm">
            <Link to="/privacy" className="font-semibold underline underline-offset-4 hover:text-gold">Privacy Policy</Link>
            <button type="button" onClick={() => setStoryOpen(true)} className="font-semibold underline underline-offset-4 hover:text-gold">Story</button>
          </nav>
          <p className="mt-5 text-sm text-white/85">Designed &amp; Developed by <span className="font-semibold text-gold">Onadith-thecoder</span></p>
          <div className="mt-4"><SocialLinks /></div>
        </div>
      </footer>
      <StoryDialog open={storyOpen} onClose={() => setStoryOpen(false)} />
      <PolicyNotice />
    </div>
  )
}
