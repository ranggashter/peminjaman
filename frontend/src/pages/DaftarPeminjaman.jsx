import { useCallback, useEffect, useState } from 'react'
import { Link } from '../router.jsx'
import { Badge, Layout } from '../layout.jsx'
import { useAuth } from '../auth.jsx'
import { apiGet, apiPost } from '../api.js'

const STATUS_LABEL = { menunggu: 'Menunggu', disetujui: 'Disetujui', ditolak: 'Ditolak', dikembalikan: 'Dikembalikan' }

export default function DaftarPeminjaman() {
  const { user, isPetugas } = useAuth()
  const role = user?.role
  const [rows, setRows] = useState([])
  const [status, setStatus] = useState('')
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [loading, setLoading] = useState(true)

  const load = useCallback(async () => {
    setLoading(true)
    setError('')
    try {
      const data = await apiGet('/peminjaman' + (status ? '?status=' + encodeURIComponent(status) : ''))
      setRows(Array.isArray(data) ? data : [])
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }, [status])

  useEffect(() => { load() }, [load])

  async function approve(row) {
    if (!window.confirm(`Setujui peminjaman PJM-${row.id_peminjaman}?`)) return
    setError('')
    setNotice('')
    try {
      await apiPost(`/peminjaman/${row.id_peminjaman}/setujui`, {})
      setNotice(`PJM-${row.id_peminjaman} disetujui. Stok alat telah dikurangi.`)
      load()
    } catch (err) {
      setError(err.message)
    }
  }

  return (
    <Layout role={role} active="daftar">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">{role === 'peminjam' ? 'Peminjaman Saya' : 'Data Peminjaman & Approval'}</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">
          {role === 'peminjam'
            ? 'Pantau seluruh pengajuan dan status peminjaman Anda.'
            : 'Tinjau pengajuan, setujui, atau tolak peminjaman yang masuk.'}
        </p>
      </header>

      {error && <p role="alert" className="text-label-md text-light-error">{error}</p>}
      {notice && <p role="status" className="text-label-md text-light-success">{notice}</p>}

      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex items-center gap-2">
          <label className="font-headline text-label-md text-light-on-surface-variant" htmlFor="status-filter">Status</label>
          <select id="status-filter" value={status} onChange={(event) => setStatus(event.target.value)}
            className="min-h-[44px] px-3 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:outline-none">
            <option value="">Semua</option>
            {Object.entries(STATUS_LABEL).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
          </select>
        </div>
        {role === 'peminjam' && (
          <Link to="/ajukan-peminjaman" className="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-md bg-light-primary text-light-on-primary font-headline text-label-md hover:bg-light-primary-container">
            <span className="material-symbols-outlined" aria-hidden="true">add_circle</span><span>Ajukan Baru</span>
          </Link>
        )}
      </div>

      <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm">
        <table className="w-full text-left border-collapse">
          <thead className="bg-light-surface-container-low border-b border-light-outline-variant">
            <tr>{['No. Pinjam', 'Peminjam', 'Alat & Jumlah', 'Tgl Pinjam', 'Rencana Kembali', 'Status', 'Tindakan'].map((head) => (
              <th key={head} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant">{head}</th>
            ))}</tr>
          </thead>
          <tbody className="divide-y divide-light-outline-variant">
            {loading ? (
              <tr><td colSpan={7} className="px-6 py-8 text-body-md text-light-on-surface-variant">Memuat data…</td></tr>
            ) : rows.length === 0 ? (
              <tr><td colSpan={7} className="px-6 py-8 text-body-md text-light-on-surface-variant">Belum ada data peminjaman.</td></tr>
            ) : rows.map((row) => (
              <tr key={row.id_peminjaman} className="hover:bg-light-surface-container-low transition-colors">
                <td className="px-6 py-5 font-headline text-body-md text-light-primary tabular-nums">PJM-{row.id_peminjaman}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface">{row.peminjam || '-'}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface">
                  <div>{row.nama_alat} ({row.jumlah} unit)</div>
                  {Array.isArray(row.units) && row.units.length > 0 && (
                    <div className="font-mono text-label-sm text-light-on-surface-variant">
                      {row.units.map((u) => u.kode_unit).join(', ')}
                    </div>
                  )}
                </td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface-variant tabular-nums">{row.tgl_pinjam}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface-variant tabular-nums">{row.tgl_kembali_rencana}</td>
                <td className="px-6 py-5"><Badge status={STATUS_LABEL[row.status] || row.status} /></td>
                <td className="px-6 py-5">
                  <div className="flex flex-wrap gap-2">
                    <Link to={'/detail-peminjaman?id=' + row.id_peminjaman}
                      className="inline-flex items-center justify-center min-h-[40px] px-3 py-1 rounded-md bg-light-surface-container-low border border-light-outline-variant text-light-primary font-headline text-label-md hover:bg-light-secondary-container">
                      Detail
                    </Link>
                    {isPetugas && row.status === 'menunggu' && (
                      <button type="button" onClick={() => approve(row)}
                        className="inline-flex items-center gap-1 min-h-[40px] px-3 py-1 rounded-md bg-light-success text-light-on-success font-headline text-label-md hover:opacity-90 cursor-pointer">
                        <span className="material-symbols-outlined text-title-md" aria-hidden="true">check</span>Setujui
                      </button>
                    )}
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Layout>
  )
}
