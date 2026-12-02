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
