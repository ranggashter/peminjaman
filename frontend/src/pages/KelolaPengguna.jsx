import { useEffect, useState } from 'react'
import { Layout } from '../layout.jsx'
import { useAuth } from '../auth.jsx'
import { apiDelete, apiGet, apiPatch, apiPost } from '../api.js'

const ROLES = ['admin', 'petugas', 'peminjam']
const STATUSES = ['aktif', 'nonaktif']
const empty = { nama_lengkap: '', username: '', password: '', role: 'peminjam', no_telp: '', status: 'aktif' }
const inputCls = 'w-full min-h-[44px] px-3 py-2 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:ring-4 focus:ring-light-secondary-container focus:outline-none'
const btn = 'min-h-[44px] px-4 py-2 rounded-md font-headline text-label-md cursor-pointer transition-colors duration-state-change'

export default function KelolaPengguna() {
  const { user } = useAuth()
  const role = user?.role
  const [rows, setRows] = useState([])
  const [err, setErr] = useState('')
  const [msg, setMsg] = useState('')
  const [form, setForm] = useState(empty)
  const [editId, setEditId] = useState(null)

  async function load() {
    try { const d = await apiGet('/api/users'); setRows(Array.isArray(d) ? d : (d?.data || [])) }
    catch (e) { setErr(e.message) }
  }
  useEffect(() => { load() }, [])

  function flash(m) { setMsg(m); setErr(''); setTimeout(() => setMsg(''), 2500) }
  function fail(e) { setErr(e.message); setMsg('') }

  async function save(e) {
    e.preventDefault(); setErr('')
    const body = { ...form, no_telp: form.no_telp || null }
    if (editId && !body.password) delete body.password
    try {
      if (editId) await apiPatch('/api/users/' + editId, body)
      else await apiPost('/api/users', body)
      setForm(empty); setEditId(null); flash(editId ? 'Pengguna diperbarui.' : 'Pengguna ditambahkan.'); load()
    } catch (e) { fail(e) }
  }

  async function del(id) {
    if (!confirm('Hapus pengguna ini?')) return
    try { await apiDelete('/api/users/' + id); flash('Pengguna dihapus.'); load() } catch (e) { fail(e) }
  }

  function startEdit(u) {
    setEditId(u.id_user)
    setForm({ nama_lengkap: u.nama_lengkap || '', username: u.username || '', password: '', role: u.role || 'peminjam', no_telp: u.no_telp || '', status: u.status || 'aktif' })
  }

  return (
    <Layout role={role} active="pengguna">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Manajemen Pengguna</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">CRUD akun admin, petugas, dan peminjam. Hanya admin.</p>
      </header>

      {err && <p role="alert" className="text-label-md text-light-error">{err}</p>}
      {msg && <p className="text-label-md text-light-primary">{msg}</p>}

      <form onSubmit={save} className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 shadow-sm grid grid-cols-1 md:grid-cols-2 gap-4">
        <h2 className="md:col-span-2 font-headline text-title-md text-light-on-surface">{editId ? 'Edit Pengguna' : 'Tambah Pengguna'}</h2>
        <label className="flex flex-col gap-1"><span className="text-label-md">Nama Lengkap</span><input className={inputCls} value={form.nama_lengkap} onChange={(e) => setForm({ ...form, nama_lengkap: e.target.value })} required /></label>
        <label className="flex flex-col gap-1"><span className="text-label-md">Username</span><input className={inputCls} value={form.username} onChange={(e) => setForm({ ...form, username: e.target.value })} required /></label>
        <label className="flex flex-col gap-1"><span className="text-label-md">Password {editId ? '(kosongkan jika tidak diubah)' : ''}</span><input className={inputCls} type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} required={!editId} /></label>
        <label className="flex flex-col gap-1"><span className="text-label-md">No. Telepon</span><input className={inputCls} value={form.no_telp} onChange={(e) => setForm({ ...form, no_telp: e.target.value })} /></label>
        <label className="flex flex-col gap-1"><span className="text-label-md">Role</span>
          <select className={inputCls} value={form.role} onChange={(e) => setForm({ ...form, role: e.target.value })}>{ROLES.map((r) => <option key={r} value={r}>{r}</option>)}</select>
        </label>
        <label className="flex flex-col gap-1"><span className="text-label-md">Status</span>
          <select className={inputCls} value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })}>{STATUSES.map((s) => <option key={s} value={s}>{s}</option>)}</select>
        </label>
        <div className="md:col-span-2 flex gap-3">
          <button type="submit" className={`${btn} bg-light-primary text-light-on-primary`}>{editId ? 'Simpan Perubahan' : 'Tambah Pengguna'}</button>
          {editId && <button type="button" className={`${btn} border border-light-outline-variant`} onClick={() => { setEditId(null); setForm(empty) }}>Batal</button>}
        </div>
      </form>

      <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm">
        <table className="w-full text-left border-collapse">
          <thead className="bg-light-surface-container-low border-b border-light-outline-variant"><tr>{['Nama','Username','Role','Status','No. Telp','Aksi'].map((h) => <th key={h} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant">{h}</th>)}</tr></thead>
          <tbody className="divide-y divide-light-outline-variant">
            {rows.length === 0 ? <tr><td colSpan={6} className="px-6 py-8 text-body-md text-light-on-surface-variant">Belum ada data.</td></tr> : rows.map((u) => (
              <tr key={u.id_user}>
                <td className="px-6 py-4">{u.nama_lengkap}</td>
                <td className="px-6 py-4 font-headline text-light-primary">{u.username}</td>
                <td className="px-6 py-4">{u.role}</td>
                <td className="px-6 py-4">{u.status}</td>
                <td className="px-6 py-4 text-light-on-surface-variant">{u.no_telp || '-'}</td>
                <td className="px-6 py-4"><div className="flex gap-2">
                  <button type="button" className={`${btn} bg-light-secondary-container text-light-on-secondary-container`} onClick={() => startEdit(u)}>Edit</button>
                  <button type="button" className={`${btn} bg-light-error-container text-light-on-error-container`} onClick={() => del(u.id_user)}>Hapus</button>
                </div></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Layout>
  )
}