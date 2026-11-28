<?php
require_once __DIR__ . '/../includes/auth.php';
// Admin dan user boleh membuka, tetapi masing-masing hanya melihat profil sendiri.
// ID diambil dari session, bukan dari URL, sehingga tidak bisa diganti-ganti.
$user = require_role('admin', 'user');

$judul = 'Profil Saya';
$aktif = 'profile';
require __DIR__ . '/../includes/header.php';
?>
<h1>Profil Saya</h1>
<section class="card form-card">
    <div class="profile-head">
        <div class="avatar avatar-large"><?= e(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?></div>
        <h2><?= e($user['nama']) ?></h2>
        <span class="badge badge-<?= e($user['role']) ?>"><?= e($user['role']) ?></span>
    </div>
    <dl class="info">
        <dt>Nama Lengkap</dt><dd><?= e($user['nama']) ?></dd>
        <dt>NIM</dt><dd><?= e($user['nim']) ?></dd>
        <dt>Username</dt><dd><?= e($user['username']) ?></dd>
        <dt>Terdaftar Sejak</dt><dd><?= e(date('d-m-Y H:i', strtotime($user['created_at']))) ?> WIB</dd>
    </dl>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
