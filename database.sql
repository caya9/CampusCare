-- =====================================================================
-- CampusCare - Sistem Informasi Pengaduan Fasilitas Kampus
-- Database Schema & Seed Data (MySQL / MariaDB - XAMPP)
-- =====================================================================
-- Akun Demo (password sudah di-hash dengan bcrypt / password_hash()):
--   Admin/Petugas : NIM ADMIN001  | email: admin@campuscare.ac.id  | Pass: Admin123!
--   Mahasiswa 1   : NIM 2023101001 | email: siti.rahma@student.ac.id | Pass: Password123!
--   Mahasiswa 2   : NIM 2023101002 | email: budi.santoso@student.ac.id | Pass: Password123!
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `campuscare_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `campuscare_db`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `ratings`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `complaint_status_history`;
DROP TABLE IF EXISTS `complaint_assignments`;
DROP TABLE IF EXISTS `complaint_evidence`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `technicians`;
DROP TABLE IF EXISTS `buildings`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. users
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `nim` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('mahasiswa','admin') NOT NULL DEFAULT 'mahasiswa',
  `study_program` VARCHAR(120) DEFAULT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `reset_token` VARCHAR(100) DEFAULT NULL,
  `reset_expires_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_nim` (`nim`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_reset_token` (`reset_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. categories
-- ---------------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `icon` VARCHAR(50) NOT NULL DEFAULT 'wrench',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. buildings
-- ---------------------------------------------------------------------
CREATE TABLE `buildings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `floors_count` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `description` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_buildings_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. technicians
-- ---------------------------------------------------------------------
CREATE TABLE `technicians` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `unit` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(25) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `specialty` VARCHAR(120) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_technicians_active` (`is_active`),
  KEY `idx_technicians_unit` (`unit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. complaints
-- ---------------------------------------------------------------------
CREATE TABLE `complaints` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_number` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `building_id` INT UNSIGNED NOT NULL,
  `floor` VARCHAR(30) NOT NULL,
  `room` VARCHAR(80) NOT NULL,
  `location_detail` VARCHAR(255) DEFAULT NULL,
  `title` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM(
    'Menunggu Verifikasi',
    'Perlu Informasi Tambahan',
    'Diproses',
    'Selesai',
    'Ditolak'
  ) NOT NULL DEFAULT 'Menunggu Verifikasi',
  `progress` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `rejection_reason` TEXT DEFAULT NULL,
  `info_request_note` TEXT DEFAULT NULL,
  `handling_result` TEXT DEFAULT NULL,
  `resolved_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_complaints_ticket` (`ticket_number`),
  KEY `idx_complaints_user` (`user_id`),
  KEY `idx_complaints_category` (`category_id`),
  KEY `idx_complaints_building` (`building_id`),
  KEY `idx_complaints_status` (`status`),
  KEY `idx_complaints_created` (`created_at`),
  KEY `idx_complaints_dup_check` (`category_id`, `building_id`, `room`),
  CONSTRAINT `fk_complaints_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_complaints_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_complaints_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. complaint_evidence
-- ---------------------------------------------------------------------
CREATE TABLE `complaint_evidence` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `uploaded_by` INT UNSIGNED NOT NULL,
  `evidence_type` ENUM('awal','sebelum','sesudah','tambahan') NOT NULL DEFAULT 'awal',
  `file_path` VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(255) DEFAULT NULL,
  `file_size` INT UNSIGNED DEFAULT NULL,
  `mime_type` VARCHAR(80) DEFAULT NULL,
  `caption` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_evidence_complaint` (`complaint_id`),
  KEY `idx_evidence_type` (`evidence_type`),
  CONSTRAINT `fk_evidence_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_evidence_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. complaint_assignments
-- ---------------------------------------------------------------------
CREATE TABLE `complaint_assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `technician_id` INT UNSIGNED NOT NULL,
  `assigned_by` INT UNSIGNED NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `is_current` TINYINT(1) NOT NULL DEFAULT 1,
  `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `unassigned_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_assignments_complaint` (`complaint_id`),
  KEY `idx_assignments_technician` (`technician_id`),
  KEY `idx_assignments_current` (`complaint_id`, `is_current`),
  CONSTRAINT `fk_assignments_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assignments_technician` FOREIGN KEY (`technician_id`) REFERENCES `technicians` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_assignments_admin` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. complaint_status_history
-- ---------------------------------------------------------------------
CREATE TABLE `complaint_status_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `changed_by` INT UNSIGNED NOT NULL,
  `old_status` VARCHAR(50) DEFAULT NULL,
  `new_status` VARCHAR(50) NOT NULL,
  `progress_value` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `note` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_history_complaint` (`complaint_id`),
  KEY `idx_history_created` (`created_at`),
  CONSTRAINT `fk_history_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. notifications
-- ---------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `complaint_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`, `is_read`),
  KEY `idx_notif_created` (`created_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notif_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. messages
-- ---------------------------------------------------------------------
CREATE TABLE `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `message` TEXT NOT NULL,
  `is_internal` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_complaint` (`complaint_id`),
  KEY `idx_messages_created` (`created_at`),
  CONSTRAINT `fk_messages_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. ratings
-- ---------------------------------------------------------------------
CREATE TABLE `ratings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `review` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ratings_complaint` (`complaint_id`),
  KEY `idx_ratings_user` (`user_id`),
  KEY `idx_ratings_score` (`rating`),
  CONSTRAINT `fk_ratings_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ratings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- SEED DATA
-- =====================================================================

-- Users (hashed via PHP password_hash(..., PASSWORD_BCRYPT))
INSERT INTO `users` (`id`, `name`, `nim`, `email`, `password`, `role`, `study_program`, `phone`, `is_active`, `created_at`) VALUES
(1, 'Drs. Hendra Wijaya', 'ADMIN001', 'admin@campuscare.ac.id', '$2y$10$22LNNUbUR//klafjvTGEs.XWg6Ey8ax.v6O2pK9oC2Lv6VkyHxl6a', 'admin', 'Unit Sarana & Prasarana', '081234567890', 1, '2026-08-01 08:00:00'),
(2, 'Siti Rahma Putri', '2023101001', 'siti.rahma@student.ac.id', '$2y$10$m9U5bClYN96GnVLdNjkIm.ujaRODrqg5FKynHvyq.cOhTvPHngbku', 'mahasiswa', 'Teknik Informatika', '081298765432', 1, '2026-08-15 09:30:00'),
(3, 'Budi Santoso', '2023101002', 'budi.santoso@student.ac.id', '$2y$10$m9U5bClYN96GnVLdNjkIm.ujaRODrqg5FKynHvyq.cOhTvPHngbku', 'mahasiswa', 'Teknik Elektro', '081345678901', 1, '2026-08-16 10:15:00'),
(4, 'Nadia Kusuma Dewi', '2024102015', 'nadia.kusuma@student.ac.id', '$2y$10$m9U5bClYN96GnVLdNjkIm.ujaRODrqg5FKynHvyq.cOhTvPHngbku', 'mahasiswa', 'Sistem Informasi', '082112233445', 1, '2026-09-01 11:00:00');

-- Categories (9 kategori wajib)
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `icon`) VALUES
(1, 'Listrik', 'listrik', 'Gangguan lampu, stop kontak, MCB, dan instalasi listrik.', 'zap'),
(2, 'AC', 'ac', 'Pendingin ruangan tidak dingin, bocor, berisik, atau mati.', 'wind'),
(3, 'Toilet', 'toilet', 'Kerusakan kran, closet, saluran air, pintu, atau fasilitas WC.', 'droplets'),
(4, 'Meja dan Kursi', 'meja-dan-kursi', 'Kerusakan meja kuliah, kursi patah, atau perlengkapan duduk.', 'armchair'),
(5, 'Wi-Fi', 'wi-fi', 'Jaringan internet lambat, putus, atau tidak terdeteksi.', 'wifi'),
(6, 'Proyektor', 'proyektor', 'Proyektor buram, mati, kabel HDMI rusak, atau layar bermasalah.', 'projector'),
(7, 'Kebersihan', 'kebersihan', 'Area kotor, sampah menumpuk, bau tidak sedap, atau genangan air.', 'sparkles'),
(8, 'Fasilitas Kelas', 'fasilitas-kelas', 'Papan tulis, spidol, pintu, jendela, gorden, atau sound system.', 'school'),
(9, 'Lainnya', 'lainnya', 'Kerusakan fasilitas kampus lainnya yang belum tercantum.', 'package');

-- Buildings
INSERT INTO `buildings` (`id`, `code`, `name`, `floors_count`, `description`) VALUES
(1, 'GD-A', 'Gedung A - Rektorat & Administrasi', 4, 'Kantor pimpinan, akademik, dan layanan kemahasiswaan.'),
(2, 'GD-B', 'Gedung B - Fakultas Teknik', 4, 'Ruang kuliah dan studio teknik.'),
(3, 'GD-C', 'Gedung C - Fakultas Ilmu Komputer', 5, 'Laboratorium komputer dan ruang perkuliahan TI/SI.'),
(4, 'GD-D', 'Gedung D - Fakultas Ekonomi & Bisnis', 4, 'Ruang kelas, ruang seminar, dan galeri investasi.'),
(5, 'GD-E', 'Gedung E - Perpustakaan & Auditorium', 3, 'Perpustakaan pusat, ruang baca, dan auditorium utama.'),
(6, 'GD-F', 'Gedung F - Laboratorium Terpadu', 3, 'Laboratorium praktikum lintas fakultas.');

-- Technicians
INSERT INTO `technicians` (`id`, `name`, `unit`, `phone`, `email`, `specialty`, `is_active`) VALUES
(1, 'Agus Prasetyo', 'Tim Kelistrikan & Mekanikal', '081270011223', 'agus.prasetyo@campuscare.ac.id', 'Instalasi Listrik & Panel', 1),
(2, 'Rudi Hartono', 'Tim HVAC & Pendingin', '081270022334', 'rudi.hartono@campuscare.ac.id', 'Servis AC & Ventilasi', 1),
(3, 'Dedi Kurniawan', 'Tim Jaringan & TI', '081270033445', 'dedi.kurniawan@campuscare.ac.id', 'Wi-Fi, Proyektor & Audio', 1),
(4, 'Slamet Riyadi', 'Tim Sipil & Plumbing', '081270044556', 'slamet.riyadi@campuscare.ac.id', 'Sanitasi, Pintu & Furnitur', 1),
(5, 'Wahyudi Saputra', 'Tim Kebersihan & Taman', '081270055667', 'wahyudi.saputra@campuscare.ac.id', 'Sanitasi Lingkungan & Kebersihan', 1);

-- Complaints (beragam status untuk demo dashboard & grafik)
INSERT INTO `complaints` (`id`, `ticket_number`, `user_id`, `category_id`, `building_id`, `floor`, `room`, `location_detail`, `title`, `description`, `is_anonymous`, `status`, `progress`, `rejection_reason`, `info_request_note`, `handling_result`, `resolved_at`, `created_at`, `updated_at`) VALUES
(1, 'CC-202610-0001', 2, 2, 3, 'Lantai 3', 'Lab Komputer 302', 'Sisi utara dekat jendela', 'AC Lab 302 bocor dan tidak dingin', 'AC di sisi utara meneteskan air cukup deras ke lantai dekat meja komputer nomor 12 dan suhu ruangan tetap panas sejak dua hari lalu.', 0, 'Selesai', 100, NULL, NULL, 'Saluran pembuangan AC telah dibersihkan, filter dicuci, dan freon ditambah. Suhu ruangan kembali normal di 21°C.', '2026-10-14 15:20:00', '2026-10-10 09:15:00', '2026-10-14 15:20:00'),
(2, 'CC-202610-0002', 3, 6, 2, 'Lantai 2', 'R.204', 'Plafon tengah ruang kelas', 'Proyektor mati mendadak saat perkuliahan', 'Proyektor tidak merespons saat dinyalakan menggunakan remote maupun tombol manual. Lampu indikator power berkedip merah.', 0, 'Selesai', 100, NULL, NULL, 'Kabel power dan lampu proyektor sudah diganti unit baru serta telah diuji tampil dengan laptop HDMI.', '2026-10-22 14:10:00', '2026-10-18 10:40:00', '2026-10-22 14:10:00'),
(3, 'CC-202611-0003', 4, 3, 4, 'Lantai 1', 'Toilet Barat Wanita', 'Bilik nomor 2', 'Kran air toilet bocor terus mengalir', 'Kran air di bilik kedua tidak dapat tertutup rapat sehingga air terus mengalir dan membuat lantai sangat licin.', 1, 'Selesai', 100, NULL, NULL, 'Seal dan unit kran telah diganti dengan yang baru. Tidak ditemukan kebocoran lanjutan setelah pengujian 30 menit.', '2026-11-06 11:45:00', '2026-11-03 08:20:00', '2026-11-06 11:45:00'),
(4, 'CC-202611-0004', 2, 5, 5, 'Lantai 2', 'Ruang Baca Umum', 'Area meja panjang selatan', 'Sinyal Wi-Fi sering putus di area baca selatan', 'Koneksi SSID Kampus-Student sering terputus setiap 5–10 menit terutama saat jam sibuk siang hari sehingga menghambat akses jurnal online.', 0, 'Diproses', 60, NULL, NULL, NULL, NULL, '2026-11-20 13:05:00', '2026-12-28 09:30:00'),
(5, 'CC-202611-0005', 3, 4, 2, 'Lantai 3', 'R.305', 'Baris ketiga dari depan', 'Tiga kursi kuliah patah pada bagian sandaran', 'Terdapat tiga kursi kuliah di baris ketiga yang sandaran kayunya patah dan bautnya kendor sehingga membahayakan mahasiswa.', 0, 'Ditolak', 0, 'Laporan duplikat dengan tiket pemeliharaan berkala Fakultas Teknik (#INT-2026-114) yang sedang dijadwalkan penggantian furnitur semester genap.', NULL, NULL, NULL, '2026-11-24 14:50:00', '2026-11-25 10:15:00'),
(6, 'CC-202612-0006', 2, 1, 3, 'Lantai 4', 'R.401', 'Deretan lampu belakang', 'Dua lampu LED kelas berkedip dan mati', 'Dua buah lampu TL/LED di bagian belakang kelas mati sehingga area tersebut cukup redup saat kuliah sore hari.', 0, 'Diproses', 40, NULL, NULL, NULL, NULL, '2026-12-18 16:00:00', '2026-12-29 10:20:00'),
(7, 'CC-202612-0007', 4, 8, 6, 'Lantai 1', 'Lab Fisika Dasar', 'Pintu masuk utama lab', 'Gagang pintu laboratorium macet', 'Gagang pintu sulit diputar dari dalam ruangan. Perlu segera ditangani agar tidak menghambat akses darurat.', 0, 'Perlu Informasi Tambahan', 10, NULL, 'Mohon informasikan kode pintu (Pintu Timur atau Pintu Barat) serta foto kondisi gagang pintu dari jarak dekat agar teknisi dapat membawa suku cadang yang sesuai.', NULL, NULL, '2026-12-26 10:00:00', '2026-12-27 14:00:00'),
(8, 'CC-202612-0008', 2, 7, 3, 'Lantai 2', 'Koridor Lift', 'Dekat tempat sampah lift timur', 'Tumpahan air kopi dan sampah di koridor lift', 'Ada tumpahan minuman dan wadah plastik berserakan di dekat lift timur sejak pagi. Cukup mengganggu kenyamanan dan berisiko terpeleset.', 1, 'Menunggu Verifikasi', 0, NULL, NULL, NULL, NULL, '2026-12-30 08:45:00', '2026-12-30 08:45:00'),
(9, 'CC-202612-0009', 3, 1, 1, 'Lantai 1', 'Lobby Utama', 'Stop kontak dekat kursi tunggu timur', 'Stop kontak area tunggu tidak mengalirkan listrik', 'Dua lubang stop kontak di dinding timur lobby tidak memiliki arus listrik saat digunakan untuk mengisi daya laptop.', 0, 'Menunggu Verifikasi', 0, NULL, NULL, NULL, NULL, '2026-12-31 09:10:00', '2026-12-31 09:10:00');

-- Assignments
INSERT INTO `complaint_assignments` (`complaint_id`, `technician_id`, `assigned_by`, `notes`, `is_current`, `assigned_at`) VALUES
(1, 2, 1, 'Segera cek saluran pembuangan kondensat dan tekanan freon AC unit 2.', 1, '2026-10-11 08:30:00'),
(2, 3, 1, 'Bawa lampu cadangan dan kabel HDMI 5 meter untuk pengujian.', 1, '2026-10-19 09:00:00'),
(3, 4, 1, 'Ganti unit kran dan pastikan tidak ada rembesan pada pipa.', 1, '2026-11-04 08:15:00'),
(4, 3, 1, 'Audit kepadatan kanal Access Point area baca selatan dan lakukan firmware update.', 1, '2026-11-22 10:00:00'),
(6, 1, 1, 'Periksa ballast dan stok lampu LED 18W di gudang sarpras.', 1, '2026-12-20 09:45:00');

-- Status History
INSERT INTO `complaint_status_history` (`complaint_id`, `changed_by`, `old_status`, `new_status`, `progress_value`, `note`, `created_at`) VALUES
(1, 2, NULL, 'Menunggu Verifikasi', 0, 'Pengaduan berhasil dikirim oleh mahasiswa.', '2026-10-10 09:15:00'),
(1, 1, 'Menunggu Verifikasi', 'Diproses', 30, 'Laporan diverifikasi dan teknisi HVAC ditugaskan ke lokasi.', '2026-10-11 08:30:00'),
(1, 1, 'Diproses', 'Diproses', 70, 'Saluran pembuangan telah dibersihkan, lanjut pengisian freon.', '2026-10-13 13:00:00'),
(1, 1, 'Diproses', 'Selesai', 100, 'Perbaikan selesai dan telah diuji nyala selama 1 jam.', '2026-10-14 15:20:00'),

(2, 3, NULL, 'Menunggu Verifikasi', 0, 'Pengaduan berhasil dikirim oleh mahasiswa.', '2026-10-18 10:40:00'),
(2, 1, 'Menunggu Verifikasi', 'Diproses', 50, 'Teknisi TI sedang memeriksa unit proyektor di R.204.', '2026-10-19 09:00:00'),
(2, 1, 'Diproses', 'Selesai', 100, 'Lampu proyektor telah diganti dan berfungsi normal.', '2026-10-22 14:10:00'),

(3, 4, NULL, 'Menunggu Verifikasi', 0, 'Pengaduan anonim berhasil dikirim.', '2026-11-03 08:20:00'),
(3, 1, 'Menunggu Verifikasi', 'Diproses', 40, 'Teknisi plumbing membawa kran pengganti ke Gedung D.', '2026-11-04 08:15:00'),
(3, 1, 'Diproses', 'Selesai', 100, 'Penggantian kran selesai, lantai sudah dikeringkan.', '2026-11-06 11:45:00'),

(4, 2, NULL, 'Menunggu Verifikasi', 0, 'Pengaduan berhasil dikirim oleh mahasiswa.', '2026-11-20 13:05:00'),
(4, 1, 'Menunggu Verifikasi', 'Diproses', 30, 'Pengaduan disetujui. Tim jaringan mulai menganalisis log Access Point.', '2026-11-22 10:00:00'),
(4, 1, 'Diproses', 'Diproses', 60, 'Access Point baru sedang dikonfigurasi untuk membagi beban koneksi.', '2026-12-28 09:30:00'),

(5, 3, NULL, 'Menunggu Verifikasi', 0, 'Pengaduan berhasil dikirim oleh mahasiswa.', '2026-11-24 14:50:00'),
(5, 1, 'Menunggu Verifikasi', 'Ditolak', 0, 'Laporan duplikat dengan tiket pemeliharaan berkala Fakultas Teknik (#INT-2026-114).', '2026-11-25 10:15:00'),

(6, 2, NULL, 'Menunggu Verifikasi', 0, 'Pengaduan berhasil dikirim oleh mahasiswa.', '2026-12-18 16:00:00'),
(6, 1, 'Menunggu Verifikasi', 'Diproses', 40, 'Tim kelistrikan telah mengecek panel dan memesan stok lampu pengganti.', '2026-12-29 10:20:00'),

(7, 4, NULL, 'Menunggu Verifikasi', 0, 'Pengaduan berhasil dikirim oleh mahasiswa.', '2026-12-26 10:00:00'),
(7, 1, 'Menunggu Verifikasi', 'Perlu Informasi Tambahan', 10, 'Mohon konfirmasi kode pintu dan foto gagang pintu dari jarak dekat.', '2026-12-27 14:00:00'),

(8, 2, NULL, 'Menunggu Verifikasi', 0, 'Pengaduan anonim berhasil dikirim.', '2026-12-30 08:45:00'),
(9, 3, NULL, 'Menunggu Verifikasi', 0, 'Pengaduan berhasil dikirim oleh mahasiswa.', '2026-12-31 09:10:00');

-- Messages (Diskusi antara mahasiswa & petugas)
INSERT INTO `messages` (`complaint_id`, `sender_id`, `message`, `is_internal`, `created_at`) VALUES
(4, 2, 'Pak, siang tadi sekitar jam 13.00 koneksi di meja dekat jendela masih putus nyambung.', 0, '2026-12-21 13:20:00'),
(4, 1, 'Terima kasih atas laporannya. Saat ini tim jaringan sedang menambah unit Access Point cadangan dan menargetkan selesai minggu ini.', 0, '2026-12-22 09:10:00'),
(6, 1, 'Teknisi akan melakukan penggantian lampu di luar jam kuliah agar tidak mengganggu kelas.', 0, '2026-12-29 10:25:00'),
(7, 1, 'Halo Nadia, bisa bantu konfirmasi apakah pintu yang dimaksud menghadap ke koridor Timur atau Barat?', 0, '2026-12-27 14:02:00');

-- Notifications
INSERT INTO `notifications` (`user_id`, `complaint_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(2, 1, 'Pengaduan Selesai', 'Pengaduan CC-202610-0001 (AC Lab 302 bocor dan tidak dingin) telah selesai ditangani. Silakan berikan rating.', 'success', 1, '2026-10-14 15:20:00'),
(2, 4, 'Progres Diperbarui (60%)', 'Tim jaringan memperbarui progres pengaduan CC-202611-0004 menjadi 60%.', 'info', 0, '2026-12-28 09:30:00'),
(2, 6, 'Pengaduan Sedang Diproses', 'Pengaduan CC-202612-0006 telah diverifikasi dan ditugaskan ke teknisi Agus Prasetyo.', 'info', 0, '2026-12-29 10:20:00'),
(2, 8, 'Pengaduan Berhasil Dikirim', 'Terima kasih, laporan Anda dengan nomor CC-202612-0008 sedang menunggu verifikasi petugas.', 'info', 0, '2026-12-30 08:45:00'),
(3, 5, 'Pengaduan Ditolak', 'Pengaduan CC-202611-0005 ditolak: Laporan duplikat dengan tiket pemeliharaan berkala Fakultas Teknik (#INT-2026-114).', 'danger', 1, '2026-11-25 10:15:00'),
(3, 9, 'Pengaduan Berhasil Dikirim', 'Laporan CC-202612-0009 telah diterima sistem dan menunggu verifikasi petugas.', 'info', 0, '2026-12-31 09:10:00'),
(4, 7, 'Perlu Informasi Tambahan', 'Petugas meminta informasi tambahan untuk pengaduan CC-202612-0007. Silakan balas melalui halaman detail.', 'warning', 0, '2026-12-27 14:00:00'),
(1, 8, 'Pengaduan Baru Masuk', 'Terdapat pengaduan baru CC-202612-0008 (Tumpahan air kopi dan sampah di koridor lift) yang menunggu verifikasi.', 'info', 0, '2026-12-30 08:45:00'),
(1, 9, 'Pengaduan Baru Masuk', 'Terdapat pengaduan baru CC-202612-0009 (Stop kontak area tunggu tidak mengalirkan listrik) dari Budi Santoso.', 'info', 0, '2026-12-31 09:10:00');

-- Ratings
INSERT INTO `ratings` (`complaint_id`, `user_id`, `rating`, `review`, `created_at`) VALUES
(1, 2, 5, 'Penanganan cepat dan AC Lab 302 sekarang kembali dingin. Terima kasih tim HVAC dan CampusCare!', '2026-10-15 09:00:00'),
(2, 3, 4, 'Proyektor sudah berfungsi normal kembali. Akan lebih baik jika konfirmasi jadwal pengerjaan bisa lebih awal.', '2026-10-23 11:30:00'),
(3, 4, 5, 'Kran langsung diganti dan area toilet kembali bersih serta aman digunakan.', '2026-11-06 16:00:00');
