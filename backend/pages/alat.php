<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_login();
$role = (string) $user['role'];
$isAdmin = $role === 'admin';

/* ---------------------------------------------------------------- aksi POST */
if (is_post()) {
    csrf_verify();

    if (!$isAdmin) {
        flash('error', 'Hanya admin yang boleh mengubah data alat.');
        redirect(url('pages/alat.php'));
    }

    $action = (string) post('action', '');

    try {
        if ($action === 'save_alat') {
            $id = (int) post('id_alat', 0);
            $idKategori = (int) post('id_kategori', 0);
            $kode = trim((string) post('kode_alat', ''));
            $barcode = trim((string) post('barcode', ''));
            $nama = trim((string) post('nama_alat', ''));
            $stok = (int) post('stok', 0);
            $kondisi = (string) post('kondisi', 'baik');
            $keterangan = trim((string) post('keterangan', ''));

            if ($idKategori <= 0 || $kode === '' || $nama === '') {
                throw new InvalidArgumentException('Kategori, kode alat, dan nama alat wajib diisi.');
            }
            if ($stok < 0) {
                throw new InvalidArgumentException('Stok tidak boleh negatif.');
            }
            if (!in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat'], true)) {
                throw new InvalidArgumentException('Kondisi alat tidak valid.');
            }

            $params = [
                ':id_kategori' => $idKategori,
                ':kode_alat' => $kode,
                ':barcode' => $barcode !== '' ? $barcode : null,
                ':nama_alat' => $nama,
                ':stok' => $stok,
                ':kondisi' => $kondisi,
                ':keterangan' => $keterangan !== '' ? $keterangan : null,
            ];

            if ($id > 0) {
                db_exec(
                    'UPDATE alat SET id_kategori=:id_kategori, kode_alat=:kode_alat, barcode=:barcode,
                     nama_alat=:nama_alat, stok=:stok, kondisi=:kondisi, keterangan=:keterangan
                     WHERE id_alat=:id',
                    $params + [':id' => $id]
                );
                sync_alat_units($id);
                flash('success', 'Data alat berhasil diperbarui.');
            } else {
                db_exec(
                    'INSERT INTO alat (id_kategori, kode_alat, barcode, nama_alat, stok, kondisi, keterangan)
                     VALUES (:id_kategori, :kode_alat, :barcode, :nama_alat, :stok, :kondisi, :keterangan)',
                    $params
                );
                sync_alat_units((int) db()->lastInsertId());
                flash('success', 'Alat baru berhasil ditambahkan.');
            }
        } elseif ($action === 'delete_alat') {
            db_exec('DELETE FROM alat WHERE id_alat=:id', [':id' => (int) post('id_alat', 0)]);
            flash('success', 'Alat berhasil dihapus.');
        } elseif ($action === 'save_kategori') {
            $id = (int) post('id_kategori', 0);
            $nama = trim((string) post('nama_kategori', ''));
            $deskripsi = trim((string) post('deskripsi', ''));

            if ($nama === '') {
                throw new InvalidArgumentException('Nama kategori wajib diisi.');
            }

            if ($id > 0) {
                db_exec(
                    'UPDATE kategori SET nama_kategori=:nama, deskripsi=:deskripsi WHERE id_kategori=:id',
                    [':nama' => $nama, ':deskripsi' => $deskripsi !== '' ? $deskripsi : null, ':id' => $id]
                );
                flash('success', 'Kategori berhasil diperbarui.');
            } else {
                db_exec(
                    'INSERT INTO kategori (nama_kategori, deskripsi) VALUES (:nama, :deskripsi)',
                    [':nama' => $nama, ':deskripsi' => $deskripsi !== '' ? $deskripsi : null]
                );
                flash('success', 'Kategori baru berhasil ditambahkan.');
            }
        } elseif ($action === 'delete_kategori') {
            db_exec('DELETE FROM kategori WHERE id_kategori=:id', [':id' => (int) post('id_kategori', 0)]);
            flash('success', 'Kategori berhasil dihapus.');
        }
    } catch (PDOException $e) {
        if ((string) $e->getCode() === '23000') {
            flash('error', 'Data tidak bisa disimpan/dihapus: kode atau barcode mungkin sudah dipakai, atau kategori masih digunakan oleh alat.');
        } else {
            flash('error', 'Terjadi kesalahan database: ' . $e->getMessage());
        }
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }

    redirect(url('pages/alat.php'));
}

/* ---------------------------------------------------------------- data halaman */
$dbError = '';
$alat = [];
$kategori = [];
$editAlat = null;
$editKategori = null;
$unitsByAlat = [];

