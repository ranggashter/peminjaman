import { useCallback, useEffect, useState } from 'react'
import { Link, useRoute } from '../router.jsx'
import { Badge, Layout } from '../layout.jsx'
import { useAuth } from '../auth.jsx'
import { apiGet, apiPost } from '../api.js'
import BarcodeScanBar from '../components/BarcodeScanBar.jsx'

const STATUS_LABEL = { menunggu: 'Menunggu', disetujui: 'Disetujui', ditolak: 'Ditolak', dikembalikan: 'Dikembalikan' }

export default function DetailPeminjaman() {
  const { user, isPetugas } = useAuth()
  const { query } = useRoute()
  const id = query.get('id') || ''
  const [detail, setDetail] = useState(null)
  const [scannedUnits, setScannedUnits] = useState([])
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [note, setNote] = useState('')
  const [busy, setBusy] = useState(false)

  const load = useCallback(async () => {
    if (!id) return
    setError('')
    try {
      const res = await apiGet('/peminjaman/' + id)
      setDetail(res)
      if (Array.isArray(res.units) && res.units.length > 0) {
        setScannedUnits(res.units)
      }
    } catch (err) {
      setError(err.message)
    }
  }, [id])

  useEffect(() => { load() }, [load])

  async function onScanUnit(code) {
    setError(''); setNotice('')
    if (!detail) return
    try {
      const res = await apiGet('/scan?code=' + encodeURIComponent(code))
      if (!res.unit) {
        setError(`"${code}" bukan barcode unit spesifik. Scan label unit (mis. ${detail.kode_alat}-U01).`)
        return
      }
      if (Number(res.alat.id_alat) !== Number(detail.id_alat)) {
        setError(`Unit ${res.unit.kode_unit} bukan milik ${detail.nama_alat}.`)
        return
      }
      if (res.unit.status !== 'tersedia') {
        setError(`Unit ${res.unit.kode_unit} berstatus "${res.unit.status}" dan tidak tersedia.`)
        return
      }
      setScannedUnits((prev) => {
        if (prev.some((u) => u.id_unit === res.unit.id_unit)) return prev
        const next = [...prev, res.unit]
        return next.slice(0, Math.max(1, Number(detail.jumlah)))
      })
      setNotice(`Unit ${res.unit.kode_unit} ditambahkan ke daftar serah-terima.`)
    } catch (err) {
      setError(err.message)
    }
  }

  async function approve() {
    if (!window.confirm(`Setujui peminjaman PJM-${id}?`)) return
    setBusy(true); setError(''); setNotice('')
    try {
      await apiPost(`/peminjaman/${id}/setujui`, {
        unit_ids: scannedUnits.map((u) => u.id_unit),
      })
      setNotice('Peminjaman disetujui. Stok dan status unit telah diperbarui.')
      load()
    } catch (err) {
      setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  async function reject() {
    if (!window.confirm(`Tolak peminjaman PJM-${id}?`)) return
    setBusy(true); setError(''); setNotice('')
    try {
      await apiPost(`/peminjaman/${id}/tolak`, { catatan: note })
      setNotice('Pengajuan ditolak.')
      load()
    } catch (err) {
      setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  return (
    <Layout role={user?.role} active="daftar">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Detail Peminjaman &amp; Approval</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">{id ? 'Peminjaman #PJM-' + id : 'Buka halaman ini dari Daftar Peminjaman.'}</p>
      </header>

      {error && <p role="alert" className="text-label-md text-light-error">{error}</p>}
      {notice && <p role="status" className="text-label-md text-light-success">{notice}</p>}

      {!detail ? (
        <p className="text-body-md text-light-on-surface-variant">{id ? 'Memuat data…' : 'Parameter ?id= tidak ditemukan.'}</p>
      ) : (
        <section className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 lg:p-8 flex flex-col gap-5 max-w-3xl">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <h2 className="font-headline text-title-lg text-light-on-surface">Pengajuan #PJM-{detail.id_peminjaman}</h2>
            <Badge status={STATUS_LABEL[detail.status] || detail.status} />
          </div>

          <dl className="grid sm:grid-cols-2 gap-4 text-body-md">
            <div><dt className="text-light-on-surface-variant">Peminjam</dt><dd className="font-headline text-light-on-surface">{detail.peminjam || '-'}</dd></div>
            <div><dt className="text-light-on-surface-variant">Alat</dt><dd className="font-headline text-light-on-surface">{detail.nama_alat} ({detail.jumlah} unit)</dd></div>
            <div><dt className="text-light-on-surface-variant">Kategori</dt><dd className="text-light-on-surface">{detail.nama_kategori || '-'}</dd></div>
            <div><dt className="text-light-on-surface-variant">Kode Alat</dt><dd className="text-light-on-surface">{detail.kode_alat || '-'}</dd></div>
            <div><dt className="text-light-on-surface-variant">Tgl Pinjam</dt><dd className="text-light-on-surface tabular-nums">{detail.tgl_pinjam}</dd></div>
            <div><dt className="text-light-on-surface-variant">Rencana Kembali</dt><dd className="text-light-on-surface tabular-nums">{detail.tgl_kembali_rencana}</dd></div>
            <div className="sm:col-span-2">
              <dt className="text-light-on-surface-variant">Unit Terkait</dt>
              <dd className="flex flex-wrap gap-2 mt-1">
                {Array.isArray(detail.units) && detail.units.length > 0 ? detail.units.map((u) => (
                  <span key={u.id_unit} className="px-2.5 py-1 rounded bg-light-surface-container-low border border-light-outline-variant font-mono text-label-sm">
                    {u.kode_unit}
                  </span>
                )) : <span className="text-light-on-surface-variant">Dialokasikan otomatis saat disetujui</span>}
              </dd>
            </div>
            <div className="sm:col-span-2"><dt className="text-light-on-surface-variant">Catatan</dt><dd className="text-light-on-surface">{detail.catatan || '-'}</dd></div>
          </dl>

          {isPetugas && detail.status === 'menunggu' && (
            <div className="flex flex-col gap-4 pt-3 border-t border-light-outline-variant">
              <BarcodeScanBar
                onScan={onScanUnit}
                placeholder={`Scan label unit untuk diserahkan (maks. ${detail.jumlah} unit)`}
                hint="Opsional; kosongkan untuk alokasi otomatis"
                buttonLabel="Pilih Unit"
              />
              {scannedUnits.length > 0 && (
                <div className="flex flex-wrap items-center gap-2">
                  <span className="text-label-sm font-headline">Unit akan diserahkan ({scannedUnits.length}/{detail.jumlah}):</span>
                  {scannedUnits.map((u) => (
                    <button
                      key={u.id_unit}
                      type="button"
                      onClick={() => setScannedUnits((prev) => prev.filter((x) => x.id_unit !== u.id_unit))}
                      className="px-2.5 py-1 rounded bg-light-primary text-light-on-primary font-mono text-label-sm cursor-pointer"
                      title="Klik untuk hapus"
                    >
                      {u.kode_unit} ×
                    </button>
                  ))}
                </div>
              )}

              <label className="flex flex-col gap-2">
                <span className="font-headline text-label-lg">Catatan Penolakan <span className="text-light-on-surface-variant font-body">(opsional)</span></span>
                <input value={note} onChange={(event) => setNote(event.target.value)} placeholder="Contoh: stok sedang tidak tersedia"
                  className="w-full min-h-[48px] px-4 py-2 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:outline-none" />
              </label>
              <div className="flex flex-wrap gap-3">
                <button type="button" onClick={approve} disabled={busy}
                  className="inline-flex items-center gap-2 min-h-[48px] px-5 py-2 rounded-md bg-light-success text-light-on-success font-headline text-label-md hover:opacity-90 disabled:opacity-60 cursor-pointer">
                  <span className="material-symbols-outlined" aria-hidden="true">check</span>Setujui
                </button>
                <button type="button" onClick={reject} disabled={busy}
                  className="inline-flex items-center gap-2 min-h-[48px] px-5 py-2 rounded-md bg-light-error text-light-on-error font-headline text-label-md hover:opacity-90 disabled:opacity-60 cursor-pointer">
                  <span className="material-symbols-outlined" aria-hidden="true">close</span>Tolak
                </button>
              </div>
            </div>
          )}

          <div>
            <Link to="/daftar-peminjaman" className="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-md border border-light-outline-variant font-headline text-label-md text-light-primary hover:bg-light-surface-container-low">
              <span className="material-symbols-outlined" aria-hidden="true">arrow_back</span><span>Kembali ke Daftar</span>
            </Link>
          </div>
        </section>
      )}
    </Layout>
  )
}
