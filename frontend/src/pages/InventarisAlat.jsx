import { useEffect, useState } from 'react'
import { Layout, getRole } from '../layout.jsx'
import { apiGet } from '../api.js'

const KONDISI = { baik: 'Baik', 'rusak ringan': 'Rusak Ringan', 'rusak berat': 'Rusak Berat' }

export default function InventarisAlat() {
  const role = getRole()
  const [items, setItems] = useState([])
  const [err, setErr] = useState('')
  const [q, setQ] = useState('')

  useEffect(() => {
    apiGet('/api/alat').then((d) => setItems(Array.isArray(d) ? d : (d?.data || []))).catch((e) => setErr(e.message))
  }, [])

  const filtered = items.filter((a) =>
    (a.nama_alat || '').toLowerCase().includes(q.toLowerCase()) ||
    (a.kode_alat || '').toLowerCase().includes(q.toLowerCase()) ||
    (a.kategori || a.nama_kategori || '').toLowerCase().includes(q.toLowerCase()))

  return (
    <Layout role={role} active="inventaris">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Inventaris Alat &amp; Barang</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">Daftar alat, stok tersedia, kondisi, dan kategori. Stok otomatis dikurangi saat peminjaman disetujui &amp; ditambah saat dikembalikan.</p>
      </header>

      <div className="flex items-center gap-3">
        <input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Cari nama alat, kode, kategori…"
          className="w-full max-w-md min-h-[48px] px-4 py-2 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:ring-4 focus:ring-light-secondary-container focus:outline-none" />
      </div>

      {err && <p role="alert" className="text-label-md text-light-error">Gagal memuat dari API: {err}</p>}

      <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm">
        <table className="w-full text-left border-collapse">
          <thead className="bg-light-surface-container-low border-b border-light-outline-variant">
            <tr>
              {['Kode','Barcode','Nama Alat','Kategori','Stok','Kondisi','Keterangan'].map((h) => <th key={h} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant">{h}</th>)}
            </tr>
          </thead>
          <tbody className="divide-y divide-light-outline-variant">
            {filtered.length === 0 ? (
              <tr><td colSpan={7} className="px-6 py-8 text-body-md text-light-on-surface-variant">{items.length === 0 ? 'Belum ada data / backend belum tersambung.' : 'Tidak ada hasil.'}</td></tr>
            ) : filtered.map((a) => (
              <tr key={a.id_alat} className="hover:bg-light-surface-container-low transition-colors duration-state-change">
                <td className="px-6 py-5 font-headline text-body-md text-light-primary">{a.kode_alat}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface-variant">{a.barcode || a.kode_alat}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface">{a.nama_alat}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface">{a.nama_kategori || a.kategori || '-'}</td>
                <td className="px-6 py-5 font-headline text-body-md text-light-on-surface tabular-nums">{a.stok}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface">{KONDISI[a.kondisi] || a.kondisi}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface-variant">{a.keterangan || '-'}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Layout>
  )
}
