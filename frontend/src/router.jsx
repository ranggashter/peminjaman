import { useState, useEffect, useCallback } from 'react'

export function navigate(to) {
  window.history.pushState({}, '', to)
  window.dispatchEvent(new Event('routechange'))
}

export function Link({ to, children, onClick, ...props }) {
  return (
    <a
      href={to}
      {...props}
      onClick={(e) => {
        if (onClick) onClick(e)
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return
        e.preventDefault()
        navigate(to)
      }}
    >
      {children}
    </a>
  )
}

export function useRoute() {
  const [path, setPath] = useState(() => window.location.pathname)
  useEffect(() => {
    const h = () => setPath(window.location.pathname)
    window.addEventListener('popstate', h)
    window.addEventListener('routechange', h)
    return () => {
      window.removeEventListener('popstate', h)
      window.removeEventListener('routechange', h)
    }
  }, [])
  return path
}

export function useNavigate() {
  return useCallback((to) => navigate(to), [])
}
