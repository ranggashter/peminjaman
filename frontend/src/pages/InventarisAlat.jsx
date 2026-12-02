import { useEffect, useMemo, useState } from 'react'
import { Layout } from '../layout.jsx'
import { useAuth } from '../auth.jsx'
import { apiGet } from '../api.js'

const KONDISI = { baik: 'Baik', 'rusak ringan': 'Rusak Ringan', 'rusak berat': 'Rusak Berat' }

export default function InventarisAlat() {
  const { user } = useAuth()
  const [items, setItems] = useState([])
  const [error, setError] = useState('')
  const [query, setQuery] = useState('')
  const [expandedId, setExpandedId] = useState(null)

  useEffect(() => {
    let cancelled = false
    apiGet('/alat')
      .then((data) => { if (!cancelled) setItems(Array.isArray(data) ? data : []) })
      .catch((err) => { if (!cancelled) setError(err.message) })
    return () => { cancelled = true }
  }, [])

  const filtered = useMemo(() => {
    const needle = query.trim().toLowerCase()
    if (!needle) return items
    return items.filter((item) =>
      String(item.nama_alat || '').toLowerCase().includes(needle) ||
      String(item.kode_alat || '').toLowerCase().includes(needle) ||
      String(item.barcode || '').toLowerCase().includes(needle) ||
      String(item.nama_kategori || '').toLowerCase().includes(needle) ||
      (Array.isArray(item.units) && item.units.some((u) => String(u.kode_unit || '').toLowerCase().includes(needle)))
    )
  }, [items, query])

  return (
    <Layout role={user?.role} active="inventaris">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Inventaris Alat &amp; Barang</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">
          Daftar alat, stok tersedia, kondisi, dan kategori. Stok otomatis berkurang saat peminjaman disetujui dan bertambah saat dikembalikan.
        </p>
      </header>

      <div className="flex items-center gap-3">
        <input value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Cari nama alat, kode, barcode, kategori…"
          className="w-full max-w-md min-h-[48px] px-4 py-2 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:ring-4 focus:ring-light-secondary-container focus:outline-none" />
      </div>

      {error && <p role="alert" className="text-label-md text-light-error">Gagal memuat data alat: {error}</p>}

      <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm">
        <table className="w-full text-left border-collapse">
          <thead className="bg-light-surface-container-low border-b border-light-outline-variant">
            <tr>{['Kode', 'Barcode', 'Kode Unit', 'Nama Alat', 'Kategori', 'Stok', 'Dipinjam', 'Kondisi', 'Keterangan'].map((head) => (
              <th key={head} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant">{head}</th>
            ))}</tr>
          </thead>
          <tbody className="divide-y divide-light-outline-variant">
            {filtered.length === 0 ? (
              <tr><td colSpan={9} className="px-6 py-8 text-body-md text-light-on-surface-variant">{items.length === 0 ? 'Belum ada data alat.' : 'Tidak ada hasil pencarian.'}</td></tr>
            ) : filtered.map((item) => {
              const units = Array.isArray(item.units) ? item.units : []
              const isOpen = expandedId === item.id_alat
              return (
              <tr key={item.id_alat} className="hover:bg-light-surface-container-low transition-colors">
                <td className="px-6 py-5 font-headline text-body-md text-light-primary">{item.kode_alat}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface-variant">{item.barcode || item.kode_alat}</td>
                <td className="px-6 py-5">
                  {units.length === 0 ? (
                    <span className="text-light-on-surface-variant">-</span>
                  ) : (
                    <div className="flex flex-col gap-1">
                      <button type="button" onClick={() => setExpandedId(isOpen ? null : item.id_alat)}
                        className="text-left font-mono text-label-md text-light-primary hover:underline cursor-pointer">
                        {units[0].kode_unit}{units.length > 1 ? ` .. ${units[units.length - 1].kode_unit}` : ''}
                      </button>
                      {isOpen && (
                        <div className="flex flex-wrap gap-1 pt-1">
                          {units.map((u) => (
                            <span key={u.id_unit || u.kode_unit}
                              className={`px-2 py-0.5 rounded font-mono text-label-sm border ${u.status === 'dipinjam' ? 'bg-light-tertiary-container text-light-on-tertiary-container border-light-outline-variant' : 'bg-light-surface-container-low text-light-on-surface border-light-outline-variant'}`}>
                              {u.kode_unit}{u.status === 'dipinjam' ? ' (dipinjam)' : ''}
                            </span>
                          ))}
                        </div>
                      )}
                    </div>
                  )}
                </td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface">{item.nama_alat}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface">{item.nama_kategori || '-'}</td>
                <td className="px-6 py-5 font-headline text-body-md text-light-on-surface tabular-nums">{item.stok}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface-variant tabular-nums">{item.sedang_dipinjam ?? '-'}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface">{KONDISI[item.kondisi] || item.kondisi}</td>
                <td className="px-6 py-5 font-body text-body-md text-light-on-surface-variant">{item.keterangan || '-'}</td>
              </tr>
              )
            })}
          </tbody>
        </table>
      </div>
    </Layout>
  )
}
