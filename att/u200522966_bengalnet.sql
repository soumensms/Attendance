-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 06, 2026 at 04:38 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u200522966_bengalnet`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `employee_code` varchar(20) NOT NULL,
  `punch_in_time` datetime NOT NULL,
  `punch_in_lat` decimal(10,8) DEFAULT NULL,
  `punch_in_lng` decimal(10,8) DEFAULT NULL,
  `punch_out_time` datetime DEFAULT NULL,
  `punch_out_lat` decimal(10,8) DEFAULT NULL,
  `punch_out_lng` decimal(10,8) DEFAULT NULL,
  `location_id` int(11) NOT NULL,
  `punch_in_photo` varchar(255) DEFAULT NULL,
  `punch_out_photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `employee_code`, `punch_in_time`, `punch_in_lat`, `punch_in_lng`, `punch_out_time`, `punch_out_lat`, `punch_out_lng`, `location_id`, `punch_in_photo`, `punch_out_photo`, `created_at`, `updated_at`) VALUES
(1, 'BBSPL001', '2026-01-06 20:57:58', 22.73765400, 88.35452400, '2026-01-06 20:59:39', 22.73765400, 88.35452400, 1, 'uploads/punch_in_695d29feea9068.20190094.jpg', 'uploads/punch_out_695d2a63e4a811.82195558.jpg', '2026-01-06 15:27:58', '2026-01-06 15:29:39');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `employee_id` int(11) NOT NULL,
  `employee_code` varchar(20) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `id_proof_type` varchar(50) DEFAULT NULL,
  `id_proof_number` varchar(100) DEFAULT NULL,
  `department_name` varchar(100) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `parent_name` varchar(100) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `marital_status` varchar(20) DEFAULT NULL,
  `blood_group` varchar(5) DEFAULT NULL,
  `alt_numbers` varchar(100) DEFAULT NULL,
  `emergency_name` varchar(100) DEFAULT NULL,
  `emergency_relation` varchar(50) DEFAULT NULL,
  `emergency_contact` varchar(20) DEFAULT NULL,
  `pan` varchar(20) DEFAULT NULL,
  `bank_account` varchar(30) DEFAULT NULL,
  `ifsc` varchar(20) DEFAULT NULL,
  `pf_number` varchar(30) DEFAULT NULL,
  `esi_number` varchar(30) DEFAULT NULL,
  `employment_type` varchar(30) DEFAULT NULL,
  `work_location` varchar(100) DEFAULT NULL,
  `reporting_manager` varchar(100) DEFAULT NULL,
  `official_email` varchar(100) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `deleted` tinyint(1) DEFAULT 0,
  `bank_name` varchar(100) DEFAULT NULL,
  `branch_name` varchar(100) DEFAULT NULL,
  `gross_salary` decimal(10,2) DEFAULT 0.00,
  `punch_in_time` time DEFAULT NULL,
  `punch_out_time` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`employee_id`, `employee_code`, `first_name`, `last_name`, `email`, `phone`, `address`, `designation`, `id_proof_type`, `id_proof_number`, `department_name`, `hire_date`, `password`, `status`, `created_at`, `updated_at`, `parent_name`, `dob`, `gender`, `marital_status`, `blood_group`, `alt_numbers`, `emergency_name`, `emergency_relation`, `emergency_contact`, `pan`, `bank_account`, `ifsc`, `pf_number`, `esi_number`, `employment_type`, `work_location`, `reporting_manager`, `official_email`, `photo`, `deleted`, `bank_name`, `branch_name`, `gross_salary`) VALUES
