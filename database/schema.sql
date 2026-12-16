-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: sql306.infinityfree.com
-- Waktu pembuatan: 15 Des 2026 pada 19.51
-- Versi server: 11.8.10-MariaDB
-- Versi PHP: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `if0_43681955_projek_akhir`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin`
--

CREATE TABLE `admin` (
  `id_admin` int(11) NOT NULL,
  `id_user` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `admin`
--

INSERT INTO `admin` (`id_admin`, `id_user`) VALUES
(2, 26);

-- --------------------------------------------------------

--
-- Struktur dari tabel `divisi`
--

CREATE TABLE `divisi` (
  `id_divisi` int(11) NOT NULL,
  `id_event` int(11) NOT NULL,
  `nama_divisi` varchar(100) NOT NULL,
  `kuota` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `divisi`
--

INSERT INTO `divisi` (`id_divisi`, `id_event`, `nama_divisi`, `kuota`) VALUES
(12, 9, 'Dokumentasi & Publikasi', 3),
(14, 9, 'Keamanan', 5),
(15, 9, 'Administrasi', 3),
(16, 10, 'Konsumsi', 6),
(17, 10, 'Dokumentasi & Publikasi', 5),
(18, 11, 'Acara', 5),
(19, 11, 'Publikasi', 5),
(20, 11, 'Dokumentasi', 5),
(21, 11, 'Korlap', 16),
(22, 11, 'Konsumsi', 20),
(23, 11, 'Peralatan', 15),
(24, 12, 'Sekretaris', 5),
(25, 12, 'Acara', 5),
(26, 12, 'Dokumentasi', 5),
(27, 12, 'Korlap', 5),
(28, 12, 'Konsumsi', 5),
(29, 12, 'Peralatan', 5),
(30, 12, 'Publikasi', 5),
(31, 12, 'Keamanan', 5),
(32, 11, 'Keamanan', 30),
(34, 14, 'perlengkapan', 5),
(35, 15, 'Dokumentasi & Publikasi', 6),
(36, 15, 'kemanan', 5),
(37, 15, 'Konsumsi', 5),
(38, 16, 'Kordinator Lapangan', 6),
(39, 16, 'Kemanan', 6),
(40, 16, 'Konsumsi', 6),
(41, 16, 'Dokumentasi & Publikasi', 5),
(42, 16, 'Logistik', 6);

-- --------------------------------------------------------

--
-- Struktur dari tabel `event`
--

CREATE TABLE `event` (
  `id_event` int(11) NOT NULL,
  `id_rekruter` int(11) NOT NULL,
  `nama_event` varchar(150) NOT NULL,
  `tanggal_event` date NOT NULL,
  `status_event` varchar(30) NOT NULL DEFAULT 'direncanakan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `event`
--

INSERT INTO `event` (`id_event`, `id_rekruter`, `nama_event`, `tanggal_event`, `status_event`) VALUES
(9, 10, 'UBP Runn 27', '2027-03-11', 'open_recruitment'),
(10, 10, 'Boot Camp UI-UX Designer', '2026-12-29', 'open_recruitment'),
(11, 10, 'Mukbang MBG', '2027-01-01', 'open_recruitment'),
(12, 10, 'Seminar Internasional', '2027-01-09', 'open_recruitment'),
(14, 11, 'turnamen valorant', '2026-12-20', 'open_recruitment'),
(15, 10, 'Lomba Basket', '2027-01-22', 'open_recruitment'),
(16, 12, 'Inaugurasi FIK', '2027-10-08', 'open_recruitment');

-- --------------------------------------------------------

--
-- Struktur dari tabel `mahasiswa`
--

CREATE TABLE `mahasiswa` (
  `id_mahasiswa` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `nim` varchar(20) NOT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` varchar(20) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `prodi` varchar(100) DEFAULT NULL,
  `angkatan` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `mahasiswa`
--

INSERT INTO `mahasiswa` (`id_mahasiswa`, `id_user`, `nim`, `tanggal_lahir`, `jenis_kelamin`, `no_hp`, `prodi`, `angkatan`) VALUES
(12, 29, '251234567890', '2007-01-01', 'laki-laki', '081234567890', 'Teknik Mesin', '2025');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pendaftaran`
--

CREATE TABLE `pendaftaran` (
  `id_pendaftaran` int(11) NOT NULL,
  `id_mahasiswa` int(11) NOT NULL,
  `id_divisi` int(11) NOT NULL,
  `tanggal_pendaftaran` datetime NOT NULL,
  `status_pendaftaran` varchar(30) NOT NULL DEFAULT 'menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pendaftaran`
