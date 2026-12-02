import { useCallback, useEffect, useState } from 'react'

/**
 * Router hash (#/path?query) agar SPA tetap berjalan saat di-host statis
 * di dalam XAMPP tanpa perlu rewrite rule Apache.
 */
export function normalize(to) {
  const raw = String(to || '/').trim()
  return raw.startsWith('/') ? raw : '/' + raw
}

export function currentRoute() {
  const raw = window.location.hash.replace(/^#/, '')
  return normalize(raw || '/masuk')
}

export function navigate(to) {
  const target = '#' + normalize(to)
  if (window.location.hash === target) {
    window.dispatchEvent(new Event('routechange'))
    return
  }
  window.location.hash = target
}

export function Link({ to, children, onClick, ...props }) {
  return (
    <a
      href={'#' + normalize(to)}
      {...props}
      onClick={(event) => {
        if (onClick) onClick(event)
        if (event.defaultPrevented) return
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
        event.preventDefault()
        navigate(to)
      }}
    >
      {children}
    </a>
  )
}

export function useRoute() {
  const [route, setRoute] = useState(currentRoute)

  useEffect(() => {
    const handler = () => setRoute(currentRoute())
    window.addEventListener('hashchange', handler)
    window.addEventListener('routechange', handler)
    return () => {
      window.removeEventListener('hashchange', handler)
      window.removeEventListener('routechange', handler)
    }
  }, [])

  const [path, queryString = ''] = route.split('?')
  return { path: normalize(path || '/masuk'), query: new URLSearchParams(queryString), route }
}

export function useNavigate() {
  return useCallback((to) => navigate(to), [])
}

export function queryValue(name) {
  const [, queryString = ''] = currentRoute().split('?')
  return new URLSearchParams(queryString).get(name) || ''
}
