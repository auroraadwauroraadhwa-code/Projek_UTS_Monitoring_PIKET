<?php
// Form akun untuk halaman tambah dan edit (khusus admin).
// Variabel yang dibutuhkan: $data, $role, $errors, $modeEdit, $diriSendiri
require_role('admin');
?>
<section class="card form-card">
    <?php require __DIR__ . '/error_list.php'; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label for="nama">Nama Lengkap</label>
        <input type="text" id="nama" name="nama" value="<?= e($data['nama']) ?>" minlength="3" maxlength="100" required>

        <label for="nim">NIM</label>
        <input type="text" id="nim" name="nim" value="<?= e($data['nim']) ?>" minlength="5" maxlength="20" required>

        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= e($data['username']) ?>" minlength="4" maxlength="30" autocomplete="off" required>

        <label for="role">Role</label>
        <select id="role" name="role" <?= $diriSendiri ? 'disabled' : '' ?>>
            <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>User</option>
            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
        </select>
        <?php if ($diriSendiri): ?>
            <small class="muted">Anda tidak dapat mengubah role akun sendiri.</small>
        <?php endif; ?>

        <label for="password"><?= $modeEdit ? 'Password Baru (kosongkan jika tidak diganti)' : 'Password' ?></label>
        <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" <?= $modeEdit ? '' : 'required' ?>>

        <label for="konfirmasi_password">Konfirmasi Password</label>
        <input type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="8" maxlength="72" autocomplete="new-password" data-match="password" <?= $modeEdit ? '' : 'required' ?>>

        <label class="check"><input type="checkbox" data-toggle-password> Tampilkan password</label>

        <div class="form-actions">
            <button type="submit" class="btn">Simpan</button>
            <a class="btn btn-outline" href="<?= e(url('admin/users.php')) ?>">Batal</a>
        </div>
    </form>
</section>
