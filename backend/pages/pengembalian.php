<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_role('admin', 'petugas');
$uid = (int) $user['id_user'];

/* ---------------------------------------------------------------- aksi POST */
if (is_post()) {
    csrf_verify();

    try {
        if ((string) post('action', '') === 'proses') {
            $idPeminjaman = (int) post('id_peminjaman', 0);
            $tglKembali = (string) post('tgl_kembali', date('Y-m-d'));
            $kondisi = (string) post('kondisi_kembali', 'baik');
            $catatan = trim((string) post('catatan', ''));

            if ($idPeminjaman <= 0) {
                throw new InvalidArgumentException('Pilih peminjaman yang akan dikembalikan.');
            }
            if (strtotime($tglKembali) === false) {
                throw new InvalidArgumentException('Tanggal kembali tidak valid.');
            }
            if (!in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat'], true)) {
                throw new InvalidArgumentException('Kondisi kembali tidak valid.');
            }

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $peminjaman = db_one(
                    'SELECT id_alat, jumlah, tgl_kembali_rencana, status
                     FROM peminjaman WHERE id_peminjaman=:p FOR UPDATE',
                    [':p' => $idPeminjaman]
                );

                if (!$peminjaman) {
                    throw new RuntimeException('Peminjaman tidak ditemukan.');
                }
                if ($peminjaman['status'] !== 'disetujui') {
                    throw new RuntimeException('Hanya peminjaman berstatus Disetujui yang bisa diproses pengembaliannya.');
                }

                $sudah = (int) db_val(
                    'SELECT COUNT(*) FROM pengembalian WHERE id_peminjaman=:p',
                    [':p' => $idPeminjaman]
                );
                if ($sudah > 0) {
                    throw new RuntimeException('Peminjaman ini sudah pernah dikembalikan.');
                }

                $hariTerlambat = max(
                    0,
                    (int) floor((strtotime($tglKembali) - strtotime((string) $peminjaman['tgl_kembali_rencana'])) / 86400)
                );
                $denda = $hariTerlambat * (int) $peminjaman['jumlah'] * 2000;

                // Kunci baris alat & catat stok sebelum pengembalian.
                $stokSebelum = db_val(
                    'SELECT stok FROM alat WHERE id_alat=:a FOR UPDATE',
                    [':a' => (int) $peminjaman['id_alat']]
                );
                if ($stokSebelum === null) {
                    throw new RuntimeException('Alat tidak ditemukan.');
                }

                db_exec(
                    'INSERT INTO pengembalian (id_peminjaman, id_petugas, tgl_kembali, kondisi_kembali, hari_terlambat, denda, catatan)
                     VALUES (:p, :pt, :tk, :k, :h, :d, :c)',
                    [
                        ':p' => $idPeminjaman,
                        ':pt' => $uid,
                        ':tk' => $tglKembali,
                        ':k' => $kondisi,
                        ':h' => $hariTerlambat,
                        ':d' => $denda,
                        ':c' => $catatan !== '' ? $catatan : null,
                    ]
                );

                // Trigger trg_pengembalian_ai (jika terpasang) sudah menambah stok & mengubah status.
                // Periksa hasilnya agar aplikasi tetap benar walau trigger belum dibuat.
                $statusSetelah = (string) db_val(
                    'SELECT status FROM peminjaman WHERE id_peminjaman=:p',
                    [':p' => $idPeminjaman]
                );
                if ($statusSetelah !== 'dikembalikan') {
                    db_exec(
                        "UPDATE peminjaman SET status='dikembalikan' WHERE id_peminjaman=:p",
                        [':p' => $idPeminjaman]
                    );
                }

                $stokSetelah = (int) db_val(
                    'SELECT stok FROM alat WHERE id_alat=:a',
                    [':a' => (int) $peminjaman['id_alat']]
                );
                if ($stokSetelah === (int) $stokSebelum) {
                    db_exec(
                        'UPDATE alat SET stok = stok + :j WHERE id_alat=:a',
                        [':j' => (int) $peminjaman['jumlah'], ':a' => (int) $peminjaman['id_alat']]
                    );
                }
                release_units_for_peminjaman($idPeminjaman, (int) $peminjaman['id_alat'], (int) $peminjaman['jumlah'], $kondisi);

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            $pesan = 'Pengembalian dicatat.';
            if ($denda > 0) {
                $pesan .= ' Denda keterlambatan: ' . money($denda) . '.';
            } else {
                $pesan .= ' Tidak ada denda keterlambatan.';
            }
            flash('success', $pesan . ' Stok alat sudah dipulihkan.');
        }
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }

    redirect(url('pages/pengembalian.php'));
}

/* ---------------------------------------------------------------- data halaman */
$dbError = '';
$approved = [];
$riwayat = [];
$preselect = (int) get('id', 0);

