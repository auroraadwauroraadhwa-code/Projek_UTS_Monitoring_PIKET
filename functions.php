<?php
// Fungsi bantu yang dipakai di banyak halaman.

// Sesuaikan dengan nama folder di htdocs. Kosongkan ('') jika proyek ada di root server.
const BASE_URL = '/Projek_UTS_Monitoring_PIKET/login_multilevel';

date_default_timezone_set('Asia/Jakarta');

// Mencegah XSS: semua data yang ditampilkan ke HTML harus lewat fungsi ini.
function e(?string $teks): string
{
    return htmlspecialchars($teks ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

// Mengambil input sebagai string. Input berupa array dianggap kosong.
function input(array $sumber, string $kunci): string
{
    $nilai = $sumber[$kunci] ?? '';
    return is_string($nilai) ? $nilai : '';
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

// Pesan sekali tampil (muncul di halaman berikutnya).
function set_flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if (!hash_equals(csrf_token(), input($_POST, 'csrf_token'))) {
        http_response_code(403);
        exit('Permintaan ditolak: token CSRF tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

// ---------- Aktivitas ----------
function log_activity(?int $userId, string $username, string $aktivitas): void
{
    $stmt = db()->prepare(
        'INSERT INTO activity_logs (user_id, username, aktivitas, ip_address) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $username, $aktivitas, $_SERVER['REMOTE_ADDR'] ?? 'cli']);
}