--

INSERT INTO `pendaftaran` (`id_pendaftaran`, `id_mahasiswa`, `id_divisi`, `tanggal_pendaftaran`, `status_pendaftaran`) VALUES
(6, 12, 14, '2026-12-08 19:59:54', 'diterima'),
(7, 12, 16, '2026-12-12 16:06:25', 'diterima'),
(11, 12, 34, '2026-12-14 23:46:20', 'diterima');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengajuan_rekruter`
--

CREATE TABLE `pengajuan_rekruter` (
  `id_pengajuan` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_admin` int(11) DEFAULT NULL,
  `program_studi` varchar(100) DEFAULT NULL,
  `berkas` varchar(255) DEFAULT NULL,
  `status_pengajuan` varchar(30) NOT NULL DEFAULT 'menunggu',
  `catatan` text DEFAULT NULL,
  `tanggal_pengajuan` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengajuan_rekruter`
--

INSERT INTO `pengajuan_rekruter` (`id_pengajuan`, `id_user`, `id_admin`, `program_studi`, `berkas`, `status_pengajuan`, `catatan`, `tanggal_pengajuan`) VALUES
(16, 27, 2, 'teknik informatika', 'sk_1796640612_738860b1.png', 'disetujui', 'anda telah diterima sebagai rekruter', '2026-12-07 17:50:12'),
(17, 28, 2, 'Teknik Informatika', 'sk_1796721494_5aeb8a87.pdf', 'disetujui', 'Selamat Bergabung!!!, Anda telah diterima sebagai Rekruter!!', '2026-12-08 16:18:14'),
(18, 30, 2, 'teknik mesin', 'sk_1797066929_ac8fbc5f.pdf', 'disetujui', 'Selamat bergabung, anda telah diterima sebagai Rekruter di Apikasi kami', '2026-12-12 16:15:29');

-- --------------------------------------------------------

--
-- Struktur dari tabel `rekruter`
--

CREATE TABLE `rekruter` (
  `id_rekruter` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `program_studi` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `rekruter`
--

INSERT INTO `rekruter` (`id_rekruter`, `id_user`, `program_studi`) VALUES
(10, 27, 'teknik informatika'),
(11, 28, 'Teknik Informatika'),
(12, 30, 'teknik mesin');

-- --------------------------------------------------------

--
-- Struktur dari tabel `review`
--

CREATE TABLE `review` (
  `id_review` int(11) NOT NULL,
  `id_pendaftaran` int(11) NOT NULL,
  `id_rekruter` int(11) NOT NULL,
  `keputusan` varchar(30) NOT NULL,
  `catatan` text DEFAULT NULL,
  `waktu_review` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `review`
--

INSERT INTO `review` (`id_review`, `id_pendaftaran`, `id_rekruter`, `keputusan`, `catatan`, `waktu_review`) VALUES
(6, 6, 10, 'diterima', 'Selamat diterima! Info grup kepanitiaan akan dikirim via WhatsApp.', '2026-12-08 20:02:19'),
(7, 7, 10, 'diterima', 'Selaat Bergabung!!', '2026-12-12 16:07:18'),
(10, 11, 11, 'diterima', 'Selamat diterima! Info grup kepanitiaan akan dikirim via WhatsApp.', '2026-12-15 00:07:14');

-- --------------------------------------------------------

--
-- Struktur dari tabel `user`
--

CREATE TABLE `user` (
  `id_user` int(11) NOT NULL,
  `role` varchar(30) NOT NULL,
  `nama_user` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `user`
--

INSERT INTO `user` (`id_user`, `role`, `nama_user`, `email`, `password`) VALUES
(26, 'admin', 'Zulvanadriansa Futra', 'zulvanadrian+admin@gmail.com', '$2y$12$xtRoENkpOegoBGBafmfX5ua3D9GeWMX2TbRVwNAuAXz8b1h..Il0i'),
(27, 'rekruter', 'Siti Maghfirah Rahmadhany', 'zulvanadrian+rekruter2@gmail.com', '$2y$12$wLtmCgGZEs5.I04c80QdReROH4oR2kDjIA4S3HrOORLepxkRltKam'),
(28, 'rekruter', 'Dimas Rizal Tiansyah', 'zulvanadrian+rekruter3@gmail.com', '$2y$12$NeNqVRjz04XZZOtiFFbDUep1hyGYa1ToWxLYu0GyjF0N50ORvWPsq'),
(29, 'mahasiswa', 'zulvan adriansah', 'zulvanadrian+mahasiswa@gmail.com', '$2y$12$KKT/x4yyDmZs57S5c6uTE.VOPDqB4r0169/0K6kbfcJVKgxLMKHJm'),
(30, 'rekruter', 'Ray Hanung Bintang Mahatma', 'zulvanadrian+rekruter@gmail.com', '$2y$12$LpdSXNpphsAHAfCraJQH6.gzGfZ933jGzUhgxxEfjp7C7K.9ManW6');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `divisi`
--
ALTER TABLE `divisi`
  ADD PRIMARY KEY (`id_divisi`),
  ADD KEY `fk_divisi_event` (`id_event`);

--
-- Indeks untuk tabel `event`
--
ALTER TABLE `event`
  ADD PRIMARY KEY (`id_event`),
  ADD KEY `fk_event_panitia` (`id_rekruter`);

--
-- Indeks untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD PRIMARY KEY (`id_mahasiswa`),
  ADD UNIQUE KEY `id_user` (`id_user`),
  ADD UNIQUE KEY `nim` (`nim`);

--
-- Indeks untuk tabel `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD PRIMARY KEY (`id_pendaftaran`),
  ADD UNIQUE KEY `uq_mahasiswa_divisi` (`id_mahasiswa`,`id_divisi`),
  ADD KEY `fk_pendaftaran_divisi` (`id_divisi`),
  ADD KEY `idx_pendaftaran_status` (`status_pendaftaran`);

