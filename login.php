<?php
require_once __DIR__ . '/../includes/auth.php';
require_guest();

$error = '';
$username = '';

if (is_post()) {
    verify_csrf();
    $username = strtolower(trim(input($_POST, 'username')));
    $password = input($_POST, 'password');   // password tidak di-trim

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = db()->prepare('SELECT id, username, password, role FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Perbarui hash jika standar PHP berubah di masa depan.
            if (password_needs_rehash($user['password'], PASSWORD_BCRYPT)) {
                $up = db()->prepare('UPDATE users SET password = ? WHERE id = ?');
                $up->execute([password_hash($password, PASSWORD_BCRYPT), $user['id']]);
            }
            login_user($user);
            log_activity((int) $user['id'], $user['username'], 'Login berhasil');
            redirect(home_path($user['role']));
        }
        // Pesan dibuat umum agar orang lain tidak tahu username mana yang terdaftar.
        $error = 'Username atau password salah.';
    }
}

$judul = 'Login';
require __DIR__ . '/../includes/header.php';
?>
<section class="card auth-card">
    <div class="logo">LM</div>
    <h1 class="center">Selamat Datang</h1>
    <p class="muted center">Login untuk melanjutkan</p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>" maxlength="30" autocomplete="username" required autofocus>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>

        <label class="check"><input type="checkbox" data-toggle-password> Tampilkan password</label>

        <button type="submit" class="btn btn-block">Login</button>
    </form>
    <p class="muted center">Belum punya akun? <a href="<?= e(url('auth/register.php')) ?>">Buat akun</a></p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
