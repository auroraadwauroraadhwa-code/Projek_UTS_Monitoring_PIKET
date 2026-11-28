<?php
// Koneksi database memakai PDO. Sesuaikan jika pengaturan MySQL Anda berbeda.
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'db_login_multilevel';
const DB_USER = 'root';   // bawaan XAMPP
const DB_PASS = '';       // bawaan XAMPP: kosong

function db(): PDO
{
    static $pdo = null;   // koneksi cukup dibuat sekali per request

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT
             . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // prepared statement asli
            ]);
            $pdo->exec("SET time_zone = '+07:00'");    // WIB
        } catch (PDOException $e) {
            // Detail error dicatat di log server, tidak ditampilkan ke pengunjung.
            error_log($e->getMessage());
            http_response_code(500);
            exit('Koneksi database gagal. Pastikan MySQL aktif dan database.sql sudah di-import.');
        }
    }
    return $pdo;
}
