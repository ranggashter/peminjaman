<?php

declare(strict_types=1);

/**
 * Helper umum: escape, URL, redirect, flash message, CSRF, format,
 * query singkat, dan navigasi per role.
 */

/** Escape HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, mixed $default = null): mixed
{
    return $_POST[$key] ?? $default;
}

function get(string $key, mixed $default = null): mixed
{
    return $_GET[$key] ?? $default;
}

/** Base URL aplikasi, mis. /peminjaman/backend (bisa juga kosong). */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = str_replace('\\', '/', dirname($script));
    $dir = rtrim($dir, '/');
    if (str_ends_with($dir, '/pages')) {
        $dir = substr($dir, 0, -6);
    }

    return $base = ($dir === '/' || $dir === '.' || $dir === '') ? '' : $dir;
}

/** URL absolut dari root aplikasi. */
function url(string $path = ''): string
{
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return base_url() . '/' . ltrim($path, '/');
}

/** Redirect lalu hentikan eksekusi. */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/** Simpan pesan sekali tampil. */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** Ambil dan kosongkan seluruh flash message. */
function take_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($flashes) ? $flashes : [];
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Verifikasi token CSRF untuk request POST. */
function csrf_verify(): void
{
    if (!is_post()) {
        return;
    }

    $token = (string) post('_csrf', '');
    if ($token === '' || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

function money(mixed $value): string
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

function tanggal(?string $date): string
{
    if ($date === null || $date === '' || $date === '0000-00-00') {
        return '-';
    }
    $time = strtotime($date);
    return $time === false ? e($date) : date('d M Y', $time);
}

function jam(?string $datetime): string
{
    if ($datetime === null || $datetime === '') {
        return '-';
    }
    $time = strtotime($datetime);
    return $time === false ? '-' : date('d M Y H:i', $time);
}

function status_label(string $status): string
{
    return [
        'menunggu' => 'Menunggu',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'dikembalikan' => 'Dikembalikan',
        'aktif' => 'Aktif',
        'nonaktif' => 'Nonaktif',
    ][$status] ?? ucfirst($status);
}

function status_badge(string $status): string
{
    $class = [
        'menunggu' => 'badge-warning',
        'disetujui' => 'badge-success',
        'ditolak' => 'badge-danger',
        'dikembalikan' => 'badge-info',
        'aktif' => 'badge-success',
        'nonaktif' => 'badge-muted',
    ][$status] ?? 'badge-muted';

    return '<span class="badge ' . $class . '">' . e(status_label($status)) . '</span>';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $out .= strtoupper(substr($part, 0, 1));
    }
    return $out !== '' ? $out : '?';
}

/* ---------------------------------------------------------------- query singkat */

function db_all(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function db_val(string $sql, array $params = []): mixed
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();
    return $value === false ? null : $value;
}

function db_exec(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/* ---------------------------------------------------------------- kode unit per barang */

function alat_unit_base_code(array $alat): string
{
    $raw = (string) (($alat['barcode'] ?? '') !== '' ? $alat['barcode'] : ($alat['kode_alat'] ?? ''));
    $base = strtoupper(trim($raw));
    $base = preg_replace('/\s+/', '-', $base) ?? $base;
    return $base !== '' ? $base : ('ALT-' . (int) ($alat['id_alat'] ?? 0));
}

function alat_unit_code(string $base, int $nomorUnit): string
{
    return $base . '-U' . str_pad((string) $nomorUnit, 2, '0', STR_PAD_LEFT);
}

/**
 * Sinkronkan baris tabel `alat_unit` agar setiap unit fisik barang memiliki
 * `kode_unit` (mis. ALT-001-U01, ALT-001-U02) yang sesuai label Cetak Barcode.
 * Saat $renamePrefix=false, kode_unit custom yang sudah diedit admin tetap dipertahankan.
 */
function sync_alat_units(?int $idAlat = null, bool $renamePrefix = false): void
{
    $sql = "SELECT a.id_alat, a.kode_alat, a.barcode, a.stok, a.kondisi,
                   COALESCE(SUM(CASE WHEN p.status='disetujui' THEN p.jumlah ELSE 0 END), 0) AS sedang_dipinjam
            FROM alat a
            LEFT JOIN peminjaman p ON p.id_alat = a.id_alat";
    $params = [];
    if ($idAlat !== null) {
        $sql .= ' WHERE a.id_alat = :id';
        $params[':id'] = $idAlat;
    }
    $sql .= ' GROUP BY a.id_alat, a.kode_alat, a.barcode, a.stok, a.kondisi';

    foreach (db_all($sql, $params) as $alat) {
        $aid = (int) $alat['id_alat'];
        $base = alat_unit_base_code($alat);
        $dipinjam = max(0, (int) $alat['sedang_dipinjam']);
        $stok = max(0, (int) $alat['stok']);
        $targetAktif = $stok + $dipinjam;

        $existing = db_all(
            'SELECT id_unit, nomor_unit, kode_unit, status FROM alat_unit WHERE id_alat = :id ORDER BY nomor_unit ASC',
            [':id' => $aid]
        );

        if ($renamePrefix) {
            foreach ($existing as $unit) {
                $expected = alat_unit_code($base, (int) $unit['nomor_unit']);
                if ($unit['kode_unit'] !== $expected) {
                    db_exec(
                        'UPDATE alat_unit SET kode_unit = :kode WHERE id_unit = :uid',
                        [':kode' => $expected, ':uid' => (int) $unit['id_unit']]
                    );
                }
            }
        }

        // Hitung hanya unit non-rusak ('tersedia' + 'dipinjam') agar unit rusak tetap tercatat.
        $aktifUnits = array_values(array_filter($existing, static fn(array $u): bool => $u['status'] !== 'rusak'));

        if (count($aktifUnits) > $targetAktif) {
            $excess = count($aktifUnits) - $targetAktif;
            $removable = array_reverse(array_values(array_filter(
                $aktifUnits,
                static fn(array $u): bool => $u['status'] === 'tersedia'
            )));
            foreach (array_slice($removable, 0, $excess) as $u) {
                db_exec('DELETE FROM alat_unit WHERE id_unit = :uid', [':uid' => (int) $u['id_unit']]);
            }
            $existing = db_all(
                'SELECT id_unit, nomor_unit, kode_unit, status FROM alat_unit WHERE id_alat = :id ORDER BY nomor_unit ASC',
                [':id' => $aid]
            );
            $aktifUnits = array_values(array_filter($existing, static fn(array $u): bool => $u['status'] !== 'rusak'));
        }

        $usedNumbers = array_flip(array_map(static fn(array $u): int => (int) $u['nomor_unit'], $existing));
        $usedCodes = array_flip(array_map(static fn(array $u): string => strtoupper((string) $u['kode_unit']), $existing));
        $nextNum = 1;
        while (count($aktifUnits) < $targetAktif) {
            while (isset($usedNumbers[$nextNum])) {
                $nextNum++;
            }
            $kode = alat_unit_code($base, $nextNum);
            while (isset($usedCodes[strtoupper($kode)])) {
                $nextNum++;
                $kode = alat_unit_code($base, $nextNum);
            }
            db_exec(
                "INSERT INTO alat_unit (id_alat, kode_unit, nomor_unit, status, kondisi) VALUES (:aid, :kode, :num, 'tersedia', :kondisi)",
                [':aid' => $aid, ':kode' => $kode, ':num' => $nextNum, ':kondisi' => (string) ($alat['kondisi'] ?? 'baik')]
            );
            $usedNumbers[$nextNum] = true;
            $usedCodes[strtoupper($kode)] = true;
            $row = ['id_unit' => (int) db()->lastInsertId(), 'nomor_unit' => $nextNum, 'kode_unit' => $kode, 'status' => 'tersedia'];
            $existing[] = $row;
            $aktifUnits[] = $row;
            $nextNum++;
        }

        $currentDipinjam = array_values(array_filter($aktifUnits, static fn(array $u): bool => $u['status'] === 'dipinjam'));
        $diff = $dipinjam - count($currentDipinjam);
        if ($diff > 0) {
            $tersedia = array_reverse(array_values(array_filter($aktifUnits, static fn(array $u): bool => $u['status'] === 'tersedia')));
            foreach (array_slice($tersedia, 0, $diff) as $u) {
                db_exec("UPDATE alat_unit SET status = 'dipinjam' WHERE id_unit = :uid", [':uid' => (int) $u['id_unit']]);
            }
        } elseif ($diff < 0) {
            foreach (array_slice($currentDipinjam, 0, abs($diff)) as $u) {
                db_exec("UPDATE alat_unit SET status = 'tersedia' WHERE id_unit = :uid", [':uid' => (int) $u['id_unit']]);
            }
        }
    }
}

/** Hitung ulang `alat.stok` berdasarkan jumlah unit berstatus `tersedia`. */
function recalc_alat_stok(int $idAlat): int
{
    $stok = (int) db_val(
        "SELECT COUNT(*) FROM alat_unit WHERE id_alat = :id AND status = 'tersedia'",
        [':id' => $idAlat]
    );
    db_exec('UPDATE alat SET stok = :stok WHERE id_alat = :id', [':stok' => $stok, ':id' => $idAlat]);
    return $stok;
}

/** Ambil daftar unit per `id_alat`. */
function alat_units_grouped(?int $idAlat = null): array
{
    $sql = 'SELECT id_unit, id_alat, kode_unit, nomor_unit, status, kondisi, catatan FROM alat_unit';
    $params = [];
    if ($idAlat !== null) {
        $sql .= ' WHERE id_alat = :id';
        $params[':id'] = $idAlat;
    }
    $sql .= ' ORDER BY id_alat ASC, nomor_unit ASC';

    $grouped = [];
    foreach (db_all($sql, $params) as $unit) {
        $aid = (int) $unit['id_alat'];
        $grouped[$aid][] = [
            'id_unit' => (int) $unit['id_unit'],
            'kode_unit' => (string) $unit['kode_unit'],
            'nomor_unit' => (int) $unit['nomor_unit'],
            'status' => (string) $unit['status'],
            'kondisi' => (string) ($unit['kondisi'] ?? 'baik'),
            'catatan' => $unit['catatan'] ?? null,
        ];
    }
    return $grouped;
}

/** Ambil daftar unit terhubung per `id_peminjaman`. */
function peminjaman_units_map(array $peminjamanIds): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $peminjamanIds), static fn(int $v): bool => $v > 0)));
    if ($ids === []) {
        return [];
    }
    $placeholders = implode(',', $ids);
    $rows = db_all(
        "SELECT pu.id_peminjaman, u.id_unit, u.kode_unit, u.nomor_unit, u.status, u.kondisi
         FROM peminjaman_unit pu
         JOIN alat_unit u ON u.id_unit = pu.id_unit
         WHERE pu.id_peminjaman IN ($placeholders)
         ORDER BY u.nomor_unit ASC"
    );
    $map = [];
    foreach ($rows as $r) {
        $pid = (int) $r['id_peminjaman'];
        $map[$pid][] = [
            'id_unit' => (int) $r['id_unit'],
            'kode_unit' => (string) $r['kode_unit'],
            'nomor_unit' => (int) $r['nomor_unit'],
            'status' => (string) $r['status'],
            'kondisi' => (string) ($r['kondisi'] ?? 'baik'),
        ];
    }
    return $map;
}

