-- Database untuk Sistem Login Multi-Level
-- Cara pakai: phpMyAdmin > tab Import > pilih file ini > klik Import / Go

CREATE DATABASE IF NOT EXISTS db_login_multilevel
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE db_login_multilevel;

CREATE TABLE IF NOT EXISTS users (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama       VARCHAR(100) NOT NULL,
  nim        VARCHAR(20)  NOT NULL,
  username   VARCHAR(30)  NOT NULL,
  password   VARCHAR(255) NOT NULL,          -- berisi HASH, bukan password asli
  role       ENUM('admin','user') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_nim (nim),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  username   VARCHAR(30)  NOT NULL,          -- disalin agar riwayat tetap terbaca
  aktivitas  VARCHAR(150) NOT NULL,
  ip_address VARCHAR(45)  NOT NULL,          -- 45 karakter cukup untuk IPv6
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
