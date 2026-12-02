import { useEffect, useState } from 'react'
import { Layout } from '../layout.jsx'
import { useAuth } from '../auth.jsx'
import { apiGet } from '../api.js'

export default function LogAktivitas() {
  const { user } = useAuth()
  const [rows, setRows] = useState([])
  const [error, setError] = useState('')

  useEffect(() => {
    let cancelled = false
    apiGet('/log')
      .then((data) => { if (!cancelled) setRows(Array.isArray(data) ? data : []) })
      .catch((err) => { if (!cancelled) setError(err.message) })
    return () => { cancelled = true }
  }, [])

  return (
    <Layout role={user?.role} active="log">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Log Aktivitas</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">Catatan otomatis dari trigger database (<code>log_aktivitas</code>).</p>
      </header>

      {error && <p role="alert" className="text-label-md text-light-error">{error}</p>}

      <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm">
        <table className="w-full text-left border-collapse">
          <thead className="bg-light-surface-container-low border-b border-light-outline-variant">
            <tr>{['Waktu', 'Pengguna', 'Aktivitas', 'Keterangan'].map((head) => (
              <th key={head} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant">{head}</th>
            ))}</tr>
          </thead>
          <tbody className="divide-y divide-light-outline-variant">
            {rows.length === 0 ? (
              <tr><td colSpan={4} className="px-6 py-8 text-body-md text-light-on-surface-variant">Belum ada data log aktivitas.</td></tr>
            ) : rows.map((row) => (
              <tr key={row.id_log} className="hover:bg-light-surface-container-low">
                <td className="px-6 py-5 text-body-md text-light-on-surface-variant tabular-nums whitespace-nowrap">{row.waktu}</td>
                <td className="px-6 py-5 text-body-md text-light-on-surface">{row.nama_lengkap || '-'}</td>
                <td className="px-6 py-5 font-headline text-body-md text-light-on-surface">{row.aktivitas}</td>
                <td className="px-6 py-5 text-body-md text-light-on-surface-variant">{row.keterangan || '-'}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Layout>
  )
}
