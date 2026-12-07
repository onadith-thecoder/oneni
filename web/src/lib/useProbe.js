import { useEffect, useState } from 'react'
import { api, apiError } from './api.js'

// Like useFetch, but a 404 is a normal answer ("not there"), not an error.
// Returns { state: 'loading' | 'found' | 'missing' | 'error', data, message }.
export default function useProbe(path, reloadKey = 0) {
  const key = `${path}|${reloadKey}`
  const [result, setResult] = useState({ key: null })

  useEffect(() => {
    const controller = new AbortController()
    api
      .get(path, { signal: controller.signal })
      .then(({ data }) => setResult({ key, state: 'found', data }))
      .catch((err) => {
        if (err.code === 'ERR_CANCELED') return
        const e = apiError(err)
        setResult({ key, state: e.status === 404 ? 'missing' : 'error', message: e.message })
      })
    return () => controller.abort()
  }, [path, key])

  return result.key === key ? result : { state: 'loading' }
}
