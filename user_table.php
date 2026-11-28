<?php
// Tabel pengguna + pencarian. Dipakai di dashboard admin dan manajemen pengguna.
// Hanya boleh dimuat oleh halaman yang sudah memanggil require_role('admin').
$admin = require_role('admin');
$q = trim(input($_GET, 'q'));

// Kolom password sengaja TIDAK diambil.
$sql = 'SELECT id, nama, nim, username, role FROM users';
$params = [];
if ($q !== '') {
    // Karakter % dan _ di-escape agar dicari sebagai teks biasa.
    $cari = '%' . addcslashes($q, '%_\\') . '%';
    $sql .= ' WHERE nama LIKE ? OR nim LIKE ? OR username LIKE ?';
    $params = [$cari, $cari, $cari];
}
$sql .= ' ORDER BY id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$daftar = $stmt->fetchAll();
?>
<section class="card">
    <div class="card-head">
        <h2>Daftar Pengguna</h2>
        <a class="btn" href="<?= e(url('admin/create_user.php')) ?>">+ Tambah Akun</a>
    </div>

    <form method="get" class="search">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama, NIM, atau username" aria-label="Cari pengguna">
        <button type="submit" class="btn">Cari</button>
        <?php if ($q !== ''): ?>
            <a class="btn btn-outline" href="?">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Nama</th><th>NIM</th><th>Username</th><th>Role</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php if (!$daftar): ?>
                <tr><td colspan="5" class="center muted">Pengguna tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($daftar as $baris): ?>
                <tr>
                    <td><?= e($baris['nama']) ?></td>
                    <td><?= e($baris['nim']) ?></td>
                    <td><?= e($baris['username']) ?></td>
                    <td><span class="badge badge-<?= e($baris['role']) ?>"><?= e($baris['role']) ?></span></td>
                    <td class="actions">
                        <a class="btn btn-small btn-outline" href="<?= e(url('admin/edit_user.php?id=' . (int) $baris['id'])) ?>">Edit</a>
                        <?php if ((int) $baris['id'] === (int) $admin['id']): ?>
                            <span class="muted">Akun Anda</span>
                        <?php else: ?>
                            <form method="post" action="<?= e(url('admin/delete_user.php')) ?>"
                                  data-confirm="Hapus akun <?= e($baris['username']) ?>? Tindakan ini tidak dapat dibatalkan.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $baris['id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger">Hapus</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
