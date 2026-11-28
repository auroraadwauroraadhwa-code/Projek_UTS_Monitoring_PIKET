<?php
require_once __DIR__ . '/../includes/auth.php';

$pengguna = require_login();
$pdo = db();
$userId = (int) $pengguna['id'];
$statusUserBoleh = ['Hadir', 'Selesai', 'Izin'];

if (is_post()) {
    verify_csrf();
    $aksi = input($_POST, 'aksi');

    if ($aksi === 'lapor_piket') {
        $jadwalId = (int) input($_POST, 'jadwal_id');
        $status   = input($_POST, 'status');
        $catatan  = trim(input($_POST, 'catatan'));

        if ($jadwalId <= 0 || !in_array($status, $statusUserBoleh, true)) {
            set_flash('error', 'Status laporan tidak valid.');
            redirect('user/piket.php');
        }

        $cek = $pdo->prepare('SELECT id FROM jadwal_piket WHERE id = ? AND user_id = ? LIMIT 1');
        $cek->execute([$jadwalId, $userId]);
        if (!$cek->fetch()) {
            set_flash('error', 'Anda hanya dapat memperbarui jadwal piket milik Anda sendiri.');
            redirect('user/piket.php');
        }

        $stmt = $pdo->prepare('UPDATE jadwal_piket SET status = ?, catatan = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$status, $catatan !== '' ? $catatan : null, $jadwalId, $userId]);

        log_activity(
            $userId,
            (string) $pengguna['username'],
            'Melaporkan status piket #' . $jadwalId . ' (' . $status . ')'
        );
        set_flash('success', 'Laporan status piket Anda berhasil disimpan.');
        redirect('user/piket.php');
    }
}

$jadwalSayaStmt = $pdo->prepare(
    "SELECT * FROM jadwal_piket
     WHERE user_id = ?
     ORDER BY FIELD(hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'), shift_mulai ASC"
);
$jadwalSayaStmt->execute([$userId]);
$jadwalSaya = $jadwalSayaStmt->fetchAll();

$semuaJadwalStmt = $pdo->query(
    "SELECT j.*, u.nama, u.nim
     FROM jadwal_piket j
     INNER JOIN users u ON j.user_id = u.id
     ORDER BY FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'), j.shift_mulai ASC"
);
$semuaJadwal = $semuaJadwalStmt->fetchAll();

$judul = 'Jadwal Piket Saya';
$aktif = 'piket';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Monitoring Jadwal Piket Saya</h1>
    <p>Lihat jadwal piketmu, laporkan kehadiran/penyelesaian tugas, dan cek jadwal piket kampus.</p>
</div>

<section class="card">
    <h2>Jadwal Piket Saya</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Hari / Tanggal</th>
                    <th>Shift</th>
                    <th>Lokasi / Area</th>
                    <th>Tugas</th>
                    <th>Status Saat Ini</th>
                    <th>Update Laporan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($jadwalSaya)): ?>
                    <tr>
                        <td colspan="7">Belum ada jadwal piket yang ditugaskan untuk akun kamu.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($jadwalSaya as $idx => $row): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <?= e($row['hari']) ?>
                                <?php if (!empty($row['tanggal'])): ?>
                                    <br><small><?= e($row['tanggal']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= e(substr((string) $row['shift_mulai'], 0, 5)) ?> - <?= e(substr((string) $row['shift_selesai'], 0, 5)) ?></td>
                            <td><?= e($row['lokasi_area']) ?></td>
                            <td><?= e($row['tugas']) ?></td>
                            <td><strong><?= e($row['status']) ?></strong></td>
                            <td>
                                <form method="post" action="">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="lapor_piket">
                                    <input type="hidden" name="jadwal_id" value="<?= (int) $row['id'] ?>">
                                    <select name="status">
                                        <?php foreach ($statusUserBoleh as $st): ?>
                                            <option value="<?= e($st) ?>" <?= $row['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="catatan" value="<?= e($row['catatan'] ?? '') ?>" placeholder="Catatan/bukti lapor...">
                                    <button type="submit" class="btn btn-sm btn-primary">Lapor</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <h2>Seluruh Jadwal Piket Kampus</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Hari</th>
                    <th>Shift</th>
                    <th>Mahasiswa</th>
                    <th>Lokasi / Area</th>
                    <th>Tugas</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($semuaJadwal)): ?>
                    <tr>
                        <td colspan="7">Belum ada jadwal piket kampus.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($semuaJadwal as $idx => $row): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td><?= e($row['hari']) ?></td>
                            <td><?= e(substr((string) $row['shift_mulai'], 0, 5)) ?> - <?= e(substr((string) $row['shift_selesai'], 0, 5)) ?></td>
                            <td><?= e($row['nama']) ?> (<?= e($row['nim']) ?>)</td>
                            <td><?= e($row['lokasi_area']) ?></td>
                            <td><?= e($row['tugas']) ?></td>
                            <td><?= e($row['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>