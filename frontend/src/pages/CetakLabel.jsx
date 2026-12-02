import { useEffect, useMemo, useState } from 'react'
import { Layout } from '../layout.jsx'
import { useAuth } from '../auth.jsx'
import { apiGet } from '../api.js'

// Code39 sederhana untuk render barcode bergaris (SVG), tanpa dependency eksternal.
const C39 = {
  '0':'nnnwwnwnn','1':'wnnwnnnnw','2':'nnwwnnnnw','3':'wnwwnnnnn','4':'nnnwwnnnw','5':'wnnwwnnnn','6':'nnwwwnnnn','7':'nnnwnnwnw','8':'wnnwnnwnn','9':'nnwwnnwnn',
  A:'wnnnnwnnw',B:'nnwnnwnnw',C:'wnwnnwnnn',D:'nnnnwwnnw',E:'wnnnwwnnn',F:'nnwnwwnnn',G:'nnnnnwwnw',H:'wnnnnwwnn',I:'nnwnnwwnn',J:'nnnnwwwnn',
  K:'wnnnnnnww',L:'nnwnnnnww',M:'wnwnnnnwn',N:'nnnnwnnww',O:'wnnnwnnwn',P:'nnwnwnnwn',Q:'nnnnnnwww',R:'wnnnnnwwn',S:'nnwnnnwwn',T:'nnnnwnwwn',
  U:'wwnnnnnnw',V:'nwwnnnnnw',W:'wwwnnnnnn',X:'nwnnwnnnw',Y:'wwnnwnnnn',Z:'nwwnwnnnn','-':'nwnnnnwnw','.':'wwnnnnwnn',' ':'nwwnnnwnn','*':'nwnnwnwnn',
}

function Barcode({ value }) {
  const code = '*' + String(value || '').toUpperCase().replace(/[^0-9A-Z\-. ]/g, '') + '*'
  const bars = []
  let x = 10
  for (let i = 0; i < code.length; i++) {
    const pat = C39[code[i]] || C39['-']
    for (let j = 0; j < 9; j++) {
      const wide = pat[j] === 'w'
      const w = wide ? 3 : 1
      const isBar = j % 2 === 0
      if (isBar) bars.push(<rect key={i + '-' + j} x={x} y={10} width={w} height={60} fill="#111827" />)
      x += w
    }
    x += 2 // gap antar karakter
  }
  const width = x + 10
  return (
    <svg viewBox={`0 0 ${width} 90`} className="w-full h-20" role="img" aria-label={`Barcode ${value}`}>
      <rect x="0" y="0" width={width} height="90" fill="white" />
      {bars}
    </svg>
  )
}

