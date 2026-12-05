<?php
/**
 * db.php - Craft Store Dynamic Database Connection
 * Auto-detects Localhost (XAMPP) vs Production (Hostinger / Live Server)
 * On localhost: auto-creates the database + tables if missing.
 */

include_once __DIR__ . '/Management/Encryption.php';

mysqli_report(MYSQLI_REPORT_OFF); // Disable exceptions so we can handle errors manually

$IsLocalhost = in_array(strtolower($_SERVER['HTTP_HOST'] ?? 'localhost'), ['localhost', '127.0.0.1', '::1']);

$is_localhost = $IsLocalhost;

if ($IsLocalhost) {
    // Localhost XAMPP Settings
    if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
    if (!defined('DB_NAME')) define('DB_NAME', 'u896022268_dbcraft');
    if (!defined('DB_USER')) define('DB_USER', 'root');
    if (!defined('DB_PASS')) define('DB_PASS', '');
} else {
    // Production (Hostinger / Live Server) Settings
    if (!defined('DB_HOST')) define('DB_HOST', 'sql100.infinityfree.com');
    if (!defined('DB_NAME')) define('DB_NAME', 'if0_41654022_db_shrutiscraftcorner');
    if (!defined('DB_USER')) define('DB_USER', 'if0_41654022');
    if (!defined('DB_PASS')) define('DB_PASS', 'iSvb6plVTf');
}

// ── Localhost: Auto-create DB if it doesn't exist ───────────────────────────
if ($IsLocalhost) {
    // Connect without selecting a database first
    $TempConn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
    if ($TempConn) {
        // Create the database if it doesn't exist
        mysqli_query($TempConn, "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        mysqli_close($TempConn);
    }
}

// ── Main Connection ──────────────────────────────────────────────────────────
$Conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Fallback: try production DB name on localhost if primary name fails
if (!$Conn && $IsLocalhost) {
    $AltDb = 'if0_41654022_db_shrutiscraftcorner';
    $Conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, $AltDb);
    if ($Conn) {
        // Update constant so rest of code uses the right name
        // (constants can't be redefined, so just note it connected via alt)
    }
}

if (!$Conn) {
    error_log("Database Connection failed: " . mysqli_connect_error());
    $DbConnected = false;
} else {
    $DbConnected = true;
    mysqli_set_charset($Conn, "utf8mb4");

    // ── Auto-install schema on localhost if tables are missing ───────────────
    if ($IsLocalhost) {
        $TableCheck = mysqli_query($Conn, "SHOW TABLES LIKE 'tblproducts'");
        if ($TableCheck && mysqli_num_rows($TableCheck) === 0) {
            $SqlFile = __DIR__ . '/database.sql';
            if (file_exists($SqlFile)) {
                $SqlContent = file_get_contents($SqlFile);
                // Strip the CREATE/USE DATABASE lines (already selected)
                $SqlContent = preg_replace('/^(CREATE DATABASE|USE)\s+.+?;/im', '', $SqlContent);
                // Split and execute each statement
                $SqlStatements = array_filter(
                    array_map('trim', explode(';', $SqlContent)),
                    function($s) { return !empty($s); }
                );
                foreach ($SqlStatements as $Stmt) {
                    mysqli_query($Conn, $Stmt);
                }
            }
        }

        // Auto-create tblfavorites if missing (for favorites feature)
        $FavCheck = mysqli_query($Conn, "SHOW TABLES LIKE 'tblfavorites'");
        if ($FavCheck && mysqli_num_rows($FavCheck) === 0) {
            mysqli_query($Conn, "CREATE TABLE IF NOT EXISTS `tblfavorites` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }

        // Auto-migrate tblmessages -> tblcontactus or create tblcontactus if missing
        $ContactCheck = mysqli_query($Conn, "SHOW TABLES LIKE 'tblcontactus'");
        if ($ContactCheck && mysqli_num_rows($ContactCheck) === 0) {
            $OldMsgCheck = mysqli_query($Conn, "SHOW TABLES LIKE 'tblmessages'");
            if ($OldMsgCheck && mysqli_num_rows($OldMsgCheck) > 0) {
                mysqli_query($Conn, "RENAME TABLE `tblmessages` TO `tblcontactus`");
            } else {
                mysqli_query($Conn, "CREATE TABLE IF NOT EXISTS `tblcontactus` (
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
            }
        }
    }

    // Auto-migrate tblorders to ensure OrderStatus column exists
    $OrderStatusCol = mysqli_query($Conn, "SHOW COLUMNS FROM `tblorders` LIKE 'OrderStatus'");
    if ($OrderStatusCol && mysqli_num_rows($OrderStatusCol) === 0) {
        mysqli_query($Conn, "ALTER TABLE `tblorders` ADD COLUMN `OrderStatus` varchar(30) NOT NULL DEFAULT 'Pending' AFTER `PaymentStatus`");
    }
}

$conn = $Conn;
$db_connected = $DbConnected;

date_default_timezone_set('Asia/Kolkata');
ini_set('default_charset', 'UTF-8');

// Read User Authentication from Encrypted Cookies (Session-free)
$CookieUserId    = $_COOKIE['UserId'] ?? '';
$CookieUserName  = $_COOKIE['UserName'] ?? '';
$CookieUserEmail = $_COOKIE['UserEmail'] ?? '';

$DecryptedUserId    = !empty($CookieUserId) ? decryptString($CookieUserId) : '';
$DecryptedUserName  = !empty($CookieUserName) ? decryptString($CookieUserName) : '';
$DecryptedUserEmail = !empty($CookieUserEmail) ? decryptString($CookieUserEmail) : '';

if (!empty($DecryptedUserId) && is_numeric($DecryptedUserId) && (int)$DecryptedUserId > 0) {
    $UserId    = (int)$DecryptedUserId;
    $UserName  = !empty($DecryptedUserName) ? $DecryptedUserName : '';
    $UserEmail = !empty($DecryptedUserEmail) ? $DecryptedUserEmail : '';
} else {
    $UserId    = null;
    $UserName  = null;
    $UserEmail = null;
}

$user_id    = $UserId;
$user_name  = $UserName;
$user_email = $UserEmail;

// Initialize settings array
$Settings = [];
$settings = $Settings;
?>
