<?php

namespace Peminjaman;

use PDO;
use PDOException;
use RuntimeException;

/** Koneksi PDO tunggal. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo) return self::$pdo;

        $user = env('DB_USERNAME', '');
        // Keamanan: jangan pakai akun root di production.
        $isProd = strtolower((string) env('APP_ENV', 'local')) === 'production';
        if (strtolower($user) === 'root' && !filter_var(env('DB_ALLOW_ROOT', !$isProd), FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException("Keamanan: akun database 'root' tidak boleh dipakai di production.", 500);
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            env('DB_HOST', '127.0.0.1'), env('DB_PORT', '3306'),
            env('DB_DATABASE', 'db_peminjaman_alat'), env('DB_CHARSET', 'utf8mb4')
        );
        try {
            self::$pdo = new PDO($dsn, $user, (string) env('DB_PASSWORD', ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException('Koneksi database gagal: ' . $e->getMessage(), 500, $e);
        }
        return self::$pdo;
    }
}
