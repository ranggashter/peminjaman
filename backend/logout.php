<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (!is_post()) {
    redirect(url('pages/dashboard.php'));
}

csrf_verify();
logout_user();
flash('success', 'Anda telah keluar dari sistem.');
redirect(url('login.php'));
