import { useEffect, useState } from 'react'
import { Layout, Badge, getRole } from '../layout.jsx'
import { Link } from '../router.jsx'
import { apiGet } from '../api.js'

const STATUS_LABEL = { menunggu: 'Menunggu', disetujui: 'Disetujui', ditolak: 'Ditolak', dikembalikan: 'Dikembalikan' }

export default function DaftarPeminjaman() {
  const role = getRole()
  const [rows, setRows] = useState([])
  const [err, setErr] = useState('')

  useEffect(() => {
    apiGet('/api/peminjaman').then((d) => setRows(Array.isArray(d) ? d : (d?.data || []))).catch((e) => setErr(e.message))
  }, [])

  return (
    <Layout role={role} active="daftar">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Daftar Peminjaman</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">Semua pengajuan: menunggu, disetujui, ditolak, dikembalikan.</p>
      </header>
      {err && <p role="alert" className="text-label-md text-light-error">Gagal memuat dari API: {err}</p>}
      <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm">
        <table className="w-full text-left border-collapse">
          <thead className="bg-light-surface-container-low border-b border-light-outline-variant">
            <tr>{['No. Pinjam','Peminjam','Alat & Jumlah','Tgl Pinjam','Rencana Kembali','Status','Tindakan'].map((h) => <th key={h} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant">{h}</th>)}</tr>
          </thead>
          <tbody className="divide-y divide-light-outline-variant">
            {rows.length === 0 ? <tr><td colSpan={7} className="px-6 py-8 text-body-md text-light-on-surface-variant">Belum ada data / backend belum tersambung.</td></tr> : rows.map((r) => (
              <tr key={r.id_peminjaman} className="hover:bg-light-surface-container-low transition-colors duration-state-change">
                <td className="px-6 py-5 font-headline text-body-md text-light-primary tabular-nums">PJM-{r.id_peminjaman}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface">{r.peminjam || r.nama_lengkap || '-'}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface">{r.nama_alat || '-'} ({r.jumlah} unit)</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface-variant tabular-nums">{r.tgl_pinjam}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface-variant tabular-nums">{r.tgl_kembali_rencana}</td>
                <td className="px-6 py-5"><Badge status={STATUS_LABEL[r.status] || r.status} /></td>
                <td className="px-6 py-5 text-right"><Link to={'/detail-peminjaman?id=' + r.id_peminjaman} className="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-md bg-light-surface-container-low border border-light-outline-variant text-light-primary font-headline text-label-md hover:bg-light-secondary-container">Detail</Link></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Layout>
  )
}
