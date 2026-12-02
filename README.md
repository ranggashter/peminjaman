# SIMPAB — Sistem Peminjaman Alat & Barang

Aplikasi web untuk mengelola peminjaman alat dan barang: data alat, pengajuan, approval, pengembalian, denda, label barcode, serta backup data. Backend memakai **PHP 8.2 native** (tanpa framework) dan **MySQL/MariaDB**; tampilan memakai **React (Vite)**.

Frontend React berkomunikasi dengan backend melalui API JSON di `backend/api.php`. Backend tetap bertanggung jawab penuh atas session, role, validasi, transaksi stok, dan aturan bisnis.

---

## Fitur

### Berdasarkan Role

| Role | Fokus | Halaman |
|---|---|---|
| **Admin** | Kelola data master, label barcode, backup | Dashboard, Kelola Alat & Kategori, Cetak Barcode, Data Peminjaman, Pengembalian, Backup & Restore |
| **Petugas** | Approval & pengembalian | Dashboard, Approval Peminjaman, Pengembalian, Inventaris |
| **Peminjam** | Ajukan & pantau pinjaman | Dashboard, Inventaris Alat, Peminjaman Saya |

### Utama

1. **Dashboard per role** — ringkasan jumlah peminjaman, status, jatuh tempo, denda, dan stok.
2. **CRUD alat & kategori** — kode, barcode, nama, stok, kondisi, keterangan.
3. **Peminjaman** — ajukan, lihat detail, setujui, tolak; kuota maksimal 3 peminjaman aktif.
4. **Pengembalian** — catat kondisi, hitung keterlambatan & denda otomatis, stok dipulihkan.
5. **Cetak label barcode** — Code39, ID unik per unit (`KODE-U01`, `KODE-U02`).
6. **Scan barcode** — scanner keyboard wedge mengisi form peminjaman otomatis.
7. **Backup & restore** — unduh seluruh data ke `.sql`, pulihkan dari file `.sql`.

---

## Teknologi

| Layer | Teknologi |
|---|---|
| Backend | PHP 8.2 native, PDO prepared statements, API JSON |
| Database | MySQL / MariaDB (InnoDB, utf8mb4) |
| Auth | PHP Session + role dari tabel `users` |
| UI | React + Vite, Tailwind CDN, Material Symbols |
| Keamanan | CSRF token (`X-CSRF-Token`), session cookie HttpOnly/SameSite, validasi role di server |

> Folder `frontend/` berisi source React. Hasil build (`npm run build`) ditulis ke `backend/spa/`, sehingga aplikasi bisa langsung dibuka dari XAMPP tanpa menjalankan Node.js.

---

## Struktur Project

```text
peminjaman/
├── backend/
│   ├── config/
│   │   └── db.php                 # konfigurasi + koneksi PDO
│   ├── includes/
│   │   ├── auth.php               # login, session, guard role
│   │   ├── functions.php          # helper umum
│   │   ├── layout.php             # layout halaman PHP lama
│   │   └── backup.php             # dump & parser SQL
│   ├── pages/                     # halaman PHP lama (masih tersedia)
│   │   ├── dashboard.php
│   │   ├── alat.php
│   │   ├── cetak_barcode.php
│   │   ├── peminjaman.php
│   │   ├── pengembalian.php
│   │   └── backup_restore.php
│   ├── api.php                    # API JSON untuk frontend React
│   ├── spa/                       # hasil build React (dibuat oleh npm run build)
│   ├── assets/                    # aset halaman PHP lama
│   ├── login.php
│   ├── logout.php
│   ├── index.php                  # redirect ke React (spa/)
│   ├── .env.example
│   └── README.md
├── frontend/                      # source React + Vite
│   ├── src/
│   │   ├── api.js                 # klien API + CSRF
│   │   ├── auth.jsx               # context login/session
│   │   ├── router.jsx             # hash router
│   │   └── pages/                 # halaman React
│   ├── vite.config.js
│   └── package.json
├── database/
│   ├── schema.sql                 # tabel, trigger, view, function
│   └── seed.sql                   # akun & alat demo
├── erd.md
└── README.md
```

