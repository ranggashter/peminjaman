<?php

declare(strict_types=1);

/**
 * API JSON untuk frontend React (SIMPAB).
 *
 * Backend tetap PHP native. Semua request masuk lewat file ini:
 *   GET/POST/PATCH/DELETE api.php?route=/...
 *
 * Session & role tetap diverifikasi di server. Mutasi wajib menyertakan
 * header X-CSRF-Token yang diperoleh dari /auth/me atau /auth/login.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/backup.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

/* ---------------------------------------------------------------- CORS (opsional) */
$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
$allowOrigin = (string) env('CORS_ALLOW_ORIGIN', '');
if ($origin !== '' && $allowOrigin !== '' && ($allowOrigin === '*' || $origin === $allowOrigin)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
}

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/* ---------------------------------------------------------------- util */
class ApiException extends RuntimeException
{
    public int $status;

    public function __construct(string $message, int $status = 400)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

function api_json(mixed $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_error(string $message, int $status = 400): never
{
    api_json(['message' => $message], $status);
}

function api_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}

function api_str(array $data, string $key, string $label, bool $required = true): string
{
    $value = trim((string) ($data[$key] ?? ''));
    if ($required && $value === '') {
        throw new ApiException($label . ' wajib diisi.', 422);
    }
    return $value;
}

function api_int(array $data, string $key, string $label, int $min = 0): int
{
    if (!array_key_exists($key, $data) || $data[$key] === '' || $data[$key] === null) {
        throw new ApiException($label . ' wajib diisi.', 422);
    }
    $value = (int) $data[$key];
    if ($value < $min) {
        throw new ApiException($label . ' tidak valid.', 422);
    }
    return $value;
}

function api_enum(string $value, array $allowed, string $label): string
{
    if (!in_array($value, $allowed, true)) {
        throw new ApiException($label . ' tidak valid.', 422);
    }
    return $value;
}

function api_user(): ?array
{
    return auth_user();
}

function api_require_login(): array
{
    $user = auth_user();
    if (!$user) {
        api_error('Silakan masuk terlebih dahulu.', 401);
    }
    return $user;
}

function api_require_role(string ...$roles): array
{
    $user = api_require_login();
    if (!in_array((string) ($user['role'] ?? ''), $roles, true)) {
        api_error('Anda tidak memiliki akses ke fitur ini.', 403);
    }
    return $user;
}

function api_require_csrf(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'GET') {
        return;
    }
    $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $session = (string) ($_SESSION['_csrf'] ?? '');
    if ($token === '' || $session === '' || !hash_equals($session, $token)) {
        api_error('Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.', 419);
    }
}

function api_public_user(array $user): array
{
    return [
        'id_user' => (int) $user['id_user'],
        'nama_lengkap' => (string) $user['nama_lengkap'],
        'username' => (string) $user['username'],
        'role' => (string) $user['role'],
        'no_telp' => $user['no_telp'] ?? null,
        'status' => (string) ($user['status'] ?? 'aktif'),
    ];
}

function api_handle_pdo(PDOException $e): never
{
    if ((string) $e->getCode() === '23000') {
        api_error('Data tidak bisa disimpan/dihapus: kode, barcode, atau username mungkin sudah dipakai, atau data masih terhubung ke tabel lain.', 409);
    }
    api_error('Kesalahan database: ' . $e->getMessage(), 500);
}

set_exception_handler(static function (Throwable $e): void {
    if ($e instanceof ApiException) {
        api_error($e->getMessage(), $e->status);
    }
    if ($e instanceof PDOException) {
        api_handle_pdo($e);
    }
    api_error($e->getMessage(), 500);
});

/* ---------------------------------------------------------------- route */
$route = (string) ($_GET['route'] ?? $_SERVER['PATH_INFO'] ?? '/');
$route = '/' . trim($route, '/');
if ($route === '/') {
    api_json(['ok' => true, 'app' => 'SIMPAB API', 'time' => date('c')]);
}

/* ---------------------------------------------------------------- auth */
if ($route === '/auth/login' && $method === 'POST') {
    $input = api_body();
    $username = trim((string) ($input['username'] ?? ''));
    $password = (string) ($input['password'] ?? '');

    if ($username === '' || $password === '') {
        api_error('Username dan kata sandi wajib diisi.', 422);
    }
    if (!login_user($username, $password)) {
        api_error('Username atau kata sandi salah, atau akun sedang nonaktif.', 401);
    }

    api_json([
        'user' => api_public_user(auth_user() ?? []),
        'csrf' => csrf_token(),
    ]);
}

if ($route === '/auth/logout' && $method === 'POST') {
    if (auth_user()) {
        api_require_csrf();
    }
    logout_user();
    api_json(['ok' => true]);
}

if ($route === '/auth/me' && $method === 'GET') {
    $user = auth_user();
    if (!$user) {
        api_json(['user' => null, 'csrf' => csrf_token()]);
    }
    api_json([
        'user' => api_public_user($user),
        'csrf' => csrf_token(),
    ]);
}

/* Semua endpoint di bawah ini wajib login. */
$user = api_require_login();
api_require_csrf();
$uid = (int) $user['id_user'];
$role = (string) $user['role'];

