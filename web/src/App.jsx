import { Routes, Route } from 'react-router-dom'
import Layout from './components/Layout.jsx'
import RequireAuth from './components/RequireAuth.jsx'
import RequireRole from './components/RequireRole.jsx'
import { appPages } from './lib/nav.js'
import AppHome from './pages/AppHome.jsx'
import ComingSoon from './pages/ComingSoon.jsx'
import Design from './pages/Design.jsx'
import Home from './pages/Home.jsx'
import Login from './pages/Login.jsx'
import NotFound from './pages/NotFound.jsx'

export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<Home />} />
        <Route path="login" element={<Login />} />
        <Route path="register" element={<ComingSoon title="Create your account" phase="F3" />} />
        <Route path="forgot-password" element={<ComingSoon title="Forgot your password?" phase="F3" />} />
        <Route path="design" element={<Design />} />

        <Route path="app" element={<RequireAuth />}>
          <Route index element={<AppHome />} />
          {appPages.map((p) => (
            <Route
              key={p.path}
              path={p.path}
              element={
                <RequireRole roles={p.roles} approvedOnly={p.approvedOnly}>
                  <ComingSoon title={p.label} phase={p.phase} />
                </RequireRole>
              }
            />
          ))}
        </Route>

        <Route path="*" element={<NotFound />} />
      </Route>
    </Routes>
  )
}
