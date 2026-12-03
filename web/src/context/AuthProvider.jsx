import { useCallback, useEffect, useMemo, useState } from 'react'
import { api, tokenStore, UNAUTHORIZED_EVENT } from '../lib/api.js'
import { AuthContext } from './auth-context.js'

export default function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  // If a token is saved we must ask the server who it belongs to before showing any page.
  const [loading, setLoading] = useState(() => Boolean(tokenStore.get()))

  useEffect(() => {
    if (!tokenStore.get()) return undefined
    let cancelled = false
    api
      .get('/me')
      .then(({ data }) => { if (!cancelled) setUser(data.user ?? data) })
      .catch(() => { /* a 401 is handled by the api client; other errors leave the user logged out for now */ })
      .finally(() => { if (!cancelled) setLoading(false) })
    return () => { cancelled = true }
  }, [])

  useEffect(() => {
    const onUnauthorized = () => setUser(null)
    window.addEventListener(UNAUTHORIZED_EVENT, onUnauthorized)
    return () => window.removeEventListener(UNAUTHORIZED_EVENT, onUnauthorized)
  }, [])

  // Used by login now and by registration later: both return { user, token }.
  const signIn = useCallback((token, nextUser) => {
    tokenStore.set(token)
    setUser(nextUser)
  }, [])

  const login = useCallback(async (email, password) => {
    const { data } = await api.post('/login', { email, password })
    signIn(data.token, data.user)
    return data.user
  }, [signIn])

  const logout = useCallback(async () => {
    try {
      await api.post('/logout')
    } catch { /* even if the server cannot be reached, forget the token here */ }
    tokenStore.clear()
    setUser(null)
  }, [])

  const refresh = useCallback(async () => {
    const { data } = await api.get('/me')
    setUser(data.user ?? data)
  }, [])

  const value = useMemo(
    () => ({ user, loading, login, signIn, logout, refresh }),
    [user, loading, login, signIn, logout, refresh],
  )
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