/* ---------------------------------------------------------------- dashboard */
if ($route === '/dashboard' || preg_match('#^/dashboard/(admin|petugas|peminjam)$#', $route)) {
    if ($method !== 'GET') {
        api_error('Metode tidak didukung.', 405);
    }

    $data = [
        'role' => $role,
        'name' => (string) $user['nama_lengkap'],
        'subtitle' => '',
        'kpis' => [],
        'rows' => [],
    ];

    if ($role === 'admin') {
        $data['subtitle'] = 'Pantau seluruh peminjaman, stok alat, dan produktivitas petugas.';
        $data['kpis'] = [
            ['Total Peminjaman', (string) db_val('SELECT COUNT(*) FROM peminjaman'), 'Seluruh pengajuan'],
            ['Menunggu', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE status='menunggu'"), 'Perlu diproses'],
            ['Disetujui', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE status='disetujui'"), 'Sedang dipinjam'],
            ['Total Alat', (string) db_val('SELECT COUNT(*) FROM alat'), 'Jenis barang terdaftar'],
        ];
        $data['qaPrimary'] = ['Kelola Alat', '/kelola-alat', 'add_circle'];
        $data['qaSecondary'] = ['Data Peminjaman', '/daftar-peminjaman', 'assignment'];
        $data['tableTitle'] = 'Peminjaman Terbaru';
        $data['seeAll'] = '/daftar-peminjaman';
        $data['rows'] = db_all(
            "SELECT p.id_peminjaman, u.nama_lengkap AS peminjam, a.nama_alat, p.jumlah,
                    p.tgl_pinjam, p.status
             FROM peminjaman p
             JOIN users u ON u.id_user = p.id_user
             JOIN alat a ON a.id_alat = p.id_alat
             ORDER BY p.id_peminjaman DESC LIMIT 8"
        );
        $data['petugas'] = db_all(
            "SELECT u.id_user, u.nama_lengkap,
                    SUM(CASE WHEN p.status='menunggu' THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN p.status='disetujui' THEN 1 ELSE 0 END) AS disetujui,
                    SUM(CASE WHEN p.status='ditolak' THEN 1 ELSE 0 END) AS ditolak,
                    SUM(CASE WHEN p.status='dikembalikan' THEN 1 ELSE 0 END) AS dikembalikan,
                    COUNT(p.id_peminjaman) AS total
             FROM users u
             LEFT JOIN peminjaman p ON p.id_petugas = u.id_user
             WHERE u.role = 'petugas'
             GROUP BY u.id_user, u.nama_lengkap
             ORDER BY u.nama_lengkap"
        );
        $data['stok'] = db_all(
            "SELECT a.nama_alat, k.nama_kategori, a.stok, a.kondisi,
                    COALESCE(SUM(CASE WHEN p.status='disetujui' THEN p.jumlah ELSE 0 END), 0) AS dipinjam
             FROM alat a
             JOIN kategori k ON k.id_kategori = a.id_kategori
             LEFT JOIN peminjaman p ON p.id_alat = a.id_alat
             GROUP BY a.id_alat, a.nama_alat, k.nama_kategori, a.stok, a.kondisi
             ORDER BY a.stok ASC, a.nama_alat ASC LIMIT 8"
        );
    } elseif ($role === 'petugas') {
        $data['subtitle'] = 'Tinjau pengajuan yang menunggu dan proses pengembalian barang.';
        $data['kpis'] = [
            ['Menunggu', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE status='menunggu'"), 'Perlu approval'],
            ['Disetujui Saya', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE id_petugas=:u AND status='disetujui'", [':u' => $uid]), 'Sedang aktif'],
            ['Dikembalikan', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE id_petugas=:u AND status='dikembalikan'", [':u' => $uid]), 'Sudah selesai'],
            ['Kembali Hari Ini', (string) db_val('SELECT COUNT(*) FROM pengembalian WHERE tgl_kembali = CURDATE()'), 'Dicatat hari ini'],
        ];
        $data['qaPrimary'] = ['Tinjau Pengajuan', '/daftar-peminjaman', 'assignment'];
        $data['qaSecondary'] = ['Pengembalian', '/pengembalian', 'undo'];
        $data['tableTitle'] = 'Menunggu Approval';
        $data['rows'] = db_all(
            "SELECT p.id_peminjaman, u.nama_lengkap AS peminjam, a.nama_alat, p.jumlah,
                    p.tgl_pinjam, p.status
             FROM peminjaman p
             JOIN users u ON u.id_user = p.id_user
             JOIN alat a ON a.id_alat = p.id_alat
             WHERE p.status = 'menunggu'
             ORDER BY p.tgl_pengajuan ASC LIMIT 8"
        );
        $chart = db_one(
            "SELECT SUM(CASE WHEN status='menunggu' THEN 1 ELSE 0 END) AS menunggu,
                    SUM(CASE WHEN status='disetujui' THEN 1 ELSE 0 END) AS disetujui,
                    SUM(CASE WHEN status='ditolak' THEN 1 ELSE 0 END) AS ditolak,
                    SUM(CASE WHEN status='dikembalikan' THEN 1 ELSE 0 END) AS dikembalikan
             FROM peminjaman"
        ) ?: [];
        $data['chart'] = [
            ['Menunggu', (int) ($chart['menunggu'] ?? 0)],
            ['Disetujui', (int) ($chart['disetujui'] ?? 0)],
            ['Ditolak', (int) ($chart['ditolak'] ?? 0)],
            ['Dikembalikan', (int) ($chart['dikembalikan'] ?? 0)],
        ];
    } else {
        $data['subtitle'] = 'Ajukan peminjaman baru dan pantau status serta jatuh tempo barang Anda.';
        $data['kpis'] = [
            ['Peminjaman Aktif', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE id_user=:u AND status IN ('menunggu','disetujui')", [':u' => $uid]), 'Menunggu + disetujui'],
            ['Menunggu', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE id_user=:u AND status='menunggu'", [':u' => $uid]), 'Belum diproses'],
            ['Jatuh Tempo', (string) db_val("SELECT COUNT(*) FROM peminjaman WHERE id_user=:u AND status='disetujui' AND tgl_kembali_rencana < CURDATE()", [':u' => $uid]), 'Perlu dikembalikan'],
            ['Total Denda', 'Rp ' . number_format((float) db_val("SELECT COALESCE(SUM(pg.denda),0) FROM pengembalian pg JOIN peminjaman p ON p.id_peminjaman=pg.id_peminjaman WHERE p.id_user=:u", [':u' => $uid]), 0, ',', '.'), 'Akumulasi denda'],
        ];
        $data['qaPrimary'] = ['Ajukan Peminjaman', '/ajukan-peminjaman', 'add_circle'];
        $data['qaSecondary'] = ['Inventaris Alat', '/inventaris-alat', 'inventory_2'];
        $data['tableTitle'] = 'Peminjaman Aktif Saya';
        $data['rows'] = db_all(
            "SELECT p.id_peminjaman, a.nama_alat, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, p.status,
                    GREATEST(0, DATEDIFF(CURDATE(), p.tgl_kembali_rencana)) AS hari_telat
             FROM peminjaman p JOIN alat a ON a.id_alat = p.id_alat
             WHERE p.id_user=:u AND p.status IN ('menunggu','disetujui')
             ORDER BY p.tgl_kembali_rencana ASC",
            [':u' => $uid]
        );
        $data['riwayat'] = db_all(
            "SELECT p.id_peminjaman, a.nama_alat, p.tgl_pinjam, p.tgl_kembali_rencana, p.status,
                    COALESCE(pg.denda,0) AS denda
             FROM peminjaman p
             JOIN alat a ON a.id_alat = p.id_alat
             LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
             WHERE p.id_user=:u ORDER BY p.id_peminjaman DESC LIMIT 8",
            [':u' => $uid]
        );
    }

    api_json($data);
}

/* ---------------------------------------------------------------- scan barcode */
if ($route === '/scan' && $method === 'GET') {
    $code = trim((string) ($_GET['code'] ?? ''));
    if ($code === '') {
        api_error('Kode barcode wajib diisi.', 422);
    }
    $result = lookup_barcode_scan($code);
    if (!$result) {
        api_error('Barcode "' . $code . '" tidak ditemukan.', 404);
    }
    api_json($result);
}

/* ---------------------------------------------------------------- alat */
if ($route === '/alat' && $method === 'GET') {
    $rows = db_all(
        "SELECT a.id_alat, a.id_kategori, a.kode_alat, a.barcode, a.nama_alat, k.nama_kategori,
                a.stok, a.kondisi, a.keterangan,
                COALESCE(SUM(CASE WHEN p.status='disetujui' THEN p.jumlah ELSE 0 END), 0) AS sedang_dipinjam
         FROM alat a
         JOIN kategori k ON k.id_kategori = a.id_kategori
         LEFT JOIN peminjaman p ON p.id_alat = a.id_alat
         GROUP BY a.id_alat, a.id_kategori, a.kode_alat, a.barcode, a.nama_alat,
                  k.nama_kategori, a.stok, a.kondisi, a.keterangan
         ORDER BY a.nama_alat"
    );

    $unitsGrouped = alat_units_grouped();
    $needsSync = false;
    foreach ($rows as $r) {
        $expected = (int) $r['stok'] + (int) $r['sedang_dipinjam'];
        $aktifCount = count(array_filter(
            $unitsGrouped[(int) $r['id_alat']] ?? [],
            static fn(array $u): bool => $u['status'] !== 'rusak'
        ));
        if ($aktifCount !== $expected) {
            $needsSync = true;
            break;
        }
    }
    if ($needsSync) {
        sync_alat_units();
        $unitsGrouped = alat_units_grouped();
    }

    foreach ($rows as &$r) {
        $r['units'] = $unitsGrouped[(int) $r['id_alat']] ?? [];
    }
    unset($r);

    api_json($rows);
}

if ($route === '/alat' && $method === 'POST') {
    api_require_role('admin');
    $input = api_body();

    $idKategori = api_int($input, 'id_kategori', 'Kategori', 1);
    $kode = api_str($input, 'kode_alat', 'Kode alat');
    $nama = api_str($input, 'nama_alat', 'Nama alat');
    $barcode = trim((string) ($input['barcode'] ?? ''));
    $stok = api_int($input, 'stok', 'Stok', 0);
    $kondisi = api_enum(trim((string) ($input['kondisi'] ?? 'baik')), ['baik', 'rusak ringan', 'rusak berat'], 'Kondisi');
    $keterangan = trim((string) ($input['keterangan'] ?? ''));

    db_exec(
        'INSERT INTO alat (id_kategori, kode_alat, barcode, nama_alat, stok, kondisi, keterangan)
         VALUES (:id_kategori, :kode_alat, :barcode, :nama_alat, :stok, :kondisi, :keterangan)',
        [
            ':id_kategori' => $idKategori,
            ':kode_alat' => $kode,
            ':barcode' => $barcode !== '' ? $barcode : null,
            ':nama_alat' => $nama,
            ':stok' => $stok,
            ':kondisi' => $kondisi,
            ':keterangan' => $keterangan !== '' ? $keterangan : null,
        ]
    );
    $newId = (int) db()->lastInsertId();
    sync_alat_units($newId);

    api_json(['ok' => true, 'id_alat' => $newId], 201);
}

if (preg_match('#^/alat/(\d+)/units$#', $route, $m) && $method === 'POST') {
    api_require_role('admin');
    $idAlat = (int) $m[1];
    $alat = db_one('SELECT * FROM alat WHERE id_alat=:id', [':id' => $idAlat]);
    if (!$alat) {
        api_error('Alat tidak ditemukan.', 404);
    }

    $input = api_body();
    $kodeUnit = strtoupper(trim((string) ($input['kode_unit'] ?? '')));
    $kondisi = api_enum(trim((string) ($input['kondisi'] ?? 'baik')), ['baik', 'rusak ringan', 'rusak berat'], 'Kondisi');
    $status = api_enum(trim((string) ($input['status'] ?? 'tersedia')), ['tersedia', 'rusak'], 'Status unit');
    $catatan = trim((string) ($input['catatan'] ?? ''));

    $maxNum = (int) db_val('SELECT COALESCE(MAX(nomor_unit), 0) FROM alat_unit WHERE id_alat=:id', [':id' => $idAlat]);
    $nextNum = $maxNum + 1;
    if ($kodeUnit === '') {
        $base = alat_unit_base_code($alat);
        $kodeUnit = alat_unit_code($base, $nextNum);
        while (db_val('SELECT id_unit FROM alat_unit WHERE UPPER(kode_unit)=:k', [':k' => $kodeUnit]) !== null) {
            $nextNum++;
            $kodeUnit = alat_unit_code($base, $nextNum);
        }
    }

    db_exec(
        'INSERT INTO alat_unit (id_alat, kode_unit, nomor_unit, status, kondisi, catatan)
         VALUES (:aid, :kode, :num, :status, :kondisi, :catatan)',
        [
            ':aid' => $idAlat,
            ':kode' => $kodeUnit,
            ':num' => $nextNum,
            ':status' => $status,
            ':kondisi' => $kondisi,
            ':catatan' => $catatan !== '' ? $catatan : null,
        ]
    );
    $idUnit = (int) db()->lastInsertId();
    $stokBaru = recalc_alat_stok($idAlat);

    api_json(['ok' => true, 'id_unit' => $idUnit, 'kode_unit' => $kodeUnit, 'stok' => $stokBaru], 201);
}

if (preg_match('#^/alat/units/(\d+)$#', $route, $m)) {
    api_require_role('admin');
    $idUnit = (int) $m[1];
    $unit = db_one('SELECT * FROM alat_unit WHERE id_unit=:u', [':u' => $idUnit]);
    if (!$unit) {
        api_error('Unit tidak ditemukan.', 404);
    }
    $idAlat = (int) $unit['id_alat'];

    if ($method === 'PATCH') {
        $input = api_body();
        $kodeUnit = strtoupper(api_str($input, 'kode_unit', 'Kode unit'));
        $kondisi = api_enum(trim((string) ($input['kondisi'] ?? $unit['kondisi'])), ['baik', 'rusak ringan', 'rusak berat'], 'Kondisi');
        $statusReq = trim((string) ($input['status'] ?? $unit['status']));
        $catatan = trim((string) ($input['catatan'] ?? ''));

        if ($unit['status'] === 'dipinjam' && $statusReq !== 'dipinjam') {
            throw new ApiException('Unit sedang dipinjam; selesaikan pengembalian terlebih dahulu sebelum mengubah status.', 422);
        }
        $status = $unit['status'] === 'dipinjam'
            ? 'dipinjam'
            : api_enum($statusReq, ['tersedia', 'rusak'], 'Status unit');

        db_exec(
            'UPDATE alat_unit SET kode_unit=:kode, status=:status, kondisi=:kondisi, catatan=:catatan WHERE id_unit=:uid',
            [
                ':kode' => $kodeUnit,
                ':status' => $status,
                ':kondisi' => $kondisi,
                ':catatan' => $catatan !== '' ? $catatan : null,
                ':uid' => $idUnit,
            ]
        );
        $stokBaru = recalc_alat_stok($idAlat);
        api_json(['ok' => true, 'stok' => $stokBaru]);
    }

    if ($method === 'DELETE') {
        if ($unit['status'] === 'dipinjam') {
            throw new ApiException('Unit sedang dipinjam dan tidak dapat dihapus.', 422);
        }
        db_exec('DELETE FROM alat_unit WHERE id_unit=:uid', [':uid' => $idUnit]);
        $stokBaru = recalc_alat_stok($idAlat);
        api_json(['ok' => true, 'stok' => $stokBaru]);
    }

    api_error('Metode tidak didukung.', 405);
}

if (preg_match('#^/alat/(\d+)$#', $route, $m)) {
    api_require_role('admin');
    $id = (int) $m[1];

    if ($method === 'PATCH') {
        $input = api_body();
        $existing = db_one('SELECT kode_alat, barcode FROM alat WHERE id_alat=:id', [':id' => $id]);
        $idKategori = api_int($input, 'id_kategori', 'Kategori', 1);
        $kode = api_str($input, 'kode_alat', 'Kode alat');
        $nama = api_str($input, 'nama_alat', 'Nama alat');
        $barcode = trim((string) ($input['barcode'] ?? ''));
        $stok = api_int($input, 'stok', 'Stok', 0);
        $kondisi = api_enum(trim((string) ($input['kondisi'] ?? 'baik')), ['baik', 'rusak ringan', 'rusak berat'], 'Kondisi');
        $keterangan = trim((string) ($input['keterangan'] ?? ''));

        $prefixChanged = $existing && (
            strtoupper((string) $existing['kode_alat']) !== strtoupper($kode) ||
            strtoupper((string) ($existing['barcode'] ?? '')) !== strtoupper($barcode)
        );

        db_exec(
            'UPDATE alat SET id_kategori=:id_kategori, kode_alat=:kode_alat, barcode=:barcode,
             nama_alat=:nama_alat, stok=:stok, kondisi=:kondisi, keterangan=:keterangan
             WHERE id_alat=:id',
            [
                ':id_kategori' => $idKategori,
                ':kode_alat' => $kode,
                ':barcode' => $barcode !== '' ? $barcode : null,
                ':nama_alat' => $nama,
                ':stok' => $stok,
                ':kondisi' => $kondisi,
                ':keterangan' => $keterangan !== '' ? $keterangan : null,
                ':id' => $id,
            ]
        );
        sync_alat_units($id, $prefixChanged);
        api_json(['ok' => true]);
    }

    if ($method === 'DELETE') {
        db_exec('DELETE FROM alat WHERE id_alat=:id', [':id' => $id]);
        api_json(['ok' => true]);
    }

    api_error('Metode tidak didukung.', 405);
}

/* ---------------------------------------------------------------- kategori */
if ($route === '/kategori' && $method === 'GET') {
    api_json(db_all('SELECT * FROM kategori ORDER BY nama_kategori'));
}

if ($route === '/kategori' && $method === 'POST') {
    api_require_role('admin');
    $input = api_body();
    $nama = api_str($input, 'nama_kategori', 'Nama kategori');
    $deskripsi = trim((string) ($input['deskripsi'] ?? ''));

    db_exec(
        'INSERT INTO kategori (nama_kategori, deskripsi) VALUES (:nama, :deskripsi)',
        [':nama' => $nama, ':deskripsi' => $deskripsi !== '' ? $deskripsi : null]
    );
    api_json(['ok' => true, 'id_kategori' => (int) db()->lastInsertId()], 201);
}

if (preg_match('#^/kategori/(\d+)$#', $route, $m)) {
    api_require_role('admin');
    $id = (int) $m[1];

    if ($method === 'PATCH') {
        $input = api_body();
        $nama = api_str($input, 'nama_kategori', 'Nama kategori');
        $deskripsi = trim((string) ($input['deskripsi'] ?? ''));
        db_exec(
            'UPDATE kategori SET nama_kategori=:nama, deskripsi=:deskripsi WHERE id_kategori=:id',
            [':nama' => $nama, ':deskripsi' => $deskripsi !== '' ? $deskripsi : null, ':id' => $id]
        );
        api_json(['ok' => true]);
    }

    if ($method === 'DELETE') {
        db_exec('DELETE FROM kategori WHERE id_kategori=:id', [':id' => $id]);
        api_json(['ok' => true]);
    }

    api_error('Metode tidak didukung.', 405);
}

/* ---------------------------------------------------------------- peminjaman */
if ($route === '/peminjaman' && $method === 'GET') {
    $allowedStatus = ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'];
    $statusFilter = trim((string) ($_GET['status'] ?? ''));

    $sql = "SELECT p.*, u.nama_lengkap AS peminjam, a.nama_alat, a.kode_alat, k.nama_kategori
            FROM peminjaman p
            JOIN users u ON u.id_user = p.id_user
            JOIN alat a ON a.id_alat = p.id_alat
            JOIN kategori k ON k.id_kategori = a.id_kategori";
    $where = [];
    $params = [];

    if ($role === 'peminjam') {
        $where[] = 'p.id_user = :u';
        $params[':u'] = $uid;
    }
    if (in_array($statusFilter, $allowedStatus, true)) {
        $where[] = 'p.status = :status';
        $params[':status'] = $statusFilter;
    }
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY p.id_peminjaman DESC';

    $rows = db_all($sql, $params);
    $unitMap = peminjaman_units_map(array_column($rows, 'id_peminjaman'));
    foreach ($rows as &$row) {
        $row['units'] = $unitMap[(int) $row['id_peminjaman']] ?? [];
    }
    unset($row);

    api_json($rows);
}

if ($route === '/peminjaman' && $method === 'POST') {
    $input = api_body();

    $idAlat = api_int($input, 'id_alat', 'Alat', 1);
    $unitIds = array_values(array_unique(array_filter(
        array_map('intval', is_array($input['unit_ids'] ?? null) ? $input['unit_ids'] : []),
        static fn(int $v): bool => $v > 0
    )));
    $jumlah = $unitIds !== [] ? count($unitIds) : api_int($input, 'jumlah', 'Jumlah', 1);
    $tglPinjam = api_str($input, 'tgl_pinjam', 'Tanggal pinjam');
    $tglKembali = api_str($input, 'tgl_kembali_rencana', 'Rencana kembali');
    $catatan = trim((string) ($input['catatan'] ?? ''));

    if (strtotime($tglPinjam) === false || strtotime($tglKembali) === false) {
        throw new ApiException('Tanggal tidak valid.', 422);
    }
    if (strtotime($tglKembali) < strtotime($tglPinjam)) {
        throw new ApiException('Tanggal rencana kembali tidak boleh sebelum tanggal pinjam.', 422);
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $aktif = (int) db_val(
            "SELECT COUNT(*) FROM peminjaman WHERE id_user=:u AND status IN ('menunggu','disetujui')",
            [':u' => $uid]
        );
        if ($aktif >= 3) {
            throw new ApiException('Kuota penuh: maksimal 3 peminjaman aktif per peminjam.', 422);
        }
        if (!db_one('SELECT id_alat FROM alat WHERE id_alat=:a', [':a' => $idAlat])) {
            throw new ApiException('Alat tidak ditemukan.', 404);
        }

        if ($unitIds !== []) {
            $in = implode(',', $unitIds);
            $matched = db_all(
                "SELECT id_unit, kode_unit, status FROM alat_unit WHERE id_alat=:a AND id_unit IN ($in)",
                [':a' => $idAlat]
            );
            if (count($matched) !== count($unitIds)) {
                throw new ApiException('Sebagian unit yang dipilih tidak cocok dengan alat ini.', 422);
            }
            foreach ($matched as $u) {
                if ($u['status'] !== 'tersedia') {
                    throw new ApiException('Unit ' . $u['kode_unit'] . ' sedang tidak tersedia (' . $u['status'] . ').', 422);
                }
            }
        }

        db_exec(
            "INSERT INTO peminjaman (id_user, id_alat, jumlah, tgl_pinjam, tgl_kembali_rencana, status, catatan)
             VALUES (:u, :a, :j, :tp, :tk, 'menunggu', :c)",
            [
                ':u' => $uid,
                ':a' => $idAlat,
                ':j' => $jumlah,
                ':tp' => $tglPinjam,
                ':tk' => $tglKembali,
                ':c' => $catatan !== '' ? $catatan : null,
            ]
        );
        $id = (int) $pdo->lastInsertId();
        foreach ($unitIds as $unitId) {
            db_exec('INSERT INTO peminjaman_unit (id_peminjaman, id_unit) VALUES (:p, :u)', [':p' => $id, ':u' => $unitId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    api_json(['ok' => true, 'id_peminjaman' => $id], 201);
}

if (preg_match('#^/peminjaman/(\d+)$#', $route, $m) && $method === 'GET') {
    $id = (int) $m[1];
    $detail = db_one(
        "SELECT p.*, u.nama_lengkap AS peminjam, a.nama_alat, a.kode_alat, k.nama_kategori
         FROM peminjaman p
         JOIN users u ON u.id_user = p.id_user
         JOIN alat a ON a.id_alat = p.id_alat
         JOIN kategori k ON k.id_kategori = a.id_kategori
         WHERE p.id_peminjaman = :p",
        [':p' => $id]
    );
    if (!$detail) {
        api_error('Data peminjaman tidak ditemukan.', 404);
    }
    if ($role === 'peminjam' && (int) $detail['id_user'] !== $uid) {
        api_error('Anda hanya dapat melihat peminjaman milik sendiri.', 403);
    }
    $unitMap = peminjaman_units_map([$id]);
    $detail['units'] = $unitMap[$id] ?? [];
    api_json($detail);
}

if (preg_match('#^/peminjaman/(\d+)/(setujui|tolak)$#', $route, $m) && $method === 'POST') {
    api_require_role('admin', 'petugas');
    $idPeminjaman = (int) $m[1];
    $action = $m[2];
    $input = api_body();

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $peminjaman = db_one(
            'SELECT id_alat, jumlah, status FROM peminjaman WHERE id_peminjaman=:p FOR UPDATE',
            [':p' => $idPeminjaman]
        );
        if (!$peminjaman) {
            throw new ApiException('Peminjaman tidak ditemukan.', 404);
        }
        if ($peminjaman['status'] !== 'menunggu') {
            throw new ApiException('Hanya pengajuan berstatus Menunggu yang bisa diproses.', 422);
        }

        if ($action === 'setujui') {
            $stok = db_val('SELECT stok FROM alat WHERE id_alat=:a FOR UPDATE', [':a' => (int) $peminjaman['id_alat']]);
            if ($stok === null) {
                throw new ApiException('Alat tidak ditemukan.', 404);
            }
            if ((int) $stok < (int) $peminjaman['jumlah']) {
                throw new ApiException('Stok tidak cukup untuk menyetujui pengajuan ini.', 422);
            }
            $preferredUnitIds = array_values(array_unique(array_filter(
                array_map('intval', is_array($input['unit_ids'] ?? null) ? $input['unit_ids'] : []),
                static fn(int $v): bool => $v > 0
            )));
            db_exec(
                'UPDATE alat SET stok = stok - :j WHERE id_alat=:a',
                [':j' => (int) $peminjaman['jumlah'], ':a' => (int) $peminjaman['id_alat']]
            );
            db_exec(
                "UPDATE peminjaman SET status='disetujui', id_petugas=:pt WHERE id_peminjaman=:p",
                [':pt' => $uid, ':p' => $idPeminjaman]
            );
            allocate_units_for_peminjaman($idPeminjaman, (int) $peminjaman['id_alat'], (int) $peminjaman['jumlah'], $preferredUnitIds);
        } else {
            $catatan = trim((string) ($input['catatan'] ?? ''));
            db_exec(
                "UPDATE peminjaman SET status='ditolak', id_petugas=:pt, catatan=:c
                 WHERE id_peminjaman=:p AND status='menunggu'",
                [':pt' => $uid, ':c' => $catatan !== '' ? $catatan : null, ':p' => $idPeminjaman]
            );
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    api_json(['ok' => true]);
}

/* ---------------------------------------------------------------- pengembalian */
if ($route === '/pengembalian' && $method === 'GET') {
    api_require_role('admin', 'petugas');
    $approved = db_all(
        "SELECT p.id_peminjaman, p.id_alat, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana,
                u.nama_lengkap AS peminjam, a.nama_alat, a.kode_alat
         FROM peminjaman p
         JOIN users u ON u.id_user = p.id_user
         JOIN alat a ON a.id_alat = p.id_alat
         WHERE p.status = 'disetujui'
         ORDER BY p.tgl_kembali_rencana ASC, p.id_peminjaman ASC"
    );
    $unitMap = peminjaman_units_map(array_column($approved, 'id_peminjaman'));
    foreach ($approved as &$row) {
        $row['units'] = $unitMap[(int) $row['id_peminjaman']] ?? [];
    }
    unset($row);

    $riwayat = db_all(
        'SELECT pg.*, u.nama_lengkap AS peminjam, a.nama_alat, p.jumlah, pt.nama_lengkap AS petugas
         FROM pengembalian pg
         JOIN peminjaman p ON p.id_peminjaman = pg.id_peminjaman
         JOIN users u ON u.id_user = p.id_user
         LEFT JOIN users pt ON pt.id_user = pg.id_petugas
         JOIN alat a ON a.id_alat = p.id_alat
         ORDER BY pg.tgl_kembali DESC, pg.id_pengembalian DESC
         LIMIT 100'
    );
    $riwayatUnitMap = peminjaman_units_map(array_column($riwayat, 'id_peminjaman'));
    foreach ($riwayat as &$row) {
        $row['units'] = $riwayatUnitMap[(int) $row['id_peminjaman']] ?? [];
    }
    unset($row);

    api_json(['approved' => $approved, 'riwayat' => $riwayat]);
}

if ($route === '/pengembalian' && $method === 'POST') {
    api_require_role('admin', 'petugas');
    $input = api_body();

    $idPeminjaman = api_int($input, 'id_peminjaman', 'Peminjaman', 1);
    $tglKembali = api_str($input, 'tgl_kembali', 'Tanggal kembali');
    $kondisi = api_enum(trim((string) ($input['kondisi_kembali'] ?? 'baik')), ['baik', 'rusak ringan', 'rusak berat'], 'Kondisi kembali');
    $catatan = trim((string) ($input['catatan'] ?? ''));

    if (strtotime($tglKembali) === false) {
        throw new ApiException('Tanggal kembali tidak valid.', 422);
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $peminjaman = db_one(
            'SELECT id_alat, jumlah, tgl_kembali_rencana, status
             FROM peminjaman WHERE id_peminjaman=:p FOR UPDATE',
            [':p' => $idPeminjaman]
        );
        if (!$peminjaman) {
            throw new ApiException('Peminjaman tidak ditemukan.', 404);
        }
        if ($peminjaman['status'] !== 'disetujui') {
            throw new ApiException('Hanya peminjaman berstatus Disetujui yang bisa diproses pengembaliannya.', 422);
        }
        if ((int) db_val('SELECT COUNT(*) FROM pengembalian WHERE id_peminjaman=:p', [':p' => $idPeminjaman]) > 0) {
            throw new ApiException('Peminjaman ini sudah pernah dikembalikan.', 422);
        }

        $hariTerlambat = max(
            0,
            (int) floor((strtotime($tglKembali) - strtotime((string) $peminjaman['tgl_kembali_rencana'])) / 86400)
        );
        $denda = $hariTerlambat * (int) $peminjaman['jumlah'] * 2000;

        $stokSebelum = db_val('SELECT stok FROM alat WHERE id_alat=:a FOR UPDATE', [':a' => (int) $peminjaman['id_alat']]);
        if ($stokSebelum === null) {
            throw new ApiException('Alat tidak ditemukan.', 404);
        }

        db_exec(
            'INSERT INTO pengembalian (id_peminjaman, id_petugas, tgl_kembali, kondisi_kembali, hari_terlambat, denda, catatan)
             VALUES (:p, :pt, :tk, :k, :h, :d, :c)',
            [
                ':p' => $idPeminjaman,
                ':pt' => $uid,
                ':tk' => $tglKembali,
                ':k' => $kondisi,
                ':h' => $hariTerlambat,
                ':d' => $denda,
                ':c' => $catatan !== '' ? $catatan : null,
            ]
        );

        // Trigger trg_pengembalian_ai (jika ada) menambah stok & mengubah status.
        $statusSetelah = (string) db_val('SELECT status FROM peminjaman WHERE id_peminjaman=:p', [':p' => $idPeminjaman]);
        if ($statusSetelah !== 'dikembalikan') {
            db_exec("UPDATE peminjaman SET status='dikembalikan' WHERE id_peminjaman=:p", [':p' => $idPeminjaman]);
        }

        $stokSetelah = (int) db_val('SELECT stok FROM alat WHERE id_alat=:a', [':a' => (int) $peminjaman['id_alat']]);
        if ($stokSetelah === (int) $stokSebelum) {
            db_exec(
                'UPDATE alat SET stok = stok + :j WHERE id_alat=:a',
                [':j' => (int) $peminjaman['jumlah'], ':a' => (int) $peminjaman['id_alat']]
            );
        }
        release_units_for_peminjaman($idPeminjaman, (int) $peminjaman['id_alat'], (int) $peminjaman['jumlah'], $kondisi);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    api_json([
        'ok' => true,
        'hari_terlambat' => $hariTerlambat,
        'denda' => $denda,
        'message' => $denda > 0
            ? 'Pengembalian dicatat. Denda keterlambatan: Rp ' . number_format((float) $denda, 0, ',', '.') . '.'
            : 'Pengembalian dicatat. Tidak ada denda keterlambatan.',
    ]);
}

/* ---------------------------------------------------------------- users (admin) */
if ($route === '/users' && $method === 'GET') {
    api_require_role('admin');
    api_json(db_all(
        'SELECT id_user, nama_lengkap, username, role, no_telp, status, created_at
         FROM users ORDER BY nama_lengkap'
    ));
}

if ($route === '/users' && $method === 'POST') {
    api_require_role('admin');
    $input = api_body();

    $nama = api_str($input, 'nama_lengkap', 'Nama lengkap');
    $username = api_str($input, 'username', 'Username');
    $password = (string) ($input['password'] ?? '');
    $roleBaru = api_enum(trim((string) ($input['role'] ?? 'peminjam')), ['admin', 'petugas', 'peminjam'], 'Role');
    $status = api_enum(trim((string) ($input['status'] ?? 'aktif')), ['aktif', 'nonaktif'], 'Status');
    $noTelp = trim((string) ($input['no_telp'] ?? ''));

    if (strlen($password) < 6) {
        throw new ApiException('Kata sandi minimal 6 karakter.', 422);
    }

    db_exec(
        'INSERT INTO users (nama_lengkap, username, password, role, no_telp, status)
         VALUES (:nama, :username, :password, :role, :no_telp, :status)',
        [
            ':nama' => $nama,
            ':username' => $username,
            ':password' => hash_password($password),
            ':role' => $roleBaru,
            ':no_telp' => $noTelp !== '' ? $noTelp : null,
            ':status' => $status,
        ]
    );

    api_json(['ok' => true, 'id_user' => (int) db()->lastInsertId()], 201);
}

if (preg_match('#^/users/(\d+)$#', $route, $m)) {
    api_require_role('admin');
    $id = (int) $m[1];

    if ($method === 'PATCH') {
        $input = api_body();
        $existing = db_one('SELECT * FROM users WHERE id_user=:id', [':id' => $id]);
        if (!$existing) {
            api_error('Pengguna tidak ditemukan.', 404);
        }

        $nama = api_str($input, 'nama_lengkap', 'Nama lengkap');
        $username = api_str($input, 'username', 'Username');
        $roleBaru = api_enum(trim((string) ($input['role'] ?? 'peminjam')), ['admin', 'petugas', 'peminjam'], 'Role');
        $status = api_enum(trim((string) ($input['status'] ?? 'aktif')), ['aktif', 'nonaktif'], 'Status');
        $noTelp = trim((string) ($input['no_telp'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        $sql = 'UPDATE users SET nama_lengkap=:nama, username=:username, role=:role, no_telp=:no_telp, status=:status';
        $params = [
            ':nama' => $nama,
            ':username' => $username,
            ':role' => $roleBaru,
            ':no_telp' => $noTelp !== '' ? $noTelp : null,
            ':status' => $status,
            ':id' => $id,
        ];

        if ($password !== '') {
            if (strlen($password) < 6) {
                throw new ApiException('Kata sandi minimal 6 karakter.', 422);
            }
            $sql .= ', password=:password';
            $params[':password'] = hash_password($password);
        }
        $sql .= ' WHERE id_user=:id';

        db_exec($sql, $params);

        // Perbarui session bila admin mengedit akunnya sendiri.
        if ($id === $uid) {
            $fresh = db_one('SELECT id_user, nama_lengkap, username, role, no_telp, status FROM users WHERE id_user=:id', [':id' => $id]);
            if ($fresh) {
                $_SESSION['simpab_user'] = $fresh;
            }
        }

        api_json(['ok' => true]);
    }

    if ($method === 'DELETE') {
        if ($id === $uid) {
            throw new ApiException('Anda tidak bisa menghapus akun sendiri.', 422);
        }
        $target = db_one('SELECT role FROM users WHERE id_user=:id', [':id' => $id]);
        if (!$target) {
            api_error('Pengguna tidak ditemukan.', 404);
        }
        if ($target['role'] === 'admin' && (int) db_val("SELECT COUNT(*) FROM users WHERE role='admin'") <= 1) {
            throw new ApiException('Tidak bisa menghapus admin terakhir.', 422);
        }
        db_exec('DELETE FROM users WHERE id_user=:id', [':id' => $id]);
        api_json(['ok' => true]);
    }

    api_error('Metode tidak didukung.', 405);
}

/* ---------------------------------------------------------------- log */
if ($route === '/log' && $method === 'GET') {
    api_require_role('admin');
    api_json(db_all(
        'SELECT l.id_log, l.aktivitas, l.keterangan, l.waktu, u.nama_lengkap
         FROM log_aktivitas l
         LEFT JOIN users u ON u.id_user = l.id_user
         ORDER BY l.waktu DESC, l.id_log DESC
         LIMIT 200'
    ));
}

/* ---------------------------------------------------------------- laporan */
if ($route === '/laporan/peminjaman' && $method === 'GET') {
    api_require_role('admin');
    $from = trim((string) ($_GET['from'] ?? ''));
    $to = trim((string) ($_GET['to'] ?? ''));

    $where = [];
    $params = [];
    if ($from !== '' && strtotime($from) !== false) {
        $where[] = 'tgl_pinjam >= :from';
        $params[':from'] = $from;
    }
    if ($to !== '' && strtotime($to) !== false) {
        $where[] = 'tgl_pinjam <= :to';
        $params[':to'] = $to;
    }

    $sql = 'SELECT * FROM v_laporan_peminjaman';
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY id_peminjaman DESC';

    $rows = db_all($sql, $params);

    $summary = [
        'total' => count($rows),
        'menunggu' => 0,
        'disetujui' => 0,
        'ditolak' => 0,
        'dikembalikan' => 0,
        'denda' => 0.0,
    ];
    foreach ($rows as $row) {
        $status = (string) $row['status'];
        if (isset($summary[$status])) {
            $summary[$status]++;
        }
        $summary['denda'] += (float) $row['denda'];
    }

    api_json(['summary' => $summary, 'rows' => $rows]);
}

/* ---------------------------------------------------------------- backup */
if ($route === '/backup/download' && $method === 'GET') {
    api_require_role('admin');
    $sql = dump_database(db());
    $filename = 'backup-simpab-' . date('Ymd-His') . '.sql';

    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($sql));
    echo $sql;
    exit;
}

if ($route === '/backup/restore' && $method === 'POST') {
    api_require_role('admin');
    $file = $_FILES['file'] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new ApiException('Pilih file backup .sql yang akan di-restore.', 422);
    }
    if (!is_uploaded_file((string) $file['tmp_name'])) {
        throw new ApiException('File upload tidak valid.', 422);
    }
    if ((int) $file['size'] > 10 * 1024 * 1024) {
        throw new ApiException('Ukuran file maksimal 10 MB.', 422);
    }

    $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['sql', 'txt'], true)) {
        throw new ApiException('Format file harus .sql.', 422);
    }

    $content = file_get_contents((string) $file['tmp_name']);
    if ($content === false || trim($content) === '') {
        throw new ApiException('File backup kosong / tidak bisa dibaca.', 422);
    }

    $statements = split_sql($content);
    if (count($statements) === 0) {
        throw new ApiException('Tidak ada statement SQL yang bisa dijalankan.', 422);
    }

    $pdo = db();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $executed = 0;
    try {
        foreach ($statements as $statement) {
            $pdo->exec($statement);
            $executed++;
        }
    } finally {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    api_json(['ok' => true, 'executed' => $executed]);
}

api_error('Endpoint tidak ditemukan: ' . $route, 404);
