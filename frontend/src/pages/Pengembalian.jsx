import { useState } from 'react'
import { Layout, getRole } from '../layout.jsx'
import { apiPost } from '../api.js'

export default function Pengembalian() {
  const role = getRole()
  const [form, setForm] = useState({ id_peminjaman: '', tgl_kembali: '', kondisi_kembali: 'baik', catatan: '' })
  const [msg, setMsg] = useState(''); const [err, setErr] = useState(''); const [busy, setBusy] = useState(false)
  const set = (k, v) => setForm((f) => ({ ...f, [k]: v }))
  const inputCls = 'w-full min-h-[52px] px-4 py-2 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:ring-4 focus:ring-light-secondary-container focus:outline-none'

  async function onSubmit(e) {
    e.preventDefault(); setMsg(''); setErr(''); setBusy(true)
    try {
      const r = await apiPost('/api/pengembalian', {
        id_peminjaman: Number(form.id_peminjaman), tgl_kembali: form.tgl_kembali,
        kondisi_kembali: form.kondisi_kembali, catatan: form.catatan,
      })
      setMsg('Pengembalian dicatat.' + (r?.denda != null ? ` Denda: Rp ${r.denda}.` : '') + ' Stok otomatis ditambah; status → Dikembalikan.')
      setForm({ id_peminjaman: '', tgl_kembali: '', kondisi_kembali: 'baik', catatan: '' })
    } catch (e) { setErr(e.message) } finally { setBusy(false) }
  }

  return (
    <Layout role={role} active="pengembalian">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Form Pengembalian</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">Proses pengembalian peminjaman berstatus <b>Disetujui</b>. Keterlambatan dikenai denda Rp 2.000/hari/unit. Kondisi alat dicatat.</p>
      </header>
      <form onSubmit={onSubmit} className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 lg:p-8 flex flex-col gap-5 max-w-3xl">
        <div className="grid sm:grid-cols-2 gap-5">
          <label className="flex flex-col gap-2"><span className="font-headline text-label-lg">ID Peminjaman</span><input type="number" min={1} value={form.id_peminjaman} onChange={(e) => set('id_peminjaman', e.target.value)} required className={inputCls} placeholder="PJM-…" /></label>
          <label className="flex flex-col gap-2"><span className="font-headline text-label-lg">Tgl Kembali</span><input type="date" value={form.tgl_kembali} onChange={(e) => set('tgl_kembali', e.target.value)} required className={inputCls} /></label>
        </div>
        <label className="flex flex-col gap-2"><span className="font-headline text-label-lg">Kondisi Kembali</span>
          <select value={form.kondisi_kembali} onChange={(e) => set('kondisi_kembali', e.target.value)} className={inputCls}>
            <option value="baik">Baik</option><option value="rusak ringan">Rusak Ringan</option><option value="rusak berat">Rusak Berat</option>
          </select>
        </label>
        <label className="flex flex-col gap-2"><span className="font-headline text-label-lg">Catatan</span><textarea rows={3} value={form.catatan} onChange={(e) => set('catatan', e.target.value)} className={inputCls + ' py-3'} /></label>
        {err && <p role="alert" className="text-label-md text-light-error">{err}</p>}
        {msg && <p role="status" className="text-label-md text-light-success">{msg}</p>}
        <button type="submit" disabled={busy} className="inline-flex items-center justify-center gap-3 min-h-[56px] px-7 py-3 rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg hover:bg-light-primary-container disabled:opacity-60 cursor-pointer self-start">
          <span className="material-symbols-outlined text-title-lg" aria-hidden="true">undo</span><span>Catat Pengembalian</span>
        </button>
      </form>
    </Layout>
  )
}
