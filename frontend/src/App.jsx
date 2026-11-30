import { useEffect } from 'react'
import { useRoute, navigate } from './router.jsx'
import Login from './pages/Login.jsx'
import Dashboard from './pages/Dashboard.jsx'
import InventarisAlat from './pages/InventarisAlat.jsx'
import DaftarPeminjaman from './pages/DaftarPeminjaman.jsx'
import AjukanPeminjaman from './pages/AjukanPeminjaman.jsx'
import Pengembalian from './pages/Pengembalian.jsx'
import DetailPeminjaman from './pages/DetailPeminjaman.jsx'
import Laporan from './pages/Laporan.jsx'
import KelolaAlat from './pages/KelolaAlat.jsx'
import KelolaPengguna from './pages/KelolaPengguna.jsx'
import CetakLabel from './pages/CetakLabel.jsx'
import LogAktivitas from './pages/LogAktivitas.jsx'
import { getRole } from './layout.jsx'

export default function App() {
  const path = useRoute()

  // Root -> login
  useEffect(() => { if (path === '/') navigate('/masuk') }, [path])

  // Barcode scanner global: scanner keyboard cepat + Enter -> buka ajukan peminjaman.
  useEffect(() => {
    let buf = ''
    let last = 0
    const onKeyDown = (e) => {
      const tag = (e.target?.tagName || '').toLowerCase()
      if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.target?.isContentEditable) return
      const now = Date.now()
      if (now - last > 120) buf = '' // scanner biasanya cepat; reset jika jeda lama
      last = now
      if (e.key === 'Enter') {
        if (buf.length >= 3) {
          e.preventDefault()
          navigate('/ajukan-peminjaman?barcode=' + encodeURIComponent(buf))
        }
        buf = ''
        return
      }
      if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) buf += e.key
    }
    window.addEventListener('keydown', onKeyDown)
    return () => window.removeEventListener('keydown', onKeyDown)
  }, [])

  if (path === '/' || path === '/masuk') return <Login />

  if (path === '/dashboard') return <Dashboard role={getRole()} />
  if (path === '/dashboard/admin') return <Dashboard role="admin" />
  if (path === '/dashboard/petugas') return <Dashboard role="petugas" />
  if (path === '/dashboard/peminjam') return <Dashboard role="peminjam" />

  if (path === '/inventaris-alat') return <InventarisAlat />
  if (path === '/ajukan-peminjaman') return <AjukanPeminjaman key={window.location.search} />
  if (path === '/daftar-peminjaman') return <DaftarPeminjaman />
  if (path === '/detail-peminjaman') return <DetailPeminjaman />
  if (path === '/pengembalian') return <Pengembalian />
  if (path === '/laporan') return <Laporan />
  if (path === '/kelola-alat') return <KelolaAlat />
  if (path === '/kelola-pengguna') return <KelolaPengguna />
  if (path === '/cetak-label') return <CetakLabel />
  if (path === '/log') return <LogAktivitas />

  return <Login />
}
