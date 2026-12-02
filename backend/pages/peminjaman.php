<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_login();
$role = (string) $user['role'];
$uid = (int) $user['id_user'];
$isPetugas = in_array($role, ['admin', 'petugas'], true);

/* ---------------------------------------------------------------- aksi POST */
if (is_post()) {
    csrf_verify();

    $action = (string) post('action', '');
    $idPeminjaman = (int) post('id_peminjaman', 0);
    $backToDetail = (string) post('return', 'list') === 'detail';
    $redirectTarget = url('pages/peminjaman.php');

    try {
        if ($action === 'ajukan') {
            $idAlat = (int) post('id_alat', 0);
            $jumlah = (int) post('jumlah', 1);
            $tglPinjam = (string) post('tgl_pinjam', '');
            $tglKembali = (string) post('tgl_kembali_rencana', '');
            $catatan = trim((string) post('catatan', ''));

            if ($idAlat <= 0) {
                throw new InvalidArgumentException('Pilih alat yang akan dipinjam.');
            }
            if ($jumlah < 1) {
                throw new InvalidArgumentException('Jumlah peminjaman harus lebih dari 0.');
            }
            if ($tglPinjam === '' || $tglKembali === '') {
                throw new InvalidArgumentException('Tanggal pinjam dan rencana kembali wajib diisi.');
            }
            if (strtotime($tglKembali) < strtotime($tglPinjam)) {
                throw new InvalidArgumentException('Tanggal rencana kembali tidak boleh sebelum tanggal pinjam.');
            }

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $aktif = (int) db_val(
                    "SELECT COUNT(*) FROM peminjaman WHERE id_user=:u AND status IN ('menunggu','disetujui')",
                    [':u' => $uid]
                );
                if ($aktif >= 3) {
                    throw new RuntimeException('Kuota penuh: maksimal 3 peminjaman aktif per peminjam.');
                }

                $alat = db_one('SELECT id_alat FROM alat WHERE id_alat=:a', [':a' => $idAlat]);
                if (!$alat) {
                    throw new RuntimeException('Alat tidak ditemukan.');
                }

                db_exec(
                    "INSERT INTO peminjaman (id_user, id_alat, jumlah, tgl_pinjam, tgl_kembali_rencana, status, catatan)
                     VALUES (:u, :a, :j, :tp, :tk, 'menunggu', :c)",
                    [
                        ':u' => $uid,
                        ':a' => $idAlat,
                        ':j' => $jumlah,
                        ':tp' => $tglPinjam,
                        ':tk' => $tglKembali,
                        ':c' => $catatan !== '' ? $catatan : null,
                    ]
                );

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            flash('success', 'Pengajuan berhasil dikirim. Status awal: Menunggu.');
        } elseif ($action === 'setujui' || $action === 'tolak') {
            if (!$isPetugas) {
                throw new RuntimeException('Hanya admin/petugas yang boleh memproses approval.');
            }
            if ($idPeminjaman <= 0) {
                throw new InvalidArgumentException('Data peminjaman tidak valid.');
            }

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $peminjaman = db_one(
                    'SELECT id_alat, jumlah, status FROM peminjaman WHERE id_peminjaman=:p FOR UPDATE',
                    [':p' => $idPeminjaman]
                );
                if (!$peminjaman) {
                    throw new RuntimeException('Peminjaman tidak ditemukan.');
                }
                if ($peminjaman['status'] !== 'menunggu') {
                    throw new RuntimeException('Hanya pengajuan berstatus Menunggu yang bisa diproses.');
                }

                if ($action === 'setujui') {
                    $stok = db_val(
                        'SELECT stok FROM alat WHERE id_alat=:a FOR UPDATE',
                        [':a' => (int) $peminjaman['id_alat']]
                    );
                    if ($stok === null) {
                        throw new RuntimeException('Alat tidak ditemukan.');
                    }
                    if ((int) $stok < (int) $peminjaman['jumlah']) {
                        throw new RuntimeException('Stok tidak cukup untuk menyetujui pengajuan ini.');
                    }

                    db_exec(
                        'UPDATE alat SET stok = stok - :j WHERE id_alat=:a',
                        [':j' => (int) $peminjaman['jumlah'], ':a' => (int) $peminjaman['id_alat']]
                    );
                    db_exec(
                        "UPDATE peminjaman SET status='disetujui', id_petugas=:pt WHERE id_peminjaman=:p",
                        [':pt' => $uid, ':p' => $idPeminjaman]
                    );
                    allocate_units_for_peminjaman($idPeminjaman, (int) $peminjaman['id_alat'], (int) $peminjaman['jumlah']);
                    flash('success', 'Peminjaman disetujui. Stok alat telah dikurangi.');
                } else {
                    $catatan = trim((string) post('catatan', ''));
                    db_exec(
                        "UPDATE peminjaman SET status='ditolak', id_petugas=:pt, catatan=:c
                         WHERE id_peminjaman=:p AND status='menunggu'",
                        [':pt' => $uid, ':c' => $catatan !== '' ? $catatan : null, ':p' => $idPeminjaman]
                    );
                    flash('success', 'Pengajuan ditolak.');
                }

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }

    if ($backToDetail && $idPeminjaman > 0) {
        $redirectTarget .= '?id=' . $idPeminjaman;
    }
    redirect($redirectTarget);
}

/* ---------------------------------------------------------------- data halaman */
$dbError = '';
$daftar = [];
$detail = null;
$alatList = [];
$statusFilter = (string) get('status', '');
$allowedStatus = ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'];
$scanMessage = '';

try {
    $alatList = db_all(
        'SELECT a.id_alat, a.kode_alat, a.barcode, a.nama_alat, a.stok, k.nama_kategori
         FROM alat a JOIN kategori k ON k.id_kategori = a.id_kategori
         ORDER BY a.nama_alat'
    );

    $sql = "SELECT p.*, u.nama_lengkap AS peminjam, a.nama_alat, a.kode_alat, k.nama_kategori
            FROM peminjaman p
            JOIN users u ON u.id_user = p.id_user
            JOIN alat a ON a.id_alat = p.id_alat
            JOIN kategori k ON k.id_kategori = a.id_kategori";
    $where = [];
    $params = [];

    if ($role === 'peminjam') {
        $where[] = 'p.id_user = :u';
        $params[':u'] = $uid;
    }
    if (in_array($statusFilter, $allowedStatus, true)) {
        $where[] = 'p.status = :status';
        $params[':status'] = $statusFilter;
    }
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY p.id_peminjaman DESC';

    $daftar = db_all($sql, $params);

    $id = (int) get('id', 0);
    if ($id > 0) {
        $detail = db_one(
            "SELECT p.*, u.nama_lengkap AS peminjam, a.nama_alat, a.kode_alat, k.nama_kategori
             FROM peminjaman p
             JOIN users u ON u.id_user = p.id_user
             JOIN alat a ON a.id_alat = p.id_alat
             JOIN kategori k ON k.id_kategori = a.id_kategori
             WHERE p.id_peminjaman = :p",
            [':p' => $id]
        );
        if (!$detail) {
            flash('error', 'Data peminjaman tidak ditemukan.');
        } elseif ($role === 'peminjam' && (int) $detail['id_user'] !== $uid) {
            $detail = null;
            flash('error', 'Anda hanya dapat melihat peminjaman milik sendiri.');
        }
    }
} catch (Throwable $e) {
    $dbError = 'Database belum siap: ' . $e->getMessage();
}

/* Preselect alat dari scan barcode (?barcode=...). */
$preselectId = (int) get('alat', 0);
$scan = trim((string) get('barcode', ''));
if ($scan !== '') {
    $needle = strtoupper(preg_replace('/-U\d{2,}$/', '', $scan) ?? $scan);
    foreach ($alatList as $a) {
        $candidates = array_map('strtoupper', array_filter([(string) $a['barcode'], (string) $a['kode_alat']]));
        $found = in_array($needle, $candidates, true);
        if (!$found) {
            foreach ($candidates as $candidate) {
                if ($candidate !== '' && (str_contains($needle, $candidate) || str_contains($candidate, $needle))) {
                    $found = true;
                    break;
                }
            }
        }
        if ($found) {
            $preselectId = (int) $a['id_alat'];
            $scanMessage = 'Barcode terdeteksi: ' . $a['nama_alat'] . ' (' . $a['kode_alat'] . ').';
            break;
        }
    }
    if ($scanMessage === '') {
        $scanMessage = 'Barcode "' . $scan . '" tidak ditemukan pada data alat.';
    }
}

layout_header('Peminjaman', 'peminjaman');
?>
<?php page_heading(
    $role === 'peminjam' ? 'Peminjaman Saya' : 'Data Peminjaman & Approval',
    $role === 'peminjam' ? 'Ajukan peminjaman baru dan pantau status pengajuannya.' : 'Tinjau pengajuan, setujui, atau tolak peminjaman.'
); ?>

<?php if ($dbError !== ''): ?>
    <div class="alert alert-error" role="alert"><span class="material-symbols-outlined">error</span><span><?= e($dbError) ?></span></div>
<?php endif; ?>

<?php if ($scanMessage !== ''): ?>
    <div class="alert alert-info" role="status"><span class="material-symbols-outlined">barcode_scan</span><span><?= e($scanMessage) ?></span></div>
<?php endif; ?>

<?php if ($role === 'peminjam'): ?>
    <section class="card">
        <div class="card-head">
            <h2>Ajukan Peminjaman</h2>
            <span class="muted">Maksimal 3 peminjaman aktif.</span>
        </div>

        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="ajukan">

            <?php if ($scan === ''): ?>
                <label class="field field-full">
                    <span>Scan Barcode <small>(opsional, arahkan scanner ke kolom ini)</small></span>
                    <span class="input-icon">
                        <span class="material-symbols-outlined">barcode_scan</span>
                        <input type="text" id="scan-barcode" placeholder="Scan barcode alat lalu tekan Enter" autocomplete="off">
                    </span>
                </label>
            <?php endif; ?>

            <label class="field field-full">
                <span>Alat</span>
                <select name="id_alat" id="id_alat" required>
                    <option value="">Pilih alat</option>
                    <?php foreach ($alatList as $a): ?>
                        <option value="<?= (int) $a['id_alat'] ?>"
                                data-kode="<?= e(strtoupper((string) $a['kode_alat'])) ?>"
                                data-barcode="<?= e(strtoupper((string) ($a['barcode'] ?: $a['kode_alat']))) ?>"
                                <?= $preselectId === (int) $a['id_alat'] ? 'selected' : '' ?>>
                            <?= e($a['kode_alat']) ?> — <?= e($a['nama_alat']) ?> (stok <?= (int) $a['stok'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="field">
                <span>Jumlah</span>
                <input type="number" name="jumlah" min="1" value="1" required>
            </label>

            <label class="field">
                <span>Tanggal Pinjam</span>
                <input type="date" name="tgl_pinjam" value="<?= e(date('Y-m-d')) ?>" required>
            </label>

            <label class="field">
                <span>Rencana Kembali</span>
                <input type="date" name="tgl_kembali_rencana" value="<?= e(date('Y-m-d', strtotime('+3 days'))) ?>" required>
            </label>

            <label class="field field-full">
                <span>Catatan</span>
                <textarea name="catatan" rows="3" placeholder="Opsional"></textarea>
            </label>

            <div class="form-actions field-full">
                <button type="submit" class="btn btn-primary">
                    <span class="material-symbols-outlined">send</span>
                    <span>Ajukan Peminjaman</span>
                </button>
            </div>
        </form>
    </section>
<?php endif; ?>

<?php if ($detail): ?>
    <section class="card detail-card">
        <div class="card-head">
            <h2>Detail PJM-<?= (int) $detail['id_peminjaman'] ?></h2>
            <div class="card-head-actions">
                <?= status_badge((string) $detail['status']) ?>
                <a class="link" href="<?= e(url('pages/peminjaman.php')) ?>">Tutup</a>
            </div>
        </div>

        <dl class="detail-grid">
            <div><dt>Peminjam</dt><dd><?= e($detail['peminjam']) ?></dd></div>
            <div><dt>Alat</dt><dd><?= e($detail['nama_alat']) ?> (<?= (int) $detail['jumlah'] ?> unit)</dd></div>
            <div><dt>Kategori</dt><dd><?= e($detail['nama_kategori']) ?></dd></div>
            <div><dt>Kode Alat</dt><dd><?= e($detail['kode_alat']) ?></dd></div>
            <div><dt>Tanggal Pinjam</dt><dd><?= e(tanggal((string) $detail['tgl_pinjam'])) ?></dd></div>
            <div><dt>Rencana Kembali</dt><dd><?= e(tanggal((string) $detail['tgl_kembali_rencana'])) ?></dd></div>
            <div class="detail-full"><dt>Catatan</dt><dd><?= e($detail['catatan'] ?: '-') ?></dd></div>
        </dl>

        <?php if ($isPetugas && $detail['status'] === 'menunggu'): ?>
            <div class="approval-row">
                <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="setujui">
                    <input type="hidden" name="id_peminjaman" value="<?= (int) $detail['id_peminjaman'] ?>">
                    <input type="hidden" name="return" value="detail">
                    <button type="submit" class="btn btn-success">
                        <span class="material-symbols-outlined">check</span> Setujui
                    </button>
                </form>

                <form method="post" class="inline-form reject-form" data-confirm="Tolak pengajuan ini?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="tolak">
                    <input type="hidden" name="id_peminjaman" value="<?= (int) $detail['id_peminjaman'] ?>">
                    <input type="hidden" name="return" value="detail">
                    <input type="text" name="catatan" placeholder="Catatan penolakan (opsional)">
                    <button type="submit" class="btn btn-danger">
                        <span class="material-symbols-outlined">close</span> Tolak
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="card">
    <div class="card-head">
        <h2><?= $role === 'peminjam' ? 'Riwayat Pengajuan' : 'Daftar Peminjaman' ?></h2>
        <form method="get" class="filter-form">
            <label class="field-inline">
                <span>Status</span>
                <select name="status" onchange="this.form.submit()">
                    <option value="">Semua</option>
                    <?php foreach ($allowedStatus as $status): ?>
                        <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>>
                            <?= e(status_label($status)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </form>
    </div>

    <?php if (count($daftar) === 0): ?>
        <p class="empty">Belum ada data peminjaman.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>No. Pinjam</th>
                    <?php if ($role !== 'peminjam'): ?><th>Peminjam</th><?php endif; ?>
                    <th>Alat</th>
                    <th>Jumlah</th>
                    <th>Tgl Pinjam</th>
                    <th>Rencana Kembali</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($daftar as $row): ?>
                    <tr>
                        <td><span class="mono-link">PJM-<?= (int) $row['id_peminjaman'] ?></span></td>
                        <?php if ($role !== 'peminjam'): ?><td><?= e($row['peminjam']) ?></td><?php endif; ?>
                        <td><?= e($row['nama_alat']) ?></td>
                        <td><?= (int) $row['jumlah'] ?></td>
                        <td><?= e(tanggal((string) $row['tgl_pinjam'])) ?></td>
                        <td><?= e(tanggal((string) $row['tgl_kembali_rencana'])) ?></td>
                        <td><?= status_badge((string) $row['status']) ?></td>
                        <td>
                            <div class="actions actions-end">
                                <a class="btn btn-small btn-outline" href="<?= e(url('pages/peminjaman.php?id=' . (int) $row['id_peminjaman'])) ?>">
                                    <span class="material-symbols-outlined">visibility</span> Detail
                                </a>
                                <?php if ($isPetugas && $row['status'] === 'menunggu'): ?>
                                    <form method="post" data-confirm="Setujui peminjaman ini?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="setujui">
                                        <input type="hidden" name="id_peminjaman" value="<?= (int) $row['id_peminjaman'] ?>">
                                        <button type="submit" class="btn btn-small btn-success">
                                            <span class="material-symbols-outlined">check</span> Setujui
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php layout_footer(); ?>
