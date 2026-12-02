<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_login();
$role = (string) $user['role'];
$uid = (int) $user['id_user'];
$dbError = '';
$kpis = [];
$rows = [];
$tableTitle = 'Data Terbaru';
$tableCols = [];
$extra = [];

try {
    if ($role === 'admin') {
        $kpis = [
            ['Total Peminjaman', (string) db_val('SELECT COUNT(*) FROM peminjaman'), 'Seluruh pengajuan', 'analytics'],
            ['Menunggu', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE status='menunggu'"), 'Perlu diproses', 'schedule'],
            ['Disetujui', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE status='disetujui'"), 'Sedang dipinjam', 'check_circle'],
            ['Total Alat', (string) db_val('SELECT COUNT(*) FROM alat'), 'Jenis barang terdaftar', 'inventory_2'],
        ];
        $rows = db_all(
            "SELECT p.id_peminjaman, u.nama_lengkap AS peminjam, a.nama_alat, p.jumlah, p.tgl_pinjam, p.status
             FROM peminjaman p
             JOIN users u ON u.id_user = p.id_user
             JOIN alat a ON a.id_alat = p.id_alat
             ORDER BY p.id_peminjaman DESC LIMIT 8"
        );
        $tableTitle = 'Peminjaman Terbaru';
        $tableCols = ['No. Pinjam', 'Peminjam', 'Alat', 'Tgl Pinjam', 'Status'];
        $extra['stok'] = db_all(
            "SELECT a.nama_alat, k.nama_kategori, a.stok, a.kondisi
             FROM alat a JOIN kategori k ON k.id_kategori = a.id_kategori
             ORDER BY a.stok ASC, a.nama_alat ASC LIMIT 8"
        );
    } elseif ($role === 'petugas') {
        $kpis = [
            ['Menunggu', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE status='menunggu'"), 'Perlu approval', 'schedule'],
            ['Disetujui Saya', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE id_petugas=:u AND status='disetujui'", [':u' => $uid]), 'Sedang aktif', 'check_circle'],
            ['Dikembalikan', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE id_petugas=:u AND status='dikembalikan'", [':u' => $uid]), 'Sudah selesai', 'undo'],
            ['Kembali Hari Ini', (string) db_val('SELECT COUNT(*) FROM pengembalian WHERE tgl_kembali = CURDATE()'), 'Dicatat hari ini', 'today'],
        ];
        $rows = db_all(
            "SELECT p.id_peminjaman, u.nama_lengkap AS peminjam, a.nama_alat, p.jumlah, p.tgl_pinjam, p.status
             FROM peminjaman p
             JOIN users u ON u.id_user = p.id_user
             JOIN alat a ON a.id_alat = p.id_alat
             WHERE p.status = 'menunggu'
             ORDER BY p.tgl_pengajuan ASC LIMIT 8"
        );
        $tableTitle = 'Menunggu Approval';
        $tableCols = ['No. Pinjam', 'Peminjam', 'Alat', 'Tgl Pinjam', 'Status'];
    } else {
        $kpis = [
            ['Peminjaman Aktif', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE id_user=:u AND status IN ('menunggu','disetujui')", [':u' => $uid]), 'Menunggu + disetujui', 'inventory_2'],
            ['Menunggu', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE id_user=:u AND status='menunggu'", [':u' => $uid]), 'Belum diproses', 'schedule'],
            ['Jatuh Tempo', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE id_user=:u AND status='disetujui' AND tgl_kembali_rencana < CURDATE()", [':u' => $uid]), 'Perlu dikembalikan', 'warning'],
            ['Total Denda', money(db_val("SELECT COALESCE(SUM(pg.denda),0) FROM pengembalian pg JOIN peminjaman p ON p.id_peminjaman=pg.id_peminjaman WHERE p.id_user=:u", [':u' => $uid])), 'Akumulasi denda', 'payments'],
        ];
        $rows = db_all(
            "SELECT p.id_peminjaman, a.nama_alat, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, p.status,
                    GREATEST(0, DATEDIFF(CURDATE(), p.tgl_kembali_rencana)) AS hari_telat
             FROM peminjaman p JOIN alat a ON a.id_alat = p.id_alat
             WHERE p.id_user=:u AND p.status IN ('menunggu','disetujui')
             ORDER BY p.tgl_kembali_rencana ASC", [':u' => $uid]
        );
        $tableTitle = 'Peminjaman Aktif Saya';
        $tableCols = ['No. Pinjam', 'Alat', 'Tgl Pinjam', 'Jatuh Tempo', 'Status'];
        $extra['riwayat'] = db_all(
            "SELECT p.id_peminjaman, a.nama_alat, p.tgl_pinjam, p.tgl_kembali_rencana, p.status, COALESCE(pg.denda,0) AS denda
             FROM peminjaman p
             JOIN alat a ON a.id_alat = p.id_alat
             LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
             WHERE p.id_user=:u ORDER BY p.id_peminjaman DESC LIMIT 8", [':u' => $uid]
        );
    }
} catch (Throwable $e) {
    $dbError = 'Database belum siap: ' . $e->getMessage();
}

layout_header('Dashboard', 'dashboard');
?>
<?php page_heading('Dashboard', 'Ringkasan aktivitas peminjaman sesuai role Anda.'); ?>

<?php if ($dbError !== ''): ?>
    <div class="alert alert-error" role="alert">
        <span class="material-symbols-outlined">error</span>
        <span><?= e($dbError) ?></span>
    </div>
<?php endif; ?>

<section class="welcome-card">
    <div>
        <span class="eyebrow"><?= e(role_label($role)) ?></span>
        <h2>Selamat datang, <?= e($user['nama_lengkap']) ?></h2>
        <p>
            <?php if ($role === 'admin'): ?>
                Pantau seluruh peminjaman, kelola data alat, cetak barcode, dan amankan data lewat backup.
            <?php elseif ($role === 'petugas'): ?>
                Tinjau pengajuan yang menunggu dan proses pengembalian alat.
            <?php else: ?>
                Ajukan peminjaman baru dan pantau status serta jatuh tempo barang Anda.
            <?php endif; ?>
        </p>
    </div>
    <div class="welcome-actions">
        <?php if ($role === 'admin'): ?>
            <a class="btn btn-primary" href="<?= e(url('pages/alat.php')) ?>"><span class="material-symbols-outlined">add_circle</span> Kelola Alat</a>
            <a class="btn btn-outline" href="<?= e(url('pages/peminjaman.php')) ?>"><span class="material-symbols-outlined">assignment</span> Data Peminjaman</a>
        <?php elseif ($role === 'petugas'): ?>
            <a class="btn btn-primary" href="<?= e(url('pages/peminjaman.php')) ?>"><span class="material-symbols-outlined">assignment</span> Tinjau Pengajuan</a>
            <a class="btn btn-outline" href="<?= e(url('pages/pengembalian.php')) ?>"><span class="material-symbols-outlined">undo</span> Pengembalian</a>
        <?php else: ?>
            <a class="btn btn-primary" href="<?= e(url('pages/peminjaman.php')) ?>"><span class="material-symbols-outlined">add_circle</span> Ajukan Peminjaman</a>
            <a class="btn btn-outline" href="<?= e(url('pages/alat.php')) ?>"><span class="material-symbols-outlined">inventory_2</span> Inventaris Alat</a>
        <?php endif; ?>
    </div>
</section>

<section class="kpi-grid" aria-label="Ringkasan">
    <?php foreach ($kpis as $kpi): ?>
        <article class="kpi-card">
            <div class="kpi-head">
                <span><?= e($kpi[0]) ?></span>
                <span class="kpi-icon material-symbols-outlined"><?= e($kpi[3]) ?></span>
            </div>
            <div>
                <strong><?= e($kpi[1]) ?></strong>
                <small><?= e($kpi[2]) ?></small>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<section class="card">
    <div class="card-head">
        <h2><?= e($tableTitle) ?></h2>
        <a class="link" href="<?= e(url('pages/peminjaman.php')) ?>">Lihat semua <span class="material-symbols-outlined">arrow_forward</span></a>
    </div>

    <?php if (count($rows) === 0): ?>
        <p class="empty">Belum ada data peminjaman.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <?php foreach ($tableCols as $col): ?><th><?= e($col) ?></th><?php endforeach; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><span class="mono-link">PJM-<?= (int) $row['id_peminjaman'] ?></span></td>
                        <?php if ($role === 'peminjam'): ?>
                            <td><?= e($row['nama_alat']) ?> <span class="muted">(<?= (int) $row['jumlah'] ?> unit)</span></td>
                            <td><?= e(tanggal((string) $row['tgl_pinjam'])) ?></td>
                            <td>
                                <?= e(tanggal((string) $row['tgl_kembali_rencana'])) ?>
                                <?php if (($row['hari_telat'] ?? 0) > 0): ?>
                                    <span class="text-danger"> · telat <?= (int) $row['hari_telat'] ?> hari</span>
                                <?php endif; ?>
                            </td>
                        <?php else: ?>
                            <td><?= e($row['peminjam']) ?></td>
                            <td><?= e($row['nama_alat']) ?> <span class="muted">(<?= (int) $row['jumlah'] ?> unit)</span></td>
                            <td><?= e(tanggal((string) $row['tgl_pinjam'])) ?></td>
                        <?php endif; ?>
                        <td><?= status_badge((string) $row['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($role === 'admin' && !empty($extra['stok'])): ?>
    <section class="card">
        <div class="card-head">
            <h2>Stok Alat</h2>
            <a class="link" href="<?= e(url('pages/alat.php')) ?>">Kelola <span class="material-symbols-outlined">arrow_forward</span></a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Alat</th><th>Kategori</th><th>Stok</th><th>Kondisi</th></tr></thead>
                <tbody>
                <?php foreach ($extra['stok'] as $row): ?>
                    <tr>
                        <td><?= e($row['nama_alat']) ?></td>
                        <td><?= e($row['nama_kategori']) ?></td>
                        <td><strong><?= (int) $row['stok'] ?></strong></td>
                        <td><?= e(ucfirst((string) $row['kondisi'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php if ($role === 'peminjam' && !empty($extra['riwayat'])): ?>
    <section class="card">
        <div class="card-head">
            <h2>Riwayat Peminjaman</h2>
            <a class="link" href="<?= e(url('pages/peminjaman.php')) ?>">Lihat semua <span class="material-symbols-outlined">arrow_forward</span></a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>No. Pinjam</th><th>Alat</th><th>Tgl Pinjam</th><th>Rencana Kembali</th><th>Status</th><th>Denda</th></tr></thead>
                <tbody>
                <?php foreach ($extra['riwayat'] as $row): ?>
                    <tr>
                        <td><span class="mono-link">PJM-<?= (int) $row['id_peminjaman'] ?></span></td>
                        <td><?= e($row['nama_alat']) ?></td>
                        <td><?= e(tanggal((string) $row['tgl_pinjam'])) ?></td>
                        <td><?= e(tanggal((string) $row['tgl_kembali_rencana'])) ?></td>
                        <td><?= status_badge((string) $row['status']) ?></td>
                        <td><?= (float) $row['denda'] > 0 ? e(money($row['denda'])) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php layout_footer(); ?>
