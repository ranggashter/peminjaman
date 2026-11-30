<?php

declare(strict_types=1);

/**
 * Backend PHP native — SATU file. Jalankan: php -S 127.0.0.1:8000 -t backend/public
 * Sistem Peminjaman Alat & Barang. PDO prepared statements, session, role dari `users` (server-authoritative).
 * Kesederhanaan: tanpa framework, tanpa CSRF (tambahkan bila butuh), tanpa controller terpisah.
 */

namespace Peminjaman;

// --- autoload ringan (PSR-4 Peminjaman\ -> src/) ---
spl_autoload_register(function (string $class): void {
    if (!str_starts_with($class, 'Peminjaman\\')) return;
    $file = __DIR__ . '/../src/' . substr($class, 11) . '.php';
    if (is_file($file)) require $file;
});

// --- env minimal (.env opsional) ---
(function (): void {
    $envFile = __DIR__ . '/../.env';
    if (!is_file($envFile)) return;
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k); $v = trim($v, " \t\"'");
        if (getenv($k) === false) { putenv("$k=$v"); $_ENV[$k] = $v; }
    }
})();

// --- helper ---
function env(string $key, ?string $default = null): ?string
{
    $v = $_ENV[$key] ?? getenv($key);
    return $v === false || $v === null ? $default : (string) $v;
}

