<?php

namespace Peminjaman;

use InvalidArgumentException;
use PDO;
use RuntimeException;

/** Logika bisnis sesuai erd.md. Transaksi atomik + FOR UPDATE. */
final class Peminjaman
{
    public const KUOTA_AKTIF = 3;
    public const DENDA_PER_HARI_PER_UNIT = 2000;

    public function __construct(private PDO $db) {}

    public function pinjamAktif(int $idUser): int
    {
        $s = $this->db->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_user = :u AND status IN ('menunggu','disetujui')");
        $s->execute([':u' => $idUser]);
        return (int) $s->fetchColumn();
    }

    public function hitungDenda(string $rencana, string $kembali, int $jumlah): int
    {
        $hari = (int) floor((strtotime($kembali) - strtotime($rencana)) / 86400);
        return $hari > 0 ? $hari * $jumlah * self::DENDA_PER_HARI_PER_UNIT : 0;
    }

    public function ajukan(int $idUser, int $idAlat, int $jumlah, string $tglPinjam, string $tglKembali, ?string $catatan): int
    {
        if ($idUser <= 0 || $idAlat <= 0) throw new InvalidArgumentException('id_user & id_alat wajib.', 422);
        if ($jumlah < 1) throw new InvalidArgumentException('jumlah harus > 0.', 422);
        if (strtotime($tglKembali) < strtotime($tglPinjam)) throw new InvalidArgumentException('tgl_kembali_rencana >= tgl_pinjam.', 422);

        return $this->tx(function () use ($idUser, $idAlat, $jumlah, $tglPinjam, $tglKembali, $catatan): int {
            if ($this->pinjamAktif($idUser) >= self::KUOTA_AKTIF) throw new RuntimeException('Kuota penuh: maksimal 3 peminjaman aktif.', 409);
            $c = $this->db->prepare('SELECT id_alat FROM alat WHERE id_alat = :a');
            $c->execute([':a' => $idAlat]);
            if (!$c->fetchColumn()) throw new RuntimeException('Alat tidak ditemukan.', 404);
            $this->db->prepare("INSERT INTO peminjaman (id_user,id_alat,jumlah,tgl_pinjam,tgl_kembali_rencana,status,catatan) VALUES (:u,:a,:j,:tp,:tk,'menunggu',:c)")
                ->execute([':u' => $idUser, ':a' => $idAlat, ':j' => $jumlah, ':tp' => $tglPinjam, ':tk' => $tglKembali, ':c' => $catatan]);
            return (int) $this->db->lastInsertId();
        });
    }

    public function setujui(int $idPeminjaman, int $idPetugas): void
    {
        $this->tx(function () use ($idPeminjaman, $idPetugas): void {
            $s = $this->db->prepare('SELECT id_alat, jumlah, status FROM peminjaman WHERE id_peminjaman = :p FOR UPDATE');
            $s->execute([':p' => $idPeminjaman]);
            $p = $s->fetch();
            if (!$p) throw new RuntimeException('Peminjaman tidak ditemukan.', 404);
            if ($p['status'] !== 'menunggu') throw new RuntimeException('Hanya pengajuan Menunggu yang bisa disetujui.', 409);
            $a = $this->db->prepare('SELECT stok FROM alat WHERE id_alat = :a FOR UPDATE');
            $a->execute([':a' => $p['id_alat']]);
            $stok = $a->fetchColumn();
            if ($stok === false) throw new RuntimeException('Alat tidak ditemukan.', 404);
            if ((int) $stok < (int) $p['jumlah']) throw new RuntimeException('Stok tidak cukup.', 409);
            $this->db->prepare('UPDATE alat SET stok = stok - :j WHERE id_alat = :a')->execute([':j' => (int) $p['jumlah'], ':a' => $p['id_alat']]);
            $this->db->prepare("UPDATE peminjaman SET status='disetujui', id_petugas=:pt WHERE id_peminjaman=:p")->execute([':pt' => $idPetugas, ':p' => $idPeminjaman]);
        });
    }

    public function tolak(int $idPeminjaman, int $idPetugas, ?string $catatan): void
    {
        $this->tx(function () use ($idPeminjaman, $idPetugas, $catatan): void {
            $s = $this->db->prepare("UPDATE peminjaman SET status='ditolak', id_petugas=:pt, catatan=:c WHERE id_peminjaman=:p AND status='menunggu'");
            $s->execute([':pt' => $idPetugas, ':c' => $catatan, ':p' => $idPeminjaman]);
            if ($s->rowCount() === 0) throw new RuntimeException('Tidak bisa menolak: bukan berstatus Menunggu / tidak ditemukan.', 409);
        });
    }

    /** @return array{hari_terlambat:int,denda:int,id_pengembalian:int} */
    public function prosesPengembalian(int $idPeminjaman, int $idPetugas, string $tglKembali, string $kondisi, ?string $catatan): array
    {
        if (!in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat'], true)) throw new InvalidArgumentException('kondisi_kembali tidak valid.', 422);
        return $this->tx(function () use ($idPeminjaman, $idPetugas, $tglKembali, $kondisi, $catatan): array {
            $s = $this->db->prepare('SELECT id_alat, jumlah, tgl_kembali_rencana, status FROM peminjaman WHERE id_peminjaman = :p FOR UPDATE');
            $s->execute([':p' => $idPeminjaman]);
            $p = $s->fetch();
            if (!$p) throw new RuntimeException('Peminjaman tidak ditemukan.', 404);
            if ($p['status'] !== 'disetujui') throw new RuntimeException('Hanya peminjaman Disetujui yang bisa diproses.', 409);
            $c = $this->db->prepare('SELECT COUNT(*) FROM pengembalian WHERE id_peminjaman = :p');
            $c->execute([':p' => $idPeminjaman]);
            if ((int) $c->fetchColumn() > 0) throw new RuntimeException('Peminjaman sudah dikembalikan.', 409);
            $hari = max(0, (int) floor((strtotime($tglKembali) - strtotime((string) $p['tgl_kembali_rencana'])) / 86400));
            $denda = $hari > 0 ? $hari * (int) $p['jumlah'] * self::DENDA_PER_HARI_PER_UNIT : 0;
            $this->db->prepare('SELECT id_alat FROM alat WHERE id_alat = :a FOR UPDATE')->execute([':a' => $p['id_alat']]);
            $this->db->prepare("INSERT INTO pengembalian (id_peminjaman,id_petugas,tgl_kembali,kondisi_kembali,hari_terlambat,denda,catatan) VALUES (:p,:pt,:tk,:k,:h,:d,:c)")
                ->execute([':p' => $idPeminjaman, ':pt' => $idPetugas, ':tk' => $tglKembali, ':k' => $kondisi, ':h' => $hari, ':d' => $denda, ':c' => $catatan]);
            $id = (int) $this->db->lastInsertId();
            // restore stok + status 'dikembalikan' ditangani trigger trg_pengembalian_ai (database/schema.sql)
            return ['hari_terlambat' => $hari, 'denda' => $denda, 'id_pengembalian' => $id];
        });
    }

    /** @template T @param callable():T $fn @return T */
    private function tx(callable $fn): mixed
    {
        $this->db->beginTransaction();
        try { $r = $fn(); $this->db->commit(); return $r; }
        catch (\Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
}
