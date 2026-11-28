<?php
require_once __DIR__ . '/includes/auth.php';

$pengguna = current_user();
$judul = 'Beranda';
require __DIR__ . '/includes/header.php';
?>
<section class="card auth-card center">
    <div class="logo">MP</div>
    <h1>Monitoring Jadwal Piket Kampus</h1>
    <p class="muted">Sistem informasi pemantauan dan pengelolaan jadwal piket mahasiswa.</p>

    <?php if (is_array($pengguna)): ?>
        <p>Login sebagai <strong><?= e((string) ($pengguna['nama'] ?? $pengguna['username'] ?? '')) ?></strong> (<?= e((string) ($pengguna['role'] ?? 'user')) ?>).</p>
        <a class="btn btn-block" href="<?= e(url(home_path((string) ($pengguna['role'] ?? 'guest')))) ?>">Buka Dashboard</a>
        <form method="post" action="<?= e(url('auth/logout.php')) ?>" style="margin-top: 8px;">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline btn-block">Logout</button>
        </form>
    <?php else: ?>
        <p class="muted">Silakan login atau buat akun untuk melanjutkan.</p>
        <a class="btn btn-block" href="<?= e(url('auth/login.php')) ?>">Login</a>
        <a class="btn btn-outline btn-block" href="<?= e(url('auth/register.php')) ?>">Buat Akun</a>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>