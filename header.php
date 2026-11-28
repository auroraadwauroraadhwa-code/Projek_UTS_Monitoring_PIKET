<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pengguna = $_SESSION['user'] ?? $_SESSION['pengguna'] ?? null;
if (!is_array($pengguna) || empty($pengguna['id'])) {
    set_flash('warning', 'Silakan login terlebih dahulu.');
    redirect('index.php');
}
if (($pengguna['role'] ?? '') !== 'admin') {
    set_flash('danger', 'Akses ditolak. Halaman ini khusus admin.');
    redirect('user/dashboard.php');
}

$pdo = db();
$hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$statusList = ['Terjadwal', 'Hadir', 'Selesai', 'Izin', 'Alfa'];
$errors = [];

if (is_post()) {
    verify_csrf();
    $aksi = input($_POST, 'aksi');

    if ($aksi === 'tambah') {
        $userId       = (int) input($_POST, 'user_id');
        $hari         = input($_POST, 'hari');
        $tanggalRaw   = trim(input($_POST, 'tanggal'));
        $shiftMulai   = trim(input($_POST, 'shift_mulai'));
        $shiftSelesai = trim(input($_POST, 'shift_selesai'));
        $lokasiArea   = trim(input($_POST, 'lokasi_area'));
        $tugas        = trim(input($_POST, 'tugas'));
        $status       = input($_POST, 'status');
        $catatan      = trim(input($_POST, 'catatan'));

        if ($userId <= 0) {
            $errors[] = 'Pilih mahasiswa/petugas piket terlebih dahulu.';
        }
        if (!in_array($hari, $hariList, true)) {
            $errors[] = 'Hari piket tidak valid.';
        }
        $tanggal = null;
        if ($tanggalRaw !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $tanggalRaw);
            if (!$dt || $dt->format('Y-m-d') !== $tanggalRaw) {
                $errors[] = 'Format tanggal harus YYYY-MM-DD.';
            } else {
                $tanggal = $tanggalRaw;
            }
        }
        if ($shiftMulai === '' || $shiftSelesai === '') {
            $errors[] = 'Jam mulai dan jam selesai shift wajib diisi.';
        }
        if ($lokasiArea === '' || mb_strlen($lokasiArea) > 100) {
            $errors[] = 'Lokasi/area piket wajib diisi (maksimal 100 karakter).';
        }
        if ($tugas === '' || mb_strlen($tugas) > 255) {
            $errors[] = 'Uraian tugas piket wajib diisi (maksimal 255 karakter).';
        }
        if (!in_array($status, $statusList, true)) {
            $status = 'Terjadwal';
        }

        $cekUser = $pdo->prepare('SELECT id, nama FROM users WHERE id = ? LIMIT 1');
        $cekUser->execute([$userId]);
        $targetUser = $cekUser->fetch();
        if ($userId > 0 && !$targetUser) {
            $errors[] = 'Data pengguna yang dipilih tidak ditemukan.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'INSERT INTO jadwal_piket
                    (user_id, hari, tanggal, shift_mulai, shift_selesai, lokasi_area, tugas, status, catatan)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $hari,
                $tanggal,
                $shiftMulai,
                $shiftSelesai,
                $lokasiArea,
                $tugas,
                $status,
                $catatan !== '' ? $catatan : null,
            ]);

            log_activity(
                (int) $pengguna['id'],
                (string) ($pengguna['username'] ?? ''),
                'Menambah jadwal piket (' . $hari . ' - ' . $lokasiArea . ')'
            );
            set_flash('success', 'Jadwal piket berhasil ditambahkan.');
            redirect('admin/piket.php');
        }
    } elseif ($aksi === 'ubah_status') {
        $jadwalId = (int) input($_POST, 'jadwal_id');
        $status   = input($_POST, 'status');
        $catatan  = trim(input($_POST, 'catatan'));

        if ($jadwalId <= 0 || !in_array($status, $statusList, true)) {
            set_flash('danger', 'Data pembaruan status tidak valid.');
            redirect('admin/piket.php');
        }

        $stmt = $pdo->prepare(
            'UPDATE jadwal_piket SET status = ?, catatan = ? WHERE id = ?'
        );
        $stmt->execute([$status, $catatan !== '' ? $catatan : null, $jadwalId]);

        log_activity(
            (int) $pengguna['id'],
            (string) ($pengguna['username'] ?? ''),
            'Mengubah status jadwal piket #' . $jadwalId . ' menjadi ' . $status
        );
        set_flash('success', 'Status jadwal piket berhasil diperbarui.');
        redirect('admin/piket.php');
    } elseif ($aksi === 'hapus') {
        $jadwalId = (int) input($_POST, 'jadwal_id');
        if ($jadwalId > 0) {
            $stmt = $pdo->prepare('DELETE FROM jadwal_piket WHERE id = ?');
            $stmt->execute([$jadwalId]);

            log_activity(
                (int) $pengguna['id'],
                (string) ($pengguna['username'] ?? ''),
                'Menghapus jadwal piket #' . $jadwalId
            );
            set_flash('success', 'Jadwal piket berhasil dihapus.');
        }
        redirect('admin/piket.php');
    }
}

$filterHari   = input($_GET, 'hari');
$filterStatus = input($_GET, 'status');

$usersStmt = $pdo->query('SELECT id, nama, nim, username, role FROM users ORDER BY nama ASC');
$daftarUser = $usersStmt->fetchAll();

$sql = 'SELECT j.*, u.nama, u.nim, u.username
        FROM jadwal_piket j
        INNER JOIN users u ON j.user_id = u.id
        WHERE 1=1';
$params = [];

