# Sistem Login Multi-Level (PHP Native + MySQL)

## 1. Konsep singkat

- **Autentikasi** memeriksa siapa pengguna (username dan password).
- **Otorisasi** memeriksa apa yang boleh dibuka (role). Keduanya diperiksa PHP di server.

| Level | Cara dikenali | Hak akses |
| --- | --- | --- |
| guest | belum login (tidak disimpan di database) | beranda, login, registrasi |
| user | `role = 'user'` | dashboard user, profil sendiri |
| admin | `role = 'admin'` | dashboard admin, kelola akun, aktivitas, profil sendiri |

## 2. Struktur folder

```
login_multilevel/
├── .htaccess               blokir file .sql dan .md
├── index.php               halaman publik
├── database.sql            struktur database
├── PANDUAN.md
├── config/
│   ├── .htaccess
│   └── database.php        koneksi PDO
├── includes/
│   ├── .htaccess
│   ├── auth.php            session, cek login dan role
│   ├── functions.php       escape, redirect, CSRF, pesan, log
│   ├── validation.php      validasi data akun
│   ├── header.php          kepala halaman dan sidebar
│   ├── footer.php          penutup halaman
│   ├── error_list.php      daftar pesan error
│   ├── user_table.php      tabel dan pencarian pengguna
│   └── user_form.php       form tambah dan edit
├── assets/css/style.css    tema gelap
├── assets/js/script.js     menu mobile, konfirmasi hapus
├── auth/                   login.php, register.php, logout.php
├── admin/                  dashboard.php, users.php, create_user.php,
│                           edit_user.php, delete_user.php
├── user/                   dashboard.php, profile.php
└── tools/
    ├── .htaccess
    └── create_admin.php    membuat admin lewat terminal
```

File `.htaccess` diawali titik, sehingga bisa tersembunyi di sebagian pengelola file. Pastikan ikut tersalin.

## 3. Menjalankan dengan XAMPP

Gunakan XAMPP dengan **PHP 8.1 atau lebih baru**.

1. Ekstrak ZIP, lalu salin folder `login_multilevel` ke `C:\xampp\htdocs\`.
   Hasilnya harus `C:\xampp\htdocs\login_multilevel\index.php`.
2. Buka XAMPP Control Panel, klik **Start** pada **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, pilih `database.sql`, lalu klik **Import** / **Go**.
4. Jika user atau password MySQL Anda bukan bawaan (`root` tanpa password), ubah `config/database.php`.
5. Buat akun admin pertama (bagian 4).
6. Buka `http://localhost/login_multilevel/`.

Jika nama folder diganti, ubah juga `BASE_URL` di `includes/functions.php`.

## 4. Membuat akun admin awal

Proyek ini sengaja **tidak punya password bawaan**. Password bawaan yang tertulis di tugas atau repositori bisa diketahui siapa saja.

Buka Command Prompt, lalu jalankan:

```
cd C:\xampp\htdocs\login_multilevel
C:\xampp\php\php.exe tools\create_admin.php
```

Isi nama, NIM atau nomor induk, username, dan password (minimal 8 karakter) sesuai pilihan Anda.
Password terlihat saat diketik, jadi pastikan tidak ada yang melihat layar. Setelah itu jalankan `cls`.

- Script menolak dijalankan lewat browser.
- Password langsung diubah menjadi hash bcrypt.
- Di Linux/macOS: `php tools/create_admin.php` (macOS XAMPP: `/Applications/XAMPP/bin/php`).

Admin berikutnya dapat dibuat lewat menu **Tambah Akun**.

## 5. Uji coba cepat (cocok untuk demo)

| Langkah | Hasil yang diharapkan |
| --- | --- |
| Buka `admin/dashboard.php` tanpa login | dialihkan ke login |
| Daftar akun baru | berhasil, role `user` |
| Daftar lagi dengan NIM atau username sama | ditolak |
| Login user, lalu ketik alamat `admin/users.php` | 403 Akses Ditolak |
| Login admin | dashboard admin terbuka |
| Tambah, cari, edit, ubah role, hapus akun | berhasil |
| Lihat baris akun admin yang sedang login | tidak ada tombol Hapus |
| Logout, lalu tekan Back dan muat ulang | tetap harus login |

## 6. Masalah yang sering muncul

| Gejala | Solusi |
| --- | --- |
| "Koneksi database gagal" | Aktifkan MySQL, import `database.sql`, cek `config/database.php`. Jika port MySQL diubah, ubah `DB_PORT`. |
| Tampilan tanpa CSS atau link 404 | Cocokkan `BASE_URL` dengan nama folder. |
| "token CSRF tidak valid" | Muat ulang halaman form, lalu kirim lagi. |
| MySQL XAMPP tidak mau Start | Periksa apakah port 3306 dipakai MySQL lain. |
| Lupa password admin | Buat admin baru lewat `create_admin.php` (username dan NIM berbeda). |

## 7. Batas program

Program ini untuk belajar di komputer lokal. Sebelum dipasang online, tambahkan:

- HTTPS.
- Pembatasan percobaan login (anti brute force).
- Password MySQL dan akun database selain `root`.
- Pemutusan sesi lain saat password diganti. Saat ini sesi yang sudah login tetap berjalan.