---

## Fungsi File Utama

### Backend (`backend/`)

| File | Fungsinya utama |
|---|---|
| `backend/config/db.php` | Membaca konfigurasi `.env`, membuat koneksi PDO (`db()`). |
| `backend/includes/auth.php` | Session login/logout, verifikasi password, `require_login` & `require_role`. |
| `backend/includes/functions.php` | Helper umum: escape, URL, flash, CSRF, format angka, query DB. |
| `backend/includes/layout.php` | Layout halaman PHP lama: sidebar, flash, navigasi mobile. |
| `backend/includes/backup.php` | Dump database ke `.sql` + parser/restore file SQL. |
| `backend/api.php` | API JSON utama untuk frontend React (auth, dashboard, alat, kategori, peminjaman, pengembalian, users, log, laporan, backup). |
| `backend/index.php` | Redirect halaman masuk ke frontend React (`spa/`). |
| `backend/login.php` | Halaman PHP masuk (alternatif API). |
| `backend/logout.php` | Logout PHP (POST + CSRF). |
| `backend/pages/*.php` | Halaman server-rendered lama: dashboard, alat, cetak barcode, peminjaman, pengembalian, backup & restore. |
| `backend/assets/` | Style & JS halaman PHP lama. |
| `backend/spa/` | Hasil build frontend React. |
| `backend/.env` | Konfigurasi lokal database (jangan di-commit). |
| `backend/README.md` | Dokumentasi backend: struktur, API, aturan bisnis. |

### Frontend React (`frontend/`)

| File | Fungsinya utama |
|---|---|
| `frontend/src/api.js` | Klien fetch API + CSRF token + helper GET/POST/PATCH/DELETE + URL API. |
| `frontend/src/auth.jsx` | Context auth: cek session (`/auth/me`), login/logout, role admin/petugas/peminjam. |
| `frontend/src/router.jsx` | Hash router: path, query, `navigate`, `useRoute`, `Link`. |
| `frontend/src/layout.jsx` | Layout UI: sidebar, badge status, kartu KPI. |
| `frontend/src/App.jsx` | Routing + proteksi akses per role + global barcode scanner. |
| `frontend/src/pages/Login.jsx` | Form login React. |
| `frontend/src/pages/Dashboard.jsx` | Dashboard dengan KPI, chart, tabel terbaru per role. |
| `frontend/src/pages/InventarisAlat.jsx` | Daftar inventaris & pencarian alat. |
| `frontend/src/pages/KelolaAlat.jsx` | CRUD alat & kategori (admin). |
| `frontend/src/pages/AjukanPeminjaman.jsx` | Ajukan peminjaman + scan barcode + kuota. |
| `frontend/src/pages/DaftarPeminjaman.jsx` | Daftar peminjaman + filter status + approve. |
| `frontend/src/pages/DetailPeminjaman.jsx` | Detail peminjaman + approve/reject. |
| `frontend/src/pages/Pengembalian.jsx` | Proses pengembalian + hitung denda + riwayat. |
| `frontend/src/pages/CetakLabel.jsx` | Cetak label barcode Code39 per unit. |
| `frontend/src/pages/KelolaPengguna.jsx` | CRUD pengguna (admin). |
| `frontend/src/pages/Laporan.jsx` | Laporan peminjaman + ringkasan + export CSV. |
| `frontend/src/pages/LogAktivitas.jsx` | Tabel log aktivitas. |
| `frontend/src/pages/BackupRestore.jsx` | Download & restore backup. |
| `frontend/src/main.jsx` | Entry React: render `<App/>` (dengan `AuthProvider`) ke `#root`. |
| `frontend/src/index.css` | Reset/dasar & styling body. |
| `frontend/src/App.css` | Style legacy Vite (belum dipakai; tidak dipakai). |
| `frontend/index.html` | File HTML entry React: meta, Tailwind, `#root`, script Vite. |
| `frontend/vite.config.js` | Konfigurasi Vite: React plugin, base `'./'`, proxy API, build ke `backend/spa`. |
| `frontend/package.json` | Konfigurasi proyek frontend: script dev/build/lint, dependensi React/Vite/Tailwind. |
| `frontend/public/` | Ikon & asset publik yang di-copy ke `backend/spa/` saat build. |