try {
    $kategori = db_all('SELECT * FROM kategori ORDER BY nama_kategori');
    $editAlatId = (int) get('edit_alat', 0);
    $editKategoriId = (int) get('edit_kategori', 0);

    if ($isAdmin) {
        $alat = db_all(
            'SELECT a.*, k.nama_kategori FROM alat a
             JOIN kategori k ON k.id_kategori = a.id_kategori
             ORDER BY a.nama_alat'
        );
        if ($editAlatId > 0) {
            $editAlat = db_one('SELECT * FROM alat WHERE id_alat=:id', [':id' => $editAlatId]);
        }
        if ($editKategoriId > 0) {
            $editKategori = db_one('SELECT * FROM kategori WHERE id_kategori=:id', [':id' => $editKategoriId]);
        }
    } else {
        $alat = db_all(
            "SELECT a.id_alat, a.kode_alat, a.barcode, a.nama_alat, k.nama_kategori, a.stok, a.kondisi, a.keterangan,
                    COALESCE(SUM(CASE WHEN p.status='disetujui' THEN p.jumlah ELSE 0 END), 0) AS sedang_dipinjam
             FROM alat a
             JOIN kategori k ON k.id_kategori = a.id_kategori
             LEFT JOIN peminjaman p ON p.id_alat = a.id_alat
             GROUP BY a.id_alat, a.kode_alat, a.barcode, a.nama_alat, k.nama_kategori, a.stok, a.kondisi, a.keterangan
             ORDER BY a.nama_alat"
        );
    }
    sync_alat_units();
    $unitsByAlat = alat_units_grouped();
} catch (Throwable $e) {
    $dbError = 'Database belum siap: ' . $e->getMessage();
}

layout_header('Data Alat', 'alat');
?>
<?php page_heading(
    $isAdmin ? 'Manajemen Alat & Kategori' : 'Inventaris Alat',
    $isAdmin ? 'Tambah, ubah, dan hapus data alat serta kategori.' : 'Daftar alat yang tersedia beserta stok dan kondisinya.'
); ?>

<?php if ($dbError !== ''): ?>
    <div class="alert alert-error" role="alert"><span class="material-symbols-outlined">error</span><span><?= e($dbError) ?></span></div>
<?php endif; ?>

