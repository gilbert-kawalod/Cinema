-- ============================================================
--  cinema.sql
--  Skema database sistem pemesanan tiket bioskop (MySQL / MariaDB)
--
--  Cara import:
--    phpMyAdmin : tab Import -> pilih file ini
--    Terminal   : mysql -u root -p < cinema.sql
--
--  Catatan: file ini menghapus tabel lama (DROP TABLE IF EXISTS)
--  supaya bisa di-import ulang saat development.
-- ============================================================

CREATE DATABASE IF NOT EXISTS cinema
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE cinema;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detail_pemesanan;
DROP TABLE IF EXISTS pemesanan;
DROP TABLE IF EXISTS jadwal_tayang;
DROP TABLE IF EXISTS ruangan;
DROP TABLE IF EXISTS films;
DROP TABLE IF EXISTS admin;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- users: akun pelanggan (register + login)
-- ------------------------------------------------------------
CREATE TABLE users (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama        VARCHAR(100) NOT NULL,
  email       VARCHAR(100) NOT NULL,
  password    VARCHAR(255) NOT NULL COMMENT 'hash bcrypt, bukan teks biasa',
  no_hp       VARCHAR(20)  NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- admin: akun pengelola (tanpa register, dibuat lewat seeder)
-- ------------------------------------------------------------
CREATE TABLE admin (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username    VARCHAR(50)  NOT NULL,
  password    VARCHAR(255) NOT NULL COMMENT 'hash bcrypt, bukan teks biasa',
  nama        VARCHAR(100) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- films
-- ------------------------------------------------------------
CREATE TABLE films (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  judul        VARCHAR(150) NOT NULL,
  sinopsis     TEXT         NULL,
  genre        VARCHAR(100) NULL,
  durasi       INT UNSIGNED NULL COMMENT 'dalam menit',
  rating_usia  VARCHAR(10)  NULL,
  poster       VARCHAR(255) NOT NULL COMMENT 'portrait 2:3, untuk kartu/daftar film',
  banner       VARCHAR(255) NULL     COMMENT 'landscape 16:9, untuk hero/fullscreen',
  trailer_url  VARCHAR(500) NULL     COMMENT 'link penuh, boleh dari platform mana saja',
  status       ENUM('now_showing','coming_soon') NOT NULL DEFAULT 'coming_soon',
  PRIMARY KEY (id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- ruangan: ukuran grid kursi per studio
-- ------------------------------------------------------------
CREATE TABLE ruangan (
  id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  nama_ruangan  VARCHAR(50)      NOT NULL COMMENT 'misal: Studio 1',
  jumlah_baris  TINYINT UNSIGNED NOT NULL COMMENT 'baris A, B, C, ... (maks 26)',
  jumlah_kolom  TINYINT UNSIGNED NOT NULL COMMENT 'nomor kursi per baris',
  PRIMARY KEY (id),
  CONSTRAINT chk_ruangan_baris CHECK (jumlah_baris BETWEEN 1 AND 26),
  CONSTRAINT chk_ruangan_kolom CHECK (jumlah_kolom >= 1)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- jadwal_tayang
-- ------------------------------------------------------------
CREATE TABLE jadwal_tayang (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  film_id     INT UNSIGNED  NOT NULL,
  ruangan_id  INT UNSIGNED  NOT NULL,
  tanggal     DATE          NOT NULL,
  jam_mulai   TIME          NOT NULL,
  harga       DECIMAL(10,2) NOT NULL,
  deleted_at  DATETIME      NULL,
  active_slot TINYINT GENERATED ALWAYS AS (IF(deleted_at IS NULL, 1, NULL)) STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uq_jadwal_ruangan_waktu (ruangan_id, tanggal, jam_mulai, active_slot),
  KEY idx_jadwal_deleted_date (deleted_at, tanggal, jam_mulai),
  KEY idx_jadwal_film (film_id),
  CONSTRAINT fk_jadwal_film
    FOREIGN KEY (film_id)    REFERENCES films (id)   ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_jadwal_ruangan
    FOREIGN KEY (ruangan_id) REFERENCES ruangan (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- pemesanan
-- ------------------------------------------------------------
CREATE TABLE pemesanan (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED  NOT NULL,
  jadwal_id     INT UNSIGNED  NOT NULL,
  kode_booking  VARCHAR(20)   NOT NULL COMMENT 'kode acak untuk tiket, misal CNM-8K3F9Q',
  total_harga   DECIMAL(10,2) NOT NULL,
  status        ENUM('paid','cancelled') NOT NULL DEFAULT 'paid'
                COMMENT 'tanpa payment gateway: pesanan dianggap langsung lunas',
  metode_bayar  ENUM('transfer','qris','ewallet','tunai') NOT NULL
                COMMENT 'label pilihan user saja, pembayaran hanya simulasi',
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pemesanan_kode (kode_booking),
  KEY idx_pemesanan_user (user_id),
  KEY idx_pemesanan_jadwal (jadwal_id),
  CONSTRAINT fk_pemesanan_user
    FOREIGN KEY (user_id)   REFERENCES users (id)         ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_pemesanan_jadwal
    FOREIGN KEY (jadwal_id) REFERENCES jadwal_tayang (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- detail_pemesanan: satu baris per kursi
--
-- Catatan: unique (jadwal_id, kode_kursi) tidak melihat status
-- pemesanan. Saat pemesanan di-cancel, HAPUS baris detail-nya
-- supaya kursi bisa dipesan lagi.
-- ------------------------------------------------------------
CREATE TABLE detail_pemesanan (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  pemesanan_id  INT UNSIGNED  NOT NULL,
  jadwal_id     INT UNSIGNED  NOT NULL,
  kode_kursi    VARCHAR(5)    NOT NULL COMMENT 'misal: A1, B7',
  harga         DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_jadwal_kursi (jadwal_id, kode_kursi),
  KEY idx_detail_pemesanan (pemesanan_id),
  CONSTRAINT fk_detail_pemesanan
    FOREIGN KEY (pemesanan_id) REFERENCES pemesanan (id)     ON DELETE CASCADE  ON UPDATE CASCADE,
  CONSTRAINT fk_detail_jadwal
    FOREIGN KEY (jadwal_id)    REFERENCES jadwal_tayang (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;
