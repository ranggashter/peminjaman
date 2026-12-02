import { useEffect, useState } from 'react'
import { Layout } from '../layout.jsx'
import { useAuth } from '../auth.jsx'
import { apiDelete, apiGet, apiPatch, apiPost } from '../api.js'

const KONDISI = ['baik', 'rusak ringan', 'rusak berat']
const emptyAlat = { id_kategori: '', kode_alat: '', barcode: '', nama_alat: '', stok: 0, kondisi: 'baik', keterangan: '' }
const emptyKat = { nama_kategori: '', deskripsi: '' }
const inputCls = 'w-full min-h-[44px] px-3 py-2 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:ring-4 focus:ring-light-secondary-container focus:outline-none'
const btn = 'min-h-[44px] px-4 py-2 rounded-md font-headline text-label-md cursor-pointer transition-colors duration-state-change'

export default function KelolaAlat() {
  const { user } = useAuth()
  const role = user?.role
  const [tab, setTab] = useState('alat')
  const [alat, setAlat] = useState([])
  const [kategori, setKategori] = useState([])
  const [err, setErr] = useState('')
  const [msg, setMsg] = useState('')
  const [formA, setFormA] = useState(emptyAlat)
  const [editA, setEditA] = useState(null)
  const [formK, setFormK] = useState(emptyKat)
  const [editK, setEditK] = useState(null)

  async function load() {
    try {
      const [a, k] = await Promise.all([apiGet('/api/alat'), apiGet('/api/kategori')])
      setAlat(Array.isArray(a) ? a : (a?.data || []))
      setKategori(Array.isArray(k) ? k : (k?.data || []))
    } catch (e) { setErr(e.message) }
  }
  useEffect(() => { load() }, [])

  function flash(m) { setMsg(m); setErr(''); setTimeout(() => setMsg(''), 2500) }
  function fail(e) { setErr(e.message); setMsg('') }

  async function saveAlat(e) {
    e.preventDefault(); setErr('')
    const body = { ...formA, id_kategori: Number(formA.id_kategori), stok: Number(formA.stok), barcode: formA.barcode || null, keterangan: formA.keterangan || null }
    try {
      if (editA) await apiPatch('/api/alat/' + editA, body)
      else await apiPost('/api/alat', body)
      setFormA(emptyAlat); setEditA(null); flash(editA ? 'Alat diperbarui.' : 'Alat ditambahkan.'); load()
    } catch (e) { fail(e) }
  }
  async function delAlat(id) {
    if (!confirm('Hapus alat ini?')) return
    try { await apiDelete('/api/alat/' + id); flash('Alat dihapus.'); load() } catch (e) { fail(e) }
  }
  function startEditAlat(a) {
    setEditA(a.id_alat)
    setFormA({ id_kategori: a.id_kategori, kode_alat: a.kode_alat || '', barcode: a.barcode || '', nama_alat: a.nama_alat || '', stok: a.stok ?? 0, kondisi: a.kondisi || 'baik', keterangan: a.keterangan || '' })
  }

  async function saveKat(e) {
    e.preventDefault(); setErr('')
    const body = { nama_kategori: formK.nama_kategori, deskripsi: formK.deskripsi || null }
    try {
      if (editK) await apiPatch('/api/kategori/' + editK, body)
      else await apiPost('/api/kategori', body)
      setFormK(emptyKat); setEditK(null); flash(editK ? 'Kategori diperbarui.' : 'Kategori ditambahkan.'); load()
    } catch (e) { fail(e) }
  }
  async function delKat(id) {
    if (!confirm('Hapus kategori ini?')) return
    try { await apiDelete('/api/kategori/' + id); flash('Kategori dihapus.'); load() } catch (e) { fail(e) }
  }

  const tabCls = (on) => `${btn} border-2 ${on ? 'bg-light-primary text-light-on-primary border-light-primary' : 'bg-light-surface-container-lowest text-light-on-surface border-light-outline-variant hover:bg-light-surface-container-low'}`

  return (
    <Layout role={role} active="kelola">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Manajemen Alat &amp; Kategori</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">CRUD data alat dan kategori. Hanya admin.</p>
      </header>

      <div className="flex gap-3">
        <button type="button" className={tabCls(tab === 'alat')} onClick={() => setTab('alat')}>Alat</button>
        <button type="button" className={tabCls(tab === 'kategori')} onClick={() => setTab('kategori')}>Kategori</button>
      </div>

      {err && <p role="alert" className="text-label-md text-light-error">{err}</p>}
      {msg && <p className="text-label-md text-light-primary">{msg}</p>}

      {tab === 'alat' && (
        <div className="flex flex-col gap-6">
          <form onSubmit={saveAlat} className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 shadow-sm grid grid-cols-1 md:grid-cols-2 gap-4">
            <h2 className="md:col-span-2 font-headline text-title-md text-light-on-surface">{editA ? 'Edit Alat' : 'Tambah Alat'}</h2>
            <label className="flex flex-col gap-1"><span className="text-label-md">Kategori</span>
              <select className={inputCls} value={formA.id_kategori} onChange={(e) => setFormA({ ...formA, id_kategori: e.target.value })} required>
                <option value="">Pilih kategori</option>
                {kategori.map((k) => <option key={k.id_kategori} value={k.id_kategori}>{k.nama_kategori}</option>)}
              </select>
            </label>
            <label className="flex flex-col gap-1"><span className="text-label-md">Kode Alat</span><input className={inputCls} value={formA.kode_alat} onChange={(e) => setFormA({ ...formA, kode_alat: e.target.value })} required /></label>
            <label className="flex flex-col gap-1"><span className="text-label-md">Nama Alat</span><input className={inputCls} value={formA.nama_alat} onChange={(e) => setFormA({ ...formA, nama_alat: e.target.value })} required /></label>
            <label className="flex flex-col gap-1"><span className="text-label-md">Barcode (opsional)</span><input className={inputCls} value={formA.barcode} onChange={(e) => setFormA({ ...formA, barcode: e.target.value })} /></label>
            <label className="flex flex-col gap-1"><span className="text-label-md">Stok</span><input className={inputCls} type="number" min="0" value={formA.stok} onChange={(e) => setFormA({ ...formA, stok: e.target.value })} required /></label>
            <label className="flex flex-col gap-1"><span className="text-label-md">Kondisi</span>
              <select className={inputCls} value={formA.kondisi} onChange={(e) => setFormA({ ...formA, kondisi: e.target.value })}>{KONDISI.map((k) => <option key={k} value={k}>{k}</option>)}</select>
            </label>
            <label className="flex flex-col gap-1 md:col-span-2"><span className="text-label-md">Keterangan</span><input className={inputCls} value={formA.keterangan} onChange={(e) => setFormA({ ...formA, keterangan: e.target.value })} /></label>
            <div className="md:col-span-2 flex gap-3">
              <button type="submit" className={`${btn} bg-light-primary text-light-on-primary`}>{editA ? 'Simpan Perubahan' : 'Tambah Alat'}</button>
              {editA && <button type="button" className={`${btn} border border-light-outline-variant`} onClick={() => { setEditA(null); setFormA(emptyAlat) }}>Batal</button>}
            </div>
          </form>

          <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm">
            <table className="w-full text-left border-collapse">
              <thead className="bg-light-surface-container-low border-b border-light-outline-variant"><tr>{['Kode','Nama','Kategori','Stok','Kondisi','Aksi'].map((h) => <th key={h} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant">{h}</th>)}</tr></thead>
              <tbody className="divide-y divide-light-outline-variant">
                {alat.length === 0 ? <tr><td colSpan={6} className="px-6 py-8 text-body-md text-light-on-surface-variant">Belum ada data.</td></tr> : alat.map((a) => (
                  <tr key={a.id_alat}>
                    <td className="px-6 py-4 font-headline text-light-primary">{a.kode_alat}</td>
                    <td className="px-6 py-4">{a.nama_alat}</td>
                    <td className="px-6 py-4">{a.nama_kategori || '-'}</td>
                    <td className="px-6 py-4 tabular-nums">{a.stok}</td>
                    <td className="px-6 py-4">{a.kondisi}</td>
                    <td className="px-6 py-4"><div className="flex gap-2">
                      <button type="button" className={`${btn} bg-light-secondary-container text-light-on-secondary-container`} onClick={() => startEditAlat(a)}>Edit</button>
                      <button type="button" className={`${btn} bg-light-error-container text-light-on-error-container`} onClick={() => delAlat(a.id_alat)}>Hapus</button>
                    </div></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'kategori' && (
        <div className="flex flex-col gap-6">
          <form onSubmit={saveKat} className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 shadow-sm grid grid-cols-1 md:grid-cols-2 gap-4">
            <h2 className="md:col-span-2 font-headline text-title-md text-light-on-surface">{editK ? 'Edit Kategori' : 'Tambah Kategori'}</h2>
            <label className="flex flex-col gap-1"><span className="text-label-md">Nama Kategori</span><input className={inputCls} value={formK.nama_kategori} onChange={(e) => setFormK({ ...formK, nama_kategori: e.target.value })} required /></label>
            <label className="flex flex-col gap-1"><span className="text-label-md">Deskripsi</span><input className={inputCls} value={formK.deskripsi} onChange={(e) => setFormK({ ...formK, deskripsi: e.target.value })} /></label>
            <div className="md:col-span-2 flex gap-3">
              <button type="submit" className={`${btn} bg-light-primary text-light-on-primary`}>{editK ? 'Simpan Perubahan' : 'Tambah Kategori'}</button>
              {editK && <button type="button" className={`${btn} border border-light-outline-variant`} onClick={() => { setEditK(null); setFormK(emptyKat) }}>Batal</button>}
            </div>
          </form>

          <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm">
            <table className="w-full text-left border-collapse">
              <thead className="bg-light-surface-container-low border-b border-light-outline-variant"><tr>{['Nama Kategori','Deskripsi','Aksi'].map((h) => <th key={h} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant">{h}</th>)}</tr></thead>
              <tbody className="divide-y divide-light-outline-variant">
                {kategori.length === 0 ? <tr><td colSpan={3} className="px-6 py-8 text-body-md text-light-on-surface-variant">Belum ada data.</td></tr> : kategori.map((k) => (
                  <tr key={k.id_kategori}>
                    <td className="px-6 py-4 font-headline text-light-on-surface">{k.nama_kategori}</td>
                    <td className="px-6 py-4 text-light-on-surface-variant">{k.deskripsi || '-'}</td>
                    <td className="px-6 py-4"><div className="flex gap-2">
                      <button type="button" className={`${btn} bg-light-secondary-container text-light-on-secondary-container`} onClick={() => { setEditK(k.id_kategori); setFormK({ nama_kategori: k.nama_kategori || '', deskripsi: k.deskripsi || '' }) }}>Edit</button>
                      <button type="button" className={`${btn} bg-light-error-container text-light-on-error-container`} onClick={() => delKat(k.id_kategori)}>Hapus</button>
                    </div></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </Layout>
  )
}