(1, 'BBSPL001', 'Monu Kumar', 'Singh', 'monukumarsingh26@outlook.com', '09883522586', '467/A/1, G. T. Road, Mahesh, Serampore, Hooghly 712202', 'Director', 'Aadhar Card', '587816556118', 'Project Maneger ', '2024-09-19', '$2y$10$DnxC1LFchI9ZIwRhrEGRa.zOpXyVcJ43XtlPJzxzakWYkGhDtrlW.', 'active', '0000-00-00 00:00:00', '2025-08-11 06:47:46', 'Sadhey Singh', '1994-02-26', 'Male', 'Married', 'A+', '9433374920', 'Priti Singh', 'Wife', '9830848383', 'EFWPS2664F', '129601501640', 'ICIC0001003', '', '', '', 'Pan India ', 'Monu Kumar Singh ', '', 'uploads/employee_688b027043cf1.jpg', 0, 'ICICI Bank', 'RISHRA', 30000.00),
(2, 'BBSPL002', 'Debasis', 'Patra', 'debasispatrap@gmail.com', '6289146196', '265, G.T. Road, Baidyabati, Hooghly 712222 ', 'TECHNICAL EXECUTIVE', 'Aadhar Card', '836130935161', 'INSTALLATION', '2025-07-01', '$2y$10$ftBNf1yKuA9cSuUM2LQpSu1D6xNsQqhtgbCYzYtD619u.H0mWDc26', 'active', '0000-00-00 00:00:00', '2025-08-11 06:48:19', 'KRISHNA PATRA', '2004-04-13', 'Male', 'Single', 'B+', '9477935955', 'KRISHNA PATRA', 'FATHER', '9432407877', 'GWTPP1650L', '34027234404', 'SBIN0004776', '102169764861', '', '', 'SERAMPORE', 'MONU KR SINGH', 'service.support@bengalnet.co.in', 'uploads/employee_68876f419d115.jpg', 0, 'State Bank of India', 'BAIDYA BATI', 10500.00),
(3, 'BBSPL003', 'Abhijit', 'Som', 'srp.somabhijit@gmail.com', '7003546046', '102/1 NO RAJYADHAERPUR GOVT. COLONY SERAMPORE HOOGHLY 712203', 'TECHNO COMMERCIAL EXECUTIVE', 'Aadhar Card', '8381 5773 3813', 'NA', '2024-12-01', '$2y$10$VEYiDz2FwmNyAWD70lRDXe6ij8gTtapiCsuhN.fC1D3pJ9eHJqbWa', 'active', '0000-00-00 00:00:00', '2025-10-04 14:17:02', 'AMIYA RANJAN SOM', '1991-08-03', 'Male', 'Married', 'B+', '9836240444', 'TUMPA SOM', 'WIFE', '7059526728', 'ICIPS2306M', '40680871032', 'KKBK0006739', '', '4114998431', '', 'SERAMPORE', 'MONU KR SINGH', 'service.sales@bengalnet.co.in', 'uploads/employee_68876e61c0126.jpg', 0, 'Kotak Mahindra Bank', 'KONNAGAR BRANCH', 18000.00),
(4, 'BBSPL004', 'Pallab', 'Sardar', 'sardarpallab0706@gmail.com', '9007555454', '376(519)Paik Para, Lenin Sarani, North Dumdum, North 24 PGS  700049', 'na', 'Aadhar Card', '2446 7847 4466', 'OFC Maintance', '2025-05-01', '$2y$10$0Wv9ryAORgSQP02S0qRPVugL8sBm0qldYI4DmDStgL3fQf8ubAfk2', 'active', '0000-00-00 00:00:00', '2025-08-11 06:48:59', 'Dipali Sardar', '1996-06-07', 'Male', 'Single', 'A+', '9477143476', 'Dipali Sardar', 'MOTHER', '7003974414', 'FTQPS7315A', '0449934027', 'KKBK0000958', '', '', '', 'SERAMPORE', 'MONU KR SINGH', '', 'uploads/employee_68885f39a04d6.jpg', 0, 'Kotak Mahindra Bank', 'MUMBAI-NPT', 18000.00),
(5, 'BBSPL005', 'Sajal ', 'Sadhukhan', 'sajalsadhukhan360@gmail.com', '6297222527', 'Madanpur, Madanpur Purbapara(Kaltala),Alalpur, Nadia, Madanpur, West Bangel, 741245', 'na', 'Aadhar Card', '840003389573', 'OFC Maintance', '2025-06-09', '$2y$10$V4K4HJvTtGG/IxrxJPJPPOneXOYjtASgH3a2hkRco0iBgfdOdaUXy', 'active', '0000-00-00 00:00:00', '2025-08-11 06:49:13', 'Basanti Sadhakhan', '1991-08-26', 'Male', 'Single', 'B+', '9153735182', 'Basanti Sadhakhan', 'MOTHER', '9153735182', 'KJUPS1694K', '224013572580', 'PUNB0022420', '', '', '', 'SERAMPORE', 'MONU KR SINGH', '', 'uploads/employee_6888551fdccc8.jpg', 0, 'Punjab National Bank', 'MADANPUR', 8000.00),
(6, 'BBSPL006', 'Subhundu', 'Pal', 'subhundupal903@gmail.com', '8609202311', 'Parabagnan, Parabagnan, Hooghly 712413', 'na', 'Aadhar Card', '5894 8353 6938', 'OFC Maintance', '2025-05-01', '$2y$10$s9nbpXUz/uylKWTc6lq2f.UN.1HK913uzMQI7HDw89dcnNpIbnInK', 'active', '0000-00-00 00:00:00', '2025-08-11 06:47:25', 'ASIT PAL', '1991-06-08', 'Male', 'Married', 'B+', '7439897457', 'Rimpa Pal', 'WIFE', '7439897457', 'GHGPP6785N', '40629714753', 'SBIN0012451', '', '', '', 'SERAMPORE', 'MONU KR SINGH', '', 'uploads/employee_6888569b816f0.jpg', 0, 'State Bank of India', 'MAHESH', 24000.00),
(7, 'BBSPL007', 'Dipankar', 'Parui', 'dipankarparui603@gmail.com', '7003677818', '4 Sudhir Chandra Roy Lane, Serampore, Hooghly - 712204', 'na', 'Aadhar Card', '9953 3839 6547', 'NA', '2025-04-05', '$2y$10$ERRDVGaz4IC1SvyoAgVS2.uR989UfsCRQWBdvG6CaCL1.Sa5ahmWa', 'active', '0000-00-00 00:00:00', '2025-08-11 06:49:40', 'Basunti Parui', '1994-05-12', 'Male', 'Single', 'B+', '9432526892', 'Basunti Parui', 'MOTHER', '9432526892', 'DCGPP5906R', '4912544744', 'KKBK0006739', '', '', '', 'SERAMPORE', 'MONU KR SINGH', '', 'uploads/employee_68886732a6bc6.jpg', 0, 'Kotak Mahindra Bank', 'KONNAGAR BRANCH', 7000.00),
(8, 'BBSPL008', 'Sanjay', 'Karmakar', 'sanjaykarmakar1413@gmail.com', '6289877762', 'Gouranga Para, Alaipur, Madanpur, Nadia 741245', 'na', 'Aadhar Card', '2997 0679 8803', 'OFC Maintance', '2025-05-01', '$2y$10$M0aL/G4cnJGTtbzM4jw.X.CVhmhXoih5HDVPCkUEcegShe2DRyIwu', 'active', '0000-00-00 00:00:00', '2025-08-11 06:49:55', 'Shefali Karmakar', '1995-12-14', 'Male', 'Single', NULL, '9093565903', 'Shefali Karmakar', 'MOTHER', '9593411648', 'FOQPK1325K', '4849839104', 'KKBK0006739', '', '', '', 'KALYANI', 'MONU KR SINGH', '', NULL, 0, 'Kotak Mahindra Bank', 'KONNAGAR BRANCH', 8000.00),
(9, 'BBSPL009', 'Sushanta', 'Mondal', 'sushantamondal794@gmail.com', '6290028039', 'Purbapara, Aliaopur, Nadia, Madanpur, West Bengal, 741245', 'na', 'Aadhar Card', '4296 3640 3023', 'OFC Maintance', '2025-05-26', '$2y$10$M1R5xwEw5GlVBUbFi9r/XOcy3VtJFXkGUCQTN/Fs/WB3W88kBAwKK', 'active', '0000-00-00 00:00:00', '2025-09-06 15:05:37', 'BASUDEV MONDAL', '2001-04-08', 'Male', 'Single', NULL, '8583016885', 'BASUDEV MONDAL', 'FATHER', '8583016885', 'GQWPM0607P', '3149621693', 'KKBK0006739', '', '', '', 'SERAMPORE', 'MONU KR SINGH', '', NULL, 0, 'Kotak Mahindra Bank', 'KONNAGAR BRANCH', 8000.00),
(21, 'BBSPL010', 'Krishna ', 'Seth', 'sethkrishna007@gmail.com', '7003677818', 'Madanpur, Madanpur Purbapara(Kaltala),Alalpur, Nadia, Madanpur, West Bangel, 741245', 'na', 'Aadhar Card', '595487915531', 'OFC Maintance', '2025-06-09', '$2y$10$WbVw4fLnazjUkyrvvcneK.ESreL6Vls.GlbzJaDWxRiVwtAxkPKFK', 'inactive', '2025-07-09 04:29:03', '2025-09-04 07:36:18', '', '2001-02-18', 'Male', 'Single', NULL, '', '', '', '', '', '50190027495989', 'BDBL0001066', '', '', '', 'SERAMPORE', 'MONU KR SINGH', '', NULL, 1, 'Bandhan Bank', 'Pamlia', 8000.00),
(22, 'BBSPL011', 'Amar ', 'Ghosh', 'abcd@gmail.com', '6289730487', 'Gouranga Para, Alaipur, Madanpur, Nadia 741245', 'na', 'Aadhar Card', '00000000000000', 'OFC Maintance', '2025-06-03', '$2y$10$QAhlxOvfAuncHXDcxGrJi.nEZnaw76WxKfEvmSFqwIuW/x5LtxJzu', 'active', '2025-07-09 04:31:40', '2025-08-11 06:51:51', '', '2003-09-03', 'Male', 'Single', NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', NULL, 0, '', '', 8000.00),
(23, 'BBSPL012', 'Suvam Rui ', 'Das', 'suvamruidas@gmail.com', '7439749258', 'Madanpur, Madanpur Purbapara(Kaltala),Alalpur, Nadia, Madanpur, West Bangel, 741245', 'na', 'Aadhar Card', '783597155646', 'OFC Maintance', '2025-06-09', '$2y$10$8KgsK1NeXPdO0y6uZSeqYuHGVRamZ3z9CLtiCDLpWGAyK3OQe9Poe', 'active', '2025-07-09 04:35:10', '2025-11-24 06:31:17', 'Santana Rui das', '2007-10-10', 'Male', 'Single', 'B+', '', 'Santana Rui das', 'MOTHER', '8927971363', '', '0224013529445', 'PUNB0022420', '', '', '', 'SERAMPORE', 'MONU KR SINGH', '', 'uploads/employee_6923fbb5bac16.jpg', 0, 'Punjab National Bank', 'MADANPUR', 8000.00),
(25, 'BBSPL013', 'Shiv Kishor', 'Ray', 'shivaray990355@gmail.com', '9903550062', '6/14, Baishnab Para 1st Lane, Near Shiv Mandir, Mahesh, Serampore, Hooghly - 712202', 'Desktop Support Engineer ', 'Aadhar Card', '306907223321', 'It', '2025-08-01', '$2y$10$p./ZdBebRbF6yVNzulAnNevqUVq4r5dKGAOUKZY0WjwZNsA6Ru992', 'active', '2025-08-01 16:50:38', '2025-09-04 05:06:36', 'Ram Naresh Ray', '1992-01-15', 'Male', 'Single', 'B+', '', 'Ram Naresh Ray', 'Father', '6290952477', 'ATWPR7786H', '31936747233', 'SBIN0012451', '', '', 'na', 'SERAMPORE', 'Monu Kumar Singh ', '', 'uploads/employee_688da7a165a3c.jpg', 0, 'State Bank of India', 'MAHESH', 25000.00),
(26, 'BBSPL014', 'Sayed ', 'Mondal', 'msontu139@gmail.com', '8512914228', 'Kumarpur, Madanpur,Nadia West Bengal 741245', 'na', 'Aadhar Card', '562272896693', 'OFC Maintance', '2025-09-02', '$2y$10$FimtbIx8P6ZBl08mcoJgL.xm3/ZtXsePGPz5z.tjW.oPRMdh0gwNW', 'active', '2025-09-03 13:27:08', '2025-12-26 12:48:00', 'SAHADAT MONDAL', '2000-02-14', 'Male', 'Single', 'B+', '8641835978', 'SAHADAT MONDAL', 'FATHER', '8641835978', 'FVZPM0990Q', '50220000587710', 'BDBL0001089', '', '', 'na', 'SERAMPORE', 'MONU KR SINGH', 'aaaaa@gmail.com', 'uploads/employee_68b91e44038aa.jpg', 1, 'Bandhan Bank', 'Kalyani', NULL),
(33, 'BBSPL015', 'Anupam', 'Kumar ', 'anupamkumar65193@gmail.com', '7091404443', '3+4/9 Satya Charan Sastri Street Mahesh Lp-3/3 Hooghly 712202', 'na', 'Aadhar Card', '829241248769', 'NA', '2025-09-09', '$2y$10$WKNUqe7yFkVK31dOKu3I7eW017rBvmPO8Yxr5LJERkX6NDFZi3j8u', 'active', '2025-09-09 04:50:02', '2025-12-26 09:39:59', 'SANTLAL SAH', '2001-04-23', 'Male', 'Single', 'A+', '', 'SANTLAL SAH', 'FATHER', '7277985514', 'KAYPK4397E', '007510384199', 'IPOS0000001', '', '', 'na', 'SERAMPORE', 'MONU KR SINGH', 'zxcsas@gmail.com', NULL, 1, 'India Post Payments Bank', 'India Post Payments Bank IMPS', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `employee_leave_balances`
--

CREATE TABLE `employee_leave_balances` (
  `id` int(11) NOT NULL,
  `employee_code` varchar(20) NOT NULL,
  `CL` decimal(5,2) NOT NULL DEFAULT 0.00,
  `SL` decimal(5,2) NOT NULL DEFAULT 0.00,
  `PL` decimal(5,2) NOT NULL DEFAULT 0.00,
  `ML` decimal(5,2) NOT NULL DEFAULT 0.00,
  `PAL` decimal(5,2) NOT NULL DEFAULT 0.00,
  `BL` decimal(5,2) NOT NULL DEFAULT 0.00,
  `CO` decimal(5,2) NOT NULL DEFAULT 0.00,
  `MRL` decimal(5,2) NOT NULL DEFAULT 0.00,
  `HL` decimal(5,2) NOT NULL DEFAULT 0.00,
  `financial_year_start` date NOT NULL,
  `financial_year_end` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_leave_balances`
--

INSERT INTO `employee_leave_balances` (`id`, `employee_code`, `CL`, `SL`, `PL`, `ML`, `PAL`, `BL`, `CO`, `MRL`, `HL`, `financial_year_start`, `financial_year_end`) VALUES
(1, 'BBSPL001', 0.00, 1.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(2, 'BBSPL002', 1.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(3, 'BBSPL003', 5.00, 0.00, 0.00, 0.00, 0.00, 0.00, 2.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(4, 'BBSPL004', 1.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(5, 'BBSPL005', 1.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(6, 'BBSPL006', 2.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(7, 'BBSPL007', 5.00, 0.00, 0.00, 0.00, 0.00, 0.00, 1.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(8, 'BBSPL008', 6.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(9, 'BBSPL009', 1.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(10, 'BBSPL010', 6.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(11, 'BBSPL011', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(12, 'BBSPL012', 3.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(13, 'BBSPL013', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(14, 'BBSPL014', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2025-04-01', '2026-03-31'),
(15, 'BBSPL015', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2025-04-01', '2026-03-31');

-- --------------------------------------------------------

--
-- Table structure for table `holidays`
--

CREATE TABLE `holidays` (
  `id` int(11) NOT NULL,
  `holiday_date` date NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `holidays`
--

INSERT INTO `holidays` (`id`, `holiday_date`, `name`, `description`, `created_at`) VALUES
(9, '2025-10-23', 'Bhai Phota', 'Bhai Phota', '2025-08-13 15:07:48'),
(12, '2025-10-20', 'Diwali/Kali Puja', 'Diwali/Kali Puja', '2025-08-13 15:58:56'),
(13, '2025-12-25', 'Christmas Day', 'Christmas Day', '2025-08-16 06:39:56'),
(14, '2025-10-06', 'Lakshmi Puja', 'Lakshmi Puja', '2025-09-07 08:18:37'),
(16, '2026-01-26', 'Republic Day', 'Republic Day', '2025-12-26 15:32:03'),
(17, '2026-03-04', 'Holi', 'Holi', '2025-12-26 15:33:00'),
(18, '2026-04-15', 'Bengali New Year', 'Bengali New Year', '2025-12-26 15:33:35'),
(19, '2026-05-01', 'Labour Day', 'Labour Day', '2025-12-26 15:34:00'),
(20, '2026-08-15', 'Independence Day', 'Independence Day', '2025-12-26 15:34:20'),
(21, '2026-10-21', 'Durga Puja-Vijaya Dashami', 'Durga Puja-Vijaya Dashami', '2025-12-26 15:35:47'),
(22, '2026-10-19', 'Durga Puja-Maha Ashtami', 'Durga Puja-Maha Ashtami', '2025-12-26 15:36:21'),
(23, '2026-10-20', 'Durga Puja-Maha Navami', 'Durga Puja-Maha Navami', '2025-12-26 15:36:49');

-- --------------------------------------------------------

--
-- Table structure for table `leave_applications`
--

CREATE TABLE `leave_applications` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `leave_type` varchar(50) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `employee_code` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leave_applications`
--

INSERT INTO `leave_applications` (`id`, `employee_id`, `leave_type`, `start_date`, `end_date`, `reason`, `status`, `created_at`, `updated_at`, `employee_code`) VALUES
(2, 6, 'CL', '2025-07-15', '2025-07-15', 'Amar somondhir Ghat kaj ache Ami aste parbo na Amar chuti monjur korle badhito thakbo', 'Approved', '2025-07-09 18:36:42', '2025-07-27 14:46:34', 'BBSPL006'),
(3, 9, 'CL', '2025-07-29', '2025-07-30', 'Bari ta Aktu kaj ache 2din amar chuti lagbe sir', 'Approved', '2025-07-11 14:44:31', '2025-07-27 14:46:38', 'BBSPL009'),
(4, 4, 'CL', '2025-08-04', '2025-08-05', 'For personal issue', 'Approved', '2025-07-22 21:36:34', '2025-07-27 14:46:41', 'BBSPL004'),
(5, 8, 'CL', '2025-07-24', '2025-07-24', 'Fiber', 'Rejected', '2025-07-24 08:33:38', '2025-07-27 14:46:46', 'BBSPL008'),
(9, 3, 'CL', '2025-08-03', '2025-08-03', 'Barita Aktu Kaj Ache ', 'Approved', '2025-07-29 18:12:28', '2025-07-29 19:21:39', 'BBSPL003'),
(11, 1, 'CL', '2025-07-31', '2025-07-31', 'Yu', 'Rejected', '2025-07-30 21:20:15', '2025-07-30 21:20:59', 'BBSPL001'),
(12, 23, 'CL', '2025-08-04', '2025-08-04', 'Tarakeswar ', 'Approved', '2025-07-31 11:14:56', '2025-07-31 12:54:38', 'BBSPL012'),
(13, 23, 'CL', '2025-08-04', '2025-08-04', 'Tarakeswar ', 'Rejected', '2025-07-31 12:09:43', '2025-07-31 12:54:28', 'BBSPL012'),
(14, 2, 'CL', '2025-08-04', '2025-08-04', 'Ami Tarakeswar jabo tai asbo na.', 'Approved', '2025-08-02 20:10:48', '2025-08-04 11:52:42', 'BBSPL002'),
(15, 4, 'CL', '2025-09-01', '2025-09-01', 'For medical issues..', 'Rejected', '2025-08-28 22:22:38', '2025-08-29 16:39:50', 'BBSPL004'),
(16, 2, 'CL', '2025-09-27', '2025-09-29', 'Ami family sate gurte jabo ..', 'Approved', '2025-09-24 19:43:04', '2025-09-25 11:52:54', 'BBSPL002'),
(17, 22, 'CL', '2025-09-29', '2025-09-29', 'Auto-approved leave for absence on 2025-09-29', 'Approved', '2025-10-06 19:56:38', NULL, 'BBSPL011'),
(18, 22, 'CL', '2025-09-22', '2025-09-22', 'Auto-approved leave for absence on 2025-09-22', 'Approved', '2025-10-06 19:56:44', NULL, 'BBSPL011'),
(19, 22, 'CL', '2025-09-18', '2025-09-18', 'Auto-approved leave for absence on 2025-09-18', 'Approved', '2025-10-06 19:56:48', NULL, 'BBSPL011'),
(20, 22, 'CL', '2025-09-17', '2025-09-17', 'Auto-approved leave for absence on 2025-09-17', 'Approved', '2025-10-06 19:56:50', NULL, 'BBSPL011'),
(21, 22, 'CL', '2025-09-04', '2025-09-04', 'Auto-approved leave for absence on 2025-09-04', 'Approved', '2025-10-06 19:56:52', NULL, 'BBSPL011'),
(22, 22, 'CL', '2025-09-02', '2025-09-02', 'Auto-approved leave for absence on 2025-09-02', 'Approved', '2025-10-06 19:56:54', NULL, 'BBSPL011'),
(23, 7, 'CL', '2025-09-17', '2025-09-17', 'Auto-approved leave for absence on 2025-09-17', 'Approved', '2025-10-06 20:01:51', NULL, 'BBSPL007'),
(24, 1, 'CL', '2025-09-01', '2025-09-01', 'Auto-approved leave for absence on 2025-09-01', 'Approved', '2025-10-06 20:02:25', NULL, 'BBSPL001'),
(25, 1, 'CL', '2025-09-02', '2025-09-02', 'Auto-approved leave for absence on 2025-09-02', 'Approved', '2025-10-06 20:02:27', NULL, 'BBSPL001'),
(26, 1, 'CL', '2025-09-03', '2025-09-03', 'Auto-approved leave for absence on 2025-09-03', 'Approved', '2025-10-06 20:02:28', NULL, 'BBSPL001'),
(27, 1, 'CL', '2025-09-10', '2025-09-10', 'Auto-approved leave for absence on 2025-09-10', 'Approved', '2025-10-06 20:02:32', NULL, 'BBSPL001'),
(28, 1, 'CL', '2025-09-11', '2025-09-11', 'Auto-approved leave for absence on 2025-09-11', 'Approved', '2025-10-06 20:02:34', NULL, 'BBSPL001'),
(29, 1, 'CL', '2025-09-12', '2025-09-12', 'Auto-approved leave for absence on 2025-09-12', 'Approved', '2025-10-06 20:02:36', NULL, 'BBSPL001'),
(30, 1, 'SL', '2025-09-13', '2025-09-13', 'Auto-approved leave for absence on 2025-09-13', 'Approved', '2025-10-06 20:02:38', NULL, 'BBSPL001'),
(31, 4, 'CL', '2025-09-29', '2025-09-29', 'Auto-approved leave for absence on 2025-09-29', 'Approved', '2025-10-06 20:03:20', NULL, 'BBSPL004'),
(32, 4, 'CL', '2025-09-27', '2025-09-27', 'Auto-approved leave for absence on 2025-09-27', 'Approved', '2025-10-06 20:03:25', NULL, 'BBSPL004'),
(33, 4, 'CL', '2025-09-25', '2025-09-25', 'Auto-approved leave for absence on 2025-09-25', 'Approved', '2025-10-06 20:03:28', NULL, 'BBSPL004'),
(34, 4, 'CL', '2025-09-13', '2025-09-13', 'Auto-approved leave for absence on 2025-09-13', 'Approved', '2025-10-06 20:03:30', NULL, 'BBSPL004'),
(35, 4, 'CL', '2025-09-03', '2025-09-03', 'Auto-approved leave for absence on 2025-09-03', 'Approved', '2025-10-06 20:03:35', NULL, 'BBSPL004'),
(36, 5, 'CL', '2025-09-29', '2025-09-29', 'Auto-approved leave for absence on 2025-09-29', 'Approved', '2025-10-06 20:03:54', NULL, 'BBSPL005'),
(37, 5, 'CL', '2025-09-23', '2025-09-23', 'Auto-approved leave for absence on 2025-09-23', 'Approved', '2025-10-06 20:03:57', NULL, 'BBSPL005'),
(38, 5, 'CL', '2025-09-20', '2025-09-20', 'Auto-approved leave for absence on 2025-09-20', 'Approved', '2025-10-06 20:03:59', NULL, 'BBSPL005'),
(39, 5, 'CL', '2025-09-17', '2025-09-17', 'Auto-approved leave for absence on 2025-09-17', 'Approved', '2025-10-06 20:04:02', NULL, 'BBSPL005'),
(40, 5, 'CL', '2025-09-03', '2025-09-03', 'Auto-approved leave for absence on 2025-09-03', 'Approved', '2025-10-06 20:04:03', NULL, 'BBSPL005'),
(41, 26, 'CL', '2025-09-29', '2025-09-29', 'Auto-approved leave for absence on 2025-09-29', 'Approved', '2025-10-06 20:04:41', NULL, 'BBSPL014'),
(42, 26, 'CL', '2025-09-27', '2025-09-27', 'Auto-approved leave for absence on 2025-09-27', 'Approved', '2025-10-06 20:04:43', NULL, 'BBSPL014'),
(43, 25, 'CL', '2025-09-29', '2025-09-29', 'Auto-approved leave for absence on 2025-09-29', 'Approved', '2025-10-06 20:05:03', NULL, 'BBSPL013'),
(44, 25, 'CL', '2025-09-27', '2025-09-27', 'Auto-approved leave for absence on 2025-09-27', 'Approved', '2025-10-06 20:05:06', NULL, 'BBSPL013'),
(45, 6, 'CL', '2025-09-19', '2025-09-19', 'Auto-approved leave for absence on 2025-09-19', 'Approved', '2025-10-06 20:05:35', NULL, 'BBSPL006'),
(46, 6, 'CL', '2025-09-17', '2025-09-17', 'Auto-approved leave for absence on 2025-09-17', 'Approved', '2025-10-06 20:05:37', NULL, 'BBSPL006'),
(47, 6, 'CL', '2025-09-09', '2025-09-09', 'Auto-approved leave for absence on 2025-09-09', 'Approved', '2025-10-06 20:05:40', NULL, 'BBSPL006'),
(48, 6, 'CL', '2025-09-08', '2025-09-08', 'Auto-approved leave for absence on 2025-09-08', 'Approved', '2025-10-06 20:05:42', NULL, 'BBSPL006'),
(49, 9, 'CL', '2025-09-29', '2025-09-29', 'Auto-approved leave for absence on 2025-09-29', 'Approved', '2025-10-06 20:06:01', NULL, 'BBSPL009'),
(50, 9, 'CL', '2025-09-25', '2025-09-25', 'Auto-approved leave for absence on 2025-09-25', 'Approved', '2025-10-06 20:06:04', NULL, 'BBSPL009'),
(51, 9, 'CL', '2025-09-23', '2025-09-23', 'Auto-approved leave for absence on 2025-09-23', 'Approved', '2025-10-06 20:06:06', NULL, 'BBSPL009'),
(52, 9, 'CL', '2025-09-17', '2025-09-17', 'Auto-approved leave for absence on 2025-09-17', 'Approved', '2025-10-06 20:06:08', NULL, 'BBSPL009'),
(53, 9, 'CL', '2025-09-01', '2025-09-01', 'Auto-approved leave for absence on 2025-09-01', 'Approved', '2025-10-06 20:06:09', NULL, 'BBSPL009'),
(54, 23, 'CL', '2025-09-18', '2025-09-18', 'Auto-approved leave for absence on 2025-09-18', 'Approved', '2025-10-06 20:06:26', NULL, 'BBSPL012'),
(55, 23, 'CL', '2025-09-02', '2025-09-02', 'Auto-approved leave for absence on 2025-09-02', 'Approved', '2025-10-06 20:06:28', NULL, 'BBSPL012'),
(56, 2, 'CL', '2025-11-11', '2025-11-11', 'Ami ajke barir parsonal kaje jabo taii a', 'Approved', '2025-11-11 10:09:13', '2025-11-16 09:51:07', 'BBSPL002');

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `location_id` int(11) NOT NULL,
  `location_name` varchar(255) NOT NULL,
  `latitude` decimal(9,6) NOT NULL,
  `longitude` decimal(9,6) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`location_id`, `location_name`, `latitude`, `longitude`, `description`, `created_at`) VALUES
(1, 'New Kolkata', 22.737654, 88.354524, 'sangam near circle', '2025-05-11 05:16:58'),
(2, 'Kalyani BSNL Exchange', 22.977623, 88.434492, 'Kalyani BSNL Exchange', '2025-07-07 10:47:09'),
(3, 'Manual Entry', 0.000000, 0.000000, '0', '2025-08-10 07:47:41');

-- --------------------------------------------------------

--
-- Table structure for table `plans`
--

CREATE TABLE `plans` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `speed` varchar(50) DEFAULT NULL,
  `duration` varchar(50) DEFAULT NULL,
  `ott` tinyint(1) DEFAULT NULL,
  `landline` tinyint(1) DEFAULT NULL,
  `cable_tv` tinyint(1) DEFAULT NULL,
  `whatsapp_link` varchar(255) DEFAULT NULL,
  `ott_1_month` tinyint(1) DEFAULT 0,
  `ott_3_months` tinyint(1) DEFAULT 0,
  `ott_6_months` tinyint(1) DEFAULT 0,
  `ott_9_months` tinyint(1) DEFAULT 0,
  `ott_12_months` tinyint(1) DEFAULT 0,
  `landline_1_month` tinyint(1) DEFAULT 0,
  `landline_3_months` tinyint(1) DEFAULT 0,
  `landline_6_months` tinyint(1) DEFAULT 0,
  `landline_9_months` tinyint(1) DEFAULT 0,
  `landline_12_months` tinyint(1) DEFAULT 0,
  `cable_tv_1_month` tinyint(1) DEFAULT 0,
  `cable_tv_3_months` tinyint(1) DEFAULT 0,
  `cable_tv_6_months` tinyint(1) DEFAULT 0,
  `cable_tv_9_months` tinyint(1) DEFAULT 0,
  `cable_tv_12_months` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `plans`
--

INSERT INTO `plans` (`id`, `name`, `price`, `speed`, `duration`, `ott`, `landline`, `cable_tv`, `whatsapp_link`, `ott_1_month`, `ott_3_months`, `ott_6_months`, `ott_9_months`, `ott_12_months`, `landline_1_month`, `landline_3_months`, `landline_6_months`, `landline_9_months`, `landline_12_months`, `cable_tv_1_month`, `cable_tv_3_months`, `cable_tv_6_months`, `cable_tv_9_months`, `cable_tv_12_months`) VALUES
(1, 'BBSPL 30 Mbps', 299.00, '30 Mbps', '30 Days', 1, 0, 0, NULL, 0, 0, 0, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
(2, 'BBSPL 75 Mbps', 449.00, '75 Mbps', '30 Days', 1, 0, 0, NULL, 0, 0, 0, 1, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
(3, 'BBSPL 150 Mbps', 599.00, '150 Mbps', '30 Days', 1, 0, 0, NULL, 0, 0, 1, 1, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
(4, 'BBSPL 250 Mbps', 799.00, '250 Mbps', '30 Days', 1, 1, 1, NULL, 0, 1, 1, 1, 1, 0, 0, 1, 1, 1, 0, 0, 1, 1, 1),
(5, 'BBSPL 400 Mbps', 999.00, '400 Mbps', '30 Days', 1, 1, 1, NULL, 0, 1, 1, 1, 1, 0, 1, 1, 1, 1, 0, 1, 1, 1, 1),
(6, 'BBSPL 600 Mbps', 1499.00, '600 Mbps', '30 Days', 1, 1, 1, NULL, 0, 1, 1, 1, 1, 0, 1, 1, 1, 1, 0, 1, 1, 1, 1),
(7, 'BBSPL 800 Mbps', 2499.00, '800 Mbps', '30 Days', 1, 1, 1, NULL, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1),
(8, 'BBSPL 1 Gbps', 4999.00, '1 Gbps', '30 Days', 1, 1, 1, NULL, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `salary_history`
--

CREATE TABLE `salary_history` (
  `id` int(11) NOT NULL,
  `employee_code` varchar(20) NOT NULL,
  `gross_salary` decimal(10,2) NOT NULL,
  `wage_days` int(11) NOT NULL,
  `total_days` int(11) NOT NULL,
  `paid_wages` decimal(10,2) NOT NULL,
  `basic_salary` decimal(10,2) NOT NULL,
  `hra` decimal(10,2) NOT NULL,
  `compensatory_allowance` decimal(10,2) NOT NULL,
  `conveyance` decimal(10,2) NOT NULL,
  `pf_deduction` decimal(10,2) NOT NULL,
  `esi_deduction` decimal(10,2) NOT NULL,
  `employer_pf` decimal(10,2) NOT NULL,
  `employer_esi` decimal(10,2) NOT NULL,
  `tds` decimal(10,2) NOT NULL,
  `professional_tax` decimal(10,2) NOT NULL,
  `loan_deduction` decimal(10,2) NOT NULL,
  `gross_earnings` decimal(10,2) NOT NULL,
  `total_deduction` decimal(10,2) NOT NULL,
  `net_salary` decimal(10,2) NOT NULL,
  `ctc` decimal(10,2) NOT NULL,
  `salary_month` date NOT NULL,
  `date_generated` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `salary_history`
--

INSERT INTO `salary_history` (`id`, `employee_code`, `gross_salary`, `wage_days`, `total_days`, `paid_wages`, `basic_salary`, `hra`, `compensatory_allowance`, `conveyance`, `pf_deduction`, `esi_deduction`, `employer_pf`, `employer_esi`, `tds`, `professional_tax`, `loan_deduction`, `gross_earnings`, `total_deduction`, `net_salary`, `ctc`, `salary_month`, `date_generated`) VALUES
(29, 'BBSPL006', 24000.00, 29, 31, 22451.61, 6735.48, 6735.48, 4490.32, 4490.32, 808.26, 168.39, 808.26, 729.68, 0.00, 130.00, 0.00, 22451.61, 1106.65, 21344.97, 23989.55, '2025-08-01', '2025-09-01 15:48:43'),
(30, 'BBSPL003', 18000.00, 30, 30, 18000.00, 5400.00, 5400.00, 3600.00, 3600.00, 648.00, 135.00, 648.00, 585.00, 0.00, 130.00, 0.00, 18000.00, 913.00, 17087.00, 19233.00, '2025-09-01', '2025-10-07 07:38:59');

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `priority` varchar(20) DEFAULT NULL,
  `status` varchar(20) NOT NULL,
  `created_by_employee_code` varchar(50) DEFAULT NULL,
  `created_by_admin_user` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `approved_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `closing_note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`id`, `title`, `description`, `priority`, `status`, `created_by_employee_code`, `created_by_admin_user`, `created_at`, `approved_at`, `completed_at`, `closing_note`) VALUES
(1, 'soumen', 'soumen', 'Medium', 'completed', 'BBSPL001', NULL, '2026-01-02 21:27:31', '2026-01-02 21:50:01', '2026-01-02 22:11:39', NULL),
(2, 'test', 'dinkar ji', 'High', 'completed', 'BBSPL002', NULL, '2026-01-02 22:13:06', '2026-01-02 22:13:27', '2026-01-02 22:13:58', NULL),
(3, 'test1', '111111', 'Medium', 'completed', 'BBSPL002', NULL, '2026-01-02 22:20:56', '2026-01-02 22:21:04', '2026-01-02 22:21:48', NULL),
(4, 'test1', '111111', 'Medium', 'completed', 'BBSPL002', NULL, '2026-01-02 22:21:41', '2026-01-02 22:25:21', '2026-01-02 22:26:15', NULL),
(5, 'test3', 'l;', 'Medium', 'completed', 'BBSPL002', NULL, '2026-01-02 22:25:07', '2026-01-02 22:25:20', '2026-01-02 22:33:21', '152'),
(6, 'test4', '123', 'Medium', 'completed', 'BBSPL002', NULL, '2026-01-02 22:34:46', '2026-01-02 22:34:53', '2026-01-04 12:09:09', 'done call closed'),
(7, 'test00001', 'cplease check', 'High', 'assigned', NULL, 4, '2026-01-04 12:16:37', '2026-01-04 12:16:37', NULL, NULL),
(8, 'sdafsf', 'sdf', 'Low', 'assigned', NULL, 4, '2026-01-04 12:17:26', '2026-01-04 12:17:26', NULL, NULL),
(9, 'TEXT', 'TEXT', 'Medium', 'completed', 'BBSPL001', NULL, '2026-01-04 12:42:18', '2026-01-04 13:01:37', '2026-01-04 13:21:48', 'erf'),
(10, 'test', 'asdsadsadasdasdsadasdasdsad', 'Medium', 'assigned', NULL, 4, '2026-01-04 13:11:32', '2026-01-04 13:11:32', NULL, NULL),
(11, 'edr', 'dfsdfsdfsdfsdfsddsf', 'Medium', 'completed', NULL, 4, '2026-01-04 13:19:54', '2026-01-04 13:19:54', '2026-01-05 21:18:33', 'Done'),
(12, 'edr', 'dfsdfsdfsdfsdfsddsf', 'Medium', 'completed', NULL, 4, '2026-01-04 13:47:50', '2026-01-04 13:47:50', '2026-01-05 20:33:19', 'sdf'),
(13, 'jhgh', 'ljkh', 'Medium', 'assigned', 'BBSPL001', NULL, '2026-01-04 13:48:07', '2026-01-04 13:48:22', NULL, NULL),
(14, 'jhgh', 'ljkh', 'Medium', 'declined', 'BBSPL001', NULL, '2026-01-04 13:48:33', NULL, NULL, NULL),
(15, 'jhgh', 'ljkh', 'Medium', 'declined', 'BBSPL001', NULL, '2026-01-04 13:48:37', NULL, NULL, NULL),
(16, 'jhgh', 'ljkh', 'Medium', 'declined', 'BBSPL001', NULL, '2026-01-04 13:48:38', NULL, NULL, NULL),
(17, 'jhgh', 'ljkh', 'Medium', 'declined', 'BBSPL001', NULL, '2026-01-04 13:48:38', NULL, NULL, NULL),
(18, 'jhgh', 'ljkh', 'Medium', 'declined', 'BBSPL001', NULL, '2026-01-04 13:48:38', NULL, NULL, NULL),
(19, 'jhgh', 'ljkh', 'Medium', 'declined', 'BBSPL001', NULL, '2026-01-04 13:48:39', NULL, NULL, NULL),
(20, 'jhgh', 'ljkh', 'Medium', 'declined', 'BBSPL001', NULL, '2026-01-04 13:48:39', NULL, NULL, NULL),
(21, 'jhgh', 'ljkh', 'Medium', 'declined', 'BBSPL001', NULL, '2026-01-04 13:48:39', NULL, NULL, NULL),
(22, 'jhgh', 'ljkh', 'Medium', 'declined', 'BBSPL001', NULL, '2026-01-04 13:48:40', NULL, NULL, NULL),
(23, 'eee', 'eee', 'Medium', 'approved', NULL, 5, '2026-01-05 21:23:51', '2026-01-05 21:23:51', NULL, NULL),
(24, 'He', 'Hello', 'Medium', 'assigned', 'BBSPL001', NULL, '2026-01-05 22:18:43', '2026-01-05 22:19:13', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `task_assignments`
--

CREATE TABLE `task_assignments` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `assigned_to_employee_code` varchar(50) NOT NULL,
  `assigned_by_admin_user` int(11) NOT NULL,
  `assigned_at` datetime NOT NULL,
  `reassigned_from_employee_code` varchar(50) DEFAULT NULL,
  `reassigned_at` datetime DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `task_assignments`
--

INSERT INTO `task_assignments` (`id`, `task_id`, `assigned_to_employee_code`, `assigned_by_admin_user`, `assigned_at`, `reassigned_from_employee_code`, `reassigned_at`, `active`) VALUES
(1, 1, 'BBSPL002', 4, '2026-01-02 21:50:17', NULL, NULL, 1),
(2, 2, 'BBSPL002', 4, '2026-01-02 22:13:45', NULL, NULL, 1),
(3, 3, 'BBSPL003', 4, '2026-01-02 22:21:20', NULL, NULL, 1),
(4, 3, 'BBSPL002', 4, '2026-01-02 22:21:20', NULL, NULL, 0),
(5, 3, 'BBSPL001', 4, '2026-01-02 22:21:21', NULL, NULL, 1),
(6, 5, 'BBSPL003', 4, '2026-01-02 22:25:41', 'BBSPL003', '2026-01-02 22:31:53', 0),
(7, 4, 'BBSPL002', 4, '2026-01-02 22:25:55', NULL, NULL, 0),
(8, 5, 'BBSPL002', 4, '2026-01-02 22:31:53', NULL, NULL, 0),
(9, 6, 'BBSPL002', 4, '2026-01-02 22:34:58', 'BBSPL002', '2026-01-04 12:08:48', 0),
(10, 6, 'BBSPL001', 4, '2026-01-04 12:08:48', NULL, NULL, 0),
(11, 7, 'BBSPL001', 4, '2026-01-04 12:16:37', 'BBSPL001', '2026-01-05 19:56:29', 0),
(12, 8, 'BBSPL001', 4, '2026-01-04 12:17:26', NULL, NULL, 1),
(13, 9, 'BBSPL001', 4, '2026-01-04 13:01:47', NULL, NULL, 0),
(14, 10, 'BBSPL001', 4, '2026-01-04 13:11:32', NULL, NULL, 1),
(15, 11, 'BBSPL001', 4, '2026-01-04 13:19:54', NULL, NULL, 0),
(16, 12, 'BBSPL001', 4, '2026-01-04 13:47:50', NULL, NULL, 0),
(17, 13, 'BBSPL001', 4, '2026-01-04 13:48:29', 'BBSPL001', '2026-01-05 19:55:43', 0),
(18, 13, 'BBSPL002', 5, '2026-01-05 19:55:43', NULL, NULL, 1),
(19, 7, 'BBSPL002', 5, '2026-01-05 19:56:29', NULL, NULL, 1),
(20, 24, 'BBSPL001', 5, '2026-01-05 22:19:24', NULL, NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `task_audit_logs`
--

CREATE TABLE `task_audit_logs` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `action` varchar(20) NOT NULL,
  `actor_type` varchar(10) NOT NULL,
  `actor_id` varchar(100) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `task_audit_logs`
--

INSERT INTO `task_audit_logs` (`id`, `task_id`, `action`, `actor_type`, `actor_id`, `notes`, `created_at`) VALUES
(1, 1, 'create', 'employee', 'BBSPL001', 'request', '2026-01-02 21:27:31'),
(2, 1, 'approve', 'admin', '4', '', '2026-01-02 21:50:01'),
(3, 1, 'assign', 'admin', '4', 'BBSPL002', '2026-01-02 21:50:17'),
(4, 1, 'complete', 'employee', 'BBSPL002', '', '2026-01-02 21:51:00'),
(5, 1, 'complete', 'employee', 'BBSPL002', '', '2026-01-02 21:54:48'),
(6, 1, 'complete', 'employee', 'BBSPL002', '', '2026-01-02 21:54:53'),
(7, 1, 'complete', 'employee', 'BBSPL002', '', '2026-01-02 22:11:39'),
(8, 2, 'create', 'employee', 'BBSPL002', 'request', '2026-01-02 22:13:06'),
(9, 2, 'approve', 'admin', '4', '', '2026-01-02 22:13:27'),
(10, 2, 'assign', 'admin', '4', 'BBSPL002', '2026-01-02 22:13:45'),
(11, 2, 'complete', 'employee', 'BBSPL002', '', '2026-01-02 22:13:58'),
(12, 3, 'create', 'employee', 'BBSPL002', 'request', '2026-01-02 22:20:56'),
(13, 3, 'approve', 'admin', '4', '', '2026-01-02 22:21:04'),
(14, 3, 'assign', 'admin', '4', 'BBSPL003', '2026-01-02 22:21:20'),
(15, 3, 'assign', 'admin', '4', 'BBSPL002', '2026-01-02 22:21:20'),
(16, 3, 'assign', 'admin', '4', 'BBSPL001', '2026-01-02 22:21:21'),
(17, 4, 'create', 'employee', 'BBSPL002', 'request', '2026-01-02 22:21:41'),
(18, 3, 'complete', 'employee', 'BBSPL002', '', '2026-01-02 22:21:49'),
(19, 5, 'create', 'employee', 'BBSPL002', 'request', '2026-01-02 22:25:08'),
(20, 5, 'approve', 'admin', '4', '', '2026-01-02 22:25:20'),
(21, 4, 'approve', 'admin', '4', '', '2026-01-02 22:25:21'),
(22, 5, 'assign', 'admin', '4', 'BBSPL003', '2026-01-02 22:25:41'),
(23, 4, 'assign', 'admin', '4', 'BBSPL002', '2026-01-02 22:25:55'),
(24, 4, 'complete', 'employee', 'BBSPL002', 'done', '2026-01-02 22:26:15'),
(25, 5, 'reassign', 'admin', '4', 'BBSPL002', '2026-01-02 22:31:53'),
(26, 5, 'complete', 'employee', 'BBSPL002', '152', '2026-01-02 22:33:21'),
(27, 6, 'create', 'employee', 'BBSPL002', 'request', '2026-01-02 22:34:46'),
(28, 6, 'approve', 'admin', '4', '', '2026-01-02 22:34:53'),
(29, 6, 'assign', 'admin', '4', 'BBSPL002', '2026-01-02 22:34:58'),
(30, 6, 'reassign', 'admin', '4', 'BBSPL001', '2026-01-04 12:08:48'),
(31, 6, 'complete', 'employee', 'BBSPL001', 'done call closed', '2026-01-04 12:09:10'),
(32, 7, 'create', 'admin', '4', '', '2026-01-04 12:16:37'),
(33, 7, 'assign', 'admin', '4', 'BBSPL001', '2026-01-04 12:16:37'),
(34, 8, 'create', 'admin', '4', '', '2026-01-04 12:17:26'),
(35, 8, 'assign', 'admin', '4', 'BBSPL001', '2026-01-04 12:17:26'),
(36, 9, 'create', 'employee', 'BBSPL001', 'request', '2026-01-04 12:42:18'),
(37, 9, 'approve', 'admin', '4', '', '2026-01-04 13:01:37'),
(38, 9, 'assign', 'admin', '4', 'BBSPL001', '2026-01-04 13:01:47'),
(39, 10, 'create', 'admin', '4', '', '2026-01-04 13:11:32'),
(40, 10, 'assign', 'admin', '4', 'BBSPL001', '2026-01-04 13:11:33'),
(41, 11, 'create', 'admin', '4', '', '2026-01-04 13:19:54'),
(42, 11, 'assign', 'admin', '4', 'BBSPL001', '2026-01-04 13:19:54'),
(43, 9, 'complete', 'employee', 'BBSPL001', 'erf', '2026-01-04 13:21:48'),
(44, 12, 'create', 'admin', '4', '', '2026-01-04 13:47:50'),
(45, 12, 'assign', 'admin', '4', 'BBSPL001', '2026-01-04 13:47:50'),
(46, 13, 'create', 'employee', 'BBSPL001', 'request', '2026-01-04 13:48:08'),
(47, 13, 'approve', 'admin', '4', '', '2026-01-04 13:48:22'),
(48, 13, 'assign', 'admin', '4', 'BBSPL001', '2026-01-04 13:48:29'),
(49, 14, 'create', 'employee', 'BBSPL001', 'request', '2026-01-04 13:48:33'),
(50, 15, 'create', 'employee', 'BBSPL001', 'request', '2026-01-04 13:48:37'),
(51, 16, 'create', 'employee', 'BBSPL001', 'request', '2026-01-04 13:48:38'),
(52, 17, 'create', 'employee', 'BBSPL001', 'request', '2026-01-04 13:48:38'),
(53, 18, 'create', 'employee', 'BBSPL001', 'request', '2026-01-04 13:48:38'),
(54, 19, 'create', 'employee', 'BBSPL001', 'request', '2026-01-04 13:48:39'),
(55, 20, 'create', 'employee', 'BBSPL001', 'request', '2026-01-04 13:48:39'),
(56, 21, 'create', 'employee', 'BBSPL001', 'request', '2026-01-04 13:48:39'),
(57, 22, 'create', 'employee', 'BBSPL001', 'request', '2026-01-04 13:48:40'),
(58, 19, 'decline', 'admin', '4', '', '2026-01-04 13:49:30'),
(59, 22, 'decline', 'admin', '4', '', '2026-01-04 13:49:31'),
(60, 20, 'decline', 'admin', '4', '', '2026-01-04 13:49:32'),
(61, 21, 'decline', 'admin', '4', '', '2026-01-04 13:49:32'),
(62, 21, 'decline', 'admin', '4', '', '2026-01-04 13:49:32'),
(63, 16, 'decline', 'admin', '4', '', '2026-01-04 13:49:32'),
(64, 17, 'decline', 'admin', '4', '', '2026-01-04 13:49:33'),
(65, 18, 'decline', 'admin', '4', '', '2026-01-04 13:49:33'),
(66, 15, 'decline', 'admin', '4', '', '2026-01-04 13:49:34'),
(67, 14, 'decline', 'admin', '4', '', '2026-01-04 13:49:34'),
(68, 13, 'serial', 'system', 'BBSPL001', 'MS-20260104-008', '2026-01-05 19:51:56'),
(69, 12, 'serial', 'system', 'BBSPL001', 'MS-20260104-007', '2026-01-05 19:51:56'),
(70, 11, 'serial', 'system', 'BBSPL001', 'MS-20260104-006', '2026-01-05 19:51:56'),
(71, 10, 'serial', 'system', 'BBSPL001', 'MS-20260104-005', '2026-01-05 19:51:56'),
(72, 8, 'serial', 'system', 'BBSPL001', 'MS-20260104-003', '2026-01-05 19:51:57'),
(73, 7, 'serial', 'system', 'BBSPL001', 'MS-20260104-002', '2026-01-05 19:51:57'),
(74, 13, 'reassign', 'admin', '5', 'BBSPL002', '2026-01-05 19:55:43'),
(75, 13, 'serial', 'system', 'BBSPL002', 'DP-20260105-001', '2026-01-05 19:55:50'),
(76, 7, 'reassign', 'admin', '5', 'BBSPL002', '2026-01-05 19:56:29'),
(77, 7, 'serial', 'system', 'BBSPL002', 'DP-20260105-002', '2026-01-05 19:56:38'),
(78, 12, 'complete', 'employee', 'BBSPL001', 'sdf', '2026-01-05 20:33:19'),
(79, 11, 'complete', 'employee', 'BBSPL001', 'Done', '2026-01-05 21:18:29'),
(80, 11, 'complete', 'employee', 'BBSPL001', 'Done', '2026-01-05 21:18:33'),
(81, 23, 'create', 'admin', '5', '', '2026-01-05 21:23:51'),
(82, 24, 'create', 'employee', 'BBSPL001', 'request', '2026-01-05 22:18:43'),
(83, 24, 'approve', 'admin', '5', '', '2026-01-05 22:19:13'),
(84, 24, 'assign', 'admin', '5', 'BBSPL001', '2026-01-05 22:19:24'),
(85, 24, 'serial', 'system', 'BBSPL001', 'MS-20260105-001', '2026-01-05 22:19:31');

-- --------------------------------------------------------

--
-- Table structure for table `task_ratings`
--

CREATE TABLE `task_ratings` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `rating_score` decimal(3,2) NOT NULL,
  `time_to_completion_seconds` int(11) NOT NULL,
  `reassignment_count` int(11) NOT NULL,
  `calculated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `task_ratings`
--

INSERT INTO `task_ratings` (`id`, `task_id`, `rating_score`, `time_to_completion_seconds`, `reassignment_count`, `calculated_at`) VALUES
(1, 1, 5.00, 1298, 0, '2026-01-05 21:55:37'),
(16, 2, 5.00, 31, 0, '2026-01-05 21:55:38'),
(17, 3, 5.00, 44, 0, '2026-01-05 21:55:38'),
(18, 4, 5.00, 54, 0, '2026-01-05 21:55:28'),
(19, 5, 4.50, 481, 1, '2026-01-05 21:55:36'),
(20, 6, 4.00, 135256, 1, '2026-01-05 21:55:39'),
(21, 9, 5.00, 1211, 0, '2026-01-05 21:55:40'),
(22, 12, 4.50, 110729, 0, '2026-01-05 21:56:16'),
(23, 11, 4.50, 115119, 0, '2026-01-05 21:56:55');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `role` enum('admin','manager') NOT NULL DEFAULT 'manager',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password`, `full_name`, `role`, `created_at`, `updated_at`) VALUES
(4, 'monu', '$2y$10$KYnYl2JWc.RT.M1BC.wNNez3qSPUAeQzDBUrVaLXpB.IZxxgAWd6i', 'Monu Kumar Singh', 'manager', '2025-08-11 16:15:26', NULL),
(5, 'abhijit', '$2y$10$XIc9OTBhmfkqtfSwJsGO4eMbfqKfJ59pQFJ3vTFa1UgIvLIWB/XP2', 'Abhijit Som', 'admin', '2025-08-11 16:21:22', NULL),
(6, 'soumen', '$2y$10$25lq8Ni4JL5KSYEf6FibQO4R6dOvwfyoXj1xayd1U4CHKP9JiNhVm', 'Soumen Samanta', 'manager', '2025-08-11 16:21:44', '2025-08-11 16:31:54');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_empcode_date` (`employee_code`,`punch_in_time`),
  ADD KEY `fk_attendance_location_id` (`location_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`employee_id`),
  ADD UNIQUE KEY `employee_code` (`employee_code`);

--
-- Indexes for table `employee_leave_balances`
--
ALTER TABLE `employee_leave_balances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `emp_leave_year` (`employee_code`,`financial_year_start`,`financial_year_end`);

--
-- Indexes for table `holidays`
--
ALTER TABLE `holidays`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `leave_applications`
--
ALTER TABLE `leave_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_leave_date_status` (`start_date`,`status`),
  ADD KEY `fk_leave_employee_id` (`employee_id`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`location_id`);

--
-- Indexes for table `plans`
--
ALTER TABLE `plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `salary_history`
--
ALTER TABLE `salary_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `status_idx` (`status`),
  ADD KEY `created_by_emp_idx` (`created_by_employee_code`);

--
-- Indexes for table `task_assignments`
--
ALTER TABLE `task_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_idx` (`task_id`),
  ADD KEY `assigned_to_idx` (`assigned_to_employee_code`);

--
-- Indexes for table `task_audit_logs`
--
ALTER TABLE `task_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_action_idx` (`task_id`,`action`),
  ADD KEY `actor_idx` (`actor_type`,`actor_id`);

--
-- Indexes for table `task_ratings`
--
ALTER TABLE `task_ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `task_id` (`task_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `employee_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `holidays`
--
ALTER TABLE `holidays`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `leave_applications`
--
ALTER TABLE `leave_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `location_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `plans`
--
ALTER TABLE `plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `salary_history`
--
ALTER TABLE `salary_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `task_assignments`
--
ALTER TABLE `task_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `task_audit_logs`
--
ALTER TABLE `task_audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=86;

--
-- AUTO_INCREMENT for table `task_ratings`
--
ALTER TABLE `task_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `fk_attendance_employee_code` FOREIGN KEY (`employee_code`) REFERENCES `employees` (`employee_code`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_attendance_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`) ON DELETE CASCADE;

--
-- Constraints for table `leave_applications`
--
ALTER TABLE `leave_applications`
  ADD CONSTRAINT `fk_leave_employee_id` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
