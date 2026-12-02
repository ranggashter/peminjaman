import { useEffect, useMemo, useState } from 'react'
import { Link, useRoute } from '../router.jsx'
import { Layout } from '../layout.jsx'
import { useAuth } from '../auth.jsx'
import { apiGet, apiPost } from '../api.js'

function isoDate(offsetDays = 0) {
  const date = new Date()
  date.setDate(date.getDate() + offsetDays)
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

export default function AjukanPeminjaman() {
  const { user } = useAuth()
  const { query } = useRoute()
  const barcode = query.get('barcode') || ''
  const [alat, setAlat] = useState([])
  const [form, setForm] = useState({
    id_alat: '',
    jumlah: 1,
    tgl_pinjam: isoDate(0),
    tgl_kembali_rencana: isoDate(3),
    catatan: '',
  })
  const [scan, setScan] = useState('')
  const [notice, setNotice] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    let cancelled = false
    apiGet('/alat')
      .then((data) => { if (!cancelled) setAlat(Array.isArray(data) ? data : []) })
      .catch((err) => { if (!cancelled) setError(err.message) })
    return () => { cancelled = true }
  }, [])

  const matchBarcode = (value) => {
    const needle = String(value || '').toUpperCase().replace(/-U\d{2,}$/, '').trim()
    if (!needle) return null
    const norm = (candidate) => String(candidate || '').toUpperCase().trim()
    return alat.find((item) => [item.barcode, item.kode_alat].filter(Boolean).map(norm).includes(needle))
      || alat.find((item) => [item.barcode, item.kode_alat].filter(Boolean).map(norm).some((candidate) => candidate && (needle.includes(candidate) || candidate.includes(needle))))
      || null
  }

  useEffect(() => {
    if (!barcode || alat.length === 0) return
    const found = matchBarcode(barcode)
    if (found) {
      setForm((current) => ({ ...current, id_alat: String(found.id_alat) }))
      setNotice(`Barcode terdeteksi: ${found.nama_alat} (${found.kode_alat}).`)
      setError('')
    } else {
      setError(`Barcode "${barcode}" tidak ditemukan pada data alat.`)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [barcode, alat])

  const selected = useMemo(() => alat.find((item) => String(item.id_alat) === String(form.id_alat)) || null, [alat, form.id_alat])
  const maxJumlah = Math.max(1, Number(selected?.stok || 1))

  function set(key, value) {
    setForm((current) => ({ ...current, [key]: value }))
  }

  function onScan(event) {
    if (event.key !== 'Enter') return
    event.preventDefault()
    const found = matchBarcode(scan)
    if (found) {
      setForm((current) => ({ ...current, id_alat: String(found.id_alat) }))
      setNotice(`Barcode terdeteksi: ${found.nama_alat} (${found.kode_alat}).`)
      setError('')
    } else if (scan.trim() !== '') {
      setError(`Barcode "${scan}" tidak ditemukan pada data alat.`)
    }
    setScan('')
  }

  async function onSubmit(event) {
    event.preventDefault()
    setNotice('')
    setError('')
    setBusy(true)
    try {
      const result = await apiPost('/peminjaman', {
        id_alat: Number(form.id_alat),
        jumlah: Number(form.jumlah),
        tgl_pinjam: form.tgl_pinjam,
        tgl_kembali_rencana: form.tgl_kembali_rencana,
        catatan: form.catatan,
      })
      setNotice(`Pengajuan PJM-${result.id_peminjaman} berhasil dikirim. Status awal: Menunggu.`)
      setForm({
        id_alat: '',
        jumlah: 1,
        tgl_pinjam: isoDate(0),
        tgl_kembali_rencana: isoDate(3),
        catatan: '',
      })
    } catch (err) {
      setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  const inputCls = 'w-full min-h-[52px] px-4 py-2 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:ring-4 focus:ring-light-secondary-container focus:outline-none'

  return (
    <Layout role={user?.role} active="ajukan">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Form Ajukan Peminjaman</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">
          Rencana kembali tidak boleh sebelum tanggal pinjam. Maksimal 3 peminjaman aktif per peminjam dan status awal <b>Menunggu</b>.
        </p>
      </header>

      <div className="bg-light-secondary-container text-light-on-secondary-container rounded-lg p-4 flex flex-col sm:flex-row sm:items-center gap-3">
        <span className="material-symbols-outlined" aria-hidden="true">barcode_scan</span>
        <input value={scan} onChange={(event) => setScan(event.target.value)} onKeyDown={onScan}
          placeholder="Scan barcode alat lalu tekan Enter (opsional)"
          className="flex-1 min-h-[48px] px-4 py-2 rounded-md bg-white border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:outline-none" />
        <span className="font-body text-label-md">Scanner keyboard-wedge</span>
      </div>

      <form onSubmit={onSubmit} className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 lg:p-8 flex flex-col gap-5 max-w-3xl">
        <label className="flex flex-col gap-2">
          <span className="font-headline text-label-lg">Alat</span>
          <select value={form.id_alat} onChange={(event) => set('id_alat', event.target.value)} required className={inputCls}>
            <option value="">Pilih alat…</option>
            {alat.map((item) => (
              <option key={item.id_alat} value={item.id_alat}>
                {item.kode_alat} — {item.nama_alat} (stok {item.stok})
              </option>
            ))}
          </select>
          {selected && <span className="font-body text-label-sm text-light-on-surface-variant">Kategori: {selected.nama_kategori} · stok tersedia {selected.stok}</span>}
        </label>

        <div className="grid sm:grid-cols-3 gap-5">
          <label className="flex flex-col gap-2">
            <span className="font-headline text-label-lg">Jumlah</span>
            <input type="number" min={1} max={maxJumlah} value={form.jumlah} onChange={(event) => set('jumlah', event.target.value)} required className={inputCls} />
          </label>
          <label className="flex flex-col gap-2">
            <span className="font-headline text-label-lg">Tgl Pinjam</span>
            <input type="date" value={form.tgl_pinjam} onChange={(event) => set('tgl_pinjam', event.target.value)} required className={inputCls} />
          </label>
          <label className="flex flex-col gap-2">
            <span className="font-headline text-label-lg">Rencana Kembali</span>
            <input type="date" value={form.tgl_kembali_rencana} onChange={(event) => set('tgl_kembali_rencana', event.target.value)} required className={inputCls} />
          </label>
        </div>

        <label className="flex flex-col gap-2">
          <span className="font-headline text-label-lg">Catatan</span>
          <textarea rows={3} value={form.catatan} onChange={(event) => set('catatan', event.target.value)} placeholder="Opsional" className={inputCls + ' py-3'} />
        </label>

        {error && <p role="alert" className="text-label-md text-light-error">{error}</p>}
        {notice && <p role="status" className="text-label-md text-light-success">{notice}</p>}

        <div className="flex flex-wrap gap-3">
          <button type="submit" disabled={busy}
            className="inline-flex items-center justify-center gap-3 min-h-[56px] px-7 py-3 rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg hover:bg-light-primary-container disabled:opacity-60 cursor-pointer">
            <span className="material-symbols-outlined text-title-lg" aria-hidden="true">send</span>
            <span>{busy ? 'Mengirim…' : 'Ajukan Peminjaman'}</span>
          </button>
          <Link to="/daftar-peminjaman" className="inline-flex items-center justify-center gap-2 min-h-[56px] px-6 py-3 rounded-md border-2 border-light-outline-variant font-headline text-label-lg text-light-primary hover:bg-light-surface-container-low">
            <span className="material-symbols-outlined" aria-hidden="true">list_alt</span><span>Lihat Peminjaman Saya</span>
          </Link>
        </div>
      </form>
    </Layout>
  )
}
