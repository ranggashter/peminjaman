import { Layout, getRole } from '../layout.jsx'
export default function Laporan() {
  const role = getRole()
  return (
    <Layout role={role} active="laporan">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Laporan &amp; Riwayat</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">Rekap peminjaman &amp; pengembalian. Sumber: view <code>v_laporan_peminjaman</code> &amp; <code>v_inventaris_alat</code>. Ambil dari <code>GET /api/laporan/peminjaman</code>.</p>
      </header>
      <p className="text-body-md text-light-on-surface-variant">Halaman laporan lengkap (filter tanggal, export) akan memakai API; lihat mockup statis <code>peminjaman/Laporan &amp; Riwayat.html</code>.</p>
    </Layout>
  )
}
