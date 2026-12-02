<?php

declare(strict_types=1);

/** Layout global: sidebar, header halaman, flash message, dan navigasi mobile. */

require_once __DIR__ . '/auth.php';

function layout_header(string $title, string $active = ''): void
{
    $user = auth_user();
    if (!$user) {
        return;
    }

    $role = (string) $user['role'];
    $items = nav_items($role);
    $flashes = take_flashes();
    ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · SIMPAB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Open+Sans:wght@400;600;700&family=Source+Code+Pro:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-top">
            <a class="brand" href="<?= e(url('pages/dashboard.php')) ?>">
                <span class="brand-icon material-symbols-outlined">inventory_2</span>
                <span class="brand-text">
                    <strong>SIMPAB</strong>
                    <small>Peminjaman Alat</small>
                </span>
            </a>

            <nav class="nav" aria-label="Navigasi Utama">
                <?php foreach ($items as $item): ?>
                    <a href="<?= e(url($item['href'])) ?>" class="nav-link<?= $active === $item['key'] ? ' is-active' : '' ?>"
                       <?= $active === $item['key'] ? 'aria-current="page"' : '' ?>>
                        <span class="material-symbols-outlined"><?= e($item['icon']) ?></span>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <div class="sidebar-footer">
            <div class="user-box">
                <span class="avatar"><?= e(initials((string) $user['nama_lengkap'])) ?></span>
                <span class="user-meta">
                    <strong><?= e($user['nama_lengkap']) ?></strong>
                    <small><?= e(role_label($role)) ?></small>
                </span>
            </div>
            <form method="post" action="<?= e(url('logout.php')) ?>" class="logout-form">
                <?= csrf_field() ?>
                <button type="submit" class="logout-btn">
                    <span class="material-symbols-outlined">logout</span>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <main class="main">
        <div class="mobile-brand">
            <span class="material-symbols-outlined">inventory_2</span>
            <strong>SIMPAB</strong>
            <span class="role-chip"><?= e(role_label($role)) ?></span>
        </div>

        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                <span class="material-symbols-outlined"><?= $flash['type'] === 'success' ? 'check_circle' : ($flash['type'] === 'error' ? 'error' : 'info') ?></span>
                <span><?= e($flash['message']) ?></span>
            </div>
        <?php endforeach; ?>
<?php
}

function layout_footer(): void
{
    $user = auth_user();
    $role = (string) ($user['role'] ?? 'peminjam');
    $items = nav_items($role);
    $mobileItems = array_slice($items, 0, 4);
    ?>
    </main>
</div>

<nav class="mobile-nav" aria-label="Navigasi Bawah">
    <?php foreach ($mobileItems as $item): ?>
        <a href="<?= e(url($item['href'])) ?>" class="mobile-nav-link">
            <span class="material-symbols-outlined"><?= e($item['icon']) ?></span>
            <span><?= e(explode(' ', $item['label'])[0]) ?></span>
        </a>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('logout.php')) ?>" class="mobile-logout-form">
        <?= csrf_field() ?>
        <button type="submit" class="mobile-nav-link">
            <span class="material-symbols-outlined">logout</span>
            <span>Keluar</span>
        </button>
    </form>
</nav>

<script src="<?= e(url('assets/app.js')) ?>"></script>
</body>
</html>
<?php
}

/** Blok judul halaman + deskripsi. */
function page_heading(string $title, string $subtitle = '', string $actions = ''): void
{
    ?>
    <header class="page-header">
        <div>
            <h1><?= e($title) ?></h1>
            <?php if ($subtitle !== ''): ?><p><?= e($subtitle) ?></p><?php endif; ?>
        </div>
        <?php if ($actions !== ''): ?>
            <div class="page-actions"><?= $actions ?></div>
        <?php endif; ?>
    </header>
    <?php
}