/** Alokasikan unit fisik saat persetujuan peminjaman. */
function allocate_units_for_peminjaman(int $idPeminjaman, int $idAlat, int $jumlah, array $preferredUnitIds = []): void
{
    sync_alat_units($idAlat);

    $existingIds = array_map(
        'intval',
        array_column(db_all('SELECT id_unit FROM peminjaman_unit WHERE id_peminjaman = :p', [':p' => $idPeminjaman]), 'id_unit')
    );

    $candidateIds = $preferredUnitIds !== []
        ? array_values(array_unique(array_map('intval', $preferredUnitIds)))
        : $existingIds;

    $chosen = [];
    if ($candidateIds !== []) {
        $in = implode(',', $candidateIds);
        $locked = db_all(
            "SELECT id_unit, status FROM alat_unit WHERE id_alat = :a AND id_unit IN ($in) FOR UPDATE",
            [':a' => $idAlat]
        );
        foreach ($locked as $u) {
            if ($u['status'] === 'tersedia' && count($chosen) < $jumlah) {
                $chosen[] = (int) $u['id_unit'];
            }
        }
    }

    if (count($chosen) < $jumlah) {
        $need = $jumlah - count($chosen);
        $excludeSql = $chosen !== [] ? (' AND id_unit NOT IN (' . implode(',', $chosen) . ')') : '';
        $extra = db_all(
            "SELECT id_unit FROM alat_unit WHERE id_alat = :a AND status = 'tersedia'{$excludeSql} ORDER BY nomor_unit ASC LIMIT {$need} FOR UPDATE",
            [':a' => $idAlat]
        );
        foreach ($extra as $u) {
            $chosen[] = (int) $u['id_unit'];
        }
    }

    db_exec('DELETE FROM peminjaman_unit WHERE id_peminjaman = :p', [':p' => $idPeminjaman]);
    foreach ($chosen as $uid) {
        db_exec('INSERT INTO peminjaman_unit (id_peminjaman, id_unit) VALUES (:p, :u)', [':p' => $idPeminjaman, ':u' => $uid]);
        db_exec("UPDATE alat_unit SET status = 'dipinjam' WHERE id_unit = :u", [':u' => $uid]);
    }
}

