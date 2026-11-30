<?php

namespace Peminjaman;

/** Auth sederhana: session PHP + role dari tabel `users` (server-authoritative). */
final class Auth
{
    public const ROLES = ['admin', 'petugas', 'peminjam'];
    private const KEY = 'simpab_user';

    /** Verifikasi kredensial; role dari DB. Selalu null bila gagal (tidak pernah throw). */
    public static function login(string $username, string $password): ?array
    {
        if ($username === '' || $password === '') return null;
        try {
            $db = Database::connection();
            $s = $db->prepare('SELECT id_user, nama_lengkap, username, password, role, no_telp, status FROM users WHERE username = :u LIMIT 1');
            $s->execute([':u' => $username]);
            $u = $s->fetch();
        } catch (\Throwable $e) {
            return null; // DB tak siap -> 401, bukan 500
        }
        if (!$u || ($u['status'] ?? 'aktif') !== 'aktif') return null;
        if (!self::verifyPassword($password, (string) $u['password'])) return null;

        $safe = $u;
        unset($safe['password']);
        $_SESSION[self::KEY] = $safe;
        session_regenerate_id(true); // anti session-fixation
        return $safe;
    }

    /** password_hash() (utama) + legacy SHA2-256 (erd.md `SHA2 hash`). */
    public static function verifyPassword(string $plain, string $stored): bool
    {
        if ($stored === '') return false;
        if (preg_match('/^\$(2y|2a|argon2id|argon2i)\$/', $stored)) return password_verify($plain, $stored);
        if (preg_match('/^[0-9a-f]{64}$/i', $stored)) return hash_equals(strtolower($stored), hash('sha256', $plain));
        return false;
    }

    public static function hashPassword(string $plain): string { return password_hash($plain, PASSWORD_DEFAULT); }

    public static function user(): ?array { return $_SESSION[self::KEY] ?? null; }
    public static function id(): ?int { return isset($_SESSION[self::KEY]['id_user']) ? (int) $_SESSION[self::KEY]['id_user'] : null; }
    public static function role(): ?string { return $_SESSION[self::KEY]['role'] ?? null; }
    public static function logout(): void { unset($_SESSION[self::KEY]); }

    public static function requireAuth(): array
    {
        $u = self::user();
        if (!$u) { json(['message' => 'Autentikasi diperlukan.'], 401); exit; }
        return $u;
    }

    /** @param string ...$roles */
    public static function requireRole(string ...$roles): array
    {
        $u = self::requireAuth();
        if (!in_array($u['role'] ?? '', $roles, true)) { json(['message' => 'Akses ditolak untuk role ini.'], 403); exit; }
        return $u;
    }
}
