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

- `/masuk` login (role admin/petugas/peminjam + **mode demo** eksplisit)
- `/dashboard`, `/dashboard/admin`, `/dashboard/petugas`, `/dashboard/peminjam` — dashboard sesuai role (KPI + navigasi disaring; data dari `GET /api/dashboard/{role}` bila backend aktif, fallback contoh)
- `/inventaris-alat`, `/ajukan-peminjaman`, `/daftar-peminjaman`, `/detail-peminjaman?id=`, `/pengembalian`, `/laporan`, `/kelola-alat`, `/log`
