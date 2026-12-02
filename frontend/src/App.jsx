import { useEffect } from 'react'
import { navigate, useRoute } from './router.jsx'
import { DASHBOARD_PATH, useAuth } from './auth.jsx'
import Login from './pages/Login.jsx'
import Dashboard from './pages/Dashboard.jsx'
import InventarisAlat from './pages/InventarisAlat.jsx'
import KelolaAlat from './pages/KelolaAlat.jsx'
import AjukanPeminjaman from './pages/AjukanPeminjaman.jsx'
import DaftarPeminjaman from './pages/DaftarPeminjaman.jsx'
import DetailPeminjaman from './pages/DetailPeminjaman.jsx'
import Pengembalian from './pages/Pengembalian.jsx'
import Laporan from './pages/Laporan.jsx'
import KelolaPengguna from './pages/KelolaPengguna.jsx'
import CetakLabel from './pages/CetakLabel.jsx'
import LogAktivitas from './pages/LogAktivitas.jsx'
import BackupRestore from './pages/BackupRestore.jsx'

const ACCESS = {
  '/dashboard': ['admin', 'petugas', 'peminjam'],
  '/dashboard/admin': ['admin'],
  '/dashboard/petugas': ['petugas'],
  '/dashboard/peminjam': ['peminjam'],
  '/inventaris-alat': ['admin', 'petugas', 'peminjam'],
  '/kelola-alat': ['admin'],
  '/cetak-label': ['admin'],
  '/kelola-pengguna': ['admin'],
  '/ajukan-peminjaman': ['peminjam'],
  '/daftar-peminjaman': ['admin', 'petugas', 'peminjam'],
  '/detail-peminjaman': ['admin', 'petugas', 'peminjam'],
  '/pengembalian': ['admin', 'petugas'],
  '/laporan': ['admin'],
  '/log': ['admin'],
  '/backup': ['admin'],
}

function Splash() {
  return (
    <div className="min-h-screen flex flex-col items-center justify-center gap-4 bg-light-surface text-light-on-surface">
      <span className="material-symbols-outlined text-display-lg text-light-primary animate-pulse" aria-hidden="true">inventory_2</span>
      <p className="font-body text-body-md text-light-on-surface-variant">Memuat SIMPAB…</p>
    </div>
  )
}

function AccessDenied({ role }) {
  return (
    <main className="min-h-screen flex items-center justify-center p-6 bg-light-surface">
      <div className="max-w-lg w-full bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-8 text-center flex flex-col items-center gap-4 shadow-sm">
        <span className="material-symbols-outlined text-display-lg text-light-error" aria-hidden="true">block</span>
        <h1 className="font-headline text-headline-sm text-light-on-surface">Akses ditolak</h1>
        <p className="font-body text-body-md text-light-on-surface-variant">Role <b>{role}</b> tidak memiliki akses ke halaman ini.</p>
        <button type="button" onClick={() => navigate(DASHBOARD_PATH[role] || '/dashboard')}
          className="inline-flex items-center gap-2 min-h-[48px] px-5 py-2 rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg cursor-pointer">
          <span className="material-symbols-outlined" aria-hidden="true">dashboard</span><span>Kembali ke Dashboard</span>
        </button>
      </div>
    </main>
  )
}

function NotFound() {
  return (
    <main className="min-h-screen flex items-center justify-center p-6 bg-light-surface">
      <div className="max-w-lg w-full bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-8 text-center flex flex-col items-center gap-4 shadow-sm">
        <span className="material-symbols-outlined text-display-lg text-light-primary" aria-hidden="true">search_off</span>
        <h1 className="font-headline text-headline-sm text-light-on-surface">Halaman tidak ditemukan</h1>
        <p className="font-body text-body-md text-light-on-surface-variant">Periksa kembali alamat halaman yang Anda buka.</p>
        <button type="button" onClick={() => navigate('/dashboard')}
          className="inline-flex items-center gap-2 min-h-[48px] px-5 py-2 rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg cursor-pointer">
          <span className="material-symbols-outlined" aria-hidden="true">dashboard</span><span>Kembali ke Dashboard</span>
        </button>
      </div>
    </main>
  )
}

export default function App() {
  const { path } = useRoute()
  const { user, loading } = useAuth()

  // Redirect sesuai status login.
  useEffect(() => {
    if (loading) return
    if (!user) {
      if (path !== '/masuk') navigate('/masuk')
      return
    }
    if (path === '/masuk' || path === '/') {
      navigate(DASHBOARD_PATH[user.role] || '/dashboard')
    }
  }, [loading, user, path])

  // Scanner barcode keyboard-wedge: ketik cepat lalu Enter.
  // - peminjam -> form ajukan peminjaman
  // - petugas/admin -> halaman pengembalian (langsung cocokkan unit aktif)
  useEffect(() => {
    if (!user) return

    let buffer = ''
    let last = 0
    const onKeyDown = (event) => {
      const tag = (event.target?.tagName || '').toLowerCase()
      if (tag === 'input' || tag === 'textarea' || tag === 'select' || event.target?.isContentEditable) return

      const now = Date.now()
      if (now - last > 120) buffer = ''
      last = now

      if (event.key === 'Enter') {
        if (buffer.length >= 3) {
          event.preventDefault()
          const target = user.role === 'peminjam' ? '/ajukan-peminjaman' : '/pengembalian'
          navigate(target + '?barcode=' + encodeURIComponent(buffer))
        }
        buffer = ''
        return
      }
      if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
        buffer += event.key
      }
    }

    window.addEventListener('keydown', onKeyDown)
    return () => window.removeEventListener('keydown', onKeyDown)
  }, [user])

  if (loading) return <Splash />
  if (!user) return <Login />
  if (path === '/' || path === '/masuk') return <Splash />

  const allowed = ACCESS[path]
  if (allowed && !allowed.includes(user.role)) {
    return <AccessDenied role={user.role} />
  }

  if (path === '/dashboard' || path === '/dashboard/admin' || path === '/dashboard/petugas' || path === '/dashboard/peminjam') return <Dashboard />
  if (path === '/inventaris-alat') return <InventarisAlat />
  if (path === '/kelola-alat') return <KelolaAlat />
  if (path === '/cetak-label') return <CetakLabel />
  if (path === '/kelola-pengguna') return <KelolaPengguna />
  if (path === '/ajukan-peminjaman') return <AjukanPeminjaman />
  if (path === '/daftar-peminjaman') return <DaftarPeminjaman />
  if (path === '/detail-peminjaman') return <DetailPeminjaman />
  if (path === '/pengembalian') return <Pengembalian />
  if (path === '/laporan') return <Laporan />
  if (path === '/log') return <LogAktivitas />
  if (path === '/backup') return <BackupRestore />

  return <NotFound />
}
