import { useState } from 'react'
import { navigate } from '../router.jsx'
import { DASHBOARD_PATH, useAuth } from '../auth.jsx'

const ROLE_USERNAMES = {
  admin: 'rudi.admin',
  petugas: 'budi.santoso',
  peminjam: 'siti.rahmawati',
}

const ACTIVE = 'min-h-[52px] px-3 py-2 rounded-md border-2 border-light-primary bg-light-secondary-container text-light-on-secondary-container font-headline text-label-md cursor-pointer'
const INACTIVE = 'min-h-[52px] px-3 py-2 rounded-md border-2 border-light-outline-variant bg-light-surface-container-low text-light-on-surface font-headline text-label-md hover:bg-light-surface-container cursor-pointer'

export default function Login() {
  const { login } = useAuth()
  const [selectedRole, setSelectedRole] = useState('petugas')
  const [username, setUsername] = useState(ROLE_USERNAMES.petugas)
  const [password, setPassword] = useState('')
  const [showPassword, setShowPassword] = useState(false)
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  function selectRole(role) {
    setSelectedRole(role)
    setUsername(ROLE_USERNAMES[role])
    setError('')
  }

  async function onSubmit(event) {
    event.preventDefault()
    setError('')
    setBusy(true)
    try {
      const user = await login(username.trim(), password)
      navigate(DASHBOARD_PATH[user.role] || '/dashboard')
    } catch (err) {
      setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  const inputCls = 'w-full min-h-[56px] pl-12 pr-4 py-3 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-outline focus:border-light-primary focus:ring-4 focus:ring-light-secondary-container focus:outline-none'

  return (
    <main className="min-h-screen flex flex-col items-center justify-center p-6 lg:p-8 bg-light-surface">
      <div className="w-full max-w-lg bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-8 lg:p-10 shadow-sm flex flex-col gap-8">
        <header className="flex flex-col items-center text-center gap-4">
          <div className="w-16 h-16 rounded-lg bg-light-primary text-light-on-primary flex items-center justify-center">
            <span className="material-symbols-outlined text-headline-md" aria-hidden="true">inventory_2</span>
          </div>
          <div className="flex flex-col gap-2">
            <h1 className="font-headline text-headline-md text-light-on-surface text-balance">Sistem Peminjaman Alat &amp; Barang</h1>
            <p className="font-body text-body-md text-light-on-surface-variant text-pretty">Masuk menggunakan akun yang terdaftar untuk mengelola peminjaman.</p>
          </div>
        </header>

        <form onSubmit={onSubmit} className="flex flex-col gap-6">
          <fieldset className="flex flex-col gap-2">
            <legend className="font-headline text-label-lg text-light-on-surface mb-1">Masuk Sebagai</legend>
            <div className="grid grid-cols-3 gap-3">
              {['admin', 'petugas', 'peminjam'].map((role) => (
                <button key={role} type="button" onClick={() => selectRole(role)} className={selectedRole === role ? ACTIVE : INACTIVE}>
                  {role.charAt(0).toUpperCase() + role.slice(1)}
                </button>
              ))}
            </div>
            <p className="font-body text-label-sm text-light-on-surface-variant">Pilih role hanya untuk mengisi contoh username. Role asli tetap ditentukan oleh database.</p>
          </fieldset>

          <label className="flex flex-col gap-2">
            <span className="font-headline text-label-lg text-light-on-surface">Username</span>
            <div className="relative flex items-center">
              <span className="material-symbols-outlined text-title-lg text-light-on-surface-variant absolute left-4 pointer-events-none" aria-hidden="true">person</span>
              <input type="text" value={username} onChange={(event) => setUsername(event.target.value)} placeholder="contoh: rudi.admin" required autoComplete="username" className={inputCls} />
            </div>
          </label>

          <label className="flex flex-col gap-2">
            <span className="font-headline text-label-lg text-light-on-surface">Kata Sandi</span>
            <div className="relative flex items-center">
              <span className="material-symbols-outlined text-title-lg text-light-on-surface-variant absolute left-4 pointer-events-none" aria-hidden="true">lock</span>
              <input type={showPassword ? 'text' : 'password'} value={password} onChange={(event) => setPassword(event.target.value)}
                placeholder="Masukkan kata sandi" required autoComplete="current-password" className={inputCls + ' pr-14'} />
              <button type="button" onClick={() => setShowPassword((value) => !value)} aria-label="Tampilkan atau sembunyikan kata sandi"
                className="absolute right-2 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-md text-light-on-surface-variant hover:bg-light-surface-container-low cursor-pointer">
                <span className="material-symbols-outlined text-title-lg" aria-hidden="true">{showPassword ? 'visibility_off' : 'visibility'}</span>
              </button>
            </div>
          </label>

          {error && <p role="alert" className="text-label-md text-light-error">{error}</p>}

          <button type="submit" disabled={busy}
            className="w-full inline-flex items-center justify-center gap-3 min-h-[56px] px-6 py-4 rounded-md bg-light-primary text-light-on-primary font-headline text-title-md hover:bg-light-primary-container focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-light-secondary-container disabled:opacity-60 cursor-pointer">
            <span className="material-symbols-outlined text-title-lg" aria-hidden="true">login</span>
            <span>{busy ? 'Memproses…' : 'Masuk'}</span>
          </button>
        </form>

        <footer className="bg-light-surface-container-low rounded-md p-4 text-center">
          <p className="font-body text-label-md text-light-on-surface-variant">
            Akun demo: <code>rudi.admin</code> / <code>budi.santoso</code> / <code>siti.rahmawati</code> — kata sandi <code>password</code>.
          </p>
          <p className="font-body text-label-sm text-light-on-surface-variant mt-2">Belum punya akun? Hubungi petugas pengelola barang.</p>
        </footer>
      </div>
    </main>
  )
}