try {
    $approved = db_all(
        "SELECT p.id_peminjaman, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana,
                u.nama_lengkap AS peminjam, a.nama_alat, a.kode_alat
         FROM peminjaman p
         JOIN users u ON u.id_user = p.id_user
         JOIN alat a ON a.id_alat = p.id_alat
         WHERE p.status = 'disetujui'
         ORDER BY p.tgl_kembali_rencana ASC, p.id_peminjaman ASC"
    );

    $riwayat = db_all(
        'SELECT pg.*, u.nama_lengkap AS peminjam, a.nama_alat, p.jumlah
         FROM pengembalian pg
         JOIN peminjaman p ON p.id_peminjaman = pg.id_peminjaman
         JOIN users u ON u.id_user = p.id_user
         JOIN alat a ON a.id_alat = p.id_alat
         ORDER BY pg.tgl_kembali DESC, pg.id_pengembalian DESC
         LIMIT 100'
    );
} catch (Throwable $e) {
    $dbError = 'Database belum siap: ' . $e->getMessage();
}

layout_header('Pengembalian', 'pengembalian');
?>
<?php page_heading('Pengembalian Alat', 'Proses pengembalian peminjaman yang sudah disetujui. Denda Rp 2.000 per hari per unit.'); ?>

<?php if ($dbError !== ''): ?>
    <div class="alert alert-error" role="alert"><span class="material-symbols-outlined">error</span><span><?= e($dbError) ?></span></div>
<?php endif; ?>

<section class="card">
    <div class="card-head">
        <h2>Form Pengembalian</h2>
        <span class="muted"><?= count($approved) ?> peminjaman menunggu pengembalian</span>
    </div>

    <?php if (count($approved) === 0): ?>
        <p class="empty">Tidak ada peminjaman berstatus Disetujui saat ini.</p>
    <?php else: ?>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="proses">

            <label class="field field-full">
                <span>Peminjaman</span>
                <select name="id_peminjaman" required>
                    <option value="">Pilih peminjaman</option>
                    <?php foreach ($approved as $p): ?>
                        <option value="<?= (int) $p['id_peminjaman'] ?>" <?= $preselect === (int) $p['id_peminjaman'] ? 'selected' : '' ?>>
                            PJM-<?= (int) $p['id_peminjaman'] ?> — <?= e($p['peminjam']) ?> — <?= e($p['nama_alat']) ?>
                            (<?= (int) $p['jumlah'] ?> unit, rencana <?= e(tanggal((string) $p['tgl_kembali_rencana'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="field">
                <span>Tanggal Kembali</span>
                <input type="date" name="tgl_kembali" value="<?= e(date('Y-m-d')) ?>" required>
            </label>

            <label class="field">
                <span>Kondisi Kembali</span>
                <select name="kondisi_kembali">
                    <option value="baik">Baik</option>
                    <option value="rusak ringan">Rusak Ringan</option>
                    <option value="rusak berat">Rusak Berat</option>
                </select>
            </label>

            <label class="field field-full">
                <span>Catatan</span>
                <textarea name="catatan" rows="3" placeholder="Opsional"></textarea>
            </label>

            <div class="form-actions field-full">
                <button type="submit" class="btn btn-primary">
                    <span class="material-symbols-outlined">undo</span>
                    <span>Catat Pengembalian</span>
                </button>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="card">
    <div class="card-head">
        <h2>Riwayat Pengembalian</h2>
        <span class="muted">100 data terakhir</span>
    </div>

    <?php if (count($riwayat) === 0): ?>
        <p class="empty">Belum ada pengembalian yang dicatat.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No. Pinjam</th>
                        <th>Peminjam</th>
                        <th>Alat</th>
                        <th>Tgl Kembali</th>
                        <th>Kondisi</th>
                        <th>Terlambat</th>
                        <th>Denda</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($riwayat as $row): ?>
                        <tr>
                            <td><span class="mono-link">PJM-<?= (int) $row['id_peminjaman'] ?></span></td>
                            <td><?= e($row['peminjam']) ?></td>
                            <td><?= e($row['nama_alat']) ?> <span class="muted">(<?= (int) $row['jumlah'] ?>)</span></td>
                            <td><?= e(tanggal((string) $row['tgl_kembali'])) ?></td>
                            <td><?= e(ucfirst((string) $row['kondisi_kembali'])) ?></td>
                            <td><?= (int) $row['hari_terlambat'] > 0 ? (int) $row['hari_terlambat'] . ' hari' : '-' ?></td>
                            <td><?= (float) $row['denda'] > 0 ? e(money($row['denda'])) : '-' ?></td>
                            <td><?= e($row['id_petugas']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php layout_footer(); ?>