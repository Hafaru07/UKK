-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Apr 17, 2026 at 07:34 AM
-- Server version: 8.4.3
-- PHP Version: 8.4.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_peminjaman_alat`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_proses_pinjam` (IN `p_id_user` INT, IN `p_id_alat` INT, IN `p_tgl_pinjam` DATE, IN `p_tgl_kembali` DATE)   BEGIN
    DECLARE v_stok INT;
    
    -- 1. Cek Stok Alat Terkini (Lock for Update untuk mencegah Race Condition)
    SELECT stok INTO v_stok FROM alat WHERE id_alat = p_id_alat FOR UPDATE;
    
    -- 2. Logika Pengecekan
    IF v_stok > 0 THEN
        -- Mulai Transaksi
        START TRANSACTION;
        
        -- Kurangi Stok (Booking Alat)
        UPDATE alat SET stok = stok - 1 WHERE id_alat = p_id_alat;
        
        -- Masukkan Data Peminjaman dengan status 'PENDING'
        INSERT INTO peminjaman (id_user, id_alat, tgl_pinjam, tgl_kembali, status, denda) 
        VALUES (p_id_user, p_id_alat, p_tgl_pinjam, p_tgl_kembali, 'pending', 0);
        
        -- Simpan Perubahan
        COMMIT;
    ELSE
        -- Jika stok habis, batalkan
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok alat habis, tidak bisa mengajukan.';
        ROLLBACK;
    END IF;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_hitung_denda` (`tgl_seharusnya` DATE, `tgl_kembali` DATE) RETURNS DECIMAL(10,2) DETERMINISTIC BEGIN
    DECLARE selisih_hari INT;
    DECLARE total_denda DECIMAL(10,2) DEFAULT 0;
    
    -- Hitung selisih hari
    SET selisih_hari = DATEDIFF(tgl_kembali, tgl_seharusnya);
    
    -- Jika terlambat (selisih positif), hitung denda
    IF selisih_hari > 0 THEN
        SET total_denda = selisih_hari * 5000; -- Denda Rp 5.000 per hari
    END IF;
    
    RETURN total_denda;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `alat`
--

CREATE TABLE `alat` (
  `id_alat` int NOT NULL,
  `id_kategori` int DEFAULT NULL,
  `nama_alat` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `merk` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `stok` int DEFAULT '0',
  `harga_per_hari` decimal(10,2) DEFAULT '0.00',
  `foto` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `alat`
--

INSERT INTO `alat` (`id_alat`, `id_kategori`, `nama_alat`, `merk`, `stok`, `harga_per_hari`, `foto`) VALUES
(1, 1, 'Bor', 'Makita', 1, 20000.00, '1769002164_351.jpg'),
(2, 2, 'mouse', 'Hardware', 1, 10000.00, '1776313579_576.webp');

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int NOT NULL,
  `nama_kategori` varchar(100) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`) VALUES
