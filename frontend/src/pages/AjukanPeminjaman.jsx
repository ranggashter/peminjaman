import { useEffect, useState } from 'react'
import { Layout, getRole } from '../layout.jsx'
import { apiGet, apiPost } from '../api.js'

export default function AjukanPeminjaman() {
  const role = getRole()
  const [alat, setAlat] = useState([])
  const [form, setForm] = useState({ id_alat: '', jumlah: 1, tgl_pinjam: '', tgl_kembali_rencana: '', catatan: '' })
  const [msg, setMsg] = useState('')
  const [err, setErr] = useState('')
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    const scannedRaw = new URLSearchParams(window.location.search).get('barcode') || ''
    const scanned = scannedRaw.toUpperCase().replace(/-U\d{2,}$/, '')
    apiGet('/api/alat').then((d) => {
      const list = Array.isArray(d) ? d : (d?.data || [])
      setAlat(list)
      if (scanned) {
        const norm = (v) => String(v || '').toUpperCase().trim()
        const found = list.find((a) => [a.barcode, a.kode_alat].filter(Boolean).map(norm).includes(scanned))
          || list.find((a) => [a.barcode, a.kode_alat].filter(Boolean).map(norm).some((c) => c && (scanned.includes(c) || c.includes(scanned))))
        if (found) { setForm((f) => ({ ...f, id_alat: String(found.id_alat) })); setMsg(`Barcode terdeteksi: ${found.nama_alat} (${found.kode_alat}).`) }
        else setErr(`Barcode "${scannedRaw}" tidak ditemukan di data alat.`)
      }
    }).catch(() => {})
  }, [])

  const set = (k, v) => setForm((f) => ({ ...f, [k]: v }))

  async function onSubmit(e) {
    e.preventDefault()
    setMsg(''); setErr(''); setBusy(true)
    try {
      await apiPost('/api/peminjaman', {
        id_alat: Number(form.id_alat), jumlah: Number(form.jumlah),
        tgl_pinjam: form.tgl_pinjam, tgl_kembali_rencana: form.tgl_kembali_rencana, catatan: form.catatan,
      })
      setMsg('Pengajuan dikirim. Status awal: Menunggu. Kuota maks 3 peminjaman aktif per peminjam.')
      setForm({ id_alat: '', jumlah: 1, tgl_pinjam: '', tgl_kembali_rencana: '', catatan: '' })
    } catch (e) {
      setErr(e.message)
    } finally { setBusy(false) }
  }

  const inputCls = 'w-full min-h-[52px] px-4 py-2 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:ring-4 focus:ring-light-secondary-container focus:outline-none'

  return (
    <Layout role={role} active="ajukan">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Form Ajukan Peminjaman</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">Ajukan peminjaman alat. Rencana kembali ≥ tanggal pinjam; maks 3 peminjaman aktif; status awal <b>Menunggu</b>.</p>
      </header>
      <form onSubmit={onSubmit} className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 lg:p-8 flex flex-col gap-5 max-w-3xl">
        <label className="flex flex-col gap-2"><span className="font-headline text-label-lg">Alat</span>
          <select value={form.id_alat} onChange={(e) => set('id_alat', e.target.value)} required className={inputCls}>
            <option value="">Pilih alat…</option>
            {alat.map((a) => <option key={a.id_alat} value={a.id_alat}>{a.kode_alat} — {a.nama_alat} (stok {a.stok})</option>)}
          </select>
        </label>
        <div className="grid sm:grid-cols-3 gap-5">
          <label className="flex flex-col gap-2"><span className="font-headline text-label-lg">Jumlah</span><input type="number" min={1} value={form.jumlah} onChange={(e) => set('jumlah', e.target.value)} required className={inputCls} /></label>
          <label className="flex flex-col gap-2"><span className="font-headline text-label-lg">Tgl Pinjam</span><input type="date" value={form.tgl_pinjam} onChange={(e) => set('tgl_pinjam', e.target.value)} required className={inputCls} /></label>
          <label className="flex flex-col gap-2"><span className="font-headline text-label-lg">Rencana Kembali</span><input type="date" value={form.tgl_kembali_rencana} onChange={(e) => set('tgl_kembali_rencana', e.target.value)} required className={inputCls} /></label>
        </div>
        <label className="flex flex-col gap-2"><span className="font-headline text-label-lg">Catatan</span><textarea rows={3} value={form.catatan} onChange={(e) => set('catatan', e.target.value)} className={inputCls + ' py-3'} /></label>
        {err && <p role="alert" className="text-label-md text-light-error">{err}</p>}
        {msg && <p role="status" className="text-label-md text-light-success">{msg}</p>}
        <button type="submit" disabled={busy} className="inline-flex items-center justify-center gap-3 min-h-[56px] px-7 py-3 rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg hover:bg-light-primary-container focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-light-secondary-container disabled:opacity-60 cursor-pointer self-start">
          <span className="material-symbols-outlined text-title-lg" aria-hidden="true">send</span><span>Ajukan Peminjaman</span>
        </button>
      </form>
    </Layout>
  )
}
