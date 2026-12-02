<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_role('admin');

/** Barcode Code39 sederhana (SVG), tanpa library eksternal. */
function code39_svg(string $value, int $height = 64): string
{
    static $map = [
        '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn', '4' => 'nnnwwnnnw',
        '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw', '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn',
        'A' => 'wnnnnwnnw', 'B' => 'nnwnnwnnw', 'C' => 'wnwnnwnnn', 'D' => 'nnnnwwnnw', 'E' => 'wnnnwwnnn',
        'F' => 'nnwnwwnnn', 'G' => 'nnnnnwwnw', 'H' => 'wnnnnwwnn', 'I' => 'nnwnnwwnn', 'J' => 'nnnnwwwnn',
        'K' => 'wnnnnnnww', 'L' => 'nnwnnnnww', 'M' => 'wnwnnnnwn', 'N' => 'nnnnwnnww', 'O' => 'wnnnwnnwn',
        'P' => 'nnwnwnnwn', 'Q' => 'nnnnnnwww', 'R' => 'wnnnnnwwn', 'S' => 'nnwnnnwwn', 'T' => 'nnnnwnwwn',
        'U' => 'wwnnnnnnw', 'V' => 'nwwnnnnnw', 'W' => 'wwwnnnnnn', 'X' => 'nwnnwnnnw', 'Y' => 'wwnnwnnnn',
        'Z' => 'nwwnwnnnn', '-' => 'nwnnnnwnw', '.' => 'wwnnnnwnn', ' ' => 'nwwnnnwnn', '*' => 'nwnnwnwnn',
    ];

    $clean = strtoupper(preg_replace('/[^0-9A-Z\-. ]/', '', $value) ?? '');
    $code = '*' . $clean . '*';
    $x = 10.0;
    $rects = '';

    for ($i = 0, $len = strlen($code); $i < $len; $i++) {
        $pattern = $map[$code[$i]] ?? $map['-'];
        for ($j = 0; $j < 9; $j++) {
            $width = $pattern[$j] === 'w' ? 3.0 : 1.0;
            if ($j % 2 === 0) {
                $rects .= '<rect x="' . $x . '" y="8" width="' . $width . '" height="' . $height . '" fill="#111827"/>';
            }
            $x += $width;
        }
        $x += 2.2;
    }

    $totalWidth = $x + 10;
    $viewHeight = $height + 16;

    return '<svg class="barcode-svg" viewBox="0 0 ' . $totalWidth . ' ' . $viewHeight . '" role="img" aria-label="Barcode ' . e($value) . '">'
        . '<rect x="0" y="0" width="' . $totalWidth . '" height="' . $viewHeight . '" fill="#ffffff"/>'
        . $rects . '</svg>';
}

$dbError = '';
$alat = [];
$labels = [];
$selected = [];
$qtyMap = [];

try {
    sync_alat_units();
    $alat = db_all(
        'SELECT a.*, k.nama_kategori FROM alat a
         JOIN kategori k ON k.id_kategori = a.id_kategori
         ORDER BY a.nama_alat'
    );
    $unitsByAlat = alat_units_grouped();

    if (is_post()) {
        csrf_verify();
        $selected = (array) post('pilih', []);
        $qtyMap = (array) post('qty', []);

        foreach ($alat as $a) {
            $id = (int) $a['id_alat'];
            if (empty($selected[$id])) {
                continue;
            }

            $units = $unitsByAlat[$id] ?? [];
            $maxQty = max(1, count($units));
            $qty = (int) ($qtyMap[$id] ?? $maxQty);
            $qty = max(1, min($maxQty, $qty));

            if (count($units) > 0) {
                $chosenUnits = array_slice($units, 0, $qty);
                foreach ($chosenUnits as $idx => $unit) {
                    $labels[] = [
                        'nama_alat' => $a['nama_alat'],
                        'nama_kategori' => $a['nama_kategori'],
                        'kode_alat' => $a['kode_alat'],
                        'uid' => $unit['kode_unit'],
                        'copy' => $idx + 1,
                        'total' => count($chosenUnits),
                    ];
                }
            } else {
                $base = alat_unit_base_code($a);
                for ($copy = 1; $copy <= $qty; $copy++) {
                    $labels[] = [
                        'nama_alat' => $a['nama_alat'],
                        'nama_kategori' => $a['nama_kategori'],
                        'kode_alat' => $a['kode_alat'],
                        'uid' => alat_unit_code($base, $copy),
                        'copy' => $copy,
                        'total' => $qty,
                    ];
                }
            }
        }

        if (count($labels) === 0) {
            flash('error', 'Pilih minimal satu alat untuk ditampilkan labelnya.');
        }
    } else {
        foreach ($alat as $a) {
            $id = (int) $a['id_alat'];
            $selected[$id] = true;
            $qtyMap[$id] = max(1, count($unitsByAlat[$id] ?? []) ?: (int) $a['stok']);
        }
    }
} catch (Throwable $e) {
    $dbError = 'Database belum siap: ' . $e->getMessage();
}

