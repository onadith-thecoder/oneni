import { useEffect, useState } from 'react'
import { api, apiError } from './api.js'

// GET a path and report { state: 'loading' | 'ok' | 'error', data, message }.
// Change `reloadKey` to fetch the same path again; the earlier data stays on screen while it reloads.
export default function useFetch(path, reloadKey = 0) {
  const key = `${path}|${reloadKey}`
  const [result, setResult] = useState({ path: null, key: null })

  useEffect(() => {
    const controller = new AbortController()
    api
      .get(path, { signal: controller.signal })
      .then(({ data }) => setResult({ path, key, state: 'ok', data }))
      .catch((err) => {
        if (err.code !== 'ERR_CANCELED') setResult({ path, key, state: 'error', message: apiError(err).message })
      })
    return () => controller.abort()
  }, [path, key])

  if (result.key === key) return result
  if (result.path === path && result.state === 'ok') return result
  return { state: 'loading' }
}
