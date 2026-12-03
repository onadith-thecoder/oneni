import { useState } from 'react'
import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import useAuth from '../context/useAuth.js'
import { menuFor } from '../lib/nav.js'
import Button from './ui/Button.jsx'
import ButtonLink from './ui/ButtonLink.jsx'

const linkClass = ({ isActive }) =>
  `rounded px-2 py-1 text-sm font-medium hover:text-gold ${isActive ? 'text-gold underline underline-offset-4' : 'text-white'}`

export default function Layout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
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
            <span className="hidden text-xs text-teal sm:inline">Think | Research | Grow</span>
          </NavLink>

          <button
            type="button"
            className="rounded border border-white/50 px-3 py-1 text-sm text-white md:hidden"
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
            className={`${open ? 'flex' : 'hidden'} w-full flex-col gap-2 md:flex md:w-auto md:flex-row md:flex-wrap md:items-center`}
          >
            {!user && <NavLink to="/" end className={linkClass}>Home</NavLink>}
            {!user && import.meta.env.DEV && <NavLink to="/design" className={linkClass}>Design</NavLink>}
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

      <main id="main" className="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
        <Outlet />
      </main>

      <footer className="bg-ink">
        <div className="mx-auto max-w-6xl px-4 py-6 text-sm text-white/80">
          <p>ONENI, a supervisor-guided research platform. Think | Research | Grow.</p>
          <p className="mt-1">Final-year project, Canterbury Christ Church University (Saegis Campus).</p>
        </div>
      </footer>
    </div>
  )
}
