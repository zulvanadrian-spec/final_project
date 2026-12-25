-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 25, 2026 at 06:30 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_projek_akhir`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id_admin` int NOT NULL,
  `id_user` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id_admin`, `id_user`) VALUES
(2, 26);

-- --------------------------------------------------------

--
-- Table structure for table `divisi`
--

CREATE TABLE `divisi` (
  `id_divisi` int NOT NULL,
  `id_event` int NOT NULL,
  `nama_divisi` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kuota` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `divisi`
--

INSERT INTO `divisi` (`id_divisi`, `id_event`, `nama_divisi`, `kuota`) VALUES
(12, 9, 'Dokumentasi & Publikasi', 3),
(14, 9, 'Keamanan', 5),
(15, 9, 'Administrasi', 3),
(16, 10, 'Konsumsi', 4),
(17, 11, 'Kordinator Lapangan', 6),
(18, 11, 'Keamanan', 6),
(19, 11, 'Konsumsi', 6),
(20, 11, 'Dokumentasi & Publikasi', 3),
(21, 11, 'Logistik', 6),
(23, 10, 'Publikasi & Dokumentasi', 3),
(24, 10, 'Kordinasi Lapangan', 3),
(25, 13, 'Kordinator Lapangan', 5),
(26, 13, 'Publikasi & Dokumentasi', 3);

-- --------------------------------------------------------

--
-- Table structure for table `event`
--

