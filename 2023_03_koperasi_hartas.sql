-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Apr 01, 2023 at 08:27 AM
-- Server version: 5.7.24
-- PHP Version: 8.1.15

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `2023_03_koperasi_hartas`
--

-- --------------------------------------------------------

--
-- Table structure for table `anggota`
--

CREATE TABLE `anggota` (
  `idAnggota` int(10) UNSIGNED NOT NULL,
  `noAnggota` varchar(255) DEFAULT NULL COMMENT 'No Anggota',
  `nama` varchar(255) DEFAULT NULL COMMENT 'Nama Lengkap (sesuai KTP)',
  `jk` varchar(255) DEFAULT NULL COMMENT 'Jenis Kelamin',
  `agama` varchar(255) DEFAULT NULL COMMENT 'Agama',
  `noKTP` varchar(255) DEFAULT NULL COMMENT 'Nomor KTP',
  `tempatLahir` varchar(255) DEFAULT NULL COMMENT 'Tempat Lahir',
  `tanggalLahir` date DEFAULT NULL COMMENT 'Tanggal Lahir',
  `alamat` text COMMENT 'Alamat (sesuai KTP)',
  `kelurahan` varchar(255) DEFAULT NULL COMMENT 'Kelurahan',
  `kecamatan` varchar(255) DEFAULT NULL COMMENT 'Kecamatan',
  `kota` varchar(255) DEFAULT NULL COMMENT 'Kotamadya/ Kabupaten',
  `kodePos` varchar(255) DEFAULT NULL COMMENT 'Kode Pos',
  `noTelepon` varchar(255) DEFAULT NULL COMMENT 'No. Telepon',
  `email` varchar(255) DEFAULT NULL COMMENT 'Email',
  `statusTempatTinggal` varchar(255) DEFAULT NULL COMMENT 'Status Tempat Tinggal',
  `pendidikan` varchar(255) DEFAULT NULL COMMENT 'Pendidikan Terakhir',
  `statusPerkawinan` varchar(255) DEFAULT NULL COMMENT 'Status Perkawinan',
  `namaIbuKandung` varchar(255) DEFAULT NULL COMMENT 'Nama Ibu Kandung',
  `namaAhliWaris` varchar(255) DEFAULT NULL COMMENT 'Nama Ahli Waris',
  `hubunganAhliWaris` varchar(255) DEFAULT NULL COMMENT 'Hubungan ahli waris',
  `npwp` varchar(255) DEFAULT NULL COMMENT 'NPWP Pribadi / (suami/istri)',
  `unit` text COMMENT 'Unit / Bagian / Jabatan',
  `nomorPekerja` varchar(255) DEFAULT NULL COMMENT 'Nomor Pekerja',
  `pengangkatanKaryawanTetap` date DEFAULT NULL COMMENT 'Pengangkatan karyawan tetap',
  `simpananPokok` int(11) DEFAULT NULL COMMENT 'Simpanan Pokok',
  `password` varchar(255) DEFAULT NULL COMMENT 'Password',
  `level` varchar(10) DEFAULT 'Anggota' COMMENT 'Level Akses',
  `foto` text COMMENT 'Foto',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `anggota`
--

INSERT INTO `anggota` (`idAnggota`, `noAnggota`, `nama`, `jk`, `agama`, `noKTP`, `tempatLahir`, `tanggalLahir`, `alamat`, `kelurahan`, `kecamatan`, `kota`, `kodePos`, `noTelepon`, `email`, `statusTempatTinggal`, `pendidikan`, `statusPerkawinan`, `namaIbuKandung`, `namaAhliWaris`, `hubunganAhliWaris`, `npwp`, `unit`, `nomorPekerja`, `pengangkatanKaryawanTetap`, `simpananPokok`, `password`, `level`, `foto`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Admin 2', 'Laki-Laki', 'Islam', '2', 'a', '2023-03-23', 'l. Sekolah Komp. Perum Pertamina Bukit Datuk, Bukit Datuk, Kec. Dumai Selatan, Kota Dumai Prov. Riau\r\nl. Sekolah Komp. Perum Pertamina Bukit Datuk, Bukit Datuk, Kec. Dumai Selatan, Kota Dumai Prov. Riau', 's', 's', 'Dumai', '28825', '082284106029', 'admin@admin', 'Milik sendiri', 'SMA/MA/SMK/MAK', 'Menikah', 'skk', 'w', 'Istri / Suami', '09.099.809.8-230.921', 'q', '000000', '2023-03-23', NULL, '$2y$10$DMAHguhmhy8b/0Ur7z.rUOYgON96BIYfOBgGwEE8N1mwWN7j1sYAS', 'Admin', '641c1f2a8af9a.jpg', '2023-03-23 09:43:06', '2023-04-01 07:59:09'),
(2, NULL, 'Mochamad Naufal Kurnia', 'Laki-Laki', 'Islam', '99', '99', '2023-03-08', 'Jl.cemara\r\nJl.cemara', 'knlkn', 'knlkn', 'Dumai', '28882', 'j90j', 'nkurnia1031@gmail.com', 'Milik sendiri', 'SMA/MA/SMK/MAK', 'Belum Menikah', 'klnkn', 'knklnk', 'Istri / Suami', '90.90_.___._-___.___', 'nkklnk', '90990', '2023-03-25', NULL, '$2y$10$012rYno.cfGwLS0Ul48pIuVlzD4wOQUxOXtfqKPID7lARH0EajTVi', 'Anggota', '641e9f1f3c810.jpg', '2023-03-25 07:13:35', NULL),
(3, NULL, 'Suhartas', 'Laki-Laki', 'Islam', '1472010308860023', 'Dumai', '2023-03-08', 'Jl. Mangga Bukit Datuk', 'Bukit Datuk', 'Dumai Selatan', 'Dumai', '28882', '0818883300', 'suhartas@pertamina.com', 'Rumah Dinas', 'Sarjana', 'Menikah', 'Manisah', 'Rizayani', 'Istri / Suami', '98.090.990.9-098.098', 'Production/HSC/Panelman', '746109', '2007-10-10', NULL, '$2y$10$TMHC6gLJrkelZTctU9xPo.eShC.IrQCUs/WLQMHMQo3rQhdyEGq6.', 'Admin', '641ff47913e1c.jfif', '2023-03-26 07:30:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `rekening`
--

CREATE TABLE `rekening` (
  `idRekening` int(10) UNSIGNED NOT NULL,
  `idAnggota` int(11) NOT NULL COMMENT 'Anggota',
  `atasNama` varchar(255) DEFAULT NULL COMMENT 'Atas Nama',
  `noRekening` varchar(255) DEFAULT NULL COMMENT 'No. Rekening',
  `bank` varchar(255) DEFAULT NULL COMMENT 'Bank',
  `cabang` varchar(255) DEFAULT NULL COMMENT 'Cabang',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `rekening`
--

INSERT INTO `rekening` (`idRekening`, `idAnggota`, `atasNama`, `noRekening`, `bank`, `cabang`, `created_at`, `updated_at`) VALUES
(1, 1, 'ql', 'a', 'Bank BCA (Bank Central Asia) (14)', 'aasad', '2023-03-23 09:43:06', '2023-04-01 07:59:09'),
(2, 2, 'pojoj\'', 'oopjo', 'Bank BCA (Bank Central Asia) (14)', '[i0', '2023-03-25 07:13:35', NULL),
(3, 3, 'Suhartas', '123456678', 'Bank BCA (Bank Central Asia) (14)', 'Sudirman', '2023-03-26 07:30:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `verifikasi`
--

CREATE TABLE `verifikasi` (
  `idVerifikasi` int(10) UNSIGNED NOT NULL,
  `idAnggota` int(11) DEFAULT NULL COMMENT 'Anggota',
  `oleh` int(11) DEFAULT NULL COMMENT 'Oleh',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `verifikasi`
--

INSERT INTO `verifikasi` (`idVerifikasi`, `idAnggota`, `oleh`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2023-03-26 05:00:00', NULL),
(2, 3, 3, '2023-03-26 07:38:40', NULL),
(3, 2, 3, '2023-03-26 07:38:48', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `anggota`
--
ALTER TABLE `anggota`
  ADD PRIMARY KEY (`idAnggota`);

--
-- Indexes for table `rekening`
--
ALTER TABLE `rekening`
  ADD PRIMARY KEY (`idRekening`);

--
-- Indexes for table `verifikasi`
--
ALTER TABLE `verifikasi`
  ADD PRIMARY KEY (`idVerifikasi`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `anggota`
--
ALTER TABLE `anggota`
  MODIFY `idAnggota` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `rekening`
--
ALTER TABLE `rekening`
  MODIFY `idRekening` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `verifikasi`
--
ALTER TABLE `verifikasi`
  MODIFY `idVerifikasi` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
