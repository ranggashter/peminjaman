import { useCallback, useEffect, useMemo, useState } from 'react'
import { Layout, Badge } from '../layout.jsx'
import { useAuth } from '../auth.jsx'
import { useRoute } from '../router.jsx'
import { apiGet, apiPost } from '../api.js'

function isoToday() {
  const date = new Date()
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

export default function Pengembalian() {
  const { user } = useAuth()
  const { query } = useRoute()
  const preselect = query.get('id') || ''
  const [data, setData] = useState({ approved: [], riwayat: [] })
  const [form, setForm] = useState({ id_peminjaman: preselect, tgl_kembali: isoToday(), kondisi_kembali: 'baik', catatan: '' })
  const [notice, setNotice] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  const load = useCallback(async () => {
    try {
      const result = await apiGet('/pengembalian')
      setData({ approved: result.approved || [], riwayat: result.riwayat || [] })
      setForm((current) => ({ ...current, id_peminjaman: current.id_peminjaman || String(result.approved?.[0]?.id_peminjaman || '') }))
    } catch (err) {
      setError(err.message)
    }
  }, [])

  useEffect(() => { load() }, [load])

  const selected = useMemo(
    () => data.approved.find((item) => String(item.id_peminjaman) === String(form.id_peminjaman)) || null,
    [data.approved, form.id_peminjaman]
  )

  function set(key, value) {
    setForm((current) => ({ ...current, [key]: value }))
  }

  async function onSubmit(event) {
    event.preventDefault()
    setNotice('')
    setError('')
    setBusy(true)
    try {
      const result = await apiPost('/pengembalian', {
        id_peminjaman: Number(form.id_peminjaman),
        tgl_kembali: form.tgl_kembali,
        kondisi_kembali: form.kondisi_kembali,
        catatan: form.catatan,
      })
      const denda = Number(result.denda || 0)
      setNotice(`${result.message || 'Pengembalian dicatat.'} Stok alat sudah dipulihkan.${denda > 0 ? ' Denda: Rp ' + denda.toLocaleString('id-ID') + '.' : ''}`)
      setForm({ id_peminjaman: '', tgl_kembali: isoToday(), kondisi_kembali: 'baik', catatan: '' })
      load()
    } catch (err) {
      setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  const inputCls = 'w-full min-h-[52px] px-4 py-2 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:ring-4 focus:ring-light-secondary-container focus:outline-none'

  return (
    <Layout role={user?.role} active="pengembalian">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Pengembalian Alat</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">
          Proses peminjaman berstatus <b>Disetujui</b>. Keterlambatan dikenai denda Rp 2.000 per hari per unit.
        </p>
      </header>

      {error && <p role="alert" className="text-label-md text-light-error">{error}</p>}
      {notice && <p role="status" className="text-label-md text-light-success">{notice}</p>}

      <section className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 lg:p-8 flex flex-col gap-5 max-w-3xl">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <h2 className="font-headline text-title-md text-light-on-surface">Form Pengembalian</h2>
          <span className="font-body text-label-md text-light-on-surface-variant">{data.approved.length} peminjaman menunggu pengembalian</span>
        </div>

        {data.approved.length === 0 ? (
          <p className="text-body-md text-light-on-surface-variant">Tidak ada peminjaman berstatus Disetujui saat ini.</p>
        ) : (
          <form onSubmit={onSubmit} className="flex flex-col gap-5">
            <label className="flex flex-col gap-2">
              <span className="font-headline text-label-lg">Peminjaman</span>
              <select value={form.id_peminjaman} onChange={(event) => set('id_peminjaman', event.target.value)} required className={inputCls}>
                <option value="">Pilih peminjaman…</option>
                {data.approved.map((item) => (
                  <option key={item.id_peminjaman} value={item.id_peminjaman}>
                    PJM-{item.id_peminjaman} — {item.peminjam} — {item.nama_alat} ({item.jumlah} unit, rencana {item.tgl_kembali_rencana})
                  </option>
                ))}
              </select>
            </label>

            {selected && (
              <div className="bg-light-surface-container-low rounded-md p-4 grid sm:grid-cols-3 gap-3 text-label-md">
                <div><span className="text-light-on-surface-variant">Peminjam</span><p className="font-headline">{selected.peminjam}</p></div>
                <div><span className="text-light-on-surface-variant">Alat</span><p className="font-headline">{selected.nama_alat} ({selected.jumlah})</p></div>
                <div><span className="text-light-on-surface-variant">Rencana Kembali</span><p className="font-headline tabular-nums">{selected.tgl_kembali_rencana}</p></div>
              </div>
            )}

            <div className="grid sm:grid-cols-2 gap-5">
              <label className="flex flex-col gap-2">
                <span className="font-headline text-label-lg">Tanggal Kembali</span>
                <input type="date" value={form.tgl_kembali} onChange={(event) => set('tgl_kembali', event.target.value)} required className={inputCls} />
              </label>
              <label className="flex flex-col gap-2">
                <span className="font-headline text-label-lg">Kondisi Kembali</span>
                <select value={form.kondisi_kembali} onChange={(event) => set('kondisi_kembali', event.target.value)} className={inputCls}>
                  <option value="baik">Baik</option>
                  <option value="rusak ringan">Rusak Ringan</option>
                  <option value="rusak berat">Rusak Berat</option>
                </select>
              </label>
            </div>

            <label className="flex flex-col gap-2">
              <span className="font-headline text-label-lg">Catatan</span>
              <textarea rows={3} value={form.catatan} onChange={(event) => set('catatan', event.target.value)} placeholder="Opsional" className={inputCls + ' py-3'} />
            </label>

            <button type="submit" disabled={busy}
              className="inline-flex items-center justify-center gap-3 min-h-[56px] px-7 py-3 rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg hover:bg-light-primary-container disabled:opacity-60 cursor-pointer self-start">
              <span className="material-symbols-outlined text-title-lg" aria-hidden="true">undo</span>
              <span>{busy ? 'Memproses…' : 'Catat Pengembalian'}</span>
            </button>
          </form>
        )}
      </section>

      <section className="flex flex-col gap-4">
        <h2 className="font-headline text-headline-sm text-light-on-surface">Riwayat Pengembalian</h2>
        <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm">
          <table className="w-full text-left border-collapse">
            <thead className="bg-light-surface-container-low border-b border-light-outline-variant">
              <tr>{['No. Pinjam', 'Peminjam', 'Alat', 'Tgl Kembali', 'Kondisi', 'Terlambat', 'Denda', 'Petugas'].map((head) => (
                <th key={head} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant">{head}</th>
              ))}</tr>
            </thead>
            <tbody className="divide-y divide-light-outline-variant">
              {data.riwayat.length === 0 ? (
                <tr><td colSpan={8} className="px-6 py-8 text-body-md text-light-on-surface-variant">Belum ada pengembalian yang dicatat.</td></tr>
              ) : data.riwayat.map((row) => (
                <tr key={row.id_pengembalian} className="hover:bg-light-surface-container-low">
                  <td className="px-6 py-4 font-headline text-light-primary tabular-nums">PJM-{row.id_peminjaman}</td>
                  <td className="px-6 py-4">{row.peminjam}</td>
                  <td className="px-6 py-4">{row.nama_alat} ({row.jumlah})</td>
                  <td className="px-6 py-4 tabular-nums">{row.tgl_kembali}</td>
                  <td className="px-6 py-4 capitalize">{row.kondisi_kembali}</td>
                  <td className="px-6 py-4 tabular-nums">{Number(row.hari_terlambat) > 0 ? row.hari_terlambat + ' hari' : '-'}</td>
                  <td className="px-6 py-4 tabular-nums">{Number(row.denda) > 0 ? 'Rp ' + Number(row.denda).toLocaleString('id-ID') : '-'}</td>
                  <td className="px-6 py-4">{row.petugas || '-'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>
    </Layout>
  )
}
