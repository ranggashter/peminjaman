<?php

declare(strict_types=1);

/**
 * Autentikasi & otorisasi berbasis session PHP.
 * Role selalu diambil dari tabel `users` (server-authoritative).
 */

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/functions.php';

/** Mulai session dengan cookie yang aman. */
function app_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $secure,
    ]);
    session_name('simpab_session');
    session_start();
}

app_session_start();

function auth_user(): ?array
{
    $user = $_SESSION['simpab_user'] ?? null;
    return is_array($user) ? $user : null;
}

function auth_id(): ?int
{
    return isset($_SESSION['simpab_user']['id_user']) ? (int) $_SESSION['simpab_user']['id_user'] : null;
}

function auth_role(): ?string
{
    return $_SESSION['simpab_user']['role'] ?? null;
}

/** password_hash() (utama) + legacy SHA2-256 (seed.sql). */
function verify_password(string $plain, string $stored): bool
{
    if ($stored === '') {
        return false;
    }
    if (preg_match('/^\$(2y|2a|argon2id|argon2i)\$/', $stored)) {
        return password_verify($plain, $stored);
    }
    if (preg_match('/^[0-9a-f]{64}$/i', $stored)) {
        return hash_equals(strtolower($stored), hash('sha256', $plain));
    }
    return false;
}

function hash_password(string $plain): string
{
    return password_hash($plain, PASSWORD_DEFAULT);
}

/** Coba login. Mengembalikan true bila kredensial valid & akun aktif. */
function login_user(string $username, string $password): bool
{
    if ($username === '' || $password === '') {
        return false;
    }

    try {
        $user = db_one(
            'SELECT id_user, nama_lengkap, username, password, role, no_telp, status
             FROM users WHERE username = :u LIMIT 1',
            [':u' => $username]
        );
    } catch (Throwable $e) {
        return false;
    }

    if (!$user || ($user['status'] ?? 'aktif') !== 'aktif') {
        return false;
    }
    if (!verify_password($password, (string) $user['password'])) {
        return false;
    }

    unset($user['password']);
    session_regenerate_id(true);
    $_SESSION['simpab_user'] = $user;
    return true;
}

function logout_user(): void
{
    unset($_SESSION['simpab_user']);
    session_regenerate_id(true);
}

/** Wajib login; redirect ke halaman login bila belum. */
function require_login(): array
{
    $user = auth_user();
    if (!$user) {
        flash('error', 'Silakan masuk terlebih dahulu.');
        redirect(url('login.php'));
    }
    return $user;
}

/** Wajib login + role tertentu. */
function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array((string) ($user['role'] ?? ''), $roles, true)) {
        flash('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        redirect(url('pages/dashboard.php'));
    }
    return $user;
}
