import { useEffect, useState } from 'react'
import { Link } from '../router.jsx'
import { Badge, Layout, KpiCard } from '../layout.jsx'
import { useAuth, ROLE_LABEL } from '../auth.jsx'
import { apiGet } from '../api.js'

const STATUS_LABEL = { menunggu: 'Menunggu', disetujui: 'Disetujui', ditolak: 'Ditolak', dikembalikan: 'Dikembalikan' }
const cap = (status) => STATUS_LABEL[status] || status || '-'
const fmtRp = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID')

function MiniBarChart({ data = [] }) {
  const max = Math.max(1, ...data.map((item) => Number(item[1] || 0)))
  const colors = ['bg-light-warning-container', 'bg-light-primary', 'bg-light-error-container', 'bg-light-success-container']
  return (
    <div className="flex flex-col gap-3">
      {data.map((item, index) => (
        <div key={item[0]} className="flex items-center gap-3">
          <span className="w-28 shrink-0 font-body text-label-md text-light-on-surface-variant">{item[0]}</span>
          <div className="flex-1 h-8 bg-light-surface-container-low rounded-md overflow-hidden">
            <div className={`h-full ${colors[index % colors.length]} rounded-md`} style={{ width: `${(Number(item[1] || 0) / max) * 100}%` }} />
          </div>
          <span className="w-10 text-right font-headline text-label-md tabular-nums">{item[1]}</span>
        </div>
      ))}
    </div>
  )
}

