import { useEffect, useState } from 'react'
import { Layout, Badge, getRole } from '../layout.jsx'
import { apiGet, apiPost } from '../api.js'

const STATUS_LABEL = { menunggu: 'Menunggu', disetujui: 'Disetujui', ditolak: 'Ditolak', dikembalikan: 'Dikembalikan' }

export default function DetailPeminjaman() {
  const role = getRole()
  const id = new URLSearchParams(window.location.search).get('id')
  const [d, setD] = useState(null); const [err, setErr] = useState(''); const [msg, setMsg] = useState('')

  function load() { if (id) apiGet('/api/peminjaman/' + id).then(setD).catch((e) => setErr(e.message)) }
  useEffect(load, [id])

  async function setujui() { try { await apiPost('/api/peminjaman/' + id + '/setujui', {}); setMsg('Disetujui. Stok dikurangi.'); load() } catch (e) { setErr(e.message) } }
  async function tolak() { const catatan = prompt('Catatan penolakan:') || ''; try { await apiPost('/api/peminjaman/' + id + '/tolak', { catatan }); setMsg('Ditolak.'); load() } catch (e) { setErr(e.message) } }

  const petugas = role === 'petugas' || role === 'admin'
  return (
    <Layout role={role} active="detail">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Detail Peminjaman &amp; Approval</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">{id ? 'Peminjaman #PJM-' + id : 'Buka dari Daftar Peminjaman (parameter ?id=).'}</p>
      </header>
      {err && <p role="alert" className="text-label-md text-light-error">{err}</p>}
      {msg && <p role="status" className="text-label-md text-light-success">{msg}</p>}
      {!d ? <p className="text-body-md text-light-on-surface-variant">Belum ada data / backend belum tersambung.</p> : (
        <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 lg:p-8 flex flex-col gap-4 max-w-3xl">
          <div className="flex items-center justify-between"><h2 className="font-headline text-title-lg">Pengajuan #PJM-{d.id_peminjaman}</h2><Badge status={STATUS_LABEL[d.status] || d.status} /></div>
          <dl className="grid sm:grid-cols-2 gap-3 text-body-md">
            <div><dt className="text-light-on-surface-variant">Peminjam</dt><dd className="font-headline">{d.peminjam || d.nama_lengkap || '-'}</dd></div>
            <div><dt className="text-light-on-surface-variant">Alat</dt><dd className="font-headline">{d.nama_alat} ({d.jumlah} unit)</dd></div>
            <div><dt className="text-light-on-surface-variant">Tgl Pinjam</dt><dd>{d.tgl_pinjam}</dd></div>
            <div><dt className="text-light-on-surface-variant">Rencana Kembali</dt><dd>{d.tgl_kembali_rencana}</dd></div>
            <div className="sm:col-span-2"><dt className="text-light-on-surface-variant">Catatan</dt><dd>{d.catatan || '-'}</dd></div>
          </dl>
          {petugas && d.status === 'menunggu' && (
            <div className="flex flex-wrap gap-3">
              <button onClick={setujui} className="inline-flex items-center gap-2 min-h-[48px] px-5 py-2 rounded-md bg-light-success text-light-on-success font-headline text-label-md hover:opacity-90 cursor-pointer"><span className="material-symbols-outlined" aria-hidden="true">check</span>Setujui</button>
              <button onClick={tolak} className="inline-flex items-center gap-2 min-h-[48px] px-5 py-2 rounded-md bg-light-error text-light-on-error font-headline text-label-md hover:opacity-90 cursor-pointer"><span className="material-symbols-outlined" aria-hidden="true">close</span>Tolak</button>
            </div>
          )}
        </div>
      )}
    </Layout>
  )
}
