import { useState } from 'react'
import { navigate } from '../router.jsx'
import { ROLES, ROLE_KEY, setRole } from '../layout.jsx'
import { apiPost } from '../api.js'

const ROLE_USERNAMES = { admin: 'rudi.admin', petugas: 'budi.santoso', peminjam: 'siti.rahmawati' }
const ACTIVE = 'min-h-[52px] px-3 py-2 rounded-md border-2 border-light-primary bg-light-secondary-container text-light-on-secondary-container font-headline text-label-md cursor-pointer'
const INACTIVE = 'min-h-[52px] px-3 py-2 rounded-md border-2 border-light-outline-variant bg-light-surface-container-low text-light-on-surface font-headline text-label-md hover:bg-light-surface-container cursor-pointer'

export default function Login() {
  const [role, setRoleState] = useState('petugas')
  const [username, setUsername] = useState(ROLE_USERNAMES.petugas)
  const [password, setPassword] = useState('')
  const [showPw, setShowPw] = useState(false)
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  function selectRole(r) {
    setRoleState(r)
    setUsername(ROLE_USERNAMES[r])
  }

  async function onSubmit(e) {
    e.preventDefault()
    setError(''); setBusy(true)
    try {
      // Backend PHP memverifikasi kredensial & role dari tabel `users`.
      const res = await apiPost('/api/auth/login', { username, password, role })
      const actualRole = res?.user?.role || role
      setRole(actualRole)
      try { localStorage.setItem(ROLE_KEY, actualRole) } catch { /* ignore */ }
      navigate(ROLES[actualRole]?.dashboard || '/dashboard')
    } catch (err) {
      setError('Login ke backend gagal: ' + err.message)
    } finally {
      setBusy(false)
    }
  }

  // Mode demo eksplisit (scaffold/static mockup) — TIDAK melewati autentikasi backend.
  function enterDemo() {
    setRole(role)
    navigate(ROLES[role]?.dashboard || '/dashboard')
  }

  return (
    <main className="min-h-[1024px] flex flex-col items-center justify-center p-6 lg:p-8" data-stitch-vh="min-h-[1024px]===min-h-screen">
      <div className="w-full max-w-lg bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-8 lg:p-10 shadow-sm flex flex-col gap-8">
        <header className="flex flex-col items-center text-center gap-4">
          <div className="w-16 h-16 rounded-lg bg-light-primary text-light-on-primary flex items-center justify-center">
            <span className="material-symbols-outlined text-headline-lg" aria-hidden="true">inventory_2</span>
          </div>
          <div className="flex flex-col gap-2">
            <h1 className="font-headline text-headline-lg-mobile lg:text-headline-lg text-light-on-surface text-balance">Sistem Peminjaman Alat &amp; Barang</h1>
            <p className="font-body text-body-md text-light-on-surface-variant text-pretty">Silakan masuk menggunakan akun instansi atau kampus Anda.</p>
          </div>
        </header>

        <form onSubmit={onSubmit} className="flex flex-col gap-6">
          <fieldset className="flex flex-col gap-2">
            <legend className="font-headline text-label-lg text-light-on-surface mb-1">Masuk Sebagai</legend>
            <div className="grid grid-cols-3 gap-3">
              {['admin', 'petugas', 'peminjam'].map((r) => (
                <button key={r} type="button" onClick={() => selectRole(r)} className={role === r ? ACTIVE : INACTIVE}>
                  <span>{ROLES[r].label}</span>
                </button>
              ))}
            </div>
          </fieldset>

          <label className="flex flex-col gap-2">
            <span className="font-headline text-label-lg text-light-on-surface">Email atau Username</span>
            <div className="relative flex items-center">
              <span className="material-symbols-outlined text-title-lg text-light-on-surface-variant absolute left-4 pointer-events-none" aria-hidden="true">person</span>
              <input type="text" name="username" value={username} onChange={(e) => setUsername(e.target.value)} placeholder="Contoh: budi.santoso@instansi.go.id" required
                className="w-full min-h-[56px] pl-12 pr-4 py-3 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-outline focus:border-light-primary focus:ring-4 focus:ring-light-secondary-container focus:outline-none transition-colors duration-state-change ease-state-change" />
            </div>
          </label>

          <label className="flex flex-col gap-2">
            <span className="font-headline text-label-lg text-light-on-surface">Kata Sandi</span>
            <div className="relative flex items-center">
              <span className="material-symbols-outlined text-title-lg text-light-on-surface-variant absolute left-4 pointer-events-none" aria-hidden="true">lock</span>
              <input type={showPw ? 'text' : 'password'} name="password" value={password} onChange={(e) => setPassword(e.target.value)} placeholder="Masukkan kata sandi Anda" required
                className="w-full min-h-[56px] pl-12 pr-14 py-3 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-outline focus:border-light-primary focus:ring-4 focus:ring-light-secondary-container focus:outline-none transition-colors duration-state-change ease-state-change" />
              <button type="button" onClick={() => setShowPw((v) => !v)} aria-label="Tampilkan atau sembunyikan kata sandi"
                className="absolute right-2 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-md text-light-on-surface-variant hover:bg-light-surface-container-low focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-light-secondary-container cursor-pointer">
                <span className="material-symbols-outlined text-title-lg" aria-hidden="true">visibility</span>
              </button>
            </div>
          </label>

          {error && <p role="alert" className="text-label-md text-light-error">{error}</p>}

          <button type="button" onClick={enterDemo}
            className="w-full inline-flex items-center justify-center gap-3 min-h-[48px] px-6 py-3 rounded-md border-2 border-light-outline-variant text-light-primary font-headline text-label-lg hover:bg-light-surface-container-low focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-light-secondary-container transition-colors duration-state-change cursor-pointer">
            <span>Mode demo (tanpa backend)</span>
          </button>

          <button type="submit" disabled={busy}
            className="w-full inline-flex items-center justify-center gap-3 min-h-[56px] px-6 py-4 rounded-md bg-light-primary text-light-on-primary font-headline text-title-md hover:bg-light-primary-container focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-light-secondary-container transition-colors duration-state-change ease-state-change cursor-pointer disabled:opacity-60">
            <span className="material-symbols-outlined text-title-lg" aria-hidden="true">login</span><span>Masuk</span>
          </button>
        </form>

        <footer className="bg-light-surface-container-low rounded-md p-4 text-center">
          <p className="font-body text-label-md text-light-on-surface-variant">Lupa kata sandi atau belum memiliki akun? Hubungi Petugas Pengelola Barang di ruang layanan.</p>
        </footer>
      </div>
    </main>
  )
}
