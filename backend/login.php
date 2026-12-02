<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (auth_user()) {
    redirect(url('pages/dashboard.php'));
}

$error = '';

if (is_post()) {
    csrf_verify();
    $username = trim((string) post('username', ''));
    $password = (string) post('password', '');

    if (login_user($username, $password)) {
        flash('success', 'Selamat datang, ' . (auth_user()['nama_lengkap'] ?? '') . '.');
        redirect(url('pages/dashboard.php'));
    }

    $error = 'Username atau kata sandi salah, atau akun sedang nonaktif.';
}

$flashes = take_flashes();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · SIMPAB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
</head>
<body class="auth-body">
<main class="auth-wrap">
    <section class="auth-card">
        <header class="auth-header">
            <span class="auth-icon material-symbols-outlined">inventory_2</span>
            <h1>Sistem Peminjaman Alat &amp; Barang</h1>
            <p>Masuk menggunakan akun yang terdaftar untuk mengelola peminjaman.</p>
        </header>

        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                <span class="material-symbols-outlined"><?= $flash['type'] === 'success' ? 'check_circle' : 'error' ?></span>
                <span><?= e($flash['message']) ?></span>
            </div>
        <?php endforeach; ?>

        <form method="post" class="auth-form" autocomplete="on">
            <?= csrf_field() ?>

            <fieldset class="role-picker">
                <legend>Masuk Sebagai</legend>
                <div class="role-grid">
                    <button type="button" class="role-option is-active" data-role="admin" data-username="rudi.admin">
                        <span class="material-symbols-outlined">admin_panel_settings</span>
                        <span>Admin</span>
                    </button>
                    <button type="button" class="role-option" data-role="petugas" data-username="budi.santoso">
                        <span class="material-symbols-outlined">badge</span>
                        <span>Petugas</span>
                    </button>
                    <button type="button" class="role-option" data-role="peminjam" data-username="siti.rahmawati">
                        <span class="material-symbols-outlined">person</span>
                        <span>Peminjam</span>
                    </button>
                </div>
                <p class="hint">Pilih role hanya untuk mengisi contoh username. Role asli tetap ditentukan oleh database.</p>
            </fieldset>

            <label class="field">
                <span>Username</span>
                <span class="input-icon">
                    <span class="material-symbols-outlined">person</span>
                    <input type="text" name="username" id="username" value="<?= e(post('username', 'rudi.admin')) ?>" placeholder="contoh: rudi.admin" required>
                </span>
            </label>

            <label class="field">
                <span>Kata Sandi</span>
                <span class="input-icon">
                    <span class="material-symbols-outlined">lock</span>
                    <input type="password" name="password" id="password" placeholder="Masukkan kata sandi" required>
                    <button type="button" class="icon-button" id="toggle-password" aria-label="Tampilkan kata sandi">
                        <span class="material-symbols-outlined">visibility</span>
                    </button>
                </span>
            </label>

            <?php if ($error !== ''): ?>
                <p class="form-error" role="alert"><?= e($error) ?></p>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary btn-block btn-lg">
                <span class="material-symbols-outlined">login</span>
                <span>Masuk</span>
            </button>
        </form>

        <footer class="auth-footer">
            <p>Akun demo: <code>rudi.admin</code> / <code>budi.santoso</code> / <code>siti.rahmawati</code> — kata sandi <code>password</code>.</p>
            <p>Belum punya akun? Hubungi petugas pengelola barang.</p>
        </footer>
    </section>
</main>
<script src="<?= e(url('assets/app.js')) ?>"></script>
</body>
</html>
