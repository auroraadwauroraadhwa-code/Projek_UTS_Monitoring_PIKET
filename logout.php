<?php
require_once __DIR__ . '/../includes/auth.php';

// Logout hanya lewat POST + token CSRF, agar situs lain tidak bisa memaksa logout.
if (!is_post()) {
    redirect(home_path(current_role()));
}
verify_csrf();

$user = current_user();
if ($user !== null) {
    log_activity((int) $user['id'], $user['username'], 'Logout');
}
logout_user();

// Mulai session baru yang kosong hanya untuk membawa pesan.
session_start();
session_regenerate_id(true);
set_flash('success', 'Anda berhasil logout.');
redirect('auth/login.php');
