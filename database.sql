-- phpMyAdmin SQL Dump - Craft Store Standardized Database
-- Adheres strictly to gems architecture: No underscores (_) in table or column names.
-- All cross-table references use UId instead of Id.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_41654022_db_shrutiscraftcorner`
--
CREATE DATABASE IF NOT EXISTS `if0_41654022_db_shrutiscraftcorner` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `if0_41654022_db_shrutiscraftcorner`;

-- --------------------------------------------------------
-- Table structure for table `tblcart`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tblcart` (
  `CartId` int(11) NOT NULL AUTO_INCREMENT,
  `CartUId` varchar(36) NOT NULL,
  `UserUId` varchar(36) NOT NULL,
  `ProductUId` varchar(36) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Price` decimal(10,2) NOT NULL,
  `Quantity` int(11) NOT NULL,
  `ImagePath` varchar(255) NOT NULL,
  `Status` varchar(20) DEFAULT 'Active',
  `InsertedDateTime` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`CartId`),
  UNIQUE KEY `CartUId` (`CartUId`),
  KEY `UserUId` (`UserUId`),
  KEY `ProductUId` (`ProductUId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `tblcategories`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tblcategories` (
  `CategoryId` int(11) NOT NULL AUTO_INCREMENT,
  `CategoryUId` varchar(36) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Status` varchar(20) DEFAULT 'Active',
  `InsertedDateTime` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`CategoryId`),
  UNIQUE KEY `CategoryUId` (`CategoryUId`),
  UNIQUE KEY `Name` (`Name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tblcategories` (`CategoryId`, `CategoryUId`, `Name`, `InsertedDateTime`) VALUES
(1, 'cat-001', 'Photo Frames', '2025-06-25 17:14:25'),
(2, 'cat-002', 'Photo Albums', '2025-06-25 17:14:25'),
(3, 'cat-003', 'Polaroids', '2025-06-25 17:14:25'),
(4, 'cat-004', 'Greeting Cards', '2025-06-25 17:14:25'),
(5, 'cat-005', 'Phone Cases', '2025-06-25 17:14:25'),
(6, 'cat-006', 'Gift Hampers', '2025-06-25 17:14:25'),
(7, 'cat-007', 'Handwritten Letters', '2025-06-25 17:14:25'),
(8, 'cat-008', 'Wall Calendars', '2025-06-25 17:14:25'),
(9, 'cat-009', 'Desk Calendars', '2025-06-25 17:14:25'),
(10, 'cat-010', 'Magazines', '2025-06-25 17:14:25'),
(11, 'cat-011', 'Flower Bouquets', '2025-06-25 17:14:25'),
(12, 'cat-012', 'Flower Cards', '2025-06-25 17:14:25'),
(13, 'cat-013', 'Chocolate Boxes', '2025-06-25 17:14:25'),
(14, 'cat-014', 'Gift Wrapping', '2025-06-25 17:14:25'),
(15, 'cat-015', 'Bookmarks', '2025-06-25 17:14:25')
ON DUPLICATE KEY UPDATE CategoryId=VALUES(CategoryId);

-- --------------------------------------------------------
-- Table structure for table `tblsliders`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tblsliders` (
  `SliderId` int(11) NOT NULL AUTO_INCREMENT,
  `SliderUId` varchar(36) NOT NULL,
  `Title` varchar(255) DEFAULT NULL,
  `LinkUrl` varchar(500) DEFAULT NULL,
  `ImagePath` varchar(255) NOT NULL,
  `DisplayOrder` int(11) DEFAULT 0,
  `Status` varchar(20) DEFAULT 'Active',
  `InsertedDateTime` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`SliderId`),
  UNIQUE KEY `SliderUId` (`SliderUId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tblsliders` (`SliderId`, `SliderUId`, `Title`, `LinkUrl`, `ImagePath`, `DisplayOrder`, `Status`, `InsertedDateTime`) VALUES
(1, 'sld-001', 'Shrutis Craft Corner', '', 'slider_69c4ae7b2ee02.jpg', 1, 'Active', '2026-03-25 10:47:54'),
(4, 'sld-004', '', '', 'slider_69cdfe3ce2633.png', 0, 'Active', '2026-04-02 05:27:24')
ON DUPLICATE KEY UPDATE SliderId=VALUES(SliderId);


-- --------------------------------------------------------
-- Table structure for table `tblcontactus`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tblcontactus` (
  `MessageId` int(11) NOT NULL AUTO_INCREMENT,
  `MessageUId` varchar(36) NOT NULL,
  `UserUId` varchar(36) DEFAULT NULL,
  `Name` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Number` varchar(20) NOT NULL,
  `Message` text NOT NULL,
  `Status` varchar(20) DEFAULT 'Active',
  `InsertedDateTime` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`MessageId`),
  UNIQUE KEY `MessageUId` (`MessageUId`),
  KEY `UserUId` (`UserUId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `tblorders`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tblorders` (
  `OrderId` int(11) NOT NULL AUTO_INCREMENT,
  `OrderUId` varchar(36) NOT NULL,
  `UserUId` varchar(36) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Number` varchar(20) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Method` varchar(50) NOT NULL,
  `PaymentType` varchar(50) DEFAULT 'Full Payment',
  `Address` text NOT NULL,
  `TotalProducts` text NOT NULL,
  `TotalPrice` decimal(10,2) NOT NULL,
  `PaidAmount` decimal(10,2) DEFAULT 0.00,
  `RemainingAmount` decimal(10,2) DEFAULT 0.00,
  `PlacedOn` varchar(50) NOT NULL,
  `PaymentStatus` varchar(20) NOT NULL DEFAULT 'pending',
  `OrderStatus` varchar(30) NOT NULL DEFAULT 'Pending',
  `Status` varchar(20) DEFAULT 'Active',
  `InsertedDateTime` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`OrderId`),
  UNIQUE KEY `OrderUId` (`OrderUId`),
  KEY `UserUId` (`UserUId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `tblproducts`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tblproducts` (
  `ProductId` int(11) NOT NULL AUTO_INCREMENT,
  `ProductUId` varchar(36) NOT NULL,
  `CategoryUId` varchar(36) DEFAULT NULL,
  `Name` varchar(255) NOT NULL,
  `Price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `Category` varchar(100) DEFAULT NULL,
  `Description` text DEFAULT NULL,
  `ImagePath` varchar(255) DEFAULT NULL,
  `DisplayOrder` int(11) DEFAULT 0,
  `Status` varchar(20) DEFAULT 'Active',
  `InsertedDateTime` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ProductId`),
  UNIQUE KEY `ProductUId` (`ProductUId`),
  KEY `CategoryUId` (`CategoryUId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tblproducts` (`ProductId`, `ProductUId`, `CategoryUId`, `Name`, `Price`, `Description`, `Category`, `ImagePath`) VALUES
(1, 'prd-001', 'cat-003', 'Polaroid', 15.00, '• Square or Rectangular format\r\n• Dimensions: 2.5 x 3.5 inches\r\n• Optional personalized', 'Polaroids', 'Polaroids.jpg'),
(2, 'prd-002', 'cat-004', 'Greeting Card (Single Card)', 180.00, '• Starting from ₹180\n• Premium textured paper and hand-detailed finishes\n• Custom messages and designs tailored to your occasion', 'Greeting Cards', 'Single_Card_Greeting_Card.jpg'),
(3, 'prd-003', 'cat-004', 'Greeting Card (Single Folded)', 250.00, '• Starting from ₹250\n• Premium textured paper and hand-detailed finishes\n• Custom messages and designs tailored to your occasion', 'Greeting Cards', 'Single_Folded_Greeting_Card.jpg'),
(4, 'prd-004', 'cat-005', 'Phonecase', 300.00, '• Stylish and vintage-themed design\n• Customisable options\n• Durable material', 'Phone Cases', 'Phone_Case.jpg'),
(5, 'prd-005', 'cat-005', 'Phonecase Design', 200.00, '• Stylish and vintage-themed design\n• Customisable options\n• Durable material', 'Phone Cases', 'Phone_Case_Design_1.jpg'),
(6, 'prd-006', 'cat-002', 'Photo Album', 250.00, '• 10 Photo+ 1 Caption\n• Size: 3.5x4.5 inches', 'Photo Albums', 'Photo_Album.jpeg'),
(7, 'prd-007', 'cat-002', 'Mini Photo Album', 250.00, '• 10 Photo+ 1 Caption\n• Size: 3.5x4.5 inches', 'Photo Albums', 'Mini_Photo_Album.jpg'),
(8, 'prd-008', 'cat-001', 'Heart Shape Album', 250.00, '• 6 Photos\n• Size: 3.5x4.5 inches', 'Photo Frames', 'Heart_Shape_Card.jpg'),
(9, 'prd-009', 'cat-001', 'Memory Book/Album', 450.00, '• Starting From ₹450\n• Total Pages – 4 (Back to Back 8)\n• Vintage aesthetic', 'Photo Frames', 'Memory_Album.jpg'),
(10, 'prd-010', 'cat-006', 'Hamper 1', 350.00, '• Flower Card\n• Polaroids (5 pics)\n• Mini Photo Album (10 photos)', 'Gift Hampers', 'Hamper_1.jpg'),
(11, 'prd-011', 'cat-006', 'Hamper 2', 450.00, '• Mini Frame 3\'3\n• Polaroids(5 pics)\n• Chocolates', 'Gift Hampers', 'Hamper_2.jpg'),
(12, 'prd-012', 'cat-006', 'Hamper 3', 500.00, '• Handmade Cards\n• Stylish and vintage-themed design\n• Customisable options', 'Gift Hampers', 'Hamper_3.jpg'),
(13, 'prd-013', 'cat-001', 'Magazine A4 Size', 700.00, '• Customisable options\n• Durable material', 'Photo Frames', 'Magazine_A4_Size.jpg'),
(14, 'prd-014', 'cat-001', 'Magazine A2 Size', 450.00, '• Customisable options\n• Durable material', 'Photo Frames', 'Magazine_A2_Size.jpg'),
(15, 'prd-015', 'cat-001', 'Calendar', 650.00, '• Square/ Rectangular Format\n• Dimensions: Square 5 x 5 inches  Rectangular 5 × 7 inches\n• Optional personalized', 'Photo Frames', 'Calendar.jpg'),
(16, 'prd-016', 'cat-001', '3x3 Size Frame', 300.00, '• 3x3 inches\n• White/Black Frame\n• High-quality finish\n• Perfect for gifting', 'Photo Frames', '3\'3_Inch_Frame.jpg'),
(17, 'prd-017', 'cat-001', '5x7 Size Normal Frame', 350.00, '• 5x7 inches\n• White/Black Frame\n• High-quality finish\n• Perfect for gifting', 'Photo Frames', '5\'7_Inch_Normal_Frame.jpg'),
(18, 'prd-018', 'cat-001', '5x7 Size Vintage Frame', 450.00, '• 5x7 inches\n• White/Black Frame\n• Vintage design\n• High-quality finish\n• Perfect for gifting', 'Photo Frames', '5\'7_Inch_Vintage_Frame.jpg'),
(19, 'prd-019', 'cat-001', 'A4 Size Frame (Sheet)', 500.00, '• A4 Size (8.27\" x 11.69\")\n• Sheet protection\n• White/Black Frame\n• High-quality finish', 'Photo Frames', 'A4_Size_Normal_Frame.jpeg'),
(20, 'prd-020', 'cat-001', 'A4 Size Frame (Glass)', 500.00, '• A4 Size (8.27\" x 11.69\")\n• Glass protection\n• White/Black Frame\n• High-quality finish', 'Photo Frames', 'A4_Size_Frame.jpg'),
(21, 'prd-021', 'cat-001', 'A4 Size Frame (Sparkle)', 600.00, '• A4 Size (8.27\" x 11.69\")\n• Sparkle finish\n• White/Black Frame\n• High-quality finish', 'Photo Frames', 'A4_Size_Vintage_Frame.jpeg'),
(22, 'prd-022', 'cat-001', 'A4 Size Frame (Matte)', 600.00, '• A4 Size (8.27\" x 11.69\")\r\n• Matte finish\r\n• White/Black Frame\r\n• High-quality finish', 'Photo Frames', 'IMG-20250419-WA0013.jpg'),
(23, 'prd-023', 'cat-001', 'A4 DIY Memories Frame', 600.00, '• A4 Size (8.27\" x 11.69\")\n• DIY Memories Frame\n• Black & White design\n• High-quality finish', 'Photo Frames', 'A4_Size_DIY_Frame.jpg'),
(24, 'prd-024', 'cat-001', 'A4 Vintage Frame', 600.00, '• 8\'12 inches\n• White/Black Frame\n• High-quality finish', 'Photo Frames', 'A4_Size_Vintage_Frame.jpeg'),
(25, 'prd-025', 'cat-001', 'A3 Glass Frame', 1000.00, 'White/Black/Brown | Customisation Available', 'Photo Frames', 'A3_Size_Frame.jpg'),
(26, 'prd-026', 'cat-001', 'A3 Mate/Sparkle Frame', 1200.00, 'White/Black/Brown | Customisation Available', 'Photo Frames', 'A3_Size_Frame.jpg'),
(27, 'prd-027', 'cat-006', 'Hamper 4 (Girls)', 1200.00, '• Clips\n• Scrunches\n• Bracelet\n• Chocolates\n• Chain\n• Coffee Jar\n• Photo Bouquet', 'Gift Hampers', 'Hamper_For_Girls.jpg'),
(29, 'prd-029', 'cat-006', 'Holi Hamper 6', 1500.00, '• Dry fruits\n• Colours\n• Goggle\n• Letter', 'Gift Hampers', 'Holi_Hamper.jpg'),
(30, 'prd-030', 'cat-004', 'Greeting Card (Double Folded) ', 350.00, 'Starting from ₹350 \r\n[Customisation Available]', 'Greeting Cards', 'Double_Folded_Greeting_Card.jpg')
ON DUPLICATE KEY UPDATE ProductId=VALUES(ProductId);

-- --------------------------------------------------------
-- Table structure for table `tblusers`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tblusers` (
  `UserId` int(11) NOT NULL AUTO_INCREMENT,
  `UserUId` varchar(36) NOT NULL DEFAULT 'usr-admin-01',
  `Username` varchar(100) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `UserType` varchar(50) DEFAULT 'User',
  `FirstName` varchar(100) DEFAULT NULL,
  `LastName` varchar(100) DEFAULT NULL,
  `Email` varchar(150) NOT NULL,
  `Status` varchar(20) DEFAULT 'Active',
  `InsertedDateTime` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UserId`),
  UNIQUE KEY `UserUId` (`UserUId`),
  UNIQUE KEY `Username` (`Username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tblusers` (`UserId`, `UserUId`, `Username`, `Password`, `UserType`, `FirstName`, `LastName`, `Email`, `Status`) VALUES
(1, 'usr-001', 'shrutiscraftcorner@gmail.com', '$2y$10$.OnoNgVGHZWw3oUjvURuPOIgmv.BwQNuRktLtNckDUYAyKFq1OMZm', 'Admin', 'Shruti''s', 'Craft Corner', 'shrutiscraftcorner@gmail.com', 'Active')
ON DUPLICATE KEY UPDATE UserId=VALUES(UserId);


-- --------------------------------------------------------
-- Table structure for table `tblsettings`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tblsettings` (
  `SettingId` int(11) NOT NULL AUTO_INCREMENT,
  `SettingUId` varchar(36) NOT NULL,
  `SchoolName` varchar(255) NOT NULL DEFAULT 'Shruti''s Craft Corner',
  `SchoolAddress` text DEFAULT NULL,
  `SchoolPhone` varchar(20) DEFAULT NULL,
  `SchoolPhone2` varchar(30) DEFAULT NULL,
  `SchoolEmail` varchar(150) DEFAULT NULL,
  `OfficeHours` varchar(255) DEFAULT NULL,
  `SchoolLogo` varchar(255) DEFAULT NULL,
  `SchoolFavicon` varchar(255) DEFAULT NULL,
  `SocialFacebook` varchar(255) DEFAULT NULL,
  `SocialInstagram` varchar(255) DEFAULT NULL,
  `SocialYoutube` varchar(255) DEFAULT NULL,
  `Status` varchar(20) DEFAULT 'Active',
  `InsertedDateTime` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedDateTime` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`SettingId`),
  UNIQUE KEY `SettingUId` (`SettingUId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `tblfavorites`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tblfavorites` (
  `FavoriteId` int(11) NOT NULL AUTO_INCREMENT,
  `FavoriteUId` varchar(36) NOT NULL,
  `UserUId` varchar(36) NOT NULL,
  `ProductUId` varchar(36) NOT NULL,
  `InsertedDateTime` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`FavoriteId`),
  UNIQUE KEY `FavoriteUId` (`FavoriteUId`),
  UNIQUE KEY `unique_user_product` (`UserUId`, `ProductUId`),
  KEY `UserUId` (`UserUId`),
  KEY `ProductUId` (`ProductUId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

