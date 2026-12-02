import { useEffect, useState } from 'react'
import { Layout, Badge, KpiCard } from '../layout.jsx'
import { useAuth } from '../auth.jsx'
import { apiGet } from '../api.js'

const STATUS_LABEL = { menunggu: 'Menunggu', disetujui: 'Disetujui', ditolak: 'Ditolak', dikembalikan: 'Dikembalikan' }
const fmtRp = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID')

export default function Laporan() {
  const { user } = useAuth()
  const [from, setFrom] = useState('')
  const [to, setTo] = useState('')
  const [data, setData] = useState({ summary: null, rows: [] })
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(true)

  async function load(event) {
    if (event) event.preventDefault()
    setLoading(true)
    setError('')
    try {
      const params = new URLSearchParams()
      if (from) params.set('from', from)
      if (to) params.set('to', to)
      const query = params.toString()
      setData(await apiGet('/laporan/peminjaman' + (query ? '?' + query : '')))
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => { load() }, [])

  const summary = data.summary || { total: 0, menunggu: 0, disetujui: 0, ditolak: 0, dikembalikan: 0, denda: 0 }
  const rows = data.rows || []

  function exportCsv() {
    const header = ['No. Pinjam', 'Peminjam', 'Alat', 'Kategori', 'Jumlah', 'Tgl Pinjam', 'Rencana Kembali', 'Tgl Kembali', 'Denda', 'Status']
    const lines = rows.map((row) => [
      'PJM-' + row.id_peminjaman,
      row.peminjam,
      row.nama_alat,
      row.nama_kategori,
      row.jumlah,
      row.tgl_pinjam,
      row.tgl_kembali_rencana,
      row.tgl_kembali || '',
      row.denda,
      row.status,
    ])
    const escape = (value) => '"' + String(value ?? '').replace(/"/g, '""') + '"'
    const csv = [header, ...lines].map((line) => line.map(escape).join(',')).join('\r\n')
    const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' })
    const url = URL.createObjectURL(blob)
    const anchor = document.createElement('a')
    anchor.href = url
    anchor.download = 'laporan-peminjaman-' + new Date().toISOString().slice(0, 10) + '.csv'
    anchor.click()
    URL.revokeObjectURL(url)
  }

  return (
    <Layout role={user?.role} active="laporan">
      <style>{`@media print { aside, nav[aria-label="Navigasi Bawah"], .no-print { display:none !important; } main { padding:0 !important; max-width:none !important; } body { background:white; } }`}</style>
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Laporan &amp; Riwayat</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">Rekap peminjaman dan pengembalian dari view <code>v_laporan_peminjaman</code>.</p>
      </header>

      <form onSubmit={load} className="no-print flex flex-wrap items-end gap-3 bg-light-surface-container-low border border-light-outline-variant rounded-lg p-4">
        <label className="flex flex-col gap-1">
          <span className="font-headline text-label-md text-light-on-surface-variant">Dari Tanggal</span>
          <input type="date" value={from} onChange={(event) => setFrom(event.target.value)}
            className="min-h-[44px] px-3 rounded-md bg-white border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:outline-none" />
        </label>
        <label className="flex flex-col gap-1">
          <span className="font-headline text-label-md text-light-on-surface-variant">Sampai Tanggal</span>
          <input type="date" value={to} onChange={(event) => setTo(event.target.value)}
            className="min-h-[44px] px-3 rounded-md bg-white border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:outline-none" />
        </label>
        <button type="submit" className="inline-flex items-center gap-2 min-h-[44px] px-5 rounded-md bg-light-primary text-light-on-primary font-headline text-label-md cursor-pointer">
          <span className="material-symbols-outlined" aria-hidden="true">filter_alt</span><span>Terapkan</span>
        </button>
        <button type="button" onClick={exportCsv} className="inline-flex items-center gap-2 min-h-[44px] px-5 rounded-md border-2 border-light-primary text-light-primary font-headline text-label-md cursor-pointer">
          <span className="material-symbols-outlined" aria-hidden="true">download</span><span>CSV</span>
        </button>
        <button type="button" onClick={() => window.print()} className="inline-flex items-center gap-2 min-h-[44px] px-5 rounded-md border border-light-outline-variant font-headline text-label-md cursor-pointer">
          <span className="material-symbols-outlined" aria-hidden="true">print</span><span>Cetak</span>
        </button>
      </form>

      {error && <p role="alert" className="text-label-md text-light-error">{error}</p>}

      <section className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
        <KpiCard label="Total" val={summary.total} sub="Peminjaman" icon="analytics" iconBg="bg-light-surface-container-low" iconFg="text-light-primary" />
        <KpiCard label="Menunggu" val={summary.menunggu} sub="Belum diproses" icon="schedule" iconBg="bg-light-warning-container" iconFg="text-light-on-warning-container" />
        <KpiCard label="Disetujui" val={summary.disetujui} sub="Sedang dipinjam" icon="check_circle" iconBg="bg-light-success-container" iconFg="text-light-on-success-container" />
        <KpiCard label="Dikembalikan" val={summary.dikembalikan} sub="Selesai" icon="undo" iconBg="bg-light-secondary-container" iconFg="text-light-on-secondary-container" />
        <KpiCard label="Total Denda" val={fmtRp(summary.denda)} sub="Akumulasi" icon="payments" iconBg="bg-light-error-container" iconFg="text-light-on-error-container" />
      </section>

      <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm">
        <table className="w-full text-left border-collapse">
          <thead className="bg-light-surface-container-low border-b border-light-outline-variant">
            <tr>{['No. Pinjam', 'Peminjam', 'Alat', 'Kategori', 'Jumlah', 'Tgl Pinjam', 'Rencana Kembali', 'Tgl Kembali', 'Denda', 'Status'].map((head) => (
              <th key={head} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant whitespace-nowrap">{head}</th>
            ))}</tr>
          </thead>
          <tbody className="divide-y divide-light-outline-variant">
            {loading ? (
              <tr><td colSpan={10} className="px-6 py-8 text-body-md text-light-on-surface-variant">Memuat laporan…</td></tr>
            ) : rows.length === 0 ? (
              <tr><td colSpan={10} className="px-6 py-8 text-body-md text-light-on-surface-variant">Belum ada data pada periode ini.</td></tr>
            ) : rows.map((row) => (
              <tr key={row.id_peminjaman} className="hover:bg-light-surface-container-low">
                <td className="px-6 py-4 font-headline text-light-primary tabular-nums">PJM-{row.id_peminjaman}</td>
                <td className="px-6 py-4">{row.peminjam}</td>
                <td className="px-6 py-4">{row.nama_alat}</td>
                <td className="px-6 py-4">{row.nama_kategori}</td>
                <td className="px-6 py-4 tabular-nums">{row.jumlah}</td>
                <td className="px-6 py-4 tabular-nums whitespace-nowrap">{row.tgl_pinjam}</td>
                <td className="px-6 py-4 tabular-nums whitespace-nowrap">{row.tgl_kembali_rencana}</td>
                <td className="px-6 py-4 tabular-nums whitespace-nowrap">{row.tgl_kembali || '-'}</td>
                <td className="px-6 py-4 tabular-nums whitespace-nowrap">{Number(row.denda) > 0 ? fmtRp(row.denda) : '-'}</td>
                <td className="px-6 py-4"><Badge status={STATUS_LABEL[row.status] || row.status} /></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Layout>
  )
}