CREATE TABLE `event` (
  `id_event` int NOT NULL,
  `id_rekruter` int NOT NULL,
  `nama_event` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_event` date NOT NULL,
  `status_event` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'direncanakan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `event`
--

INSERT INTO `event` (`id_event`, `id_rekruter`, `nama_event`, `tanggal_event`, `status_event`) VALUES
(9, 10, 'UBP Runn 27', '2027-03-11', 'direncanakan'),
(10, 10, 'Boot Camp UI-UX Designer', '2026-12-29', 'open_recruitment'),
(11, 12, 'Inaugurasi FIK', '2027-10-08', 'open_recruitment'),
(13, 11, 'Seminnar Kebangsaan', '2027-01-02', 'open_recruitment');

-- --------------------------------------------------------

--
-- Table structure for table `mahasiswa`
--

CREATE TABLE `mahasiswa` (
  `id_mahasiswa` int NOT NULL,
  `id_user` int NOT NULL,
  `nim` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prodi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `angkatan` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `mahasiswa`
--

INSERT INTO `mahasiswa` (`id_mahasiswa`, `id_user`, `nim`, `tanggal_lahir`, `jenis_kelamin`, `no_hp`, `prodi`, `angkatan`) VALUES
(12, 29, '2541234567890', '2007-05-23', 'laki-laki', '084567890123', 'Teknik Mesin', '2025'),
(14, 33, '251234567890', '2006-02-27', 'perempuan', '085678901234', 'Akuntansi', '2023'),
(15, 35, '2541789012345', NULL, NULL, '08098765432', NULL, NULL),
(16, 36, '25416653645', NULL, NULL, '08638219132', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pendaftaran`
--

CREATE TABLE `pendaftaran` (
  `id_pendaftaran` int NOT NULL,
  `id_mahasiswa` int NOT NULL,
  `id_divisi` int NOT NULL,
  `tanggal_pendaftaran` datetime NOT NULL,
  `status_pendaftaran` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pendaftaran`
--

INSERT INTO `pendaftaran` (`id_pendaftaran`, `id_mahasiswa`, `id_divisi`, `tanggal_pendaftaran`, `status_pendaftaran`) VALUES
(6, 12, 14, '2026-12-08 19:59:54', 'diterima'),
(7, 12, 16, '2026-12-12 16:06:25', 'diterima'),
(8, 14, 12, '2026-12-17 21:35:38', 'diterima'),
(9, 12, 15, '2026-12-18 22:15:27', 'diterima'),
(10, 15, 16, '2026-12-23 14:00:58', 'ditolak'),
(11, 16, 16, '2026-12-23 14:03:21', 'menunggu'),
(12, 14, 26, '2026-12-25 09:54:56', 'diterima'),
(13, 12, 25, '2026-12-25 09:55:20', 'diterima');

-- --------------------------------------------------------

--
-- Table structure for table `pengajuan_rekruter`
--

CREATE TABLE `pengajuan_rekruter` (
  `id_pengajuan` int NOT NULL,
  `id_user` int NOT NULL,
  `id_admin` int DEFAULT NULL,
  `program_studi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `berkas` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_pengajuan` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `tanggal_pengajuan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengajuan_rekruter`
--

INSERT INTO `pengajuan_rekruter` (`id_pengajuan`, `id_user`, `id_admin`, `program_studi`, `berkas`, `status_pengajuan`, `catatan`, `tanggal_pengajuan`) VALUES
(16, 27, 2, 'teknik informatika', 'sk_1796640612_738860b1.png', 'disetujui', 'anda telah diterima sebagai rekruter', '2026-12-07 17:50:12'),
(17, 28, 2, 'Teknik Informatika', 'sk_1796721494_5aeb8a87.pdf', 'disetujui', 'Selamat Bergabung!!!, Anda telah diterima sebagai Rekruter!!', '2026-12-08 16:18:14'),
(18, 30, 2, 'teknik mesin', 'sk_1797066929_ac8fbc5f.pdf', 'disetujui', 'Selamat bergabung, anda telah diterima sebagai Rekruter di Apikasi kami', '2026-12-12 16:15:29'),
(21, 37, NULL, 'Teknik Industri', 'sk_1798179975_f58a7721.pdf', 'menunggu', NULL, '2026-12-25 13:26:15');

-- --------------------------------------------------------

--
-- Table structure for table `rekruter`
--

CREATE TABLE `rekruter` (
  `id_rekruter` int NOT NULL,
  `id_user` int NOT NULL,
  `program_studi` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rekruter`
--

INSERT INTO `rekruter` (`id_rekruter`, `id_user`, `program_studi`) VALUES
(10, 27, 'teknik informatika'),
(11, 28, 'Teknik Informatika'),
(12, 30, 'teknik mesin');

-- --------------------------------------------------------

--
-- Table structure for table `review`
--

CREATE TABLE `review` (
  `id_review` int NOT NULL,
  `id_pendaftaran` int NOT NULL,
  `id_rekruter` int NOT NULL,
  `keputusan` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `waktu_review` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `review`
--

INSERT INTO `review` (`id_review`, `id_pendaftaran`, `id_rekruter`, `keputusan`, `catatan`, `waktu_review`) VALUES
(6, 6, 10, 'diterima', 'Selamat diterima! Info grup kepanitiaan akan dikirim via WhatsApp.', '2026-12-08 20:02:19'),
(7, 7, 10, 'diterima', 'Selaat Bergabung!!', '2026-12-12 16:07:18'),
(8, 8, 10, 'diterima', 'Selamat diterima! Info grup kepanitiaan akan dikirim via WhatsApp.', '2026-12-18 22:17:50'),
(9, 9, 10, 'diterima', 'Selamat diterima! Info grup kepanitiaan akan dikirim via WhatsApp.', '2026-12-18 22:19:51'),
(10, 10, 10, 'ditolak', 'Mohon maaf, profil belum sesuai kebutuhan divisi saat ini.', '2026-12-23 14:05:48'),
(11, 12, 11, 'diterima', 'Selamat diterima! Info grup kepanitiaan akan dikirim via WhatsApp.', '2026-12-25 09:56:13'),
(12, 13, 11, 'diterima', 'Selamat diterima! Info grup kepanitiaan akan dikirim via WhatsApp.', '2026-12-25 10:36:14');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id_user` int NOT NULL,
  `role` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_user` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id_user`, `role`, `nama_user`, `email`, `password`) VALUES
(26, 'admin', 'Zulavanadriansa Futra', 'demosylvara+admin@gmail.com', '$2y$10$U1zEOEpSFpsAIccVsuv28OhNlxH3OJqCu6fNoMz6ZdzvzE9QNcwCa'),
(27, 'rekruter', 'Siti Maghfirah Rahmadhany', 'demosylvara+rekruter2@gmail.com', '$2y$10$xTmZ3BzUkNv0x4jIC4i7mu1.U2YcLf39AAYptKxQbrkhWcZIJxvSq'),
(28, 'rekruter', 'Dimas Rizal Tiansyah', 'demosylvara+rekruter3@gmail.com', '$2y$10$02joJ2wBEJxRH/Chkk3NHe3WFDpbHlt3FbbkuzTlaLiK2Kp2Uv6jy'),
(29, 'mahasiswa', 'zulvan adrian', 'demosylvara+mahasiswa@gmail.com', '$2y$10$Fx3u2b/f61sZ4TnQZw.YzuCKtXD/uw3mqdSVFJOTLRc5Q1mi9L7rG'),
(30, 'rekruter', 'Ray Hanung Bintang Mahatma', 'zulvanadrian+rekruter@gmail.com', '$2y$10$zsr.jojaJ3XJ5uR3AnYZSePqH4DBa91po3Nr/r6XW5zTMlrxpjsBS'),
(33, 'mahasiswa', 'Flora Shafiq', 'demosylvara+mahasiswa2@gmail.com', '$2y$10$S/eKf0kZDuLOdK12ggaS.uzPJIAKnqGtsVyfsRGABporChtJwySCK'),
(35, 'mahasiswa', 'Jenna Ortega', 'zulvanadrian+jenna@gmail.com', '$2y$10$25I4tZRnNd20W6Gt/44ozuaDiCBMUzwO5fjIqztMVnvliYVAiXRve'),
(36, 'mahasiswa', 'Steve Subianto', 'zulvanadrian+steve@gmail.com', '$2y$10$4a.wqg4/ZOx7cLrI4jeIteP.daE9D46Na7Sl9.6AnUWuqWHioDZe6'),
(37, 'rekruter', 'Budi Rakabuming', 'demosylvara+budi@gmail.com', '$2y$10$mbv1PB86eWjohkQz2HSrXuVulYVK88xq8A9knACyulye/n8fYbgEG');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `id_user` (`id_user`);

--
-- Indexes for table `divisi`
--
ALTER TABLE `divisi`
  ADD PRIMARY KEY (`id_divisi`),
  ADD KEY `fk_divisi_event` (`id_event`);

--
-- Indexes for table `event`
--
ALTER TABLE `event`
  ADD PRIMARY KEY (`id_event`),
  ADD KEY `fk_event_panitia` (`id_rekruter`);

--
-- Indexes for table `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD PRIMARY KEY (`id_mahasiswa`),
  ADD UNIQUE KEY `id_user` (`id_user`),
  ADD UNIQUE KEY `nim` (`nim`);

--
-- Indexes for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD PRIMARY KEY (`id_pendaftaran`),
  ADD UNIQUE KEY `uq_mahasiswa_divisi` (`id_mahasiswa`,`id_divisi`),
  ADD KEY `fk_pendaftaran_divisi` (`id_divisi`),
  ADD KEY `idx_pendaftaran_status` (`status_pendaftaran`),
  ADD KEY `id_pendaftaran` (`id_pendaftaran`,`id_mahasiswa`,`id_divisi`,`tanggal_pendaftaran`,`status_pendaftaran`);

--
-- Indexes for table `pengajuan_rekruter`
--
ALTER TABLE `pengajuan_rekruter`
  ADD PRIMARY KEY (`id_pengajuan`),
  ADD KEY `fk_pengajuan_admin` (`id_admin`),
  ADD KEY `idx_pengajuan_user` (`id_user`);

--
-- Indexes for table `rekruter`
--
ALTER TABLE `rekruter`
  ADD PRIMARY KEY (`id_rekruter`),
  ADD UNIQUE KEY `id_user` (`id_user`);

--
-- Indexes for table `review`
--
ALTER TABLE `review`
  ADD PRIMARY KEY (`id_review`),
  ADD UNIQUE KEY `idx_review_pendaftaran` (`id_pendaftaran`) USING BTREE,
  ADD KEY `idx_review_panitia` (`id_rekruter`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id_admin` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `divisi`
--
ALTER TABLE `divisi`
  MODIFY `id_divisi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `event`
--
ALTER TABLE `event`
  MODIFY `id_event` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `mahasiswa`
--
ALTER TABLE `mahasiswa`
  MODIFY `id_mahasiswa` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  MODIFY `id_pendaftaran` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `pengajuan_rekruter`
--
ALTER TABLE `pengajuan_rekruter`
  MODIFY `id_pengajuan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `rekruter`
--
ALTER TABLE `rekruter`
  MODIFY `id_rekruter` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `review`
--
ALTER TABLE `review`
  MODIFY `id_review` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin`
--
ALTER TABLE `admin`
  ADD CONSTRAINT `fk_admin_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `divisi`
--
ALTER TABLE `divisi`
  ADD CONSTRAINT `fk_divisi_event` FOREIGN KEY (`id_event`) REFERENCES `event` (`id_event`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `event`
--
ALTER TABLE `event`
  ADD CONSTRAINT `fk_event_panitia` FOREIGN KEY (`id_rekruter`) REFERENCES `rekruter` (`id_rekruter`) ON UPDATE CASCADE;

--
-- Constraints for table `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD CONSTRAINT `fk_mahasiswa_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD CONSTRAINT `fk_pendaftaran_divisi` FOREIGN KEY (`id_divisi`) REFERENCES `divisi` (`id_divisi`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pendaftaran_mahasiswa` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id_mahasiswa`) ON UPDATE CASCADE;

--
-- Constraints for table `pengajuan_rekruter`
--
ALTER TABLE `pengajuan_rekruter`
  ADD CONSTRAINT `fk_pengajuan_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pengajuan_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `rekruter`
--
ALTER TABLE `rekruter`
  ADD CONSTRAINT `fk_panitia_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `review`
--
ALTER TABLE `review`
  ADD CONSTRAINT `fk_review_panitia` FOREIGN KEY (`id_rekruter`) REFERENCES `rekruter` (`id_rekruter`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_review_pendaftaran` FOREIGN KEY (`id_pendaftaran`) REFERENCES `pendaftaran` (`id_pendaftaran`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