/** Bebaskan unit fisik saat pengembalian diproses. */
function release_units_for_peminjaman(int $idPeminjaman, int $idAlat, int $jumlah, string $kondisiKembali = 'baik'): void
{
    $unitIds = array_map(
        'intval',
        array_column(db_all('SELECT id_unit FROM peminjaman_unit WHERE id_peminjaman = :p', [':p' => $idPeminjaman]), 'id_unit')
    );
    if ($unitIds !== []) {
        $in = implode(',', $unitIds);
        db_exec(
            "UPDATE alat_unit SET status = 'tersedia', kondisi = :k WHERE id_unit IN ($in)",
            [':k' => $kondisiKembali]
        );
    }
    sync_alat_units($idAlat);
}

/** Cari hasil scan barcode: prioritas kode_unit tepat, lalu fallback ke kode_alat/barcode induk. */
function lookup_barcode_scan(string $rawCode): ?array
{
    $code = strtoupper(trim($rawCode));
    // Strip framing karakter Code39 (* start/stop) yang mungkin lolos dari scanner/kamera.
    $code = trim($code, '*');
    if ($code === '') {
        return null;
    }

    $unit = db_one(
        'SELECT u.*, a.kode_alat, a.barcode, a.nama_alat, a.stok, a.kondisi AS kondisi_alat, k.nama_kategori
         FROM alat_unit u
         JOIN alat a ON a.id_alat = u.id_alat
         JOIN kategori k ON k.id_kategori = a.id_kategori
         WHERE UPPER(u.kode_unit) = :c',
        [':c' => $code]
    );

    if ($unit) {
        $activePeminjaman = db_one(
            "SELECT p.id_peminjaman, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, p.status,
                    us.nama_lengkap AS peminjam
             FROM peminjaman_unit pu
             JOIN peminjaman p ON p.id_peminjaman = pu.id_peminjaman
             JOIN users us ON us.id_user = p.id_user
             WHERE pu.id_unit = :u AND p.status = 'disetujui'
             ORDER BY p.id_peminjaman DESC LIMIT 1",
            [':u' => (int) $unit['id_unit']]
        );
        return [
            'match_type' => 'unit',
            'unit' => [
                'id_unit' => (int) $unit['id_unit'],
                'id_alat' => (int) $unit['id_alat'],
                'kode_unit' => (string) $unit['kode_unit'],
                'nomor_unit' => (int) $unit['nomor_unit'],
                'status' => (string) $unit['status'],
                'kondisi' => (string) $unit['kondisi'],
                'catatan' => $unit['catatan'],
            ],
            'alat' => [
                'id_alat' => (int) $unit['id_alat'],
                'kode_alat' => (string) $unit['kode_alat'],
                'barcode' => $unit['barcode'],
                'nama_alat' => (string) $unit['nama_alat'],
                'nama_kategori' => (string) $unit['nama_kategori'],
                'stok' => (int) $unit['stok'],
            ],
            'active_peminjaman' => $activePeminjaman ?: null,
        ];
    }

    $base = preg_replace('/-U\d{2,}$/', '', $code) ?? $code;
    $alat = db_one(
        'SELECT a.*, k.nama_kategori FROM alat a
         JOIN kategori k ON k.id_kategori = a.id_kategori
         WHERE UPPER(COALESCE(a.barcode, a.kode_alat)) = :b OR UPPER(a.kode_alat) = :b2
         LIMIT 1',
        [':b' => $base, ':b2' => $base]
    );
    if (!$alat) {
        return null;
    }

    return [
        'match_type' => 'alat',
        'unit' => null,
        'alat' => [
            'id_alat' => (int) $alat['id_alat'],
            'kode_alat' => (string) $alat['kode_alat'],
            'barcode' => $alat['barcode'],
            'nama_alat' => (string) $alat['nama_alat'],
            'nama_kategori' => (string) $alat['nama_kategori'],
            'stok' => (int) $alat['stok'],
        ],
        'active_peminjaman' => null,
    ];
}