---

## Persiapan & Instalasi

### Prasyarat

- PHP 8.2+ dengan ekstensi `pdo_mysql`
- MySQL / MariaDB (XAMPP/Laragon)
- (Opsional) Git

### 1. Siapkan Database

> `schema.sql` hanya untuk database kosong/test.

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS db_peminjaman_alat CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
mysql -u root db_peminjaman_alat < database/schema.sql
mysql -u root db_peminjaman_alat < database/seed.sql
```

### 2. Konfigurasi

```bash
cd backend
cp .env.example .env
```

Windows PowerShell:

```powershell
cd backend
Copy-Item .env.example .env
```

Contoh `.env` lokal:

```env
APP_ENV=local
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_peminjaman_alat
DB_USERNAME=root
DB_PASSWORD=
DB_CHARSET=utf8mb4
DB_ALLOW_ROOT=true
```

### 3. Jalankan

**Paling mudah (XAMPP):**

Buka `http://localhost/tugas_pak_hendrik/peminjaman/backend/` — `index.php` otomatis mengarah ke frontend React di `backend/spa/`.

Jika hasil build belum ada, jalankan:

```powershell
cd frontend
npm install
npm run build
```

**Mode pengembangan (hot reload):**

Terminal 1 — backend PHP dari root project:

```bash
php -S 127.0.0.1:8000 -t backend
```

Terminal 2 — frontend Vite:

```bash
cd frontend
npm install
npm run dev
```

Buka **http://localhost:5173**. Vite mem-proxy `/api.php` ke backend PHP di port 8000.

> Halaman PHP lama masih bisa dibuka di `backend/pages/...` atau `backend/login.php`, tetapi UI utama aplikasi sekarang adalah React.

---

## Akun Demo

Jika `database/seed.sql` diimpor (kata sandi semua `password`):

| Role | Username |
|---|---|
| Admin | `rudi.admin` |
| Petugas | `budi.santoso` |
| Peminjam | `siti.rahmawati` |

> Ganti/hapus akun demo sebelum digunakan di production.

---

## Cara Menggunakan

1. **Login** sesuai role.
2. **Admin** menyiapkan kategori & alat, mengelola akun pengguna, mencetak label, dan mengunduh backup lewat menu yang tersedia.
3. **Peminjam** membuka **Peminjaman Saya** → isi form ajukan (atau scan barcode).
4. **Petugas/Admin** membuka **Approval Peminjaman** → setujui/tolak.
5. Saat barang kembali, **Petugas/Admin** membuka **Pengembalian** → pilih peminjaman, isi tanggal & kondisi.
6. Sistem mencatat keterlambatan, denda, memulihkan stok, dan mengubah status menjadi **Dikembalikan**.
7. **Admin** dapat mengunduh backup di **Backup & Restore**.

---

## Scan Barcode & Cetak Label

### Cetak Label
- Login **Admin** → **Cetak Barcode**.
- Centang alat, atur jumlah label (maksimal mengikuti stok).
- Klik **Tampilkan Label**, lalu **Cetak Label**.
- Setiap unit memperoleh ID unik, misalnya `PRJ-001-U01`.

### Scan Barcode
- Gunakan scanner mode **keyboard wedge** (mengirim karakter + Enter).
- Di halaman **Ajukan Pinjam**, arahkan scanner ke kolom **Scan barcode alat**, atau scan saat tidak fokus di input mana pun.
- Aplikasi mencocokkan `barcode`/`kode_alat` (suffix `-U01` diabaikan).

