<?php
// File pusat autentikasi. Setiap halaman WAJIB memuat file ini di baris pertama.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

const BATAS_DIAM = 1800; // otomatis logout setelah 30 menit tanpa aktivitas

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('LOGINSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,    // cookie tidak bisa dibaca JavaScript
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

// Header keamanan. no-store mencegah halaman terkunci muncul lagi lewat tombol Back.
header('Cache-Control: no-store, max-age=0');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'");

if (isset($_SESSION['user_id'], $_SESSION['last_seen'])
    && time() - $_SESSION['last_seen'] > BATAS_DIAM) {
    $_SESSION = [];
    session_regenerate_id(true);
    set_flash('info', 'Sesi Anda berakhir karena terlalu lama tidak aktif. Silakan login kembali.');
}
$_SESSION['last_seen'] = time();

// Data pengguna selalu diambil ulang dari database. Akibatnya, jika akun dihapus
// atau rolenya diubah admin, hak aksesnya langsung ikut berubah.
function current_user(): ?array
{
    static $user = false;

    if ($user === false) {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $stmt = db()->prepare(
                'SELECT id, nama, nim, username, role, created_at FROM users WHERE id = ?'
            );
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
            if ($user === null) {
                unset($_SESSION['user_id']);
            }
        }
    }
    return $user;
}

// Pengunjung yang belum login memiliki level "guest".
function current_role(): string
{
    return current_user()['role'] ?? 'guest';
}

function home_path(string $role): string
{
    return match ($role) {
        'admin' => 'admin/dashboard.php',
        'user'  => 'user/dashboard.php',
        default => 'auth/login.php',
    };
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        if (empty($_SESSION['flash'])) {
            set_flash('error', 'Silakan login terlebih dahulu.');
        }
        redirect('auth/login.php');
    }
    return $user;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        $judul = 'Akses Ditolak';
        require __DIR__ . '/header.php';
        echo '<section class="card center"><h1>403 - Akses Ditolak</h1>'
           . '<p class="muted">Anda tidak memiliki izin untuk membuka halaman ini.</p>'
           . '<a class="btn" href="' . e(url(home_path($user['role']))) . '">Kembali ke dashboard</a></section>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $user;
}

// Halaman login dan registrasi hanya untuk guest.
function require_guest(): void
{
    if (current_user() !== null) {
        redirect(home_path(current_role()));
    }
}

function login_user(array $user): void
{
    session_regenerate_id(true);          // mencegah session fixation
    unset($_SESSION['csrf_token']);       // token baru setelah login
    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['last_seen'] = time();
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'],
        ]);
    }
    session_destroy();
}