/* ---------------------------------------------------------------- navigasi */

function nav_items(string $role): array
{
    $dashboard = ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'href' => 'pages/dashboard.php'];
    $alat = ['key' => 'alat', 'label' => 'Data Alat', 'icon' => 'build', 'href' => 'pages/alat.php'];
    $cetak = ['key' => 'cetak_barcode', 'label' => 'Cetak Barcode', 'icon' => 'print', 'href' => 'pages/cetak_barcode.php'];
    $peminjaman = ['key' => 'peminjaman', 'label' => 'Peminjaman', 'icon' => 'assignment', 'href' => 'pages/peminjaman.php'];
    $pengembalian = ['key' => 'pengembalian', 'label' => 'Pengembalian', 'icon' => 'undo', 'href' => 'pages/pengembalian.php'];
    $backup = ['key' => 'backup', 'label' => 'Backup & Restore', 'icon' => 'cloud_sync', 'href' => 'pages/backup_restore.php'];

    return match ($role) {
        'admin' => [
            $dashboard,
            [...$alat, 'label' => 'Kelola Alat'],
            $cetak,
            [...$peminjaman, 'label' => 'Data Peminjaman'],
            $pengembalian,
            $backup,
        ],
        'petugas' => [
            $dashboard,
            [...$peminjaman, 'label' => 'Approval Peminjaman'],
            $pengembalian,
            [...$alat, 'label' => 'Inventaris Alat'],
        ],
        default => [
            $dashboard,
            [...$alat, 'label' => 'Inventaris Alat'],
            [...$peminjaman, 'label' => 'Peminjaman Saya'],
        ],
    };
}

function role_label(string $role): string
{
    return ['admin' => 'Admin', 'petugas' => 'Petugas', 'peminjam' => 'Peminjam'][$role] ?? ucfirst($role);
}
