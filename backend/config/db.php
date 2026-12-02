<?php

declare(strict_types=1);

/**
 * Konfigurasi database.
 * - Membaca backend/.env bila ada (opsional).
 * - Menyediakan fungsi env() dan db() (koneksi PDO tunggal).
 *
 * Jalankan dari folder backend:
 *   php -S 127.0.0.1:8000
 */

/** Muat file .env sederhana (KEY=VALUE). Tidak menimpa env yang sudah ada. */
function load_env_file(string $file): void
{
    if (!is_file($file)) {
        return;
    }

    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \t\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

load_env_file(dirname(__DIR__) . '/.env');

/** Ambil nilai environment dengan default. */
function env(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? getenv($key);
    return $value === false || $value === null ? $default : (string) $value;
}

/** Koneksi PDO tunggal ke database aplikasi. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $isProduction = strtolower((string) env('APP_ENV', 'local')) === 'production';
    $username = (string) env('DB_USERNAME', $isProduction ? '' : 'root');

    // Keamanan: jangan pakai akun root di production.
    if (strtolower($username) === 'root' && !filter_var((string) env('DB_ALLOW_ROOT', $isProduction ? 'false' : 'true'), FILTER_VALIDATE_BOOLEAN)) {
        throw new RuntimeException("Keamanan: akun database 'root' tidak boleh dipakai di production.");
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        env('DB_HOST', '127.0.0.1'),
        env('DB_PORT', '3306'),
        env('DB_DATABASE', 'db_peminjaman_alat'),
        env('DB_CHARSET', 'utf8mb4')
    );

    try {
        $pdo = new PDO($dsn, $username, (string) env('DB_PASSWORD', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        throw new RuntimeException('Koneksi database gagal: ' . $e->getMessage(), 500, $e);
    }

    return $pdo;
}
