# SIMPAB — Sistem Peminjaman Alat & Barang

Aplikasi web untuk mengelola peminjaman alat dan barang secara terpusat. Cocok digunakan untuk kebutuhan sekolah, kampus, laboratorium, atau instansi yang ingin mencatat proses pinjam-meminjam dengan lebih rapi, transparan, dan mudah dilacak.

Project ini dibangun dengan **React + Vite** di sisi frontend, **PHP native** di sisi backend, dan **MySQL/MariaDB** sebagai database.

---

## Daftar Isi

- [Gambaran Umum](#gambaran-umum)
- [Fitur Utama](#fitur-utama)
- [Alur Per Role](#alur-per-role)
- [Teknologi](#teknologi)
- [Struktur Project](#struktur-project)
- [Persiapan & Instalasi](#persiapan--instalasi)
- [Akun Demo](#akun-demo)
- [Cara Menggunakan](#cara-menggunakan)
- [Scan Barcode & Cetak Label](#scan-barcode--cetak-label)
- [Aturan Bisnis](#aturan-bisnis)
- [API Ringkas](#api-ringkas)
- [Troubleshooting](#troubleshooting)
- [Catatan Keamanan](#catatan-keamanan)
- [Dokumentasi Terkait](#dokumentasi-terkait)

---

## Gambaran Umum

**SIMPAB** membantu menggantikan pencatatan peminjaman manual menjadi sistem digital. Dengan aplikasi ini, admin dapat mengelola data master, petugas dapat memproses approval dan pengembalian, sedangkan peminjam dapat mengajukan pinjaman dan memantau statusnya.

### Yang bisa dikelola

- Data alat/barang, kategori, dan pengguna
- Pengajuan peminjaman alat
- Persetujuan/penolakan oleh petugas atau admin
- Pengembalian barang dan perhitungan denda
- Label barcode alat dan proses scan barcode
- Laporan peminjaman/inventaris serta log aktivitas

---

## Fitur Utama

### 1. Dashboard Berdasarkan Role
Setiap role melihat ringkasan yang relevan dengan tugasnya:
- **Admin**: total peminjaman, produktivitas petugas, stok barang, ringkasan data terbaru.
- **Petugas**: tugas approval pending, disetujui/ditolak/dikembalikan, grafik, dan riwayat.
- **Peminjam**: status pengajuan, barang sedang dipinjam, jatuh tempo, riwayat, dan total denda.

### 2. Manajemen Data Master (Admin)
Admin dapat melakukan CRUD untuk:
- **Alat/Barang**: kode, barcode, nama, kategori, stok, kondisi, keterangan.
- **Kategori**: nama kategori dan deskripsi.
- **Pengguna**: nama, username, password, role, no. telepon, status aktif/nonaktif.

### 3. Proses Peminjaman
- Peminjam mengajukan peminjaman dengan memilih alat, jumlah, tanggal pinjam, dan rencana kembali.
- Status awal pengajuan: **Menunggu**.
- Petugas/Admin dapat **menyetujui** atau **menolak** pengajuan.

### 4. Pengembalian & Denda
- Pengembalian diproses oleh petugas/admin.
- Sistem menghitung keterlambatan dan denda otomatis.
- Stok alat dikembalikan sesuai aturan database/aplikasi.

### 5. Cetak Label Barcode
- Admin dapat memilih alat dan mencetak label.
- Jumlah label default mengikuti **stok** alat.
- Setiap salinan label memiliki **ID unik** meskipun barangnya sama (contoh: `PRJ-001-U01`, `PRJ-001-U02`).
- Label menampilkan barcode bergaris (Code39), kode, nama, dan kategori.

### 6. Scan Barcode ke Form Peminjaman
- Scanner barcode mode **keyboard wedge** dapat digunakan.
- Saat barcode alat terbaca, aplikasi otomatis membuka form pengajuan peminjaman dan memilih alat yang sesuai.

### 7. Laporan & Log Aktivitas
- Laporan peminjaman dan inventaris untuk admin/petugas.
- Log aktivitas untuk memantau perubahan/aksi penting (admin).

---

## Alur Per Role

| Role | Fokus Tugas | Akses Utama |
|---|---|---|
| **Admin** | Mengelola master data dan memantau seluruh sistem | Dashboard, Kelola Alat, Kelola Pengguna, Data Peminjaman, Laporan, Log, Cetak Label |
| **Petugas** | Memproses approval dan pengembalian | Dashboard, Approval Peminjaman, Pengembalian |
| **Peminjam** | Mengajukan dan memantau pinjaman sendiri | Dashboard, Inventaris Alat, Ajukan Pinjam, Peminjaman Saya |

---

## Teknologi

| Layer | Teknologi | Keterangan |
|---|---|---|
| Frontend | React 19, Vite | UI SPA, routing sederhana |
| Styling | Tailwind CSS (CDN) | Styling utility class |
| Linting | oxlint | Pemeriksaan kode frontend |
| Backend | PHP 8.2 native | API JSON, tanpa framework |
| Database | MySQL / MariaDB | InnoDB, utf8mb4 |
| Auth | PHP Session | Login berbasis session server-side |

---

## Struktur Project

```text
peminjaman/
├── backend/                  # Backend PHP native
│   ├── public/
│   │   └── index.php         # Front controller, router, endpoint API
│   ├── src/
│   │   ├── Auth.php          # Login/session/role guard
│   │   ├── Database.php      # Koneksi PDO
│   │   └── Peminjaman.php    # Logika bisnis peminjaman
│   ├── .env.example
│   └── README.md
├── database/
│   ├── schema.sql            # Skema database (untuk DB kosong/test)
│   └── seed.sql              # Data demo opsional
├── frontend/                 # Frontend React
│   ├── src/
│   │   ├── pages/            # Halaman aplikasi
│   │   ├── api.js            # API client
│   │   ├── App.jsx           # Routing halaman
│   │   └── layout.jsx        # Layout/sidebar/nav
│   ├── vite.config.js
│   └── README.md
├── erd.md                    # Referensi ERD dan aturan data
└── README.md                 # Dokumentasi utama
```

---

## Persiapan & Instalasi

### Prasyarat

Pastikan perangkat sudah terpasang:

- **Node.js** 18+ (disarankan versi LTS terbaru)
- **PHP** 8.2+ dengan ekstensi `pdo_mysql`
- **MySQL/MariaDB** (contoh: XAMPP)
- **Git** (opsional, untuk clone repo)

### 1. Clone / Buka Project

```bash
git clone <url-repo>
cd peminjaman
```

> Jika project sudah ada di lokal (misalnya di `C:\xampp\htdocs\tugas_pak_hendrik\peminjaman`), langsung masuk ke folder tersebut.

### 2. Siapkan Database

> **Penting:** Jalankan `schema.sql` hanya pada database **kosong/test**. Jangan jalankan pada database berisi data penting.

Buat database dan import skema:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS db_peminjaman_alat CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
mysql -u root db_peminjaman_alat < database/schema.sql
mysql -u root db_peminjaman_alat < database/seed.sql
```

`seed.sql` bersifat opsional, tetapi direkomendasikan untuk mencoba aplikasi dengan akun demo.

### 3. Konfigurasi Backend

Masuk ke folder backend, salin file environment, lalu sesuaikan konfigurasi database:

```bash
cd backend
cp .env.example .env
```

Untuk Windows PowerShell:

```powershell
cd backend
Copy-Item .env.example .env
```

Contoh isi `.env` lokal (XAMPP):

```env
APP_ENV=local
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_peminjaman_alat
DB_USERNAME=root
DB_PASSWORD=
DB_CHARSET=utf8mb4
DB_ALLOW_ROOT=true
CORS_ALLOW_ORIGIN=
```

### 4. Jalankan Backend

Masih di folder `backend`:

```bash
php -S 127.0.0.1:8000 -t public
```

Cek apakah backend aktif:

```text
http://127.0.0.1:8000/api/health
```

### 5. Jalankan Frontend

Buka terminal baru, lalu jalankan:

```bash
cd frontend
npm install
npm run dev
```

Buka aplikasi di:

```text
http://localhost:5173
```

Frontend akan mem-proxy request `/api` ke `http://127.0.0.1:8000` selama mode development.

---

## Akun Demo

Jika `database/seed.sql` sudah diimport, gunakan akun berikut:

| Role | Username | Password | Keterangan |
|---|---|---|---|
| Admin | `rudi.admin` | `password` | Kelola data master, laporan, log, label |
| Petugas | `budi.santoso` | `password` | Approval dan pengembalian |
| Peminjam | `siti.rahmawati` | `password` | Ajukan dan pantau peminjaman |

> **Catatan:** Akun ini hanya untuk pengembangan/testing. Ganti atau hapus sebelum digunakan di lingkungan production.

---

## Cara Menggunakan

1. **Login** sebagai admin/petugas/peminjam.
2. **Admin** menyiapkan data kategori, alat, dan akun pengguna.
3. **Peminjam** memilih alat dan mengajukan peminjaman.
4. **Petugas/Admin** meninjau pengajuan, lalu menyetujui atau menolak.
5. Saat barang dikembalikan, **Petugas/Admin** memproses pengembalian.
6. Sistem mencatat status, riwayat, keterlambatan, dan denda.
7. **Admin/Petugas** dapat melihat laporan; **Admin** dapat memantau log aktivitas.

---

## Scan Barcode & Cetak Label

### Cetak Label
- Masuk sebagai **Admin** → menu **Cetak Label Barang**.
- Pilih alat yang ingin dicetak.
- Jumlah label mengikuti stok (bisa disesuaikan, tidak melebihi stok).
- Klik **Cetak Label** untuk membuka dialog print browser.
- Setiap label memiliki ID unik, misalnya `KODE-U01`, `KODE-U02`.

### Scan Barcode
- Gunakan scanner barcode mode **keyboard wedge** (scanner bertindak seperti keyboard).
- Pastikan fokus tidak berada di kolom input.
- Scan barcode alat, lalu scanner mengirim **Enter**.
- Aplikasi akan membuka form **Ajukan Peminjaman** dan mencoba mencocokkan barcode/kode alat.
- Jika barcode label memiliki suffix unik seperti `-U01`, sistem akan mencocokkan kode dasarnya.

---

## Aturan Bisnis

Beberapa aturan penting yang diterapkan sistem:

- **Identitas user** berasal dari session server, bukan dari data yang dikirim client.
- **Batas peminjaman aktif**: maksimal 3 peminjaman aktif (`menunggu`/`disetujui`) per peminjam.
- **Validasi tanggal**: `tgl_kembali_rencana >= tgl_pinjam`.
- **Validasi jumlah**: jumlah peminjaman harus lebih dari 0.
- **Approval**: hanya peminjaman berstatus `menunggu` yang bisa disetujui/ditolak.
- **Stok**: saat disetujui, stok dicek dan dikurangi secara aman (transaksi/lock).
- **Pengembalian**: hanya peminjaman berstatus `disetujui` yang bisa diproses.
- **Keterlambatan**: `max(0, DATEDIFF(tgl_kembali, tgl_kembali_rencana))`.
- **Denda**: `hari_terlambat * jumlah * 2000`.
- **Status akhir**: setelah pengembalian tercatat, status menjadi `dikembalikan` dan stok dipulihkan sesuai trigger.

---

## API Ringkas

Semua endpoint berada di bawah prefix `/api`.

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| POST | `/auth/login` | Publik | Login |
| POST | `/auth/logout` | Auth | Logout |
| GET | `/auth/me` | Auth | Data user login |
| GET | `/dashboard/{role}` | Auth | Data dashboard per role |
| GET/POST/PATCH/DELETE | `/alat` | GET: Auth, Mutasi: Admin | CRUD alat |
| GET/POST/PATCH/DELETE | `/kategori` | GET: Auth, Mutasi: Admin | CRUD kategori |
| GET/POST/PATCH/DELETE | `/users` | Admin | CRUD pengguna |
| GET/POST | `/peminjaman` | Auth | List/ajukan peminjaman |
| GET | `/peminjaman/{id}` | Auth | Detail peminjaman |
| POST | `/peminjaman/{id}/setujui` | Admin/Petugas | Setujui peminjaman |
| POST | `/peminjaman/{id}/tolak` | Admin/Petugas | Tolak peminjaman |
| GET/POST | `/pengembalian` | Admin/Petugas | List/proses pengembalian |
| GET | `/log` | Admin | Log aktivitas |
| GET | `/laporan/peminjaman` | Admin/Petugas | Laporan peminjaman |
| GET | `/laporan/inventaris` | Admin/Petugas | Laporan inventaris |

Detail lebih lengkap ada di [`backend/README.md`](backend/README.md).

---

## Troubleshooting

### 1. `502 Bad Gateway` saat login / akses API
**Penyebab umum:** backend belum berjalan atau proxy Vite tidak bisa terhubung ke backend.

**Solusi:**
- Pastikan backend aktif: `php -S 127.0.0.1:8000 -t public` di folder `backend`.
- Cek `http://127.0.0.1:8000/api/health`.
- Pastikan `frontend/vite.config.js` menunjuk ke target backend yang benar.

### 2. Login gagal: "Username atau kata sandi salah..."
**Penyebab umum:**
- Password salah.
- Akun belum ada / seed belum diimport.
- Backend tidak bisa konek DB (`.env` belum diisi benar).

**Solusi:**
- Pastikan `backend/.env` sudah dibuat dari `.env.example`.
- Pastikan database sudah diimport `schema.sql` dan `seed.sql`.
- Coba akun demo: `budi.santoso` / `password`.

### 3. Scan barcode tidak memproses
**Penyebab umum:**
- Fokus sedang berada di input.
- Scanner tidak mengirim Enter.
- Barcode tidak cocok dengan `barcode`/`kode_alat` di data alat.

**Solusi:**
- Klik area kosong halaman, lalu scan ulang.
- Pastikan scanner mode keyboard wedge.
- Pastikan data alat memiliki barcode/kode yang sesuai.

### 4. Error CORS / API tidak terbaca
**Solusi:**
- Saat development, gunakan frontend lewat `npm run dev` agar proxy `/api` aktif.
- Jika frontend dan backend beda origin, set `CORS_ALLOW_ORIGIN` di `backend/.env`.

---

## Catatan Keamanan

- Jangan gunakan akun database `root` untuk production.
- Jangan commit file `.env` atau kredensial sensitif.
- Password pengguna disimpan dengan `password_hash()` (backend masih mendukung verifikasi legacy SHA2-256 untuk kompatibilitas data lama).
- Validasi role dilakukan di server.
- Endpoint mutasi menggunakan session; tambahkan proteksi CSRF jika aplikasi akan dipublikasikan publik.
- `schema.sql` berisi perintah yang hanya aman untuk database kosong/test.

---

## Dokumen Terkait

- [`backend/README.md`](backend/README.md) — detail API dan backend
- [`frontend/README.md`](frontend/README.md) — detail frontend dan route
- [`erd.md`](erd.md) — ERD dan aturan data
- [`database/schema.sql`](database/schema.sql) — skema database
- [`database/seed.sql`](database/seed.sql) — data demo

---

## Lisensi / Penggunaan

Project ini dibuat untuk kebutuhan pembelajaran/pengembangan internal. Silakan sesuaikan lisensi dan kebijakan penggunaan sesuai kebutuhan repository Anda.