layout_header('Cetak Barcode', 'cetak_barcode');
?>
<?php page_heading('Cetak Label Barcode', 'Setiap unit mendapat ID unik, misalnya PRJ-001-U01, PRJ-001-U02.'); ?>

<?php if ($dbError !== ''): ?>
    <div class="alert alert-error" role="alert"><span class="material-symbols-outlined">error</span><span><?= e($dbError) ?></span></div>
<?php endif; ?>

<section class="card no-print">
    <div class="card-head">
        <h2>Pilih Alat</h2>
        <span class="muted">Jumlah label maksimal mengikuti stok.</span>
    </div>

    <form method="post" class="barcode-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="preview">

        <?php if (count($alat) === 0): ?>
            <p class="empty">Belum ada data alat.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th><input type="checkbox" id="check-all" <?= count($selected) === count($alat) ? 'checked' : '' ?> aria-label="Pilih semua"></th>
                        <th>Kode</th>
                        <th>Nama Alat</th>
                        <th>Barcode</th>
                        <th>Stok</th>
                        <th>Jumlah Label</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($alat as $a): ?>
                        <?php
                        $id = (int) $a['id_alat'];
                        $totalUnits = count($unitsByAlat[$id] ?? []);
                        $maxInput = max(1, $totalUnits ?: (int) $a['stok']);
                        ?>
                        <tr>
                            <td><input type="checkbox" name="pilih[<?= $id ?>]" value="1" class="label-check" <?= !empty($selected[$id]) ? 'checked' : '' ?>></td>
                            <td><span class="mono-link"><?= e($a['kode_alat']) ?></span></td>
                            <td><?= e($a['nama_alat']) ?></td>
                            <td><?= e($a['barcode'] ?: $a['kode_alat']) ?></td>
                            <td><?= (int) $a['stok'] ?> (<?= $totalUnits ?> unit)</td>
                            <td>
                                <input type="number" name="qty[<?= $id ?>]" min="1" max="<?= $maxInput ?>"
                                       value="<?= (int) ($qtyMap[$id] ?? $maxInput) ?>" class="qty-input">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="toolbar">
                <button type="submit" class="btn btn-primary">
                    <span class="material-symbols-outlined">visibility</span>
                    <span>Tampilkan Label</span>
                </button>
                <button type="button" class="btn btn-outline" data-print>
                    <span class="material-symbols-outlined">print</span>
                    <span>Cetak Label</span>
                </button>
                <span class="muted"><?= count($labels) ?> label siap dicetak.</span>
            </div>
        <?php endif; ?>
    </form>
</section>

<?php if (count($labels) > 0): ?>
    <section class="labels-section">
        <div class="card-head no-print"><h2>Pratinjau Label</h2></div>
        <div class="labels-grid">
            <?php foreach ($labels as $label): ?>
                <article class="barcode-label">
                    <header>
                        <div>
                            <strong><?= e($label['nama_alat']) ?></strong>
                            <small><?= e($label['nama_kategori']) ?></small>
                        </div>
                        <span class="copy-count"><?= (int) $label['copy'] ?>/<?= (int) $label['total'] ?></span>
                    </header>
                    <?= code39_svg($label['uid']) ?>
                    <footer>
                        <span class="barcode-code"><?= e($label['uid']) ?></span>
                        <span class="muted">Kode: <?= e($label['kode_alat']) ?></span>
                    </footer>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php layout_footer(); ?>
