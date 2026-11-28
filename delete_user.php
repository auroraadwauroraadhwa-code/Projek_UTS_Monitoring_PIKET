<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_role('admin');

// Penghapusan hanya boleh lewat POST, tidak lewat link biasa.
if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}
verify_csrf();

$id = (int) input($_POST, 'id');

// Diperiksa di server, walaupun tombol hapus untuk akun sendiri sudah disembunyikan.
if ($id === (int) $admin['id']) {
    set_flash('error', 'Anda tidak dapat menghapus akun sendiri.');
    redirect('admin/users.php');
}

$stmt = db()->prepare('SELECT username FROM users WHERE id = ?');
$stmt->execute([$id]);
$username = $stmt->fetchColumn();

if ($username === false) {
    set_flash('error', 'Akun tidak ditemukan.');
} else {
    db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    log_activity((int) $admin['id'], $admin['username'], "Menghapus akun $username");
    set_flash('success', "Akun $username berhasil dihapus.");
}
redirect('admin/users.php');