if (in_array($filterHari, $hariList, true)) {
    $sql .= ' AND j.hari = ?';
    $params[] = $filterHari;
}
if (in_array($filterStatus, $statusList, true)) {
    $sql .= ' AND j.status = ?';
    $params[] = $filterStatus;
}

$sql .= " ORDER BY FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'), j.shift_mulai ASC, j.id DESC";
$jadwalStmt = $pdo->prepare($sql);
$jadwalStmt->execute($params);
$daftarJadwal = $jadwalStmt->fetchAll();

$judul = 'Kelola Jadwal Piket';
$aktif = 'piket';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Monitoring &amp; Kelola Jadwal Piket Kampus</h1>
    <p>Atur jadwal piket mahasiswa, pantau status kehadiran, dan kelola tugas per area.</p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" role="alert">
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<section class="card">
    <h2>Tambah Jadwal Piket</h2>
    <form method="post" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="tambah">

        <div class="form-group">
            <label for="user_id">Mahasiswa / Petugas Piket</label>
            <select name="user_id" id="user_id" required>
                <option value="">-- Pilih Mahasiswa --</option>
                <?php foreach ($daftarUser as $usr): ?>
                    <option value="<?= (int) $usr['id'] ?>" <?= (int) input($_POST, 'user_id') === (int) $usr['id'] ? 'selected' : '' ?>>
                        <?= e($usr['nama']) ?> (<?= e($usr['nim']) ?> - <?= e($usr['role']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="hari">Hari</label>
            <select name="hari" id="hari" required>
                <?php foreach ($hariList as $h): ?>
                    <option value="<?= e($h) ?>" <?= input($_POST, 'hari') === $h ? 'selected' : '' ?>><?= e($h) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="tanggal">Tanggal (Opsional)</label>
            <input type="date" name="tanggal" id="tanggal" value="<?= e(input($_POST, 'tanggal')) ?>">
        </div>

        <div class="form-group">
            <label for="shift_mulai">Jam Mulai</label>
            <input type="time" name="shift_mulai" id="shift_mulai" value="<?= e(input($_POST, 'shift_mulai') ?: '08:00') ?>" required>
        </div>

        <div class="form-group">
            <label for="shift_selesai">Jam Selesai</label>
            <input type="time" name="shift_selesai" id="shift_selesai" value="<?= e(input($_POST, 'shift_selesai') ?: '11:00') ?>" required>
        </div>

        <div class="form-group">
            <label for="lokasi_area">Lokasi / Area Kampus</label>
            <input type="text" name="lokasi_area" id="lokasi_area" placeholder="Contoh: Lab Komputer 1 / Ruang Sekretariat" value="<?= e(input($_POST, 'lokasi_area')) ?>" required>
        </div>

        <div class="form-group">
            <label for="tugas">Tugas Piket</label>
            <input type="text" name="tugas" id="tugas" placeholder="Contoh: Cek kebersihan, AC, proyektor, dan kunci ruangan" value="<?= e(input($_POST, 'tugas')) ?>" required>
        </div>

        <div class="form-group">
            <label for="status">Status Awal</label>
            <select name="status" id="status">
                <?php foreach ($statusList as $st): ?>
                    <option value="<?= e($st) ?>" <?= (input($_POST, 'status') ?: 'Terjadwal') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="catatan">Catatan (Opsional)</label>
            <textarea name="catatan" id="catatan" rows="2" placeholder="Catatan tambahan..."><?= e(input($_POST, 'catatan')) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Simpan Jadwal Piket</button>
    </form>
</section>

<section class="card">
    <h2>Daftar Jadwal Piket</h2>

    <form method="get" action="" class="filter-form">
        <label for="filter_hari">Filter Hari:</label>
        <select name="hari" id="filter_hari">
            <option value="">Semua Hari</option>
            <?php foreach ($hariList as $h): ?>
                <option value="<?= e($h) ?>" <?= $filterHari === $h ? 'selected' : '' ?>><?= e($h) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="filter_status">Status:</label>
        <select name="status" id="filter_status">
            <option value="">Semua Status</option>
            <?php foreach ($statusList as $st): ?>
                <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-outline">Terapkan</button>
        <a href="<?= e(url('admin/piket.php')) ?>" class="btn btn-outline">Reset</a>
    </form>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Mahasiswa</th>
                    <th>Hari / Tanggal</th>
                    <th>Shift</th>
                    <th>Lokasi / Area</th>
                    <th>Tugas</th>
                    <th>Status &amp; Catatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarJadwal)): ?>
                    <tr>
                        <td colspan="8">Belum ada data jadwal piket.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarJadwal as $idx => $row): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <strong><?= e($row['nama']) ?></strong><br>
                                <small><?= e($row['nim']) ?></small>
                            </td>
                            <td>
                                <?= e($row['hari']) ?>
                                <?php if (!empty($row['tanggal'])): ?>
                                    <br><small><?= e($row['tanggal']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= e(substr((string) $row['shift_mulai'], 0, 5)) ?> - <?= e(substr((string) $row['shift_selesai'], 0, 5)) ?></td>
                            <td><?= e($row['lokasi_area']) ?></td>
                            <td><?= e($row['tugas']) ?></td>
                            <td>
                                <form method="post" action="">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="ubah_status">
                                    <input type="hidden" name="jadwal_id" value="<?= (int) $row['id'] ?>">
                                    <select name="status">
                                        <?php foreach ($statusList as $st): ?>
                                            <option value="<?= e($st) ?>" <?= $row['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="catatan" value="<?= e($row['catatan'] ?? '') ?>" placeholder="Catatan...">
                                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                </form>
                            </td>
                            <td>
                                <form method="post" action="" onsubmit="return confirm('Hapus jadwal piket ini?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="jadwal_id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>