import { useEffect, useState } from 'react'
import { Link } from '../router.jsx'
import { Layout, ROLES, Badge, KpiCard, getRole } from '../layout.jsx'
import { apiGet } from '../api.js'

const STATUS_LABEL = { menunggu: 'Menunggu', disetujui: 'Disetujui', ditolak: 'Ditolak', dikembalikan: 'Dikembalikan' }
const cap = (s) => STATUS_LABEL[s] || s || '-'
const fmtRp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID')

function MiniBarChart({ data = [] }) {
  const max = Math.max(1, ...data.map((d) => Number(d[1] || 0)))
  const colors = ['bg-light-warning-container', 'bg-light-primary', 'bg-light-error-container', 'bg-light-success-container']
  return (
    <div className="flex flex-col gap-3">
      {data.map((d, i) => (
        <div key={d[0]} className="flex items-center gap-3">
          <span className="w-28 shrink-0 font-body text-label-md text-light-on-surface-variant">{d[0]}</span>
          <div className="flex-1 h-8 bg-light-surface-container-low rounded-md overflow-hidden">
            <div className={`h-full ${colors[i % colors.length]} rounded-md`} style={{ width: `${(Number(d[1] || 0) / max) * 100}%` }} />
          </div>
          <span className="w-10 text-right font-headline text-label-md tabular-nums">{d[1]}</span>
        </div>
      ))}
    </div>
  )
}

