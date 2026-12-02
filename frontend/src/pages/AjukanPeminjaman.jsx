import { useEffect, useMemo, useState } from 'react'
import { Link, useRoute } from '../router.jsx'
import { Layout } from '../layout.jsx'
import { useAuth } from '../auth.jsx'
import { apiGet, apiPost } from '../api.js'
import BarcodeScanBar from '../components/BarcodeScanBar.jsx'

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
  const [unitIds, setUnitIds] = useState([])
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

  const selected = useMemo(
    () => alat.find((item) => String(item.id_alat) === String(form.id_alat)) || null,
    [alat, form.id_alat]
  )
  const availableUnits = useMemo(
    () => (Array.isArray(selected?.units) ? selected.units.filter((u) => u.status === 'tersedia') : []),
    [selected]
  )
  const maxJumlah = Math.max(1, Number(selected?.stok || 1))

  function applyScannedCode(rawCode) {
    const raw = String(rawCode || '').toUpperCase().trim().replace(/^\*+/, '').replace(/\*+$/, '')
    if (!raw) return

    // 1) Cocokkan langsung dengan kode_unit di database.
    for (const item of alat) {
      const units = Array.isArray(item.units) ? item.units : []
      const unit = units.find((u) => String(u.kode_unit || '').toUpperCase().trim() === raw)
      if (unit) {
        if (unit.status !== 'tersedia') {
          setError(`Unit ${unit.kode_unit} (${item.nama_alat}) berstatus "${unit.status}" dan tidak dapat dipinjam.`)
          setNotice('')
          return
        }
        const sameTool = String(form.id_alat) === String(item.id_alat)
        const nextIds = sameTool
          ? (unitIds.includes(unit.id_unit) ? unitIds : [...unitIds, unit.id_unit])
          : [unit.id_unit]
        setForm((current) => ({ ...current, id_alat: String(item.id_alat), jumlah: nextIds.length }))
        setUnitIds(nextIds)
        setNotice(`Unit terdeteksi: ${unit.kode_unit} — ${item.nama_alat} (${nextIds.length} unit dipilih).`)
        setError('')
        return
      }
    }

    // 2) Fallback: cocokkan ke barcode / kode_alat induk.
    const needle = raw.replace(/-U\d{2,}$/, '').trim()
    const norm = (candidate) => String(candidate || '').toUpperCase().trim()
    const found = alat.find((item) => [item.barcode, item.kode_alat].filter(Boolean).map(norm).includes(needle))
      || alat.find((item) => [item.barcode, item.kode_alat].filter(Boolean).map(norm).some((c) => c && (needle.includes(c) || c.includes(needle))))
      || null

    if (found) {
      setForm((current) => ({ ...current, id_alat: String(found.id_alat), jumlah: 1 }))
      setUnitIds([])
      setNotice(`Alat terdeteksi: ${found.nama_alat} (${found.kode_alat}).`)
      setError('')
    } else {
      setError(`Barcode "${rawCode}" tidak ditemukan pada data alat atau unit.`)
      setNotice('')
    }
  }

  useEffect(() => {
    if (!barcode || alat.length === 0) return
    applyScannedCode(barcode)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [barcode, alat])

  function set(key, value) {
    if (key === 'id_alat') {
      setUnitIds([])
    }
    setForm((current) => ({ ...current, [key]: value }))
  }

  function toggleUnit(idUnit) {
    const exists = unitIds.includes(idUnit)
    const next = exists ? unitIds.filter((id) => id !== idUnit) : [...unitIds, idUnit]
    setUnitIds(next)
    setForm((current) => ({ ...current, jumlah: Math.max(1, next.length || 1) }))
  }

  async function onSubmit(event) {
    event.preventDefault()
    setNotice('')
    setError('')
    setBusy(true)
    try {
      const result = await apiPost('/peminjaman', {
        id_alat: Number(form.id_alat),
        jumlah: unitIds.length > 0 ? unitIds.length : Number(form.jumlah),
        unit_ids: unitIds,
        tgl_pinjam: form.tgl_pinjam,
        tgl_kembali_rencana: form.tgl_kembali_rencana,
        catatan: form.catatan,
      })
      setNotice(`Pengajuan PJM-${result.id_peminjaman} berhasil dikirim. Status awal: Menunggu.`)
      setUnitIds([])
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
          Scan barcode label unit (mis. <b>ALT-001-U01</b>) atau pilih alat secara manual. Maksimal 3 peminjaman aktif dan status awal <b>Menunggu</b>.
        </p>
      </header>

      <BarcodeScanBar
        onScan={applyScannedCode}
        placeholder="Scan barcode label unit (mis. ALT-001-U01) lalu tekan Enter"
        hint="Bisa scan berkali-kali untuk tambah unit"
      />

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

        {selected && availableUnits.length > 0 && (
          <div className="flex flex-col gap-2 bg-light-surface-container-low rounded-md p-4">
            <div className="flex items-center justify-between gap-2">
              <span className="font-headline text-label-md">Pilih Unit Spesifik <span className="font-body text-light-on-surface-variant">(opsional / otomatis terisi dari scan)</span></span>
              {unitIds.length > 0 && (
                <button type="button" onClick={() => setUnitIds([])} className="text-label-sm text-light-primary hover:underline cursor-pointer">
                  Reset pilihan ({unitIds.length})
                </button>
              )}
            </div>
            <div className="flex flex-wrap gap-2">
              {availableUnits.map((u) => {
                const picked = unitIds.includes(u.id_unit)
                return (
                  <button
                    key={u.id_unit}
                    type="button"
                    onClick={() => toggleUnit(u.id_unit)}
                    className={`px-3 py-1.5 rounded-md font-mono text-label-sm border cursor-pointer transition-colors ${
                      picked
                        ? 'bg-light-primary text-light-on-primary border-light-primary'
                        : 'bg-white text-light-on-surface border-light-outline-variant hover:bg-light-secondary-container'
                    }`}
                  >
                    {u.kode_unit}
                  </button>
                )
              })}
            </div>
          </div>
        )}

        <div className="grid sm:grid-cols-3 gap-5">
          <label className="flex flex-col gap-2">
            <span className="font-headline text-label-lg">Jumlah</span>
            <input
              type="number"
              min={1}
              max={maxJumlah}
              value={unitIds.length > 0 ? unitIds.length : form.jumlah}
              readOnly={unitIds.length > 0}
              onChange={(event) => set('jumlah', event.target.value)}
              required
              className={inputCls + (unitIds.length > 0 ? ' bg-light-surface-container-low' : '')}
            />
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
