# Sistem Peminjaman Alat & Barang — React

Vite + React 19. Tailwind via CDN (lihat `index.html`). Routing kecil di `src/router.jsx`. API di `src/api.js` (`/api`, CSRF). Satu app React; proxy `/api` -> backend PHP (`vite.config.js`).

## Perintah

```bash
npm install
npm run dev       # vite dev server + proxy /api
npm run build     # production build -> dist
npm run preview   # pratinjau build
npm run lint      # oxlint
```

## Halaman (route)

- `/masuk` — login (role admin/petugas/peminjam + **mode demo** eksplisit)
- `/dashboard`, `/dashboard/admin`, `/dashboard/petugas`, `/dashboard/peminjam` — dashboard sesuai role, data dari `GET /api/dashboard/{role}`
- `/inventaris-alat` — daftar inventaris alat
- `/ajukan-peminjaman` — form pengajuan; mendukung prefill barcode via `?barcode=...`
- `/daftar-peminjaman` — daftar peminjaman
- `/detail-peminjaman?id=` — detail/approval peminjaman
- `/pengembalian` — proses pengembalian (admin/petugas)
- `/laporan` — laporan peminjaman & inventaris (admin/petugas)
- `/kelola-alat` — CRUD alat & kategori (admin)
- `/kelola-pengguna` — CRUD pengguna (admin)
- `/cetak-label` — cetak label barcode alat, jumlah mengikuti stok (admin)
- `/log` — log aktivitas (admin)
