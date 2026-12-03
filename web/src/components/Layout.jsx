import { NavLink, Outlet } from 'react-router-dom'

const linkClass = ({ isActive }) =>
  `rounded px-2 py-1 text-sm font-medium hover:text-gold ${isActive ? 'text-gold underline underline-offset-4' : 'text-white'}`

export default function Layout() {
  return (
    <div className="flex min-h-screen flex-col">
      <a
        href="#main"
        className="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-gold focus:px-3 focus:py-2 focus:text-ink"
      >
        Skip to content
      </a>

      <header className="bg-ink">
        <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
          <NavLink to="/" className="flex items-baseline gap-2">
            <span className="text-xl font-extrabold tracking-wide text-white">
              <span className="text-gold" aria-hidden="true">★ </span>ONENI
            </span>
            <span className="hidden text-xs text-teal sm:inline">Think | Research | Grow</span>
          </NavLink>
          <nav aria-label="Main" className="flex items-center gap-2">
            <NavLink to="/" end className={linkClass}>Home</NavLink>
            <NavLink to="/design" className={linkClass}>Design</NavLink>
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
