import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import { apiGet, apiPost, setCsrfToken } from './api.js'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    let alive = true

    apiGet('/auth/me')
      .then((data) => {
        if (!alive) return
        setUser(data.user)
        setCsrfToken(data.csrf)
      })
      .catch(() => {
        if (!alive) return
        setUser(null)
        setCsrfToken('')
      })
      .finally(() => {
        if (alive) setLoading(false)
      })

    const onUnauth = () => {
      setUser(null)
      setCsrfToken('')
    }

    window.addEventListener('simpab-unauth', onUnauth)
    return () => {
      alive = false
      window.removeEventListener('simpab-unauth', onUnauth)
    }
  }, [])

  const login = useCallback(async (username, password) => {
    const data = await apiPost('/auth/login', { username, password })
    setCsrfToken(data.csrf)
    setUser(data.user)
    return data.user
  }, [])

  const logout = useCallback(async () => {
    try {
      await apiPost('/auth/logout', {})
    } catch {
      // Tetap bersihkan state lokal walaupun request logout gagal.
    }
    setCsrfToken('')
    setUser(null)
  }, [])

  const value = useMemo(() => ({
    user,
    loading,
    login,
    logout,
    isAdmin: user?.role === 'admin',
    isPetugas: user?.role === 'petugas' || user?.role === 'admin',
    isPeminjam: user?.role === 'peminjam',
  }), [user, loading, login, logout])

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth() {
  const ctx = useContext(AuthContext)
  if (!ctx) {
    throw new Error('useAuth harus dipakai di dalam AuthProvider.')
  }
  return ctx
}

export const ROLE_LABEL = {
  admin: 'Admin',
  petugas: 'Petugas',
  peminjam: 'Peminjam',
}

export const DASHBOARD_PATH = {
  admin: '/dashboard/admin',
  petugas: '/dashboard/petugas',
  peminjam: '/dashboard/peminjam',
}

export function initials(name) {
  const parts = String(name || '').trim().split(/\s+/).filter(Boolean).slice(0, 2)
  return parts.map((part) => part.charAt(0).toUpperCase()).join('') || '?'
}
