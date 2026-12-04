import axios from 'axios'

const TOKEN_KEY = 'oneni_token'
export const UNAUTHORIZED_EVENT = 'oneni:unauthorized'

// The login token lives in localStorage (see docs/decisions.md for the trade-off).
export const tokenStore = {
  get() {
    try { return localStorage.getItem(TOKEN_KEY) } catch { return null }
  },
  set(token) {
    try { localStorage.setItem(TOKEN_KEY, token) } catch { /* storage blocked: user must log in again */ }
  },
  clear() {
    try { localStorage.removeItem(TOKEN_KEY) } catch { /* storage blocked */ }
  },
}

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: { Accept: 'application/json' },
  timeout: 15000,
})

api.interceptors.request.use((config) => {
  const token = tokenStore.get()
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

// If the server says our token is no longer valid (expired, revoked, user suspended),
// forget it and tell the app so it can send the user to the login page.
api.interceptors.response.use(
  (response) => response,
  (error) => {
    const url = error.config?.url ?? ''
    if (error.response?.status === 401 && tokenStore.get() && url !== '/login') {
      tokenStore.clear()
      window.dispatchEvent(new Event(UNAUTHORIZED_EVENT))
    }
    return Promise.reject(error)
  },
)

// Turns any failed request into { message, fields } that a page can show.
export function apiError(error) {
  if (!error.response) {
    return { message: 'Cannot reach the server. Check your connection and try again.', fields: {}, status: 0, code: null }
  }
  const { status, data } = error.response
  if (status === 429) {
    return { message: 'Too many attempts. Please wait a minute and try again.', fields: {}, status, code: null }
  }
  const fields = {}
  if (status === 422 && data && data.errors) {
    for (const [name, messages] of Object.entries(data.errors)) fields[name] = messages[0]
  }
  return { message: (data && data.message) || 'Something went wrong. Please try again.', fields, status, code: (data && data.code) || null }
}
