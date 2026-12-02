<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/layout.php';
require_once dirname(__DIR__) . '/includes/backup.php';

require_role('admin');

/* ---------------------------------------------------------------- download backup */
if ((string) get('download', '') === '1') {
    try {
        $sql = dump_database(db());
    } catch (Throwable $e) {
        flash('error', 'Gagal membuat backup: ' . $e->getMessage());
        redirect(url('pages/backup_restore.php'));
    }

    $filename = 'backup-simpab-' . date('Ymd-His') . '.sql';
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($sql));
    header('X-Content-Type-Options: nosniff');
    echo $sql;
    exit;
}

/* ---------------------------------------------------------------- restore */
if (is_post()) {
    csrf_verify();

    try {
        if ((string) post('action', '') === 'restore') {
            $file = $_FILES['sql_file'] ?? null;
            if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Pilih file backup .sql yang akan di-restore.');
            }
            if (!is_uploaded_file((string) $file['tmp_name'])) {
                throw new RuntimeException('File upload tidak valid.');
            }
            if ((int) $file['size'] > 10 * 1024 * 1024) {
                throw new RuntimeException('Ukuran file maksimal 10 MB.');
            }

            $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, ['sql', 'txt'], true)) {
                throw new RuntimeException('Format file harus .sql.');
            }

            $content = file_get_contents((string) $file['tmp_name']);
            if ($content === false || trim($content) === '') {
                throw new RuntimeException('File backup kosong / tidak bisa dibaca.');
            }

            $statements = split_sql($content);
            if (count($statements) === 0) {
                throw new RuntimeException('Tidak ada statement SQL yang bisa dijalankan.');
            }

            $pdo = db();
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            $executed = 0;

            try {
                foreach ($statements as $index => $statement) {
                    $pdo->exec($statement);
                    $executed++;
                }
            } finally {
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            }

            flash('success', 'Restore selesai. ' . $executed . ' statement SQL berhasil dijalankan.');
        }
    } catch (Throwable $e) {
        flash('error', 'Restore gagal: ' . $e->getMessage());
    }

    redirect(url('pages/backup_restore.php'));
}

/* ---------------------------------------------------------------- informasi database */
$dbError = '';
$tables = [];

try {
    $tables = db_all("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
    foreach ($tables as &$table) {
        $name = (string) reset($table);
        $table = ['name' => $name, 'rows' => (int) db_val('SELECT COUNT(*) FROM `' . str_replace('`', '``', $name) . '`')];
    }
    unset($table);
} catch (Throwable $e) {
    $dbError = 'Database belum siap: ' . $e->getMessage();
}

layout_header('Backup & Restore', 'backup');
?>
<?php page_heading('Backup & Restore Database', 'Amankan data aplikasi dan pulihkan dari file backup.'); ?>

<?php if ($dbError !== ''): ?>
    <div class="alert alert-error" role="alert"><span class="material-symbols-outlined">error</span><span><?= e($dbError) ?></span></div>
<?php endif; ?>

<div class="split-grid">
    <section class="card">
        <div class="card-head"><h2>Download Backup</h2></div>
        <p class="muted">
            Backup berisi struktur tabel dan seluruh data dalam bentuk file <code>.sql</code>.
            Simpan file di tempat yang aman.
        </p>
        <dl class="detail-grid compact">
            <div><dt>Database</dt><dd><?= e((string) env('DB_DATABASE', '-')) ?></dd></div>
            <div><dt>Jumlah Tabel</dt><dd><?= count($tables) ?></dd></div>
        </dl>
        <a class="btn btn-primary" href="<?= e(url('pages/backup_restore.php?download=1')) ?>">
            <span class="material-symbols-outlined">download</span>
            <span>Download Backup (.sql)</span>
        </a>
    </section>

    <section class="card">
        <div class="card-head"><h2>Restore Backup</h2></div>
        <p class="muted">
            Upload file <code>.sql</code> hasil backup. <strong>Data yang ada akan ditimpa</strong>
            sesuai isi file backup.
        </p>
        <form method="post" enctype="multipart/form-data" class="stack-form" data-confirm="Restore akan menimpa data saat ini. Lanjutkan?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="restore">
            <label class="field">
                <span>File Backup</span>
                <input type="file" name="sql_file" accept=".sql,.txt" required>
            </label>
            <button type="submit" class="btn btn-danger">
                <span class="material-symbols-outlined">upload</span>
                <span>Restore Sekarang</span>
            </button>
        </form>
    </section>
</div>

<section class="card">
    <div class="card-head">
        <h2>Tabel Database</h2>
        <span class="muted"><?= count($tables) ?> tabel</span>
    </div>
    <?php if (count($tables) === 0): ?>
        <p class="empty">Belum ada tabel / database belum terhubung.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Tabel</th><th>Jumlah Baris</th></tr></thead>
                <tbody>
                <?php foreach ($tables as $table): ?>
                    <tr>
                        <td><span class="mono-link"><?= e($table['name']) ?></span></td>
                        <td><?= (int) $table['rows'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php layout_footer(); ?>
