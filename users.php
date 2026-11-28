<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$judul = 'Manajemen Pengguna';
$aktif = 'users';
require __DIR__ . '/../includes/header.php';
?>
<h1>Manajemen Pengguna</h1>
<?php
require __DIR__ . '/../includes/user_table.php';
require __DIR__ . '/../includes/footer.php';