function Table({ cols, rows, empty = 'Belum ada data.' }) {
  return (
    <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm">
      {rows.length === 0 ? (
        <p className="px-6 py-8 text-body-md text-light-on-surface-variant">{empty}</p>
      ) : (
        <table className="w-full text-left border-collapse">
          <thead className="bg-light-surface-container-low border-b border-light-outline-variant">
            <tr>{cols.map((col) => <th key={col} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant">{col}</th>)}</tr>
          </thead>
          <tbody className="divide-y divide-light-outline-variant">{rows}</tbody>
        </table>
      )}
    </div>
  )
}

export default function Dashboard() {
  const { user } = useAuth()
  const role = user?.role || 'peminjam'
  const [data, setData] = useState(null)
  const [error, setError] = useState('')

  useEffect(() => {
    let cancelled = false
    setData(null)
    setError('')
    apiGet('/dashboard/' + role)
      .then((result) => { if (!cancelled) setData(result) })
      .catch((err) => { if (!cancelled) setError(err.message) })
    return () => { cancelled = true }
  }, [role])

  const kpis = data?.kpis || []
  const name = data?.name || user?.nama_lengkap || ''

  return (
    <Layout role={role} active="dashboard">
      <header className="flex flex-col gap-2">
        <div className="flex flex-wrap items-center gap-3">
          <h1 className="font-headline text-headline-md text-light-on-surface text-balance">Selamat datang, {name}</h1>
          <span className="inline-flex items-center px-3 py-1 rounded-full bg-light-primary text-light-on-primary font-label text-label-sm shrink-0">
            {ROLE_LABEL[role] || role}
          </span>
        </div>
        <p className="font-body text-body-lg text-light-on-surface-variant">{data?.subtitle || 'Memuat ringkasan…'}</p>
      </header>

      {error && <p role="alert" className="text-label-md text-light-error">Gagal memuat dashboard: {error}</p>}

      <section aria-label="Ringkasan Data" className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 items-stretch">
        {(kpis.length ? kpis : Array.from({ length: 4 }, () => ['-', '…', ''])).map((kpi, index) => (
          <KpiCard key={index} label={kpi[0]} val={kpi[1]} sub={kpi[2]}
            icon={['analytics', 'schedule', 'check_circle', 'inventory_2'][index] || 'analytics'}
            iconBg={index === 1 ? 'bg-light-warning-container' : 'bg-light-surface-container-low'}
            iconFg={index === 1 ? 'text-light-on-warning-container' : 'text-light-primary'} />
        ))}
      </section>

      <section aria-label="Aksi Cepat" className="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-6 lg:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
        <div className="flex flex-col gap-1">
          <h2 className="font-headline text-headline-sm text-light-on-surface">Aksi Cepat</h2>
          <p className="font-body text-body-md text-light-on-surface-variant">
            {role === 'admin' && 'Kelola pengguna, lihat laporan, dan pantau data operasional.'}
            {role === 'petugas' && 'Tinjau pengajuan menunggu dan proses pengembalian barang.'}
            {role === 'peminjam' && 'Ajukan peminjaman baru atau cek ketersediaan alat.'}
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-4">
          {data?.qaPrimary && (
            <Link to={data.qaPrimary[1]} className="inline-flex items-center justify-center gap-3 min-h-[56px] px-7 py-3 rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg hover:bg-light-primary-container">
              <span className="material-symbols-outlined text-title-lg" aria-hidden="true">{data.qaPrimary[2]}</span><span>{data.qaPrimary[0]}</span>
            </Link>
          )}
          {data?.qaSecondary && (
            <Link to={data.qaSecondary[1]} className="inline-flex items-center justify-center gap-3 min-h-[56px] px-7 py-3 rounded-md bg-light-surface-container-lowest text-light-primary border-2 border-light-primary font-headline text-label-lg hover:bg-light-secondary-container">
              <span className="material-symbols-outlined text-title-lg" aria-hidden="true">{data.qaSecondary[2]}</span><span>{data.qaSecondary[0]}</span>
            </Link>
          )}
        </div>
      </section>

      {role === 'admin' && data && (
        <>
          <section className="flex flex-col gap-4">
            <h2 className="font-headline text-headline-sm text-light-on-surface">Produktivitas Petugas</h2>
            <Table cols={['Petugas', 'Pending', 'Disetujui', 'Ditolak', 'Dikembalikan', 'Total']}
              rows={(data.petugas || []).map((petugas) => (
                <tr key={petugas.id_user}>
                  <td className="px-6 py-4 font-headline text-light-on-surface">{petugas.nama_lengkap}</td>
                  <td className="px-6 py-4 tabular-nums">{petugas.pending}</td>
                  <td className="px-6 py-4 tabular-nums">{petugas.disetujui}</td>
                  <td className="px-6 py-4 tabular-nums">{petugas.ditolak}</td>
                  <td className="px-6 py-4 tabular-nums">{petugas.dikembalikan}</td>
                  <td className="px-6 py-4 tabular-nums font-headline">{petugas.total}</td>
                </tr>
              ))} empty="Belum ada data petugas." />
          </section>
          <section className="flex flex-col gap-4">
            <h2 className="font-headline text-headline-sm text-light-on-surface">Stok Barang</h2>
            <Table cols={['Alat', 'Kategori', 'Stok', 'Dipinjam', 'Kondisi']}
              rows={(data.stok || []).map((item, index) => (
                <tr key={index}>
                  <td className="px-6 py-4">{item.nama_alat}</td>
                  <td className="px-6 py-4">{item.nama_kategori}</td>
                  <td className="px-6 py-4 tabular-nums font-headline">{item.stok}</td>
                  <td className="px-6 py-4 tabular-nums">{item.dipinjam}</td>
                  <td className="px-6 py-4 capitalize">{item.kondisi}</td>
                </tr>
              ))} empty="Belum ada data alat." />
          </section>
        </>
      )}

      {role === 'petugas' && data?.chart && (
        <section className="flex flex-col gap-4">
          <h2 className="font-headline text-headline-sm text-light-on-surface">Grafik Tugas Approval</h2>
          <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 shadow-sm">
            <MiniBarChart data={data.chart} />
          </div>
        </section>
      )}

      {role === 'peminjam' && (
        <section className="flex flex-col gap-4">
          <div className="flex items-center justify-between gap-4">
            <h2 className="font-headline text-headline-sm text-light-on-surface">Barang Dipinjam / Jatuh Tempo</h2>
            <Link to="/daftar-peminjaman" className="min-h-[48px] px-4 inline-flex items-center gap-2 font-headline text-label-lg text-light-primary hover:underline">
              <span>Lihat Semua</span><span className="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span>
            </Link>
          </div>
          <Table cols={['No. Pinjam', 'Alat', 'Tgl Pinjam', 'Jatuh Tempo', 'Status', 'Telat']}
            rows={(data?.rows || []).map((row) => (
              <tr key={row.id_peminjaman}>
                <td className="px-6 py-4 font-headline text-light-primary tabular-nums">PJM-{row.id_peminjaman}</td>
                <td className="px-6 py-4">{row.nama_alat} ({row.jumlah})</td>
                <td className="px-6 py-4 tabular-nums">{row.tgl_pinjam}</td>
                <td className="px-6 py-4 tabular-nums">{row.tgl_kembali_rencana}</td>
                <td className="px-6 py-4"><Badge status={cap(row.status)} /></td>
                <td className="px-6 py-4 tabular-nums">{Number(row.hari_telat) > 0 ? <span className="text-light-error font-headline">{row.hari_telat} hari</span> : '-'}</td>
              </tr>
            ))} empty="Tidak ada peminjaman aktif." />
        </section>
      )}

      <section aria-label="Tabel" className="flex flex-col gap-4">
        <div className="flex items-center justify-between gap-4">
          <h2 className="font-headline text-headline-sm text-light-on-surface">
            {role === 'peminjam' ? 'Riwayat Peminjaman' : (data?.tableTitle || 'Data Terbaru')}
          </h2>
          {role !== 'peminjam' && (
            <Link to={data?.seeAll || '/daftar-peminjaman'} className="min-h-[48px] px-4 inline-flex items-center gap-2 font-headline text-label-lg text-light-primary hover:underline">
              <span>Lihat Semua</span><span className="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span>
            </Link>
          )}
        </div>
        <Table
          cols={role === 'peminjam' ? ['No. Pinjam', 'Alat', 'Tgl Pinjam', 'Rencana Kembali', 'Status', 'Denda'] : ['No. Pinjam', 'Peminjam / Alat', 'Tgl Pinjam', 'Status']}
          rows={(role === 'peminjam' ? (data?.riwayat || []) : (data?.rows || [])).map((row, index) => (
            role === 'peminjam' ? (
              <tr key={row.id_peminjaman || index}>
                <td className="px-6 py-4 font-headline text-light-primary tabular-nums">PJM-{row.id_peminjaman}</td>
                <td className="px-6 py-4">{row.nama_alat}</td>
                <td className="px-6 py-4 tabular-nums">{row.tgl_pinjam}</td>
                <td className="px-6 py-4 tabular-nums">{row.tgl_kembali_rencana}</td>
                <td className="px-6 py-4"><Badge status={cap(row.status)} /></td>
                <td className="px-6 py-4 tabular-nums">{Number(row.denda) > 0 ? fmtRp(row.denda) : '-'}</td>
              </tr>
            ) : (
              <tr key={row.id_peminjaman || index}>
                <td className="px-6 py-4 font-headline text-light-primary tabular-nums">PJM-{row.id_peminjaman}</td>
                <td className="px-6 py-4">{[row.peminjam, row.nama_alat].filter(Boolean).join(' · ') || '-'}</td>
                <td className="px-6 py-4 tabular-nums">{row.tgl_pinjam || '-'}</td>
                <td className="px-6 py-4"><Badge status={cap(row.status)} /></td>
              </tr>
            )
          ))}
          empty={data ? 'Belum ada data.' : 'Memuat data…'}
        />
      </section>
    </Layout>
  )
}
