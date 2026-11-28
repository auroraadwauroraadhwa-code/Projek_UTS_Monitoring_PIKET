<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
$admin = require_role('admin');

$id = (int) input($_GET, 'id');
$stmt = db()->prepare('SELECT id, nama, nim, username, role FROM users WHERE id = ?');
$stmt->execute([$id]);
$target = $stmt->fetch();

if (!$target) {
    set_flash('error', 'Akun tidak ditemukan.');
    redirect('admin/users.php');
}

$diriSendiri = $id === (int) $admin['id'];
$errors = [];
$data = ['nama' => $target['nama'], 'nim' => $target['nim'], 'username' => $target['username']];
$role = $target['role'];

if (is_post()) {
    verify_csrf();
    $data       = user_input($_POST);
    // Admin tidak boleh menurunkan role-nya sendiri.
    $role       = $diriSendiri ? $target['role'] : input($_POST, 'role');
    $password   = input($_POST, 'password');
    $konfirmasi = input($_POST, 'konfirmasi_password');

    $errors = validate_user($data, $id);
    if (!in_array($role, ['admin', 'user'], true)) {
        $errors[] = 'Role tidak valid.';
    }
    $gantiPassword = $password !== '' || $konfirmasi !== '';
    if ($gantiPassword) {
        $errors = array_merge($errors, validate_password($password, $konfirmasi));
    }

    if (!$errors) {
        $sql = 'UPDATE users SET nama = ?, nim = ?, username = ?, role = ?';
        $params = [$data['nama'], $data['nim'], $data['username'], $role];
        if ($gantiPassword) {
            $sql .= ', password = ?';
            $params[] = password_hash($password, PASSWORD_BCRYPT);
        }
        $sql .= ' WHERE id = ?';
        $params[] = $id;

        try {
            db()->prepare($sql)->execute($params);
            $catatan = "Mengedit akun {$data['username']}";
            if ($role !== $target['role']) {
                $catatan .= " (role: {$target['role']} ke $role)";
            }
            log_activity((int) $admin['id'], $diriSendiri ? $data['username'] : $admin['username'], $catatan);
            set_flash('success', 'Data akun berhasil diperbarui.');
            redirect('admin/users.php');
        } catch (PDOException $ex) {
            if (!is_duplicate_error($ex)) {
                throw $ex;
            }
            $errors[] = 'NIM atau username sudah digunakan.';
        }
    }
}

$modeEdit = true;
$judul = 'Edit Akun';
$aktif = 'users';
require __DIR__ . '/../includes/header.php';
?>
<h1>Edit Akun</h1>
<?php
require __DIR__ . '/../includes/user_form.php';
require __DIR__ . '/../includes/footer.php';