export default function CetakLabel() {
  const { user } = useAuth()
  const role = user?.role
  const [items, setItems] = useState([])
  const [err, setErr] = useState('')
  const [selected, setSelected] = useState({})
  const [qty, setQty] = useState({})

  useEffect(() => {
    apiGet('/api/alat').then((d) => {
      const list = Array.isArray(d) ? d : (d?.data || [])
      setItems(list)
      const sel = {}; const q = {}
      list.forEach((a) => {
        const unitCount = Array.isArray(a.units) && a.units.length > 0 ? a.units.length : (Number(a.stok) || 1)
        sel[a.id_alat] = true
        q[a.id_alat] = Math.max(1, unitCount)
      })
      setSelected(sel); setQty(q)
    }).catch((e) => setErr(e.message))
  }, [])

  const labels = useMemo(() => {
    const out = []
    for (const a of items.filter((x) => selected[x.id_alat])) {
      const dbUnits = Array.isArray(a.units) ? a.units : []
      const maxCount = Math.max(1, dbUnits.length || Number(a.stok) || 1)
      const n = Math.max(1, Math.min(maxCount, Number(qty[a.id_alat] || maxCount)))

      if (dbUnits.length > 0) {
        const chosen = dbUnits.slice(0, n)
        chosen.forEach((u, idx) => {
          out.push({ ...a, uid: u.kode_unit, unitStatus: u.status, copy: idx + 1, total: chosen.length })
        })
      } else {
        const base = String(a.barcode || a.kode_alat || ('ALT-' + a.id_alat)).toUpperCase().replace(/\s+/g, '-')
        for (let i = 1; i <= n; i++) {
          const uid = `${base}-U${String(i).padStart(2, '0')}`
          out.push({ ...a, uid, copy: i, total: n })
        }
      }
    }
    return out
  }, [items, selected, qty])

  function toggle(id) { setSelected((s) => ({ ...s, [id]: !s[id] })) }
  function toggleAll(on) { const s = {}; items.forEach((a) => { s[a.id_alat] = on }); setSelected(s) }

  return (
    <Layout role={role} active="cetak-label">
      <style>{`@media print { aside, nav[aria-label="Navigasi Bawah"], .no-print { display:none !important; } main { padding:0 !important; max-width:none !important; } body { background:white; } .print-card { break-inside:avoid; border:1px solid #374151; } }`}</style>
      <header className="flex flex-col gap-2 no-print">
        <h1 className="font-headline text-headline-md text-light-on-surface">Cetak Label Barang</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">Setiap label memiliki ID unik meskipun barang sama, dan memakai barcode bergaris (Code39).</p>
      </header>

      {err && <p role="alert" className="text-label-md text-light-error no-print">{err}</p>}

      <div className="flex flex-wrap items-center gap-3 no-print">
        <button type="button" onClick={() => toggleAll(true)} className="min-h-[44px] px-4 py-2 rounded-md border border-light-outline-variant font-headline text-label-md cursor-pointer">Pilih Semua</button>
        <button type="button" onClick={() => toggleAll(false)} className="min-h-[44px] px-4 py-2 rounded-md border border-light-outline-variant font-headline text-label-md cursor-pointer">Kosongkan</button>
        <button type="button" onClick={() => window.print()} className="min-h-[44px] px-5 py-2 rounded-md bg-light-primary text-light-on-primary font-headline text-label-md cursor-pointer inline-flex items-center gap-2">
          <span className="material-symbols-outlined text-title-md" aria-hidden="true">print</span><span>Cetak Label</span>
        </button>
        <span className="text-label-md text-light-on-surface-variant">{labels.length} label unik akan dicetak</span>
      </div>

      <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-x-auto shadow-sm no-print">
        <table className="w-full text-left border-collapse">
          <thead className="bg-light-surface-container-low border-b border-light-outline-variant"><tr>{['Pilih','Kode','Barcode Asal','Nama Alat','Jumlah Label'].map((h) => <th key={h} className="px-6 py-4 font-headline text-label-md text-light-on-surface-variant">{h}</th>)}</tr></thead>
          <tbody className="divide-y divide-light-outline-variant">
            {items.length === 0 ? <tr><td colSpan={5} className="px-6 py-8 text-body-md text-light-on-surface-variant">Belum ada data alat.</td></tr> : items.map((a) => {
              const maxQty = Math.max(1, (Array.isArray(a.units) && a.units.length) || Number(a.stok) || 1)
              return (
              <tr key={a.id_alat}>
                <td className="px-6 py-4"><input type="checkbox" checked={!!selected[a.id_alat]} onChange={() => toggle(a.id_alat)} className="w-5 h-5" /></td>
                <td className="px-6 py-4 font-headline text-light-primary">{a.kode_alat}</td>
                <td className="px-6 py-4">{a.barcode || a.kode_alat}</td>
                <td className="px-6 py-4">{a.nama_alat}</td>
                <td className="px-6 py-4"><input type="number" min="1" max={maxQty} value={qty[a.id_alat] || 1} onChange={(e) => setQty((q) => ({ ...q, [a.id_alat]: e.target.value }))} className="w-20 min-h-[40px] px-2 rounded-md border-2 border-light-outline-variant" /></td>
              </tr>
              )
            })}
          </tbody>
        </table>
      </div>

      <section aria-label="Pratinjau Label" className="flex flex-col gap-4">
        <h2 className="font-headline text-headline-sm text-light-on-surface no-print">Pratinjau Label</h2>
        <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
          {labels.map((a) => (
            <div key={a.uid} className="print-card border-2 border-light-outline-variant rounded-md p-4 bg-white flex flex-col gap-2 break-inside-avoid">
              <div className="flex items-start justify-between gap-2">
                <div>
                  <p className="font-headline text-title-md text-light-on-surface">{a.nama_alat}</p>
                  <p className="font-body text-body-md text-light-on-surface-variant">{a.nama_kategori || 'Alat'}</p>
                </div>
                <span className="shrink-0 px-2 py-1 rounded bg-light-surface-container-low font-label text-label-sm">{a.copy}/{a.total}</span>
              </div>
              <Barcode value={a.uid} />
              <div className="flex items-center justify-between gap-2">
                <p className="font-mono text-label-md text-light-on-surface tracking-wider">{a.uid}</p>
                <p className="font-body text-label-sm text-light-on-surface-variant">Kode: {a.kode_alat}</p>
              </div>
            </div>
          ))}
        </div>
      </section>
    </Layout>
  )
}