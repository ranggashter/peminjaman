# Backend SIMPAB — PHP Native Sederhana

Backend aplikasi **Sistem Peminjaman Alat & Barang** dengan PHP 8.2 native, tanpa framework. Backend menyediakan:

- **API JSON** (`api.php`) yang dipakai frontend React.
- **Halaman PHP lama** yang masih berfungsi sebagai alternatif.

Semua logika tetap di PHP: PDO prepared statement, session login, role dari tabel `users`, transaksi stok, CSRF, dan backup/restore.

## Struktur

```text
backend/
├── config/
│   └── db.php                 # baca .env + koneksi PDO (fungsi db())
├── includes/
│   ├── auth.php               # session, login/logout, require_login/require_role
│   ├── functions.php          # helper: escape, URL, flash, CSRF, format, query, nav
│   ├── layout.php             # layout halaman PHP lama
│   └── backup.php             # dump database + parser file .sql
├── pages/                     # halaman PHP lama
│   ├── dashboard.php          # ringkasan per role
│   ├── alat.php               # CRUD alat & kategori (admin) / inventaris
│   ├── cetak_barcode.php      # label Code39 per unit (admin)
│   ├── peminjaman.php         # ajukan, daftar, detail, approval
│   ├── pengembalian.php       # proses pengembalian + denda
│   └── backup_restore.php     # download & restore .sql (admin)
├── api.php                    # API JSON untuk frontend React
├── spa/                       # hasil build React (npm run build)
├── assets/                    # aset halaman PHP lama
├── login.php                  # halaman masuk PHP lama
├── logout.php                 # keluar (POST + CSRF)
├── index.php                  # redirect ke React (spa/)
├── .env                       # konfigurasi lokal (jangan di-commit)
└── .env.example
```

## Menjalankan

1. Siapkan database dari folder `../database`:

   ```bash
   mysql -u root -e "CREATE DATABASE IF NOT EXISTS db_peminjaman_alat CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
   mysql -u root db_peminjaman_alat < ../database/schema.sql
   mysql -u root db_peminjaman_alat < ../database/seed.sql
   ```

2. Salin konfigurasi:

   ```bash
   cp .env.example .env
   ```

   Sesuaikan `DB_USERNAME` / `DB_PASSWORD` bila perlu.

3. Jalankan dari folder `backend`:

   ```bash
   php -S 127.0.0.1:8000
   ```

   Buka **http://127.0.0.1:8000/** — otomatis diarahkan ke frontend React di `spa/`.

   Alternatif dengan XAMPP: buka
   `http://localhost/tugas_pak_hendrik/peminjaman/backend/`.

   Jika ingin mengubah tampilan React, jalankan Vite dari folder `../frontend`:

   ```bash
   npm install
   npm run dev
   ```

   Vite mem-proxy API ke PHP. Untuk memperbarui `backend/spa/`, jalankan `npm run build`.

## Akun Demo

Dari `database/seed.sql` (kata sandi semua: `password`):

| Role | Username |
|---|---|
| Admin | `rudi.admin` |
| Petugas | `budi.santoso` |
| Peminjam | `siti.rahmawati` |

> Akun ini hanya untuk pengembangan. Hapus/ganti sebelum produksi.

## Hak Akses Halaman

| Halaman | Admin | Petugas | Peminjam |
|---|---|---|---|
| `dashboard.php` | ✅ | ✅ | ✅ |
| `alat.php` | CRUD | lihat | lihat |
| `cetak_barcode.php` | ✅ | - | - |
| `peminjaman.php` | semua + approval | semua + approval | milik sendiri |
| `pengembalian.php` | ✅ | ✅ | - |
| `backup_restore.php` | ✅ | - | - |

## API JSON

Frontend React memakai `api.php?route=...` dengan session cookie yang sama seperti halaman PHP.

- `GET /auth/me` → `{ user, csrf }`; `POST /auth/login`, `POST /auth/logout`.
- `GET /dashboard/{role}`, `GET /alat`, `GET /kategori`, `GET /peminjaman`, `GET /pengembalian`, `GET /users`, `GET /log`, `GET /laporan/peminjaman`.
- Mutasi: `POST/PATCH/DELETE /alat`, `/kategori`, `/users`; `POST /peminjaman`, `/peminjaman/{id}/setujui`, `/peminjaman/{id}/tolak`, `/pengembalian`; `POST /backup/restore`.
- Download backup: `GET /backup/download` (admin).
- Semua mutasi wajib header `X-CSRF-Token` dari `/auth/me` atau `/auth/login`.

## Aturan Bisnis

- Identitas user diambil dari session, bukan dari input form.
- Maksimal **3 peminjaman aktif** (`menunggu` + `disetujui`) per peminjam.
- `tgl_kembali_rencana >= tgl_pinjam` dan `jumlah > 0`.
- Approval hanya untuk status `menunggu`; stok dicek dan dikurangi dalam transaksi + `FOR UPDATE`.
- Pengembalian hanya untuk status `disetujui`; satu peminjaman hanya boleh punya satu pengembalian.
- Keterlambatan: `max(0, DATEDIFF(tgl_kembali, tgl_kembali_rencana))`.
- Denda: `hari_terlambat × jumlah × Rp 2.000`.
- Stok dipulihkan oleh trigger `trg_pengembalian_ai`. Bila trigger tidak terpasang, aplikasi memulihkan stok secara manual (tidak dobel).
- Halaman PHP lama memakai token CSRF form; API memakai header `X-CSRF-Token`. Password mendukung `password_hash()` dan legacy SHA2-256.

## Backup & Restore

- **Download** menghasilkan file `.sql` berisi struktur tabel + data + trigger + view (klausa `DEFINER` dihapus agar bisa dipulihkan dengan user database lain).
- **Restore** menerima file `.sql` (maks. 10 MB), mendukung `DELIMITER` untuk trigger/procedure, dan menonaktifkan foreign key check selama proses.
- Restore menimpa data saat ini. Selalu unduh backup terbaru sebelum restore.

## Catatan

- Jangan memakai akun database `root` di production (`DB_ALLOW_ROOT=false`).
- Jangan commit file `.env`.
- Trigger dan view berasal dari `../database/schema.sql`.
