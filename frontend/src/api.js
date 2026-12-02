// Klien API untuk backend PHP native (backend/api.php).
// - development : Vite mem-proxy /api.php ke PHP (lihat vite.config.js)
// - production  : SPA berada di backend/spa/, jadi ../api.php menunjuk backend/api.php
const API_BASE = (import.meta.env.VITE_API_BASE || '../api.php').replace(/\/$/, '')

let csrfToken = ''

export function setCsrfToken(token) {
  csrfToken = token || ''
}

export function apiUrl(path) {
  if (/^https?:\/\//.test(path)) return path
  const [routePart, queryString = ''] = String(path).split('?')
  // Dukung pemanggilan lama yang masih memakai prefix /api.
  const normalizedRoute = routePart.replace(/^\/api(?=\/|$)/, '') || '/'
  const params = new URLSearchParams(queryString)
  params.set('route', normalizedRoute)
  const separator = API_BASE.includes('?') ? '&' : '?'
  return `${API_BASE}${separator}${params.toString()}`
}

export class ApiError extends Error {
  constructor(message, status, payload) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.payload = payload
  }
}

export async function api(path, { method = 'GET', body, headers = {}, signal } = {}) {
  const opts = {
    method,
    credentials: 'include',
    signal,
    headers: { Accept: 'application/json', ...headers },
  }

  if (body instanceof FormData) {
    opts.body = body
  } else if (body !== undefined) {
    opts.headers['Content-Type'] = 'application/json'
    opts.body = JSON.stringify(body)
  }

  if (csrfToken && method !== 'GET') {
    opts.headers['X-CSRF-Token'] = csrfToken
  }

  let res
  try {
    res = await fetch(apiUrl(path), opts)
  } catch {
    throw new ApiError('Tidak bisa menghubungi backend PHP. Pastikan server berjalan.', 0, null)
  }

  const text = await res.text()
  let data = null
  if (text) {
    try { data = JSON.parse(text) } catch { data = { message: text } }
  }

  if (res.status === 401) {
    window.dispatchEvent(new Event('simpab-unauth'))
  }

  if (!res.ok) {
    throw new ApiError((data && (data.message || data.error)) || res.statusText || 'Permintaan gagal.', res.status, data)
  }

  return data
}

export const apiGet = (path) => api(path)
export const apiPost = (path, body) => api(path, { method: 'POST', body })
export const apiPatch = (path, body) => api(path, { method: 'PATCH', body })
export const apiDelete = (path) => api(path, { method: 'DELETE' })