--
-- Indeks untuk tabel `pengajuan_rekruter`
--
ALTER TABLE `pengajuan_rekruter`
  ADD PRIMARY KEY (`id_pengajuan`),
  ADD KEY `fk_pengajuan_admin` (`id_admin`),
  ADD KEY `idx_pengajuan_user` (`id_user`);

--
-- Indeks untuk tabel `rekruter`
--
ALTER TABLE `rekruter`
  ADD PRIMARY KEY (`id_rekruter`),
  ADD UNIQUE KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `review`
--
ALTER TABLE `review`
  ADD PRIMARY KEY (`id_review`),
  ADD UNIQUE KEY `idx_review_pendaftaran` (`id_pendaftaran`) USING BTREE,
  ADD KEY `idx_review_panitia` (`id_rekruter`);

--
-- Indeks untuk tabel `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `admin`
--
ALTER TABLE `admin`
  MODIFY `id_admin` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `divisi`
--
ALTER TABLE `divisi`
  MODIFY `id_divisi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT untuk tabel `event`
--
ALTER TABLE `event`
  MODIFY `id_event` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  MODIFY `id_mahasiswa` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `pendaftaran`
--
ALTER TABLE `pendaftaran`
  MODIFY `id_pendaftaran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `pengajuan_rekruter`
--
ALTER TABLE `pengajuan_rekruter`
  MODIFY `id_pengajuan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT untuk tabel `rekruter`
--
ALTER TABLE `rekruter`
  MODIFY `id_rekruter` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `review`
--
ALTER TABLE `review`
  MODIFY `id_review` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `user`
--
ALTER TABLE `user`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `admin`
--
ALTER TABLE `admin`
  ADD CONSTRAINT `fk_admin_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `divisi`
--
ALTER TABLE `divisi`
  ADD CONSTRAINT `fk_divisi_event` FOREIGN KEY (`id_event`) REFERENCES `event` (`id_event`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `event`
--
ALTER TABLE `event`
  ADD CONSTRAINT `fk_event_panitia` FOREIGN KEY (`id_rekruter`) REFERENCES `rekruter` (`id_rekruter`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD CONSTRAINT `fk_mahasiswa_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD CONSTRAINT `fk_pendaftaran_divisi` FOREIGN KEY (`id_divisi`) REFERENCES `divisi` (`id_divisi`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pendaftaran_mahasiswa` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id_mahasiswa`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengajuan_rekruter`
--
ALTER TABLE `pengajuan_rekruter`
  ADD CONSTRAINT `fk_pengajuan_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pengajuan_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `rekruter`
--
ALTER TABLE `rekruter`
  ADD CONSTRAINT `fk_panitia_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `review`
--
ALTER TABLE `review`
  ADD CONSTRAINT `fk_review_panitia` FOREIGN KEY (`id_rekruter`) REFERENCES `rekruter` (`id_rekruter`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_review_pendaftaran` FOREIGN KEY (`id_pendaftaran`) REFERENCES `pendaftaran` (`id_pendaftaran`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
