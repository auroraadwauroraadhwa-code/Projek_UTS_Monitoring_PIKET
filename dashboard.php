<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('user');

$judul = 'Dashboard User';
$aktif = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<h1>Dashboard User</h1>
<section class="card">
    <h2>Halo, <?= e($user['nama']) ?></h2>
    <p class="muted">Anda login sebagai <strong>user</strong>. Anda hanya dapat melihat informasi akun milik sendiri.</p>
</section>
<section class="card">
    <h2>Informasi Akun</h2>
    <dl class="info">
        <dt>NIM</dt><dd><?= e($user['nim']) ?></dd>
        <dt>Username</dt><dd><?= e($user['username']) ?></dd>
        <dt>Role</dt><dd><span class="badge badge-user">user</span></dd>
    </dl>
    <a class="btn" href="<?= e(url('user/profile.php')) ?>">Lihat Profil</a>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>