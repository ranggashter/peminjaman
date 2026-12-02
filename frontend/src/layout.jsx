import { Link, navigate } from './router.jsx'
import { ROLE_LABEL, initials, useAuth } from './auth.jsx'

export const NAV = {
  admin: [
    { key: 'kelola', href: '/kelola-alat', icon: 'build', label: 'Kelola Alat' },
    { key: 'cetak-label', href: '/cetak-label', icon: 'print', label: 'Cetak Label' },
    { key: 'pengguna', href: '/kelola-pengguna', icon: 'group', label: 'Kelola Pengguna' },
    { key: 'daftar', href: '/daftar-peminjaman', icon: 'assignment', label: 'Data Peminjaman' },
    { key: 'pengembalian', href: '/pengembalian', icon: 'undo', label: 'Pengembalian' },
    { key: 'laporan', href: '/laporan', icon: 'bar_chart', label: 'Laporan' },
    { key: 'log', href: '/log', icon: 'history', label: 'Log Aktivitas' },
    { key: 'backup', href: '/backup', icon: 'cloud_sync', label: 'Backup & Restore' },
  ],
  petugas: [
    { key: 'daftar', href: '/daftar-peminjaman', icon: 'assignment', label: 'Approval Peminjaman' },
    { key: 'pengembalian', href: '/pengembalian', icon: 'undo', label: 'Pengembalian' },
    { key: 'inventaris', href: '/inventaris-alat', icon: 'inventory_2', label: 'Inventaris Alat' },
  ],
  peminjam: [
    { key: 'inventaris', href: '/inventaris-alat', icon: 'inventory_2', label: 'Inventaris Alat' },
    { key: 'ajukan', href: '/ajukan-peminjaman', icon: 'add_circle', label: 'Ajukan Pinjam' },
    { key: 'daftar', href: '/daftar-peminjaman', icon: 'assignment', label: 'Peminjaman Saya' },
  ],
}

