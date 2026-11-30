# Backend PHP native (sederhana) — Sistem Peminjaman Alat & Barang

API JSON **PHP 8.2 native tanpa framework**. Satu `public/index.php`; tanpa controller terpisah; PDO prepared statements; session; role dari `users` (server-authoritative). Skema `../database/schema.sql`, `../erd.md`, seed `../database/seed.sql`.

## Struktur

```
public/index.php   front controller + router sederhana + semua route + env + json + session + CORS
src/Database.php   PDO tunggal
src/Auth.php       session + login + password_verify (password_hash + legacy SHA2) + requireAuth/requireRole
src/Peminjaman.php logika bisnis erd.md + transaksi + FOR UPDATE
.env.example       konfigurasi
composer.json      PSR-4 (opsional; autoloader sendiri sudah ada)
```

## Menjalankan

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS db_peminjaman_alat CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
mysql -u root db_peminjaman_alat < ../database/schema.sql   # DB KOSONG saja!
mysql -u root db_peminjaman_alat < ../database/seed.sql     # opsional; akun demo (kata sandi "password", JANGAN produksi)
cp .env.example .env                                        # isi DB_*; jangan commit; jangan root di production
php -S 127.0.0.1:8000 -t public                             # http://127.0.0.1:8000/api/health
```

Frontend React (`../frontend`) proxy `/api`→`:8000`. `composer install` opsional (tidak ada dependency).

**JANGAN menjalankan `schema.sql` pada DB berisi data**: memuat `DROP FUNCTION/PROCEDURE/TRIGGER IF EXISTS` + `CREATE OR REPLACE VIEW`. Skema hanya untuk DB kosong/test; `DROP DATABASE` test hanya di lingkungan yang Anda kendalikan.

## Login sederhana

`POST /api/auth/login {username, password}` → `users` + `password_verify`. Role dari DB, **bukan** dari body. Balasan `200 {user}` (tanpa `password`) atau **`401 {message}` JSON**, **bukan 500**, bila kredensial salah/akun nonaktif/DB belum siap. `POST /api/auth/logout`, `GET /api/auth/me`. Session `httponly` + `sameSite=Lax`, `session_regenerate_id`. Seed `database/seed.sql`: `rudi.admin`/`budi.santoso`/`siti.rahmawati`, kata sandi `password`. Catatan: `erd.md` menulis `SHA2 hash`; saya pakai `password_hash()` + dukung SHA2-256 legacy. **Tidak** menyimpan kata sandi plain.

**Kesederhanaan:** tidak ada CSRF (tambahkan bila butuh); role guard `Auth::requireRole`, mutasi `POST/PATCH/DELETE` tetap butuh session; DB `root` ditolak di production.

## Endpoint

```
GET  /api/health
POST /api/auth/login      POST /api/auth/logout      GET /api/auth/me
GET  /api/dashboard/{role}
GET  /api/alat            POST/PATCH/DELETE /api/alat[...]      (mutasi admin)
GET  /api/kategori        POST/PATCH/DELETE /api/kategori[...]   (mutasi admin)
GET  /api/users           POST/PATCH/DELETE /api/users[...]      (admin, password tidak dikembalikan)
GET  /api/peminjaman      GET /api/peminjaman/mine   GET /api/peminjaman/{id}   POST /api/peminjaman
POST /api/peminjaman/{id}/setujui   POST /api/peminjaman/{id}/tolak           (admin|petugas)
GET  /api/pengembalian    POST /api/pengembalian                                (admin|petugas)
GET  /api/log                                                                    (admin)
GET  /api/laporan/peminjaman   GET /api/laporan/inventaris                       (admin|petugas)
```

## Aturan bisnis (`erd.md`, `src/Peminjaman.php`)

`id_user` dari session. Kuota `fn_pinjam_aktif<3`. `jumlah>0`. `tgl_kembali_rencana>=tgl_pinjam`. `setujui` kunci `FOR UPDATE`, `status=menunggu`, `stok>=jumlah`, kurangi stok, rollback. `tolak` hanya `menunggu`. Pengembalian hanya `disetujui`, `hari_terlambat=max(0,DATEDIFF)`, `denda=hari*jumlah*2000`, `UNIQUE id_peminjaman`; **restore stok + `dikembalikan` via `trg_pengembalian_ai`**. Jangan update stok manual sekaligus trigger; pilih satu sumber kebenaran. Trigger `trg_*`, view `v_*` lihat `schema.sql`.

## Cek

```bash
php -l public/index.php
find src -name '*.php' -print0 | xargs -0 -n1 php -l
```