---

## Aturan Bisnis

- Identitas user berasal dari **session server**, bukan input form.
- Maksimal **3 peminjaman aktif** (`menunggu` + `disetujui`) per peminjam.
- `tgl_kembali_rencana >= tgl_pinjam`, `jumlah > 0`.
- Approval hanya untuk status `menunggu`; stok dikurangi dalam transaksi + `FOR UPDATE`.
- Pengembalian hanya untuk status `disetujui`; satu peminjaman satu pengembalian.
- Keterlambatan: `max(0, DATEDIFF(tgl_kembali, tgl_kembali_rencana))`.
- Denda: `hari_terlambat × jumlah × Rp 2.000`.
- Stok dipulihkan oleh trigger database; bila trigger tidak ada, aplikasi memulihkan manual.

---

## Backup & Restore

- **Download** → file `.sql` berisi struktur tabel + data + trigger + view.
- **Restore** → upload `.sql` (maks. 10 MB), mendukung `DELIMITER` untuk trigger/procedure.
- Restore **menimpa** data saat ini.
- Hanya admin yang dapat mengakses menu ini.

---

## API JSON

Frontend React memanggil `backend/api.php?route=...`. Endpoint utama:

| Method | Route | Akses |
|---|---|---|
| POST | `/auth/login`, `/auth/logout` | publik / login |
| GET | `/auth/me` | semua |
| GET | `/dashboard/{role}` | sesuai role |
| GET/POST/PATCH/DELETE | `/alat`, `/alat/{id}` | GET semua, mutasi admin |
| GET/POST/PATCH/DELETE | `/kategori`, `/kategori/{id}` | GET semua, mutasi admin |
| GET/POST | `/peminjaman` | login (peminjam hanya melihat miliknya) |
| GET | `/peminjaman/{id}` | login (peminjam hanya miliknya) |
| POST | `/peminjaman/{id}/setujui`, `/tolak` | admin/petugas |
| GET/POST | `/pengembalian` | admin/petugas |
| GET/POST/PATCH/DELETE | `/users`, `/users/{id}` | admin |
| GET | `/log` | admin |
| GET | `/laporan/peminjaman` | admin |
| GET | `/backup/download`, POST `/backup/restore` | admin |

Semua request mutasi (POST/PATCH/DELETE) wajib menyertakan header `X-CSRF-Token` yang diperoleh dari `/auth/me` atau `/auth/login`.

---

## Troubleshooting

### Koneksi database gagal
- Pastikan MySQL berjalan.
- Periksa `backend/.env` (`DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
- Pastikan database sudah diimpor.

### Login gagal
- Pastikan `seed.sql` sudah diimpor.
- Coba `rudi.admin` / `password`.
- Akun nonaktif tidak bisa login.

### Halaman redirect ke login terus
- Cookie session diblokir browser, atau `session.save_path` PHP tidak writable.
- Pastikan membuka lewat `http://localhost/...`, bukan `file://`.

### Barcode tidak terbaca
- Pastikan scanner mode keyboard wedge dan mengirim Enter.
- Pastikan `barcode`/`kode_alat` di database sesuai.

---

## Keamanan

- Jangan gunakan akun database `root` di production (`DB_ALLOW_ROOT=false`).
- Jangan commit `.env`.
- Password memakai `password_hash()`; verifikasi legacy SHA2-256 tetap didukung.
- Semua request mutasi API memakai header `X-CSRF-Token`; role & kepemilikan data divalidasi di server.
- Restore hanya untuk admin dan file `.sql` tepercaya.

---

## Dokumentasi Terkait

- [`backend/README.md`](backend/README.md) — struktur & aturan backend
- [`database/schema.sql`](database/schema.sql) — skema database
- [`database/seed.sql`](database/seed.sql) — data demo
- [`erd.md`](erd.md) — referensi ERD
