import { useEffect, useState } from 'react'
import { Layout, getRole } from '../layout.jsx'
import { apiGet } from '../api.js'
export default function LogAktivitas() {
  const role = getRole(); const [rows, setRows] = useState([]); const [err, setErr] = useState('')
  useEffect(() => { apiGet('/api/log').then((d) => setRows(Array.isArray(d) ? d : (d?.data || []))).catch((e) => setErr(e.message)) }, [])
  return (
    <Layout role={role} active="log">
      <header className="flex flex-col gap-2"><h1 className="font-headline text-headline-md text-light-on-surface">Log Aktivitas</h1><p className="font-body text-body-lg text-light-on-surface-variant">Catatan otomatis dari trigger database (<code>log_aktivitas</code>).</p></header>
      {err && <p role="alert" className="text-label-md text-light-error">{err}</p>}
      <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm">
        <table className="w-full text-left border-collapse">
          <thead className="bg-light-surface-container-low border-b border-light-outline-variant"><tr>{['Waktu','Pengguna','Aktivitas','Keterangan'].map((h)=><th key={h} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant">{h}</th>)}</tr></thead>
          <tbody className="divide-y divide-light-outline-variant">
            {rows.length===0 ? <tr><td colSpan={4} className="px-6 py-8 text-body-md text-light-on-surface-variant">Belum ada data / backend belum tersambung.</td></tr> : rows.map((r)=>(<tr key={r.id_log} className="hover:bg-light-surface-container-low"><td className="px-6 py-5 text-body-md text-light-on-surface-variant tabular-nums">{r.waktu}</td><td className="px-6 py-5 text-body-md">{r.nama_lengkap||r.id_user||'-'}</td><td className="px-6 py-5 font-headline text-body-md">{r.aktivitas}</td><td className="px-6 py-5 text-body-md text-light-on-surface-variant">{r.keterangan||'-'}</td></tr>))}
          </tbody>
        </table>
      </div>
    </Layout>
  )
}
