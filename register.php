<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
require_guest();

$errors = [];
$data = ['nama' => '', 'nim' => '', 'username' => ''];

if (is_post()) {
    verify_csrf();
    $data       = user_input($_POST);
    $password   = input($_POST, 'password');
    $konfirmasi = input($_POST, 'konfirmasi_password');

    $errors = array_merge(validate_user($data), validate_password($password, $konfirmasi));

    if (!$errors) {
        try {
            // Role ditulis langsung 'user' di SQL. $_POST['role'] tidak pernah dibaca.
            $stmt = db()->prepare(
                "INSERT INTO users (nama, nim, username, password, role) VALUES (?, ?, ?, ?, 'user')"
            );
            $stmt->execute([
                $data['nama'], $data['nim'], $data['username'],
                password_hash($password, PASSWORD_BCRYPT),
            ]);
            log_activity((int) db()->lastInsertId(), $data['username'], 'Registrasi akun baru');
            set_flash('success', 'Akun berhasil dibuat. Silakan login.');
            redirect('auth/login.php');
        } catch (PDOException $ex) {
            if (!is_duplicate_error($ex)) {
                throw $ex;
            }
            $errors[] = 'NIM atau username sudah digunakan.';
        }
    }
}

$judul = 'Registrasi';
require __DIR__ . '/../includes/header.php';
?>
<section class="card auth-card">
    <h1 class="center">Buat Akun</h1>
    <p class="muted center">Akun baru otomatis berlevel <strong>user</strong></p>

    <?php require __DIR__ . '/../includes/error_list.php'; ?>

    <form method="post">
        <?= csrf_field() ?>
        <label for="nama">Nama Lengkap</label>
        <input type="text" id="nama" name="nama" value="<?= e($data['nama']) ?>" minlength="3" maxlength="100" autocomplete="name" required>

        <label for="nim">NIM</label>
        <input type="text" id="nim" name="nim" value="<?= e($data['nim']) ?>" minlength="5" maxlength="20" required>

        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= e($data['username']) ?>" minlength="4" maxlength="30" autocomplete="username" required>
        <small class="muted">Huruf, angka, atau garis bawah. Disimpan dalam huruf kecil.</small>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>

        <label for="konfirmasi_password">Konfirmasi Password</label>
        <input type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="8" maxlength="72" autocomplete="new-password" data-match="password" required>

        <label class="check"><input type="checkbox" data-toggle-password> Tampilkan password</label>

        <button type="submit" class="btn btn-block">Daftar</button>
    </form>
    <p class="muted center">Sudah punya akun? <a href="<?= e(url('auth/login.php')) ?>">Login</a></p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