export function Layout({ role, active, children }) {
  const { user, logout } = useAuth()
  const actualRole = role || user?.role || 'peminjam'
  const nav = NAV[actualRole] || NAV.peminjam
  const dashboard = '/dashboard/' + actualRole

  const navCls = (on) =>
    `min-h-[52px] px-4 py-3 rounded-md flex items-center justify-between gap-2 font-headline text-label-lg focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-light-secondary-container ${
      on
        ? 'bg-light-primary text-light-on-primary'
        : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface transition-colors'
    }`

  const mobileCls = (on) =>
    `min-h-[56px] px-3 py-1 flex flex-col items-center justify-center gap-1 font-headline text-label-sm ${
      on ? 'text-light-primary' : 'text-light-on-surface-variant'
    }`

  const onLogout = async () => {
    await logout()
    navigate('/masuk')
  }

  return (
    <div className="min-h-screen flex bg-light-surface">
      <aside className="hidden lg:flex lg:flex-col lg:w-[280px] lg:shrink-0 bg-light-surface-container-lowest border-r border-light-outline-variant min-h-screen p-6 justify-between">
        <div className="flex flex-col gap-8">
          <div className="flex items-center gap-3 px-2">
            <div className="w-12 h-12 rounded-md bg-light-primary text-light-on-primary flex items-center justify-center shrink-0">
              <span className="material-symbols-outlined text-title-lg" aria-hidden="true">inventory_2</span>
            </div>
            <div className="flex flex-col">
              <span className="font-headline text-title-md text-light-on-surface">SIMPAB</span>
              <span className="font-label text-label-sm text-light-on-surface-variant">Peminjaman Alat</span>
            </div>
          </div>
          <nav aria-label="Navigasi Utama" className="flex flex-col gap-2">
            <Link to={dashboard} aria-current={active === 'dashboard' ? 'page' : undefined} className={navCls(active === 'dashboard')}>
              <span className="flex items-center gap-3"><span className="material-symbols-outlined text-title-lg" aria-hidden="true">dashboard</span><span>Dashboard</span></span>
            </Link>
            {nav.map((item) => (
              <Link key={item.key} to={item.href} aria-current={active === item.key ? 'page' : undefined} className={navCls(active === item.key)}>
                <span className="flex items-center gap-3"><span className="material-symbols-outlined text-title-lg" aria-hidden="true">{item.icon}</span><span>{item.label}</span></span>
              </Link>
            ))}
          </nav>
        </div>
        <div className="pt-6 border-t border-light-outline-variant flex flex-col gap-4">
          <div className="flex items-center gap-3 px-2">
            <div className="w-12 h-12 rounded-full bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center font-headline text-label-lg shrink-0">
              {initials(user?.nama_lengkap)}
            </div>
            <div className="flex flex-col min-w-0">
              <span className="font-headline text-label-md text-light-on-surface truncate">{user?.nama_lengkap}</span>
              <span className="font-label text-label-sm text-light-on-surface-variant">{ROLE_LABEL[actualRole] || actualRole}</span>
            </div>
          </div>
          <span className="inline-flex self-start items-center px-3 py-1 rounded-full bg-light-secondary-container text-light-on-secondary-container font-label text-label-sm">
            @{user?.username}
          </span>
          <button type="button" onClick={onLogout}
            className="min-h-[48px] px-4 py-2 rounded-md flex items-center gap-3 text-light-error hover:bg-light-error-container font-headline text-label-md focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-light-error-container transition-colors cursor-pointer">
            <span className="material-symbols-outlined text-title-md" aria-hidden="true">logout</span><span>Keluar</span>
          </button>
        </div>
      </aside>

      <main className="flex-1 min-w-0 p-6 lg:p-8 pb-28 lg:pb-8 max-w-6xl mx-auto w-full flex flex-col gap-8">
        {children}
      </main>

      <nav aria-label="Navigasi Bawah" className="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-light-surface-container-lowest border-t border-light-outline-variant flex items-center justify-around px-2 py-2">
        <Link to={dashboard} aria-current={active === 'dashboard' ? 'page' : undefined} className={mobileCls(active === 'dashboard')}>
          <span className="material-symbols-outlined text-title-lg" aria-hidden="true">dashboard</span><span>Beranda</span>
        </Link>
        {nav.slice(0, 3).map((item) => (
          <Link key={item.key} to={item.href} aria-current={active === item.key ? 'page' : undefined} className={mobileCls(active === item.key)}>
            <span className="material-symbols-outlined text-title-lg" aria-hidden="true">{item.icon}</span><span className="truncate max-w-[76px]">{item.label}</span>
          </Link>
        ))}
      </nav>
    </div>
  )
}

export function Badge({ status }) {
  const map = {
    Menunggu: ['schedule', 'bg-light-warning-container text-light-on-warning-container'],
    Disetujui: ['check_circle', 'bg-light-success-container text-light-on-success-container'],
    Ditolak: ['cancel', 'bg-light-error-container text-light-on-error-container'],
    Dikembalikan: ['undo', 'bg-light-secondary-container text-light-on-secondary-container'],
    Aktif: ['check_circle', 'bg-light-success-container text-light-on-success-container'],
    Nonaktif: ['block', 'bg-light-surface-container-high text-light-on-surface-variant'],
  }
  const [icon, cls] = map[status] || [null, 'bg-light-surface-container-low text-light-on-surface']
  return (
    <span className={`inline-flex items-center gap-2 px-3 py-1 rounded-full font-label text-label-md ${cls}`}>
      {icon && <span className="material-symbols-outlined text-title-md" aria-hidden="true">{icon}</span>}
      {status}
    </span>
  )
}

export function KpiCard({ label, icon, iconBg, iconFg, val, sub }) {
  return (
    <article className="h-full bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 shadow-sm flex flex-col justify-between gap-4">
      <header className="flex items-center justify-between gap-2">
        <h2 className="font-headline text-label-lg text-light-on-surface-variant">{label}</h2>
        <span className={`w-10 h-10 rounded-md ${iconBg} ${iconFg} flex items-center justify-center shrink-0`}>
          <span className="material-symbols-outlined text-title-lg" aria-hidden="true">{icon}</span>
        </span>
      </header>
      <div>
        <p className="font-headline text-display-lg text-light-on-surface tabular-nums">{val}</p>
        <p className="font-body text-body-md text-light-on-surface-variant">{sub}</p>
      </div>
    </article>
  )
}
