<?php
// Validasi data akun. Dipakai oleh registrasi, tambah akun, edit akun, dan pembuatan admin.

function user_input(array $sumber): array
{
    return [
        'nama'     => trim(input($sumber, 'nama')),
        'nim'      => trim(input($sumber, 'nim')),
        'username' => strtolower(trim(input($sumber, 'username'))),
    ];
}

/**
 * @param array $data       hasil user_input()
 * @param int   $abaikanId  ID akun yang sedang diedit (0 untuk akun baru)
 * @return string[]         daftar pesan error; kosong berarti valid
 */
function validate_user(array $data, int $abaikanId = 0): array
{
    $errors = [];

    if (!preg_match('/^[\p{L}\p{M} .,\'\-]{3,100}$/u', $data['nama'])) {
        $errors[] = 'Nama lengkap harus 3-100 karakter (huruf, spasi, titik, koma, petik, atau strip).';
    }
    if (!preg_match('/^[A-Za-z0-9.\-]{5,20}$/D', $data['nim'])) {
        $errors[] = 'NIM harus 5-20 karakter (angka, huruf, titik, atau strip).';
    }
    if (!preg_match('/^[a-z0-9_]{4,30}$/D', $data['username'])) {
        $errors[] = 'Username harus 4-30 karakter (huruf, angka, atau garis bawah).';
    }

    // Cek keunikan NIM dan username.
    foreach (['nim' => 'NIM', 'username' => 'Username'] as $kolom => $label) {
        // $kolom berasal dari daftar tetap di atas, bukan dari input pengguna.
        $stmt = db()->prepare("SELECT 1 FROM users WHERE $kolom = ? AND id <> ?");
        $stmt->execute([$data[$kolom], $abaikanId]);
        if ($stmt->fetchColumn()) {
            $errors[] = "$label sudah digunakan.";
        }
    }
    return $errors;
}

function validate_password(string $password, string $konfirmasi): array
{
    $errors = [];
    if (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if (strlen($password) > 72) {
        $errors[] = 'Password maksimal 72 byte (batas algoritma bcrypt).';
    }
    if (str_contains($password, "\0")) {
        $errors[] = 'Password mengandung karakter yang tidak diizinkan.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Password dan konfirmasi password tidak sama.';
    }
    return $errors;
}

// Kode SQLSTATE 23000 = melanggar constraint, misalnya UNIQUE.
// Terjadi jika dua orang mendaftarkan data yang sama pada saat bersamaan.
function is_duplicate_error(PDOException $e): bool
{
    return $e->getCode() === '23000';
}
