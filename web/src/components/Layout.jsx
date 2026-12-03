import { useState } from 'react'
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import useAuth from '../context/useAuth.js'
import { menuFor } from '../lib/nav.js'
import Button from './ui/Button.jsx'
import ButtonLink from './ui/ButtonLink.jsx'
import Marquee from './Marquee.jsx'

const linkClass = ({ isActive }) =>
  `rounded px-2 py-1 text-sm font-medium hover:text-gold ${isActive ? 'text-gold underline underline-offset-4' : 'text-white'}`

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
  const items = user ? menuFor(user) : []

  async function handleLogout() {
    await logout()
    navigate('/')
  }

  return (
    <div className="flex min-h-screen flex-col">
      <a
        href="#main"
        className="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-gold focus:px-3 focus:py-2 focus:text-ink"
      >
        Skip to content
      </a>

      <header className="bg-ink">
        <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
          <NavLink to="/" className="flex items-baseline gap-2">
            <span className="text-xl font-extrabold tracking-wide text-white">
              <span className="text-gold" aria-hidden="true">★ </span>ONENI
            </span>
            <span className="hidden text-xs text-teal xl:inline">Think | Research | Grow</span>
          </NavLink>

          <button
            type="button"
            className="rounded border border-white/50 px-3 py-1 text-sm text-white lg:hidden"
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
                <span className="text-sm text-white/80">{user.display_name}</span>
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
        <Outlet />
      </main>

      <footer className="bg-ink">
        <div className="mx-auto max-w-6xl px-4 py-6 text-center text-sm text-white/80">
          <nav aria-label="Footer" className="flex flex-wrap justify-center gap-x-5 gap-y-2">
            <Link to="/privacy" className="font-semibold text-white underline hover:text-gold">Privacy Policy</Link>
            {import.meta.env.DEV && <Link to="/design" className="underline hover:text-gold">Design (dev only)</Link>}
          </nav>
          <p className="mt-4">ONENI, a supervisor-guided research platform. Think | Research | Grow.</p>
          <p className="mt-1">Final-year project, Canterbury Christ Church University (Saegis Campus).</p>
        </div>
      </footer>
    </div>
  )
}