function json(mixed $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function body(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}

// --- session ---
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_name('simpab_session');
session_start();

// --- header dasar + CORS sederhana ---
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
$allowedOrigin = (string) env('CORS_ALLOW_ORIGIN', '');
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($allowedOrigin !== '' && $origin === $allowedOrigin) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') { http_response_code(204); exit; }

// --- router sederhana ---
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
$routes = []; // [method, pattern, handler, roles]
$add = function (string $m, string $p, callable $h, ?array $roles = null) use (&$routes): void { $routes[] = [$m, $p, $h, $roles]; };

// ================= routes =================
$add('GET', '/api/health', fn() => json(['ok' => true, 'service' => 'peminjaman-api']));

// --- auth sederhana ---
$add('POST', '/api/auth/login', function (): void {
    $in = body();
    $user = Auth::login(trim((string) ($in['username'] ?? '')), (string) ($in['password'] ?? ''));
    if (!$user) { json(['message' => 'Username atau kata sandi salah, atau akun nonaktif.'], 401); return; }
    json(['user' => $user]);
});
$add('POST', '/api/auth/logout', function (): void { Auth::logout(); json(['ok' => true]); });
$add('GET', '/api/auth/me', fn() => json(['user' => Auth::user()]), Auth::ROLES);

// --- dashboard sesuai role ---
$add('GET', '/api/dashboard/{role}', function (array $p): void {
    $role = in_array($p['role'], Auth::ROLES, true) ? $p['role'] : (Auth::role() ?? 'petugas');
    try {
        $db = Database::connection();
        $n = fn(string $sql, array $a = []): int => (int) (function ($s, $a) { $s->execute($a); return $s->fetchColumn(); })($db->prepare($sql), $a);
        $rows = fn(string $sql, array $a = []) => (function ($s, $a) { $s->execute($a); return $s->fetchAll(); })($db->prepare($sql), $a);
        $uid = (int) (Auth::id() ?? 0);
        $name = Auth::user()['nama_lengkap'] ?? null;

        if ($role === 'admin') {
            $kpis = [
                ['Total Peminjaman', (string) $n('SELECT COUNT(*) FROM peminjaman'), 'Seluruh pengajuan'],
                ['Menunggu', (string) $n("SELECT COUNT(*) FROM peminjaman WHERE status='menunggu'"), 'Perlu diproses'],
                ['Disetujui', (string) $n("SELECT COUNT(*) FROM peminjaman WHERE status='disetujui'"), 'Sedang dipinjam'],
                ['Dikembalikan', (string) $n("SELECT COUNT(*) FROM peminjaman WHERE status='dikembalikan'"), 'Selesai'],
            ];
            $petugas = $rows("SELECT u.id_user, u.nama_lengkap,
                SUM(CASE WHEN p.status='menunggu' THEN 1 ELSE 0 END) pending,
                SUM(CASE WHEN p.status='disetujui' THEN 1 ELSE 0 END) disetujui,
                SUM(CASE WHEN p.status='ditolak' THEN 1 ELSE 0 END) ditolak,
                SUM(CASE WHEN p.status='dikembalikan' THEN 1 ELSE 0 END) dikembalikan,
                COUNT(p.id_peminjaman) total
              FROM users u LEFT JOIN peminjaman p ON p.id_petugas=u.id_user
              WHERE u.role='petugas' GROUP BY u.id_user, u.nama_lengkap ORDER BY total DESC, u.nama_lengkap");
            $stok = $rows("SELECT a.nama_alat, k.nama_kategori, a.stok, a.kondisi,
                COALESCE(SUM(CASE WHEN p.status='disetujui' THEN p.jumlah ELSE 0 END),0) dipinjam
              FROM alat a JOIN kategori k ON k.id_kategori=a.id_kategori
              LEFT JOIN peminjaman p ON p.id_alat=a.id_alat GROUP BY a.id_alat,a.nama_alat,k.nama_kategori,a.stok,a.kondisi ORDER BY a.nama_alat");
            $recent = $rows("SELECT p.id_peminjaman, u.nama_lengkap peminjam, a.nama_alat, p.tgl_pinjam, p.status
              FROM peminjaman p JOIN users u ON u.id_user=p.id_user JOIN alat a ON a.id_alat=p.id_alat ORDER BY p.id_peminjaman DESC LIMIT 8");
            json(['name' => $name, 'subtitle' => 'Ringkasan seluruh peminjaman, produktivitas petugas, stok barang, dan akses kelola.', 'kpis' => $kpis,
                'qaPrimary' => ['Kelola Pengguna', '/kelola-pengguna', 'group'], 'qaSecondary' => ['Lihat Laporan', '/laporan', 'bar_chart'],
                'tableTitle' => 'Ringkasan Peminjaman Terbaru', 'seeAll' => '/daftar-peminjaman', 'rows' => $recent,
                'petugas' => $petugas, 'stok' => $stok, 'totalUsers' => $n('SELECT COUNT(*) FROM users'), 'totalAlat' => $n('SELECT COUNT(*) FROM alat')]);
        } elseif ($role === 'petugas') {
            $kpis = [
                ['Pending', (string) $n("SELECT COUNT(*) FROM peminjaman WHERE status='menunggu'"), 'Menunggu approval'],
                ['Disetujui Saya', (string) $n("SELECT COUNT(*) FROM peminjaman WHERE id_petugas=:u AND status='disetujui'", [':u' => $uid]), 'Sedang aktif'],
                ['Ditolak Saya', (string) $n("SELECT COUNT(*) FROM peminjaman WHERE id_petugas=:u AND status='ditolak'", [':u' => $uid]), 'Pengajuan ditolak'],
                ['Dikembalikan', (string) $n("SELECT COUNT(*) FROM peminjaman WHERE id_petugas=:u AND status='dikembalikan'", [':u' => $uid]), 'Sudah selesai'],
            ];
            $chart = [
                ['Menunggu', $n("SELECT COUNT(*) FROM peminjaman WHERE status='menunggu'")],
                ['Disetujui', $n("SELECT COUNT(*) FROM peminjaman WHERE id_petugas=:u AND status='disetujui'", [':u' => $uid])],
                ['Ditolak', $n("SELECT COUNT(*) FROM peminjaman WHERE id_petugas=:u AND status='ditolak'", [':u' => $uid])],
                ['Dikembalikan', $n("SELECT COUNT(*) FROM peminjaman WHERE id_petugas=:u AND status='dikembalikan'", [':u' => $uid])],
            ];
            $riwayat = $rows("SELECT p.id_peminjaman, u.nama_lengkap peminjam, a.nama_alat, p.tgl_pinjam, p.status
              FROM peminjaman p JOIN users u ON u.id_user=p.id_user JOIN alat a ON a.id_alat=p.id_alat
              WHERE p.id_petugas=:u OR p.status='menunggu' ORDER BY p.id_peminjaman DESC LIMIT 10", [':u' => $uid]);
            json(['name' => $name, 'subtitle' => 'Ringkasan tugas approval dan riwayat penanganan Anda.', 'kpis' => $kpis,
                'qaPrimary' => ['Tinjau Pengajuan', '/daftar-peminjaman', 'assignment'], 'qaSecondary' => ['Proses Pengembalian', '/pengembalian', 'undo'],
                'tableTitle' => 'Riwayat / Tugas Approval', 'seeAll' => '/daftar-peminjaman', 'rows' => $riwayat, 'chart' => $chart]);
        } else {
            $kpis = [
                ['Menunggu', (string) $n("SELECT COUNT(*) FROM peminjaman WHERE id_user=:u AND status='menunggu'", [':u' => $uid]), 'Status pengajuan'],
                ['Dipinjam', (string) $n("SELECT COUNT(*) FROM peminjaman WHERE id_user=:u AND status='disetujui'", [':u' => $uid]), 'Barang aktif'],
                ['Jatuh Tempo', (string) $n("SELECT COUNT(*) FROM peminjaman WHERE id_user=:u AND status='disetujui' AND tgl_kembali_rencana < CURDATE()", [':u' => $uid]), 'Perlu dikembalikan'],
                ['Total Denda', 'Rp ' . number_format((float) $n("SELECT COALESCE(SUM(pg.denda),0) FROM pengembalian pg JOIN peminjaman p ON p.id_peminjaman=pg.id_peminjaman WHERE p.id_user=:u", [':u' => $uid]), 0, ',', '.'), 'Akumulasi denda'],
            ];
            $aktif = $rows("SELECT p.id_peminjaman, a.nama_alat, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, p.status,
                GREATEST(0, DATEDIFF(CURDATE(), p.tgl_kembali_rencana)) hari_telat
              FROM peminjaman p JOIN alat a ON a.id_alat=p.id_alat
              WHERE p.id_user=:u AND p.status IN ('menunggu','disetujui') ORDER BY p.tgl_kembali_rencana ASC", [':u' => $uid]);
            $riwayat = $rows("SELECT p.id_peminjaman, a.nama_alat, p.tgl_pinjam, p.tgl_kembali_rencana, p.status, COALESCE(pg.denda,0) denda
              FROM peminjaman p JOIN alat a ON a.id_alat=p.id_alat LEFT JOIN pengembalian pg ON pg.id_peminjaman=p.id_peminjaman
              WHERE p.id_user=:u ORDER BY p.id_peminjaman DESC LIMIT 10", [':u' => $uid]);
            json(['name' => $name, 'subtitle' => 'Ringkasan peminjaman Anda: status, jatuh tempo, riwayat, dan denda.', 'kpis' => $kpis,
                'qaPrimary' => ['Ajukan Peminjaman', '/ajukan-peminjaman', 'add_circle'], 'qaSecondary' => ['Lihat Inventaris', '/inventaris-alat', 'inventory_2'],
                'tableTitle' => 'Peminjaman Aktif', 'seeAll' => '/daftar-peminjaman', 'rows' => $aktif, 'riwayat' => $riwayat]);
        }
    } catch (\Throwable $e) {
        json(['name' => null, 'kpis' => [], 'rows' => [], 'error' => 'database belum siap']);
    }
}, Auth::ROLES);

// --- alat & kategori ---
$add('GET', '/api/alat', function (): void {
    $s = Database::connection()->query("SELECT a.*, k.nama_kategori FROM alat a JOIN kategori k ON k.id_kategori=a.id_kategori ORDER BY a.nama_alat");
    json(['data' => $s->fetchAll()]);
}, Auth::ROLES);
$add('POST', '/api/alat', function (): void {
    Auth::requireRole('admin'); $in = body(); $db = Database::connection();
    $db->prepare("INSERT INTO alat (id_kategori,kode_alat,barcode,nama_alat,stok,kondisi,keterangan) VALUES (:k,:kode,:bar,:nama,:stok,:kondisi,:ket)")
        ->execute([':k' => (int) ($in['id_kategori'] ?? 0), ':kode' => (string) ($in['kode_alat'] ?? ''), ':bar' => $in['barcode'] ?? null, ':nama' => (string) ($in['nama_alat'] ?? ''), ':stok' => (int) ($in['stok'] ?? 0), ':kondisi' => (string) ($in['kondisi'] ?? 'baik'), ':ket' => $in['keterangan'] ?? null]);
    json(['id_alat' => (int) $db->lastInsertId()], 201);
}, ['admin']);
$add('PATCH', '/api/alat/{id}', function (array $p): void {
    Auth::requireRole('admin'); $in = body(); $db = Database::connection();
    $sets = []; $args = [':a' => (int) $p['id']];
    foreach (['id_kategori','kode_alat','barcode','nama_alat','stok','kondisi','keterangan'] as $f) if (array_key_exists($f, $in)) { $sets[] = "$f=:$f"; $args[":$f"] = $in[$f]; }
    if ($sets) $db->prepare('UPDATE alat SET ' . implode(',', $sets) . ' WHERE id_alat=:a')->execute($args);
    json(['ok' => true]);
}, ['admin']);
$add('DELETE', '/api/alat/{id}', function (array $p): void { Auth::requireRole('admin'); Database::connection()->prepare('DELETE FROM alat WHERE id_alat=:a')->execute([':a' => (int) $p['id']]); json(['ok' => true]); }, ['admin']);
$add('GET', '/api/kategori', fn() => json(['data' => Database::connection()->query('SELECT * FROM kategori ORDER BY nama_kategori')->fetchAll()]), Auth::ROLES);
$add('POST', '/api/kategori', function (): void {
    Auth::requireRole('admin'); $in = body(); $db = Database::connection();
    $nama = trim((string) ($in['nama_kategori'] ?? ''));
    if ($nama === '') { json(['message' => 'Nama kategori wajib diisi.'], 422); return; }
    $db->prepare('INSERT INTO kategori (nama_kategori, deskripsi) VALUES (:nama, :desk)')
        ->execute([':nama' => $nama, ':desk' => ($in['deskripsi'] ?? null) !== null ? trim((string) $in['deskripsi']) : null]);
    json(['id_kategori' => (int) $db->lastInsertId()], 201);
}, ['admin']);
$add('PATCH', '/api/kategori/{id}', function (array $p): void {
    Auth::requireRole('admin'); $in = body(); $db = Database::connection();
    $sets = []; $args = [':id' => (int) $p['id']];
    if (array_key_exists('nama_kategori', $in)) { $nama = trim((string) $in['nama_kategori']); if ($nama === '') { json(['message' => 'Nama kategori wajib diisi.'], 422); return; } $sets[] = 'nama_kategori=:nama'; $args[':nama'] = $nama; }
    if (array_key_exists('deskripsi', $in)) { $sets[] = 'deskripsi=:desk'; $args[':desk'] = ($in['deskripsi'] ?? null) !== null ? trim((string) $in['deskripsi']) : null; }
    if ($sets) $db->prepare('UPDATE kategori SET ' . implode(',', $sets) . ' WHERE id_kategori=:id')->execute($args);
    json(['ok' => true]);
}, ['admin']);
$add('DELETE', '/api/kategori/{id}', function (array $p): void {
    Auth::requireRole('admin'); $db = Database::connection();
    try {
        $db->prepare('DELETE FROM kategori WHERE id_kategori=:id')->execute([':id' => (int) $p['id']]);
    } catch (\PDOException $e) {
        json(['message' => 'Kategori tidak bisa dihapus karena masih digunakan oleh alat.'], 409); return;
    }
    json(['ok' => true]);
}, ['admin']);

// --- users (admin) ---
$stripUser = function (array $u): array { unset($u['password']); return $u; };
$add('GET', '/api/users', function () use ($stripUser): void {
    $rows = Database::connection()->query('SELECT id_user, nama_lengkap, username, role, no_telp, status, created_at FROM users ORDER BY id_user DESC')->fetchAll();
    json(['data' => $rows]);
}, ['admin']);
$add('POST', '/api/users', function () use ($stripUser): void {
    Auth::requireRole('admin'); $in = body(); $db = Database::connection();
    $nama = trim((string) ($in['nama_lengkap'] ?? '')); $username = trim((string) ($in['username'] ?? '')); $password = (string) ($in['password'] ?? '');
    $role = (string) ($in['role'] ?? 'peminjam'); $status = (string) ($in['status'] ?? 'aktif');
    if ($nama === '' || $username === '' || $password === '') { json(['message' => 'Nama, username, dan password wajib diisi.'], 422); return; }
    if (!in_array($role, Auth::ROLES, true)) { json(['message' => 'Role tidak valid.'], 422); return; }
    if (!in_array($status, ['aktif', 'nonaktif'], true)) { json(['message' => 'Status tidak valid.'], 422); return; }
    try {
        $db->prepare('INSERT INTO users (nama_lengkap, username, password, role, no_telp, status) VALUES (:nama,:u,:p,:role,:telp,:st)')
            ->execute([':nama' => $nama, ':u' => $username, ':p' => Auth::hashPassword($password), ':role' => $role, ':telp' => ($in['no_telp'] ?? null) ?: null, ':st' => $status]);
    } catch (\PDOException $e) {
        json(['message' => 'Username sudah digunakan atau data tidak valid.'], 409); return;
    }
    $id = (int) $db->lastInsertId();
    $s = $db->prepare('SELECT id_user, nama_lengkap, username, role, no_telp, status, created_at FROM users WHERE id_user=:id'); $s->execute([':id' => $id]);
    json(['data' => $s->fetch()], 201);
}, ['admin']);
$add('PATCH', '/api/users/{id}', function (array $p): void {
    Auth::requireRole('admin'); $in = body(); $db = Database::connection(); $id = (int) $p['id'];
    $sets = []; $args = [':id' => $id];
    foreach (['nama_lengkap','username','no_telp'] as $f) if (array_key_exists($f, $in)) { $sets[] = "$f=:$f"; $args[":$f"] = trim((string) ($in[$f] ?? '')); }
    if (array_key_exists('role', $in)) { $role = (string) $in['role']; if (!in_array($role, Auth::ROLES, true)) { json(['message' => 'Role tidak valid.'], 422); return; } $sets[] = 'role=:role'; $args[':role'] = $role; }
    if (array_key_exists('status', $in)) { $st = (string) $in['status']; if (!in_array($st, ['aktif', 'nonaktif'], true)) { json(['message' => 'Status tidak valid.'], 422); return; } $sets[] = 'status=:st'; $args[':st'] = $st; }
    if (array_key_exists('password', $in) && (string) $in['password'] !== '') { $sets[] = 'password=:p'; $args[':p'] = Auth::hashPassword((string) $in['password']); }
    if ($sets) {
        try { $db->prepare('UPDATE users SET ' . implode(',', $sets) . ' WHERE id_user=:id')->execute($args); }
        catch (\PDOException $e) { json(['message' => 'Username sudah digunakan atau data tidak valid.'], 409); return; }
    }
    $s = $db->prepare('SELECT id_user, nama_lengkap, username, role, no_telp, status, created_at FROM users WHERE id_user=:id'); $s->execute([':id' => $id]);
    json(['data' => $s->fetch()]);
}, ['admin']);
$add('DELETE', '/api/users/{id}', function (array $p): void {
    Auth::requireRole('admin'); $id = (int) $p['id'];
    if ($id === Auth::id()) { json(['message' => 'Tidak bisa menghapus akun sendiri.'], 422); return; }
    try { Database::connection()->prepare('DELETE FROM users WHERE id_user=:id')->execute([':id' => $id]); }
    catch (\PDOException $e) { json(['message' => 'User tidak bisa dihapus karena masih terkait data peminjaman/pengembalian/log.'], 409); return; }
    json(['ok' => true]);
}, ['admin']);

// --- peminjaman ---
$svc = fn() => new Peminjaman(Database::connection());
$add('GET', '/api/peminjaman', function (): void {
    $db = Database::connection();
    $sql = "SELECT p.*, u.nama_lengkap AS peminjam, a.nama_alat, k.nama_kategori FROM peminjaman p JOIN users u ON u.id_user=p.id_user JOIN alat a ON a.id_alat=p.id_alat JOIN kategori k ON k.id_kategori=a.id_kategori";
    $args = [];
    if (Auth::role() === 'peminjam') { $sql .= ' WHERE p.id_user=:u'; $args[':u'] = Auth::id(); }
    $sql .= ' ORDER BY p.id_peminjaman DESC';
    $s = $db->prepare($sql); $s->execute($args); json(['data' => $s->fetchAll()]);
}, Auth::ROLES);
$add('GET', '/api/peminjaman/mine', function (): void { $s = Database::connection()->prepare('SELECT * FROM peminjaman WHERE id_user=:u ORDER BY id_peminjaman DESC'); $s->execute([':u' => Auth::id()]); json(['data' => $s->fetchAll()]); }, Auth::ROLES);
$add('GET', '/api/peminjaman/{id}', function (array $p): void {
    $s = Database::connection()->prepare("SELECT p.*, u.nama_lengkap AS peminjam, a.nama_alat, k.nama_kategori FROM peminjaman p JOIN users u ON u.id_user=p.id_user JOIN alat a ON a.id_alat=p.id_alat JOIN kategori k ON k.id_kategori=a.id_kategori WHERE p.id_peminjaman=:p");
    $s->execute([':p' => (int) $p['id']]); $row = $s->fetch();
    if (!$row) { json(['message' => 'Peminjaman tidak ditemukan.'], 404); return; }
    if (Auth::role() === 'peminjam' && (int) $row['id_user'] !== Auth::id()) { json(['message' => 'Akses ditolak.'], 403); return; }
    json($row);
}, Auth::ROLES);
$add('POST', '/api/peminjaman', function () use ($svc): void {
    $in = body();
    $id = $svc()->ajukan((int) (Auth::id() ?? 0), (int) ($in['id_alat'] ?? 0), (int) ($in['jumlah'] ?? 1), (string) ($in['tgl_pinjam'] ?? ''), (string) ($in['tgl_kembali_rencana'] ?? ''), isset($in['catatan']) ? (string) $in['catatan'] : null);
    json(['id_peminjaman' => $id, 'status' => 'menunggu'], 201);
}, Auth::ROLES);
$add('POST', '/api/peminjaman/{id}/setujui', function (array $p) use ($svc): void { $svc()->setujui((int) $p['id'], (int) Auth::id()); json(['ok' => true, 'status' => 'disetujui']); }, ['admin', 'petugas']);
$add('POST', '/api/peminjaman/{id}/tolak', function (array $p) use ($svc): void { $in = body(); $svc()->tolak((int) $p['id'], (int) Auth::id(), isset($in['catatan']) ? (string) $in['catatan'] : null); json(['ok' => true, 'status' => 'ditolak']); }, ['admin', 'petugas']);

// --- pengembalian ---
$add('GET', '/api/pengembalian', fn() => json(['data' => Database::connection()->query('SELECT * FROM pengembalian ORDER BY id_pengembalian DESC')->fetchAll()]), ['admin', 'petugas']);
$add('POST', '/api/pengembalian', function () use ($svc): void {
    $in = body();
    $r = $svc()->prosesPengembalian((int) ($in['id_peminjaman'] ?? 0), (int) Auth::id(), (string) ($in['tgl_kembali'] ?? date('Y-m-d')), (string) ($in['kondisi_kembali'] ?? 'baik'), isset($in['catatan']) ? (string) $in['catatan'] : null);
    json(['ok' => true, 'status' => 'dikembalikan'] + $r, 201);
}, ['admin', 'petugas']);

// --- log & laporan ---
$add('GET', '/api/log', fn() => json(['data' => Database::connection()->query('SELECT * FROM log_aktivitas ORDER BY waktu DESC LIMIT 200')->fetchAll()]), ['admin']);
$add('GET', '/api/laporan/peminjaman', fn() => json(['data' => Database::connection()->query('SELECT * FROM v_laporan_peminjaman ORDER BY id_peminjaman DESC')->fetchAll()]), ['admin', 'petugas']);
$add('GET', '/api/laporan/inventaris', fn() => json(['data' => Database::connection()->query('SELECT * FROM v_inventaris_alat')->fetchAll()]), ['admin', 'petugas']);

// ================= dispatch =================
try {
    foreach ($routes as [$m, $pattern, $handler, $roles]) {
        $params = [];
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        if ($m !== $method || !preg_match($regex, $path, $mm)) continue;
        foreach ($mm as $k => $v) if (is_string($k)) $params[$k] = $v;
        if ($roles !== null) { $user = Auth::requireAuth(); if (!in_array($user['role'] ?? '', $roles, true)) { json(['message' => 'Akses ditolak untuk role ini.'], 403); return; } }
        $handler($params);
        return;
    }
    json(['message' => 'Endpoint tidak ditemukan.'], 404);
} catch (\Throwable $e) {
    $code = $e->getCode();
    if (!is_int($code) || $code < 400 || $code >= 600) $code = 500;
    json(['message' => $e->getMessage() ?: 'Terjadi kesalahan pada server.'], $code);
}
