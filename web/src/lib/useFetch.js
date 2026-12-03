import { useEffect, useState } from 'react'
import { api, apiError } from './api.js'

// GET a path and report { state: 'loading' | 'ok' | 'error', data, message }.
export default function useFetch(path) {
  const [result, setResult] = useState({ path: null })

  useEffect(() => {
    const controller = new AbortController()
    api
      .get(path, { signal: controller.signal })
      .then(({ data }) => setResult({ path, state: 'ok', data }))
      .catch((err) => {
        if (err.code !== 'ERR_CANCELED') setResult({ path, state: 'error', message: apiError(err).message })
      })
    return () => controller.abort()
  }, [path])

  return result.path === path ? result : { state: 'loading' }
}