function Table({ cols, rows, empty = 'Belum ada data.' }) {
  return (
    <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm">
      {rows.length === 0 ? <p className="px-6 py-8 text-body-md text-light-on-surface-variant">{empty}</p> : (
        <table className="w-full text-left border-collapse">
          <thead className="bg-light-surface-container-low border-b border-light-outline-variant"><tr>{cols.map((c) => <th key={c} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant">{c}</th>)}</tr></thead>
          <tbody className="divide-y divide-light-outline-variant">{rows}</tbody>
        </table>
      )}
    </div>
  )
}

export default function Dashboard({ role: roleProp }) {
  const role = roleProp || getRole()
  const meta = ROLES[role] || ROLES.petugas
  const [data, setData] = useState(null)
  const [err, setErr] = useState('')

  useEffect(() => {
    let cancelled = false
    setData(null); setErr('')
    apiGet('/api/dashboard/' + role)
      .then((d) => { if (!cancelled) setData(d) })
      .catch((e) => { if (!cancelled) setErr(e.message) })
    return () => { cancelled = true }
  }, [role])

  const kpis = data?.kpis || []
  const name = data?.name || meta.name

  return (
    <Layout role={role} active="dashboard">
      <header className="flex flex-col gap-2">
        <div className="flex items-center gap-3">
          <h1 className="font-headline text-headline-md text-light-on-surface text-balance">Selamat datang, {name}</h1>
          <span className="inline-flex items-center px-3 py-1 rounded-full bg-light-primary text-light-on-primary font-label text-label-sm shrink-0">{meta.label}</span>
        </div>
        <p className="font-body text-body-lg text-light-on-surface-variant">{data?.subtitle || 'Memuat ringkasan...'}</p>
      </header>

      {err && <p role="alert" className="text-label-md text-light-error">Gagal memuat dashboard: {err}</p>}

      <section aria-label="Ringkasan Data" className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 items-stretch">
        {(kpis.length ? kpis : [['-','-','-'],['-','-','-'],['-','-','-'],['-','-','-']]).map((k, i) => (
          <KpiCard key={i} label={k[0]} val={k[1]} sub={k[2]}
            icon={['analytics','schedule','check_circle','inventory_2'][i] || 'analytics'}
            iconBg={i === 1 ? 'bg-light-warning-container' : 'bg-light-surface-container-low'} iconFg={i === 1 ? 'text-light-on-warning-container' : 'text-light-primary'} />
        ))}
      </section>

      <section aria-label="Aksi Cepat" className="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-6 lg:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
        <div className="flex flex-col gap-1">
          <h2 className="font-headline text-headline-sm text-light-on-surface">Aksi Cepat</h2>
          <p className="font-body text-body-md text-light-on-surface-variant">
            {role === 'admin' ? 'Kelola pengguna, lihat laporan, dan pantau data operasional.'
              : role === 'petugas' ? 'Tinjau pengajuan menunggu dan proses pengembalian barang.'
              : 'Ajukan peminjaman baru atau cek ketersediaan alat.'}
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-4">
          {data?.qaPrimary && <Link to={data.qaPrimary[1]} className="inline-flex items-center justify-center gap-3 min-h-[56px] px-7 py-3 rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg hover:bg-light-primary-container"><span className="material-symbols-outlined text-title-lg" aria-hidden="true">{data.qaPrimary[2]}</span><span>{data.qaPrimary[0]}</span></Link>}
          {data?.qaSecondary && <Link to={data.qaSecondary[1]} className="inline-flex items-center justify-center gap-3 min-h-[56px] px-7 py-3 rounded-md bg-light-surface-container-lowest text-light-primary border-2 border-light-primary font-headline text-label-lg hover:bg-light-secondary-container"><span className="material-symbols-outlined text-title-lg" aria-hidden="true">{data.qaSecondary[2]}</span><span>{data.qaSecondary[0]}</span></Link>}
        </div>
      </section>

      {role === 'admin' && data && (
        <>
          <section className="flex flex-col gap-4">
            <h2 className="font-headline text-headline-sm text-light-on-surface">Produktivitas Petugas</h2>
            <Table cols={['Petugas', 'Pending', 'Disetujui', 'Ditolak', 'Dikembalikan', 'Total']}
              rows={(data.petugas || []).map((p) => (
                <tr key={p.id_user}><td className="px-6 py-4 font-headline text-light-on-surface">{p.nama_lengkap}</td><td className="px-6 py-4 tabular-nums">{p.pending}</td><td className="px-6 py-4 tabular-nums">{p.disetujui}</td><td className="px-6 py-4 tabular-nums">{p.ditolak}</td><td className="px-6 py-4 tabular-nums">{p.dikembalikan}</td><td className="px-6 py-4 tabular-nums font-headline">{p.total}</td></tr>
              ))} empty="Belum ada data petugas." />
          </section>
          <section className="flex flex-col gap-4">
            <h2 className="font-headline text-headline-sm text-light-on-surface">Stok Barang</h2>
            <Table cols={['Alat', 'Kategori', 'Stok', 'Dipinjam', 'Kondisi']}
              rows={(data.stok || []).map((s, i) => (
                <tr key={i}><td className="px-6 py-4">{s.nama_alat}</td><td className="px-6 py-4">{s.nama_kategori}</td><td className="px-6 py-4 tabular-nums font-headline">{s.stok}</td><td className="px-6 py-4 tabular-nums">{s.dipinjam}</td><td className="px-6 py-4">{s.kondisi}</td></tr>
              ))} empty="Belum ada data alat." />
          </section>
        </>
      )}

      {role === 'petugas' && data?.chart && (
        <section className="flex flex-col gap-4">
          <h2 className="font-headline text-headline-sm text-light-on-surface">Grafik Tugas Approval</h2>
          <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 shadow-sm"><MiniBarChart data={data.chart} /></div>
        </section>
      )}

      {role === 'peminjam' && (
        <section className="flex flex-col gap-4">
          <div className="flex items-center justify-between gap-4">
            <h2 className="font-headline text-headline-sm text-light-on-surface">Barang Dipinjam / Jatuh Tempo</h2>
            <Link to="/daftar-peminjaman" className="min-h-[48px] px-4 inline-flex items-center gap-2 font-headline text-label-lg text-light-primary hover:underline"><span>Lihat Semua</span><span className="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span></Link>
          </div>
          <Table cols={['No. Pinjam', 'Alat', 'Tgl Pinjam', 'Jatuh Tempo', 'Status', 'Telat']}
            rows={(data?.rows || []).map((r) => (
              <tr key={r.id_peminjaman}><td className="px-6 py-4 font-headline text-light-primary tabular-nums">PJM-{r.id_peminjaman}</td><td className="px-6 py-4">{r.nama_alat} ({r.jumlah})</td><td className="px-6 py-4 tabular-nums">{r.tgl_pinjam}</td><td className="px-6 py-4 tabular-nums">{r.tgl_kembali_rencana}</td><td className="px-6 py-4"><Badge status={cap(r.status)} /></td><td className="px-6 py-4 tabular-nums">{Number(r.hari_telat) > 0 ? <span className="text-light-error font-headline">{r.hari_telat} hari</span> : '-'}</td></tr>
            ))} empty="Tidak ada peminjaman aktif." />
        </section>
      )}

      <section aria-label="Tabel" className="flex flex-col gap-4">
        <div className="flex items-center justify-between gap-4">
          <h2 className="font-headline text-headline-sm text-light-on-surface">{role === 'peminjam' ? 'Riwayat Peminjaman' : (data?.tableTitle || 'Data Terbaru')}</h2>
          {role !== 'peminjam' && <Link to={data?.seeAll || '/daftar-peminjaman'} className="min-h-[48px] px-4 inline-flex items-center gap-2 font-headline text-label-lg text-light-primary hover:underline"><span>Lihat Semua</span><span className="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span></Link>}
        </div>
        <Table
          cols={role === 'peminjam' ? ['No. Pinjam', 'Alat', 'Tgl Pinjam', 'Rencana Kembali', 'Status', 'Denda'] : ['No. Pinjam', 'Peminjam / Alat', 'Tgl Pinjam', 'Status']}
          rows={(role === 'peminjam' ? (data?.riwayat || []) : (data?.rows || [])).map((r, i) => (
            role === 'peminjam' ? (
              <tr key={r.id_peminjaman || i}><td className="px-6 py-4 font-headline text-light-primary tabular-nums">PJM-{r.id_peminjaman}</td><td className="px-6 py-4">{r.nama_alat}</td><td className="px-6 py-4 tabular-nums">{r.tgl_pinjam}</td><td className="px-6 py-4 tabular-nums">{r.tgl_kembali_rencana}</td><td className="px-6 py-4"><Badge status={cap(r.status)} /></td><td className="px-6 py-4 tabular-nums">{Number(r.denda) > 0 ? fmtRp(r.denda) : '-'}</td></tr>
            ) : (
              <tr key={r.id_peminjaman || i}><td className="px-6 py-4 font-headline text-light-primary tabular-nums">PJM-{r.id_peminjaman}</td><td className="px-6 py-4">{[r.peminjam, r.nama_alat || r.alat].filter(Boolean).join(' · ') || '-'}</td><td className="px-6 py-4 tabular-nums">{r.tgl_pinjam || '-'}</td><td className="px-6 py-4"><Badge status={cap(r.status)} /></td></tr>
            )
          ))} empty={data ? 'Belum ada data.' : 'Memuat data...'} />
      </section>
    </Layout>
  )
}