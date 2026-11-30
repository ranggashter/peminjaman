-- Akun DEMO untuk pengembangan (DB test/kosong!). JANGAN pakai di production.
-- Kata sandi semua: "password".  MySQL/MariaDB SHA2 (erd.md `password NOT NULL (SHA2 hash)`).
-- Backend PHP juga mendukung password_hash() (verifyPassword), bukan hanya SHA2.

INSERT INTO `kategori` (`nama_kategori`, `deskripsi`) VALUES
  ('Elektronik','Proyektor, kamera, laptop'),
  ('Audio Visual','Sound system'),
  ('Komputer','Laptop & aksesori')
ON DUPLICATE KEY UPDATE `deskripsi` = VALUES(`deskripsi`);

INSERT INTO `users` (`nama_lengkap`,`username`,`password`,`role`,`no_telp`,`status`) VALUES
  ('Rudi Hartono','rudi.admin', SHA2('password',256), 'admin', NULL, 'aktif'),
  ('Budi Santoso','budi.santoso', SHA2('password',256), 'petugas', NULL, 'aktif'),
  ('Siti Rahmawati','siti.rahmawati', SHA2('password',256), 'peminjam', NULL, 'aktif')
ON DUPLICATE KEY UPDATE `role` = VALUES(`role`);

-- contoh alat
INSERT INTO `alat` (`id_kategori`,`kode_alat`,`barcode`,`nama_alat`,`stok`,`kondisi`,`keterangan`)
SELECT k.`id_kategori`, v.kode, v.kode, v.nama, v.stok, 'baik', NULL
FROM `kategori` k
JOIN (SELECT 'Elektronik' kat, 'PRJ-001' kode, 'Proyektor Epson EB-X500' nama, 3 stok
      UNION ALL SELECT 'Elektronik','KAM-001','Kamera DSLR Canon EOS 90D',2
      UNION ALL SELECT 'Komputer','LAP-001','Laptop ASUS VivoBook',4) v ON v.kat = k.`nama_kategori`
WHERE NOT EXISTS (SELECT 1 FROM `alat` a WHERE a.`kode_alat` = v.kode);