<?php if ($isAdmin): ?>
    <section class="card">
        <div class="card-head">
            <h2><?= $editAlat ? 'Edit Alat' : 'Tambah Alat' ?></h2>
            <?php if ($editAlat): ?><a class="link" href="<?= e(url('pages/alat.php')) ?>">Batal edit</a><?php endif; ?>
        </div>

        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_alat">
            <input type="hidden" name="id_alat" value="<?= (int) ($editAlat['id_alat'] ?? 0) ?>">

            <label class="field">
                <span>Kategori</span>
                <select name="id_kategori" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($kategori as $k): ?>
                        <option value="<?= (int) $k['id_kategori'] ?>" <?= (int) ($editAlat['id_kategori'] ?? 0) === (int) $k['id_kategori'] ? 'selected' : '' ?>>
                            <?= e($k['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="field">
                <span>Kode Alat</span>
                <input type="text" name="kode_alat" value="<?= e($editAlat['kode_alat'] ?? '') ?>" placeholder="contoh: PRJ-001" required>
            </label>

            <label class="field">
                <span>Nama Alat</span>
                <input type="text" name="nama_alat" value="<?= e($editAlat['nama_alat'] ?? '') ?>" placeholder="contoh: Proyektor Epson" required>
            </label>

            <label class="field">
                <span>Barcode <small>(opsional)</small></span>
                <input type="text" name="barcode" value="<?= e($editAlat['barcode'] ?? '') ?>" placeholder="Otomatis memakai kode alat">
            </label>

            <label class="field">
                <span>Stok</span>
                <input type="number" name="stok" min="0" value="<?= (int) ($editAlat['stok'] ?? 0) ?>" required>
            </label>

            <label class="field">
                <span>Kondisi</span>
                <select name="kondisi">
                    <?php foreach (['baik', 'rusak ringan', 'rusak berat'] as $kondisi): ?>
                        <option value="<?= e($kondisi) ?>" <?= ($editAlat['kondisi'] ?? 'baik') === $kondisi ? 'selected' : '' ?>>
                            <?= e(ucfirst($kondisi)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="field field-full">
                <span>Keterangan</span>
                <input type="text" name="keterangan" value="<?= e($editAlat['keterangan'] ?? '') ?>" placeholder="Opsional">
            </label>

            <div class="form-actions field-full">
                <button type="submit" class="btn btn-primary">
                    <span class="material-symbols-outlined">save</span>
                    <span><?= $editAlat ? 'Simpan Perubahan' : 'Tambah Alat' ?></span>
                </button>
            </div>
        </form>
    </section>
<?php endif; ?>

<section class="card">
    <div class="card-head">
        <h2>Daftar Alat</h2>
        <span class="muted"><?= count($alat) ?> alat</span>
    </div>

    <?php if (count($alat) === 0): ?>
        <p class="empty">Belum ada data alat.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Alat</th>
                    <th>Kode Unit</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                    <?php if (!$isAdmin): ?><th>Dipinjam</th><?php endif; ?>
                    <th>Kondisi</th>
                    <?php if ($isAdmin): ?><th class="text-right">Aksi</th><?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($alat as $a): ?>
                    <tr>
                        <td><span class="mono-link"><?= e($a['kode_alat']) ?></span></td>
                        <td>
                            <strong><?= e($a['nama_alat']) ?></strong>
                            <?php if (!empty($a['barcode']) && $a['barcode'] !== $a['kode_alat']): ?>
                                <small class="muted">Barcode: <?= e($a['barcode']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php $uList = $unitsByAlat[(int) $a['id_alat']] ?? []; ?>
                            <?php if (count($uList) === 0): ?>
                                <span class="muted">-</span>
                            <?php else: ?>
                                <span class="mono-link"><?= e($uList[0]['kode_unit']) ?><?= count($uList) > 1 ? ' .. ' . e($uList[count($uList) - 1]['kode_unit']) : '' ?></span>
                                <small class="muted"><?= count($uList) ?> unit terdaftar</small>
                            <?php endif; ?>
                        </td>
                        <td><?= e($a['nama_kategori']) ?></td>
                        <td><strong><?= (int) $a['stok'] ?></strong></td>
                        <?php if (!$isAdmin): ?><td><?= (int) $a['sedang_dipinjam'] ?></td><?php endif; ?>
                        <td><?= e(ucfirst((string) $a['kondisi'])) ?></td>
                        <?php if ($isAdmin): ?>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-small btn-outline" href="<?= e(url('pages/alat.php?edit_alat=' . (int) $a['id_alat'])) ?>">
                                        <span class="material-symbols-outlined">edit</span> Edit
                                    </a>
                                    <form method="post" data-confirm="Hapus alat ini?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_alat">
                                        <input type="hidden" name="id_alat" value="<?= (int) $a['id_alat'] ?>">
                                        <button type="submit" class="btn btn-small btn-danger">
                                            <span class="material-symbols-outlined">delete</span> Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($isAdmin): ?>
    <section class="card">
        <div class="card-head">
            <h2><?= $editKategori ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>
            <?php if ($editKategori): ?><a class="link" href="<?= e(url('pages/alat.php')) ?>">Batal edit</a><?php endif; ?>
        </div>

        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_kategori">
            <input type="hidden" name="id_kategori" value="<?= (int) ($editKategori['id_kategori'] ?? 0) ?>">
            <label class="field">
                <span>Nama Kategori</span>
                <input type="text" name="nama_kategori" value="<?= e($editKategori['nama_kategori'] ?? '') ?>" required>
            </label>
            <label class="field">
                <span>Deskripsi</span>
                <input type="text" name="deskripsi" value="<?= e($editKategori['deskripsi'] ?? '') ?>" placeholder="Opsional">
            </label>
            <div class="form-actions field-full">
                <button type="submit" class="btn btn-primary">
                    <span class="material-symbols-outlined">save</span>
                    <span><?= $editKategori ? 'Simpan Perubahan' : 'Tambah Kategori' ?></span>
                </button>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead><tr><th>Nama Kategori</th><th>Deskripsi</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                <?php if (count($kategori) === 0): ?>
                    <tr><td colspan="3" class="empty">Belum ada kategori.</td></tr>
                <?php else: ?>
                    <?php foreach ($kategori as $k): ?>
                        <tr>
                            <td><strong><?= e($k['nama_kategori']) ?></strong></td>
                            <td><?= e($k['deskripsi'] ?: '-') ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-small btn-outline" href="<?= e(url('pages/alat.php?edit_kategori=' . (int) $k['id_kategori'])) ?>">
                                        <span class="material-symbols-outlined">edit</span> Edit
                                    </a>
                                    <form method="post" data-confirm="Hapus kategori ini?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_kategori">
                                        <input type="hidden" name="id_kategori" value="<?= (int) $k['id_kategori'] ?>">
                                        <button type="submit" class="btn btn-small btn-danger">
                                            <span class="material-symbols-outlined">delete</span> Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php layout_footer(); ?>