(1, 'Perkakas'),
(2, 'Hardware Komputer');

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id_log` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `aktivitas` text COLLATE utf8mb4_general_ci,
  `waktu` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `waktu`) VALUES
(2, 2, 'User baru terdaftar: 123', '2026-01-19 14:15:06'),
(10, 10, 'User baru terdaftar: peminjam', '2026-04-16 04:24:01'),
(11, 11, 'User baru terdaftar: petugas', '2026-04-16 04:24:17'),
(12, 2, 'Menghapus peminjaman #10', '2026-04-16 06:05:38'),
(13, 2, 'Admin membuat data peminjaman untuk user: Peminjam - alat: mouse - status: dipinjam', '2026-04-16 06:06:08'),
(14, 2, 'Mengembalikan peminjaman #11 untuk Peminjam - mouse', '2026-04-16 06:06:41'),
(15, 2, 'Menyetujui peminjaman #12 untuk Peminjam - mouse', '2026-04-16 06:27:48'),
(16, 10, 'Mengajukan pengembalian untuk peminjaman #12 - mouse', '2026-04-16 06:30:30'),
(17, 2, 'Mengonfirmasi pengembalian peminjaman #12 untuk Peminjam - mouse', '2026-04-16 06:30:40'),
(18, 11, 'Menyetujui peminjaman #14 untuk Peminjam - mouse', '2026-04-16 06:33:44'),
(19, 11, 'Menolak peminjaman #13 untuk Peminjam - Bor', '2026-04-16 06:33:46'),
(20, 10, 'Mengajukan pengembalian untuk peminjaman #14 - mouse', '2026-04-16 06:34:43'),
(21, 11, 'Mengonfirmasi pengembalian peminjaman #14 untuk Peminjam - mouse', '2026-04-16 06:35:36'),
(22, 2, 'Admin membuat data peminjaman untuk user: Peminjam - alat: Bor - status: dipinjam', '2026-04-16 07:42:37'),
(23, 10, 'Mengajukan pengembalian untuk peminjaman #15 - Bor', '2026-04-16 07:48:16'),
(24, 2, 'Mengonfirmasi pengembalian peminjaman #15 untuk Peminjam - Bor', '2026-04-16 07:48:27');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_pinjam` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `id_alat` int DEFAULT NULL,
  `tgl_pinjam` date DEFAULT NULL,
  `tgl_kembali` date DEFAULT NULL,
  `biaya_sewa` decimal(10,2) DEFAULT '0.00',
  `tgl_pengembalian_aktual` date DEFAULT NULL,
  `denda` decimal(10,2) DEFAULT '0.00',
  `status` enum('pending','dipinjam','menunggu_konfirmasi','kembali','ditolak') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id_pinjam`, `id_user`, `id_alat`, `tgl_pinjam`, `tgl_kembali`, `biaya_sewa`, `tgl_pengembalian_aktual`, `denda`, `status`) VALUES
(11, 10, 2, '2026-04-16', '2026-04-25', 10000.00, '2026-04-16', 0.00, 'kembali'),
(12, 10, 2, '2026-04-16', '2026-04-17', 10000.00, '2026-04-16', 0.00, 'kembali'),
(13, 10, 1, '2026-04-16', '2026-04-22', 0.00, NULL, 0.00, 'ditolak'),
(14, 10, 2, '2026-04-16', '2026-04-23', 10000.00, '2026-04-16', 0.00, 'kembali'),
(15, 10, 1, '2026-04-08', '2026-04-12', 160000.00, '2026-04-16', 20000.00, 'kembali');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `role` enum('admin','petugas','peminjam') COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `username`, `password`, `nama_lengkap`, `role`) VALUES
(2, '123', '$2y$10$R4si1RfGdcncqLh5g0CkD./LudeaMShA5J1FXBpMibZYHlsAQpfk.', '123', 'admin'),
(10, 'peminjam', '$2y$12$HpfwMrAbNRNZhJC5cJLyCePbrkptTs2U.5L8B4W2v2RGmJBPmDRPm', 'Peminjam', 'peminjam'),
(11, 'petugas', '$2y$12$yvKji9pH/H5EUmFWZkdk4eQebDQSO9pzL0s1HS4Vd6WccX6CvhM/2', 'Petugas', 'petugas');

--
-- Triggers `users`
--
DELIMITER $$
CREATE TRIGGER `tr_log_user_baru` AFTER INSERT ON `users` FOR EACH ROW BEGIN
    INSERT INTO log_aktivitas (id_user, aktivitas)
    VALUES (NEW.id_user, CONCAT('User baru terdaftar: ', NEW.username));
END
$$
DELIMITER ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alat`
--
ALTER TABLE `alat`
  ADD PRIMARY KEY (`id_alat`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_pinjam`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_alat` (`id_alat`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alat`
--
ALTER TABLE `alat`
  MODIFY `id_alat` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id_log` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_pinjam` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `alat`
--
ALTER TABLE `alat`
  ADD CONSTRAINT `alat_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON DELETE SET NULL;

--
-- Constraints for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `log_aktivitas_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE,
  ADD CONSTRAINT `peminjaman_ibfk_2` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
