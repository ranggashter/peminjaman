import { Link, navigate } from './router.jsx'

export const ROLES = {
  admin: { label: 'Admin', name: 'Rudi Hartono', initials: 'RH', dashboard: '/dashboard/admin' },
  petugas: { label: 'Petugas', name: 'Budi Santoso', initials: 'BS', dashboard: '/dashboard/petugas' },
  peminjam: { label: 'Peminjam', name: 'Siti Rahmawati', initials: 'SR', dashboard: '/dashboard/peminjam' },
}

export const ROLE_KEY = 'simpab_role'

export function getRole() {
  try { return localStorage.getItem(ROLE_KEY) || 'petugas' } catch { return 'petugas' }
}
export function setRole(role) {
  try { localStorage.setItem(ROLE_KEY, role) } catch { /* ignore */ }
}
export function clearRole() {
  try { localStorage.removeItem(ROLE_KEY) } catch { /* ignore */ }
}

const NAV = {
  admin: [
    { key: 'kelola', href: '/kelola-alat', icon: 'build', label: 'Kelola Alat' },
    { key: 'cetak-label', href: '/cetak-label', icon: 'print', label: 'Cetak Label Barang' },
    { key: 'pengguna', href: '/kelola-pengguna', icon: 'group', label: 'Kelola Pengguna' },
    { key: 'daftar', href: '/daftar-peminjaman', icon: 'assignment', label: 'Data Peminjaman' },
    { key: 'laporan', href: '/laporan', icon: 'bar_chart', label: 'Laporan' },
    { key: 'log', href: '/log', icon: 'history', label: 'Log Aktivitas' },
  ],
  petugas: [
    { key: 'daftar', href: '/daftar-peminjaman', icon: 'assignment', label: 'Approval Peminjaman' },
    { key: 'pengembalian', href: '/pengembalian', icon: 'undo', label: 'Pengembalian' },
  ],
  peminjam: [
    { key: 'inventaris', href: '/inventaris-alat', icon: 'inventory_2', label: 'Inventaris Alat' },
    { key: 'ajukan', href: '/ajukan-peminjaman', icon: 'add_circle', label: 'Ajukan Pinjam' },
    { key: 'daftar', href: '/daftar-peminjaman', icon: 'assignment', label: 'Peminjaman Saya' },
  ],
}

function navFor(role) {
  return NAV[role] || NAV.petugas
}

export function Layout({ role, active, children }) {
  const meta = ROLES[role] || ROLES.petugas
  const nav = navFor(role)
  const dash = meta.dashboard

  const navCls = (on) =>
    `min-h-[52px] px-4 py-3 rounded-md flex items-center justify-between gap-2 font-headline text-label-lg focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-light-secondary-container ${
      on ? 'bg-light-primary text-light-on-primary' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface transition-colors duration-state-change'
    }`

  const mobileCls = (on) =>
    `min-h-[56px] px-3 py-1 flex flex-col items-center justify-center gap-1 font-headline text-label-sm ${on ? 'text-light-primary' : 'text-light-on-surface-variant'}`

  const logout = () => { clearRole(); navigate('/masuk') }

  return (
    <div className="min-h-[1024px] flex bg-light-surface" data-stitch-vh="min-h-[1024px]===min-h-screen">
      <aside className="hidden lg:flex lg:flex-col lg:w-[280px] lg:shrink-0 bg-light-surface-container-lowest border-r border-light-outline-variant min-h-[1024px] p-6 justify-between">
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
            <Link to={dash} aria-current={active === 'dashboard' ? 'page' : undefined} className={navCls(active === 'dashboard')}>
              <span className="flex items-center gap-3"><span className="material-symbols-outlined text-title-lg" aria-hidden="true">dashboard</span><span>Dashboard</span></span>
            </Link>
            {nav.map((n) => (
              <Link key={n.key} to={n.href} aria-current={active === n.key ? 'page' : undefined} className={navCls(active === n.key)}>
                <span className="flex items-center gap-3"><span className="material-symbols-outlined text-title-lg" aria-hidden="true">{n.icon}</span><span>{n.label}</span></span>
              </Link>
            ))}
          </nav>
        </div>
        <div className="pt-6 border-t border-light-outline-variant flex flex-col gap-4">
          <div className="flex items-center gap-3 px-2">
            <div className="w-12 h-12 rounded-full bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center font-headline text-label-lg shrink-0">{meta.initials}</div>
            <div className="flex flex-col min-w-0">
              <span className="font-headline text-label-md text-light-on-surface">{meta.name}</span>
              <span className="font-label text-label-sm text-light-on-surface-variant">{meta.label}</span>
            </div>
          </div>
          <span className="inline-flex self-start items-center px-3 py-1 rounded-full bg-light-secondary-container text-light-on-secondary-container font-label text-label-sm">Role: {role}</span>
          <button type="button" onClick={logout} className="min-h-[48px] px-4 py-2 rounded-md flex items-center gap-3 text-light-error hover:bg-light-error-container font-headline text-label-md focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-light-error-container transition-colors duration-state-change cursor-pointer">
            <span className="material-symbols-outlined text-title-md" aria-hidden="true">logout</span><span>Keluar</span>
          </button>
        </div>
      </aside>

      <main className="flex-1 min-w-0 p-6 lg:p-8 pb-28 lg:pb-8 max-w-6xl mx-auto w-full flex flex-col gap-8">
        {children}
      </main>

      <nav aria-label="Navigasi Bawah" className="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-light-surface-container-lowest border-t border-light-outline-variant flex items-center justify-around px-2 py-2">
        <Link to={dash} aria-current={active === 'dashboard' ? 'page' : undefined} className={mobileCls(active === 'dashboard')}>
          <span className="material-symbols-outlined text-title-lg" aria-hidden="true">dashboard</span><span>Beranda</span>
        </Link>
        {nav.slice(0, 3).map((n) => (
          <Link key={n.key} to={n.href} aria-current={active === n.key ? 'page' : undefined} className={mobileCls(active === n.key)}>
            <span className="material-symbols-outlined text-title-lg" aria-hidden="true">{n.icon}</span><span>{n.label}</span>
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
  }
  const [icon, cls] = map[status] || [null, 'bg-light-surface-container-low text-light-on-surface']
  return (
    <span className={`inline-flex items-center gap-2 px-4 py-1.5 rounded-full font-label text-label-md ${cls}`}>
      {icon && <span className="material-symbols-outlined text-title-md" aria-hidden="true">{icon}</span>}{status}
    </span>
  )
}

export function KpiCard({ label, icon, iconBg, iconFg, val, sub }) {
  return (
    <article className="h-full bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 shadow-sm flex flex-col justify-between gap-4">
      <header className="flex items-center justify-between gap-2">
        <h2 className="font-headline text-label-lg text-light-on-surface-variant">{label}</h2>
        <span className={`w-10 h-10 rounded-md ${iconBg} ${iconFg} flex items-center justify-center shrink-0`}><span className="material-symbols-outlined text-title-lg" aria-hidden="true">{icon}</span></span>
      </header>
      <div><p className="font-headline text-display-lg text-light-on-surface tabular-nums">{val}</p><p className="font-body text-body-md text-light-on-surface-variant">{sub}</p></div>
    </article>
  )
}
