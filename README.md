# Sistem Peminjaman Alat & Barang

Aplikasi peminjaman alat & barang. **Frontend React + Vite** + **Backend PHP native** + **MySQL/MariaDB**.

- Skema DB: [`erd.md`](erd.md), SQL siap pakai [`database/schema.sql`](database/schema.sql) (`db_peminjaman_alat`).
- Aplikasi React: [`frontend/`](frontend) (lihat `frontend/README.md`).
- API PHP native: [`backend/`](backend) (lihat `backend/README.md`).
- Mockup HTML statis asli (referensi desain): `*.html` di root folder ini.

## Menjalankan cepat

```bash
# Backend (DB kosong + schema.sql dulu, lihat backend/README.md)
cd backend && php -S 127.0.0.1:8000 -t public

# Frontend (terminal lain)
cd frontend && npm install && npm run dev     # http://localhost:5173, proxy /api -> :8000
```

## Peran (role)

`admin`, `petugas`, `peminjam` (lihat `erd.md`). Dashboard sesuai role di `frontend` (`/dashboard/admin`, `/dashboard/petugas`, `/dashboard/peminjam`); mode demo eksplisit tersedia di halaman login untuk mencoba UI tanpa backend (tidak melewati autentikasi).
