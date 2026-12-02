-- Skema & objek DB `db_peminjaman_alat` (MySQL/MariaDB, InnoDB, utf8mb4, utf8mb4_general_ci).
-- Diadaptasi dari `peminjaman/erd.md`. Jalankan pada DATABASE KOSONG / TEST, BUKAN DB berisi data.
-- Catatan aplikasi: password disarankan `password_hash()` (PHP). erd.md menulis `password NOT NULL (SHA2 hash)`;
-- kolom VARCHAR(255) cukup untuk keduanya; backend PHP (backend/src/Auth.php) mendukung password_hash + legacy SHA2-256.
-- Versi DB aplikasi vs versi stored-procedure ini: pilih SATU. Backend PHP sudah menerapkan aturan
-- `sp_*` di PHP (`backend/src/Peminjaman.php`) dengan transaksi; JANGAN panggil `sp_*`
-- sekaligus dari app karena akan duplikat. Trigger `trg_*` di sini dipakai backend PHP (mis. trg_pengembalian_ai).

-- Terapkan ke DATABASE KOSONG; pilih DB dulu, mis. `mysql db_kosong < schema.sql`. Skema tidak memilih DB.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------- users
CREATE TABLE IF NOT EXISTS `users` (
  `id_user` INT NOT NULL AUTO_INCREMENT,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL COMMENT 'password_hash() atau SHA2 hash sesuai erd.md',
  `role` ENUM('admin','petugas','peminjam') NOT NULL DEFAULT 'peminjam',
  `no_telp` VARCHAR(15) NULL,
  `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  CONSTRAINT `uq_users_username` UNIQUE (`username`)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- kategori
CREATE TABLE IF NOT EXISTS `kategori` (
  `id_kategori` INT NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(50) NOT NULL,
  `deskripsi` VARCHAR(255) NULL,
  PRIMARY KEY (`id_kategori`),
  CONSTRAINT `uq_kategori_nama` UNIQUE (`nama_kategori`)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- alat
CREATE TABLE IF NOT EXISTS `alat` (
  `id_alat` INT NOT NULL AUTO_INCREMENT,
  `id_kategori` INT NOT NULL,
  `kode_alat` VARCHAR(20) NOT NULL,
  `barcode` VARCHAR(30) NULL,
  `nama_alat` VARCHAR(100) NOT NULL,
  `stok` INT NOT NULL DEFAULT 0,
  `kondisi` ENUM('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `keterangan` VARCHAR(255) NULL,
  PRIMARY KEY (`id_alat`),
  CONSTRAINT `uq_alat_kode` UNIQUE (`kode_alat`),
  CONSTRAINT `uq_alat_barcode` UNIQUE (`barcode`),
  CONSTRAINT `fk_alat_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori`(`id_kategori`) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX `idx_alat_nama_alat` (`nama_alat`)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- alat_unit (kode unik per unit barang, sesuai label Cetak Barcode)
CREATE TABLE IF NOT EXISTS `alat_unit` (
  `id_unit` INT NOT NULL AUTO_INCREMENT,
  `id_alat` INT NOT NULL,
  `kode_unit` VARCHAR(40) NOT NULL,
  `nomor_unit` INT NOT NULL,
  `status` ENUM('tersedia','dipinjam','rusak') NOT NULL DEFAULT 'tersedia',
  `kondisi` ENUM('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `catatan` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_unit`),
  CONSTRAINT `uq_alat_unit_kode` UNIQUE (`kode_unit`),
  CONSTRAINT `uq_alat_unit_nomor` UNIQUE (`id_alat`, `nomor_unit`),
  CONSTRAINT `fk_alat_unit_alat` FOREIGN KEY (`id_alat`) REFERENCES `alat`(`id_alat`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- peminjaman
CREATE TABLE IF NOT EXISTS `peminjaman` (
  `id_peminjaman` INT NOT NULL AUTO_INCREMENT,
  `id_user` INT NOT NULL,
  `id_alat` INT NOT NULL,
  `id_petugas` INT NULL,
  `jumlah` INT NOT NULL DEFAULT 1,
  `tgl_pengajuan` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tgl_pinjam` DATE NOT NULL,
  `tgl_kembali_rencana` DATE NOT NULL,
  `status` ENUM('menunggu','disetujui','ditolak','dikembalikan') NOT NULL DEFAULT 'menunggu',
  `catatan` VARCHAR(255) NULL,
  PRIMARY KEY (`id_peminjaman`),
  CONSTRAINT `chk_pinjam_jumlah` CHECK (`jumlah` > 0),
  CONSTRAINT `chk_pinjam_tgl` CHECK (`tgl_kembali_rencana` >= `tgl_pinjam`),
  CONSTRAINT `fk_peminjaman_user` FOREIGN KEY (`id_user`) REFERENCES `users`(`id_user`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_peminjaman_alat` FOREIGN KEY (`id_alat`) REFERENCES `alat`(`id_alat`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_peminjaman_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users`(`id_user`) ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX `idx_peminjaman_status` (`status`)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- peminjaman_unit (unit spesifik yang dipinjam)
CREATE TABLE IF NOT EXISTS `peminjaman_unit` (
  `id_peminjaman_unit` INT NOT NULL AUTO_INCREMENT,
  `id_peminjaman` INT NOT NULL,
  `id_unit` INT NOT NULL,
  PRIMARY KEY (`id_peminjaman_unit`),
  CONSTRAINT `uq_peminjaman_unit` UNIQUE (`id_peminjaman`, `id_unit`),
  CONSTRAINT `fk_pu_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman`(`id_peminjaman`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_pu_unit` FOREIGN KEY (`id_unit`) REFERENCES `alat_unit`(`id_unit`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- pengembalian
CREATE TABLE IF NOT EXISTS `pengembalian` (
  `id_pengembalian` INT NOT NULL AUTO_INCREMENT,
  `id_peminjaman` INT NOT NULL,
  `id_petugas` INT NOT NULL,
  `tgl_kembali` DATE NOT NULL,
  `kondisi_kembali` ENUM('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `hari_terlambat` INT NOT NULL DEFAULT 0,
  `denda` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `catatan` VARCHAR(255) NULL,
  PRIMARY KEY (`id_pengembalian`),
  CONSTRAINT `uq_kembali_peminjaman` UNIQUE (`id_peminjaman`),
  CONSTRAINT `fk_pengembalian_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman`(`id_peminjaman`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_pengembalian_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users`(`id_user`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- log_aktivitas
CREATE TABLE IF NOT EXISTS `log_aktivitas` (
  `id_log` INT NOT NULL AUTO_INCREMENT,
  `id_user` INT NULL,
  `aktivitas` VARCHAR(100) NOT NULL,
  `keterangan` TEXT NULL,
  `waktu` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`id_user`) REFERENCES `users`(`id_user`) ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX `idx_log_aktivitas_waktu` (`waktu`)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ================================================================ Stored Function
DELIMITER //
DROP FUNCTION IF EXISTS `fn_hitung_denda` //
CREATE FUNCTION `fn_hitung_denda`(p_rencana DATE, p_kembali DATE, p_jumlah INT)
RETURNS DECIMAL(10,2) DETERMINISTIC
BEGIN
  DECLARE hari INT;
  SET hari = DATEDIFF(p_kembali, p_rencana);
  IF hari > 0 THEN RETURN hari * p_jumlah * 2000; ELSE RETURN 0; END IF;
END //

DROP FUNCTION IF EXISTS `fn_pinjam_aktif` //
CREATE FUNCTION `fn_pinjam_aktif`(p_id_user INT)
RETURNS INT READS SQL DATA
BEGIN
  DECLARE n INT;
  SELECT COUNT(*) INTO n FROM `peminjaman` WHERE `id_user` = p_id_user AND `status` IN ('menunggu','disetujui');
  RETURN n;
END //
DELIMITER ;

-- ================================================================ Stored Procedure
DELIMITER //
DROP PROCEDURE IF EXISTS `sp_ajukan_peminjaman` //
CREATE PROCEDURE `sp_ajukan_peminjaman`(
  IN p_id_user INT, IN p_id_alat INT, IN p_jumlah INT, IN p_tgl_pinjam DATE, IN p_tgl_kembali DATE
)
BEGIN
  IF fn_pinjam_aktif(p_id_user) >= 3 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kuota penuh: maksimal 3 peminjaman aktif';
  END IF;
  INSERT INTO `peminjaman` (`id_user`,`id_alat`,`jumlah`,`tgl_pinjam`,`tgl_kembali_rencana`,`status`)
  VALUES (p_id_user, p_id_alat, p_jumlah, p_tgl_pinjam, p_tgl_kembali, 'menunggu');
  SELECT LAST_INSERT_ID() AS id_peminjaman;
END //

DROP PROCEDURE IF EXISTS `sp_setujui_peminjaman` //
CREATE PROCEDURE `sp_setujui_peminjaman`(IN p_id_peminjaman INT, IN p_id_petugas INT)
BEGIN
  DECLARE v_id_alat INT; DECLARE v_jumlah INT; DECLARE v_status VARCHAR(20); DECLARE v_stok INT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
  START TRANSACTION;
  SELECT `id_alat`, `jumlah`, `status` INTO v_id_alat, v_jumlah, v_status FROM `peminjaman` WHERE `id_peminjaman` = p_id_peminjaman FOR UPDATE;
  IF v_status <> 'menunggu' THEN ROLLBACK; SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'GAGAL: status bukan menunggu'; END IF;
  SELECT `stok` INTO v_stok FROM `alat` WHERE `id_alat` = v_id_alat FOR UPDATE;
  IF v_stok < v_jumlah THEN ROLLBACK; SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'GAGAL: stok tidak cukup'; END IF;
  UPDATE `alat` SET `stok` = `stok` - v_jumlah WHERE `id_alat` = v_id_alat;
  UPDATE `peminjaman` SET `status` = 'disetujui', `id_petugas` = p_id_petugas WHERE `id_peminjaman` = p_id_peminjaman;
  COMMIT;
END //

DROP PROCEDURE IF EXISTS `sp_tolak_peminjaman` //
CREATE PROCEDURE `sp_tolak_peminjaman`(IN p_id_peminjaman INT, IN p_id_petugas INT, IN p_catatan VARCHAR(255))
BEGIN
  UPDATE `peminjaman` SET `status` = 'ditolak', `id_petugas` = p_id_petugas, `catatan` = p_catatan
  WHERE `id_peminjaman` = p_id_peminjaman AND `status` = 'menunggu';
END //

DROP PROCEDURE IF EXISTS `sp_proses_pengembalian` //
CREATE PROCEDURE `sp_proses_pengembalian`(
  IN p_id_peminjaman INT, IN p_id_petugas INT, IN p_tgl_kembali DATE, IN p_kondisi VARCHAR(20)
)
BEGIN
  DECLARE v_status VARCHAR(20); DECLARE v_rencana DATE; DECLARE v_jumlah INT;
  DECLARE v_hari INT; DECLARE v_denda DECIMAL(10,2);
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
  START TRANSACTION;
  SELECT `status`, `tgl_kembali_rencana`, `jumlah` INTO v_status, v_rencana, v_jumlah FROM `peminjaman` WHERE `id_peminjaman` = p_id_peminjaman FOR UPDATE;
  IF v_status <> 'disetujui' THEN ROLLBACK; SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'GAGAL: peminjaman bukan disetujui'; END IF;
  SET v_hari = GREATEST(0, DATEDIFF(p_tgl_kembali, v_rencana));
  SET v_denda = fn_hitung_denda(v_rencana, p_tgl_kembali, v_jumlah);
  INSERT INTO `pengembalian` (`id_peminjaman`,`id_petugas`,`tgl_kembali`,`kondisi_kembali`,`hari_terlambat`,`denda`)
  VALUES (p_id_peminjaman, p_id_petugas, p_tgl_kembali, p_kondisi, v_hari, v_denda);
  COMMIT;
  SELECT v_hari AS hari_terlambat, v_denda AS denda;
END //
DELIMITER ;

-- ================================================================ Trigger
DELIMITER //
DROP TRIGGER IF EXISTS `trg_alat_bu_cek_stok` //
CREATE TRIGGER `trg_alat_bu_cek_stok` BEFORE UPDATE ON `alat` FOR EACH ROW
BEGIN
  IF NEW.`stok` < 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok alat tidak boleh negatif'; END IF;
END //

DROP TRIGGER IF EXISTS `trg_alat_bi_barcode` //
CREATE TRIGGER `trg_alat_bi_barcode` BEFORE INSERT ON `alat` FOR EACH ROW
BEGIN
  IF NEW.`barcode` IS NULL OR NEW.`barcode` = '' THEN SET NEW.`barcode` = NEW.`kode_alat`; END IF;
END //

DROP TRIGGER IF EXISTS `trg_peminjaman_ai_log` //
CREATE TRIGGER `trg_peminjaman_ai_log` AFTER INSERT ON `peminjaman` FOR EACH ROW
BEGIN
  INSERT INTO `log_aktivitas` (`id_user`,`aktivitas`,`keterangan`)
  VALUES (NEW.`id_user`, 'PENGAJUAN PEMINJAMAN', CONCAT('ID ', NEW.`id_peminjaman`, ', alat ', NEW.`id_alat`, ', jumlah ', NEW.`jumlah`));
END //

DROP TRIGGER IF EXISTS `trg_peminjaman_au_log` //
CREATE TRIGGER `trg_peminjaman_au_log` AFTER UPDATE ON `peminjaman` FOR EACH ROW
BEGIN
  IF OLD.`status` <> NEW.`status` THEN
    INSERT INTO `log_aktivitas` (`id_user`,`aktivitas`,`keterangan`)
    VALUES (COALESCE(NEW.`id_petugas`, NEW.`id_user`), CONCAT('STATUS ', UPPER(NEW.`status`)), CONCAT('ID ', NEW.`id_peminjaman`, ': ', OLD.`status`, ' -> ', NEW.`status`));
  END IF;
END //

DROP TRIGGER IF EXISTS `trg_pengembalian_ai` //
CREATE TRIGGER `trg_pengembalian_ai` AFTER INSERT ON `pengembalian` FOR EACH ROW
BEGIN
  DECLARE v_id_alat INT; DECLARE v_jumlah INT;
  SELECT `id_alat`, `jumlah` INTO v_id_alat, v_jumlah FROM `peminjaman` WHERE `id_peminjaman` = NEW.`id_peminjaman`;
  UPDATE `alat` SET `stok` = `stok` + v_jumlah WHERE `id_alat` = v_id_alat;
  UPDATE `peminjaman` SET `status` = 'dikembalikan' WHERE `id_peminjaman` = NEW.`id_peminjaman`;
END //
DELIMITER ;

-- ================================================================ View
CREATE OR REPLACE VIEW `v_laporan_peminjaman` AS
SELECT p.`id_peminjaman`, u.`nama_lengkap` AS peminjam, a.`nama_alat`, k.`nama_kategori`, p.`jumlah`,
       p.`tgl_pinjam`, p.`tgl_kembali_rencana`, pn.`tgl_kembali`, COALESCE(pn.`denda`, 0) AS denda, p.`status`
FROM `peminjaman` p
JOIN `users` u ON u.`id_user` = p.`id_user`
JOIN `alat` a ON a.`id_alat` = p.`id_alat`
JOIN `kategori` k ON k.`id_kategori` = a.`id_kategori`
LEFT JOIN `pengembalian` pn ON pn.`id_peminjaman` = p.`id_peminjaman`;

CREATE OR REPLACE VIEW `v_inventaris_alat` AS
SELECT a.`id_alat`, a.`kode_alat`, a.`barcode`, a.`nama_alat`, k.`nama_kategori`, a.`kondisi`, a.`stok` AS stok_tersedia,
       COALESCE(SUM(CASE WHEN p.`status` = 'disetujui' THEN p.`jumlah` ELSE 0 END), 0) AS sedang_dipinjam,
       a.`stok` + COALESCE(SUM(CASE WHEN p.`status` = 'disetujui' THEN p.`jumlah` ELSE 0 END), 0) AS total_aset
FROM `alat` a
JOIN `kategori` k ON k.`id_kategori` = a.`id_kategori`
LEFT JOIN `peminjaman` p ON p.`id_alat` = a.`id_alat`
GROUP BY a.`id_alat`, a.`kode_alat`, a.`barcode`, a.`nama_alat`, k.`nama_kategori`, a.`kondisi`, a.`stok`;

-- akun demo opsional (password: 'password' via password_hash) — sesuaikan!
-- INSERT INTO users (nama_lengkap, username, password, role) VALUES ('Admin','admin', <password_hash>, 'admin');
