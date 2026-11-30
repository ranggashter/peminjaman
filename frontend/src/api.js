// API client untuk backend PHP native.
// - development: Vite proxy '/api' -> backend (lihat vite.config.js)
// - production : same-origin '/api'
const API_BASE = (import.meta.env.VITE_API_BASE || '/api').replace(/\/$/, '')

function joinPath(base, path) {
  if (/^https?:\/\//.test(path)) return path
  const p = path.startsWith('/') ? path : '/' + path
  if (base.endsWith('/api') && p.startsWith('/api/')) return base + p.slice(4)
  if (base && (p === base || p.startsWith(base + '/'))) return p
  return base + p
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
  const opts = { method, credentials: 'same-origin', signal, headers: { Accept: 'application/json', ...headers } }
  if (body !== undefined) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body) }

  const res = await fetch(joinPath(API_BASE, path), opts)
  const text = await res.text()
  let data = null
  if (text) { try { data = JSON.parse(text) } catch { data = { message: text } } }
  if (!res.ok) throw new ApiError((data && (data.message || data.error)) || res.statusText || 'Permintaan gagal', res.status, data)
  return data
}

export const apiGet = (p) => api(p)
export const apiPost = (p, body) => api(p, { method: 'POST', body })
export const apiPatch = (p, body) => api(p, { method: 'PATCH', body })
export const apiDelete = (p) => api(p, { method: 'DELETE' })
