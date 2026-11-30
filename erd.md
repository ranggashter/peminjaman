# Dokumentasi Skema & ERD — `db_peminjaman_alat`

Dokumen ini memuat perancangan lengkap database **Aplikasi Peminjaman Alat dan Barang** (`db_peminjaman_alat`) berbasis **MySQL / MariaDB** (Engine `InnoDB`, Charset `utf8mb4`, Collation `utf8mb4_general_ci`), mencakup:

1. Entity Relationship Diagram (ERD)
2. Kardinalitas & Aturan Integritas Referensial
3. Kamus Data, Constraint, dan Index
4. Stored Function
5. Stored Procedure
6. Database Trigger
7. Database View

---

## 1. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ peminjaman : "mengajukan (id_user)"
    users ||--o{ peminjaman : "menyetujui/menolak (id_petugas)"
    users ||--o{ pengembalian : "menerima (id_petugas)"
    users ||--o{ log_aktivitas : "pelaku (id_user)"
    kategori ||--o{ alat : "mengelompokkan (id_kategori)"
    alat ||--o{ peminjaman : "dipinjam (id_alat)"
    peminjaman ||--|| pengembalian : "dikembalikan (id_peminjaman)"

    users {
        INT id_user PK "AUTO_INCREMENT"
        VARCHAR(100) nama_lengkap "NOT NULL"
        VARCHAR(50) username "NOT NULL, UNIQUE"
        VARCHAR(255) password "NOT NULL (SHA2 hash)"
        ENUM role "admin | petugas | peminjam (default: peminjam)"
        VARCHAR(15) no_telp "NULL"
        ENUM status "aktif | nonaktif (default: aktif)"
        TIMESTAMP created_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
    }

    kategori {
        INT id_kategori PK "AUTO_INCREMENT"
        VARCHAR(50) nama_kategori "NOT NULL, UNIQUE"
        VARCHAR(255) deskripsi "NULL"
    }

    alat {
        INT id_alat PK "AUTO_INCREMENT"
        INT id_kategori FK "NOT NULL -> kategori.id_kategori"
        VARCHAR(20) kode_alat "NOT NULL, UNIQUE"
        VARCHAR(30) barcode "NULL, UNIQUE"
        VARCHAR(100) nama_alat "NOT NULL"
        INT stok "NOT NULL, DEFAULT 0"
        ENUM kondisi "baik | rusak ringan | rusak berat (default: baik)"
        VARCHAR(255) keterangan "NULL"
    }

    peminjaman {
        INT id_peminjaman PK "AUTO_INCREMENT"
        INT id_user FK "NOT NULL -> users.id_user"
        INT id_alat FK "NOT NULL -> alat.id_alat"
        INT id_petugas FK "NULL -> users.id_user"
        INT jumlah "NOT NULL, DEFAULT 1, CHECK (jumlah > 0)"
        DATETIME tgl_pengajuan "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
        DATE tgl_pinjam "NOT NULL"
        DATE tgl_kembali_rencana "NOT NULL, CHECK (tgl_kembali_rencana >= tgl_pinjam)"
        ENUM status "menunggu | disetujui | ditolak | dikembalikan (default: menunggu)"
        VARCHAR(255) catatan "NULL"
    }

    pengembalian {
        INT id_pengembalian PK "AUTO_INCREMENT"
        INT id_peminjaman FK,UK "NOT NULL, UNIQUE -> peminjaman.id_peminjaman"
        INT id_petugas FK "NOT NULL -> users.id_user"
        DATE tgl_kembali "NOT NULL"
        ENUM kondisi_kembali "baik | rusak ringan | rusak berat (default: baik)"
        INT hari_terlambat "NOT NULL, DEFAULT 0"
        DECIMAL(10_2) denda "NOT NULL, DEFAULT 0"
        VARCHAR(255) catatan "NULL"
    }

    log_aktivitas {
        INT id_log PK "AUTO_INCREMENT"
        INT id_user FK "NULL -> users.id_user"
        VARCHAR(100) aktivitas "NOT NULL"
        TEXT keterangan "NULL"
        TIMESTAMP waktu "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
    }
```

---

## 2. Kardinalitas & Aturan Foreign Key

| Tabel Anak (Sisi FK) | Kolom FK | Tabel Induk (Referensi) | Kardinalitas | ON UPDATE | ON DELETE | Keterangan |
| :--- | :--- | :--- | :---: | :---: | :---: | :--- |
| `alat` | `id_kategori` | `kategori (id_kategori)` | N : 1 | `CASCADE` | `RESTRICT` | Kategori tidak dapat dihapus jika masih memiliki alat |
| `peminjaman` | `id_user` | `users (id_user)` | N : 1 | `CASCADE` | `RESTRICT` | Peminjam yang mengajukan peminjaman |
| `peminjaman` | `id_alat` | `alat (id_alat)` | N : 1 | `CASCADE` | `RESTRICT` | Alat tidak dapat dihapus jika tercatat pada peminjaman |
| `peminjaman` | `id_petugas` | `users (id_user)` | N : 1 | `CASCADE` | `SET NULL` | Petugas penyetuju/penolak (`NULL` saat status menunggu) |
| `pengembalian` | `id_peminjaman` | `peminjaman (id_peminjaman)` | 1 : 1 | `CASCADE` | `RESTRICT` | Bersifat `UNIQUE` (1 peminjaman maksimal 1 pengembalian) |
| `pengembalian` | `id_petugas` | `users (id_user)` | N : 1 | `CASCADE` | `RESTRICT` | Petugas yang memproses pengembalian barang |
| `log_aktivitas` | `id_user` | `users (id_user)` | N : 1 | `CASCADE` | `SET NULL` | Pengguna yang memicu aktivitas sistem (`NULL` jika dihapus) |

---

## 3. Kamus Data, Constraint & Index

### 3.1 Daftar Constraint Utama

* **Unique Constraints:**
  * `uq_users_username` pada `users(username)`
  * `uq_kategori_nama` pada `kategori(nama_kategori)`
  * `uq_alat_kode` pada `alat(kode_alat)`
  * `uq_alat_barcode` pada `alat(barcode)`
  * `uq_kembali_peminjaman` pada `pengembalian(id_peminjaman)`
* **Check Constraints:**
  * `chk_pinjam_jumlah` pada `peminjaman`: `jumlah > 0`
  * `chk_pinjam_tgl` pada `peminjaman`: `tgl_kembali_rencana >= tgl_pinjam`

### 3.2 Daftar Index Tambahan

| Nama Index | Tabel | Kolom | Tujuan Optimasi |
| :--- | :--- | :--- | :--- |
| `idx_peminjaman_status` | `peminjaman` | `status` | Mempercepat filter status (`menunggu`, `disetujui`, dll.) |
| `idx_alat_nama_alat` | `alat` | `nama_alat` | Mempercepat pencarian dan pengurutan nama alat |
| `idx_log_aktivitas_waktu` | `log_aktivitas` | `waktu` | Mempercepat pengurutan dan filter riwayat log berdasarkan waktu |

---

## 4. Stored Function

| Nama Function | Parameter Input | Return Type | Karakteristik | Logika Bisnis |
| :--- | :--- | :--- | :--- | :--- |
| `fn_hitung_denda` | `p_rencana DATE`, `p_kembali DATE`, `p_jumlah INT` | `DECIMAL(10,2)` | `DETERMINISTIC` | Menghitung `hari = DATEDIFF(p_kembali, p_rencana)`. Jika `hari > 0`, mengembalikan `hari * p_jumlah * 2000`; jika `<= 0`, mengembalikan `0`. |
| `fn_pinjam_aktif` | `p_id_user INT` | `INT` | `READS SQL DATA` | Menghitung jumlah baris pada `peminjaman` milik `p_id_user` yang berstatus `'menunggu'` atau `'disetujui'`. |

---

## 5. Stored Procedure

| Nama Procedure | Parameter Input (`IN`) | Mekanisme Transaksi & Error | Alur Logika Bisnis |
| :--- | :--- | :--- | :--- |
| `sp_ajukan_peminjaman` | `p_id_user INT`, `p_id_alat INT`, `p_jumlah INT`, `p_tgl_pinjam DATE`, `p_tgl_kembali DATE` | `SIGNAL SQLSTATE '45000'` bila kuota penuh | Mengecek `fn_pinjam_aktif(p_id_user) >= 3`. Jika `>= 3`, menolak pengajuan dengan pesan error. Jika `< 3`, menyisipkan data ke `peminjaman` (status default `'menunggu'`) dan menampilkan `LAST_INSERT_ID()`. |
| `sp_setujui_peminjaman` | `p_id_peminjaman INT`, `p_id_petugas INT` | `START TRANSACTION`, `FOR UPDATE`, `EXIT HANDLER FOR SQLEXCEPTION (ROLLBACK)` | Mengunci baris `peminjaman` dan `alat` terkait. Memvalidasi `status = 'menunggu'` dan `stok >= jumlah`. Jika gagal, melakukan `ROLLBACK` dan menampilkan pesan GAGAL. Jika lolos, mengurangi `alat.stok`, mengubah `peminjaman.status = 'disetujui'`, mengisi `id_petugas`, lalu `COMMIT`. |
| `sp_tolak_peminjaman` | `p_id_peminjaman INT`, `p_id_petugas INT`, `p_catatan VARCHAR(255)` | Validasi kondisi `WHERE status = 'menunggu'` | Mengubah status peminjaman menjadi `'ditolak'`, mengisi `id_petugas` serta catatan penolakan khusus untuk pengajuan yang masih berstatus `'menunggu'`. |
| `sp_proses_pengembalian` | `p_id_peminjaman INT`, `p_id_petugas INT`, `p_tgl_kembali DATE`, `p_kondisi ENUM(...)` | `START TRANSACTION`, `FOR UPDATE`, `EXIT HANDLER FOR SQLEXCEPTION (ROLLBACK)` | Memastikan peminjaman berstatus `'disetujui'`. Menghitung `hari_terlambat = GREATEST(0, DATEDIFF(p_tgl_kembali, tgl_kembali_rencana))` dan denda via `fn_hitung_denda(...)`, lalu melakukan `INSERT` ke tabel `pengembalian` (yang otomatis memicu trigger pembaruan stok dan status), `COMMIT`, serta menampilkan `hari_terlambat` dan `denda`. |

---

## 6. Database Trigger

| Nama Trigger | Timing & Event | Tabel Target | Logika Otomatis |
| :--- | :--- | :--- | :--- |
| `trg_alat_bu_cek_stok` | `BEFORE UPDATE` | `alat` | Mencegah stok negatif: jika `NEW.stok < 0`, membatalkan transaksi dengan `SIGNAL SQLSTATE '45000'` (`'Stok alat tidak boleh negatif'`). |
| `trg_alat_bi_barcode` | `BEFORE INSERT` | `alat` | Mengisi otomatis `NEW.barcode = NEW.kode_alat` apabila nilai `NEW.barcode` kosong atau `NULL`. |
| `trg_peminjaman_ai_log` | `AFTER INSERT` | `peminjaman` | Mencatat log ke `log_aktivitas` dengan `id_user = NEW.id_user`, `aktivitas = 'PENGAJUAN PEMINJAMAN'`, dan keterangan berisi ID peminjaman, ID alat, serta jumlah. |
| `trg_peminjaman_au_log` | `AFTER UPDATE` | `peminjaman` | Jika `OLD.status <> NEW.status`, mencatat log ke `log_aktivitas` dengan `id_user = COALESCE(NEW.id_petugas, NEW.id_user)`, `aktivitas = CONCAT('STATUS ', UPPER(NEW.status))`, dan keterangan perubahan status. |
| `trg_pengembalian_ai` | `AFTER INSERT` | `pengembalian` | Mengambil `id_alat` dan `jumlah` dari peminjaman terkait, menambahkan kembali jumlah ke `alat.stok`, serta mengubah `peminjaman.status` menjadi `'dikembalikan'`. |

---

## 7. Database View

| Nama View | Sumber Tabel | Kolom yang Ditampilkan | Kegunaan |
| :--- | :--- | :--- | :--- |
| `v_laporan_peminjaman` | `peminjaman`, `users`, `alat`, `kategori`, `pengembalian` (`LEFT JOIN`) | `id_peminjaman`, `peminjam`, `nama_alat`, `nama_kategori`, `jumlah`, `tgl_pinjam`, `tgl_kembali_rencana`, `tgl_kembali`, `denda` (`COALESCE(denda, 0)`), `status` | Menyajikan laporan riwayat dan status peminjaman lengkap beserta informasi pengembalian dan denda dalam satu tampilan. |
| `v_inventaris_alat` | `alat`, `kategori`, `peminjaman` (`LEFT JOIN`) | `id_alat`, `kode_alat`, `barcode`, `nama_alat`, `nama_kategori`, `kondisi`, `stok_tersedia`, `sedang_dipinjam`, `total_aset` | Memantau ketersediaan fisik di gudang (`stok_tersedia`), unit yang masih dipinjam (`status = 'disetujui'`), serta total keseluruhan aset (`stok_tersedia + sedang_dipinjam`). |