<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

// Frontend React (hasil `npm run build`) bila sudah tersedia.
if (is_file(__DIR__ . '/spa/index.html')) {
    redirect(url('spa/'));
}

require_login();
redirect(url('pages/dashboard.php'));
