<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
$admin = require_role('admin');

$errors = [];
$data = ['nama' => '', 'nim' => '', 'username' => ''];
$role = 'user';

if (is_post()) {
    verify_csrf();
    $data       = user_input($_POST);
    $role       = input($_POST, 'role');
    $password   = input($_POST, 'password');
    $konfirmasi = input($_POST, 'konfirmasi_password');

    $errors = array_merge(validate_user($data), validate_password($password, $konfirmasi));
    if (!in_array($role, ['admin', 'user'], true)) {
        $errors[] = 'Role tidak valid.';
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare('INSERT INTO users (nama, nim, username, password, role) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([
                $data['nama'], $data['nim'], $data['username'],
                password_hash($password, PASSWORD_BCRYPT), $role,
            ]);
            log_activity((int) $admin['id'], $admin['username'], "Menambah akun {$data['username']} ($role)");
            set_flash('success', 'Akun baru berhasil ditambahkan.');
            redirect('admin/users.php');
        } catch (PDOException $ex) {
            if (!is_duplicate_error($ex)) {
                throw $ex;
            }
            $errors[] = 'NIM atau username sudah digunakan.';
        }
    }
}

$modeEdit = false;
$diriSendiri = false;
$judul = 'Tambah Akun';
$aktif = 'create';
require __DIR__ . '/../includes/header.php';
?>
<h1>Tambah Akun</h1>
<?php
require __DIR__ . '/../includes/user_form.php';
require __DIR__ . '/../includes/footer.php';
