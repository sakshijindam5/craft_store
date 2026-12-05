<?php
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

include_once("db.php");
include_once("Encryption.php");

// Clean any output buffer
if (ob_get_length()) {
    ob_clean();
}

if (!isset($conn)) {
    echo "Database Connection Error. Please check database configuration.";
    exit();
}

// 1. Collect inputs from POST, REQUEST, or JSON payload
$Username = '';
$Password = '';
$Flag     = '';

foreach ($_POST as $key => $val) {
    $k = strtolower(trim((string)$key));
    if (in_array($k, ['txtusername', 'username', 'user', 'email', 'txtemail', 'txt_username'])) {
        $Username = $val;
    } elseif (in_array($k, ['txtpassword', 'password', 'pass', 'txtpass', 'pwd', 'txt_password'])) {
        $Password = $val;
    } elseif (in_array($k, ['flag', 'action'])) {
        $Flag = $val;
    }
}

if (empty($Username)) {
    foreach ($_REQUEST as $key => $val) {
        $k = strtolower(trim((string)$key));
        if (in_array($k, ['txtusername', 'username', 'user', 'email', 'txtemail', 'txt_username'])) {
            $Username = $val;
            break;
        }
    }
}
if (empty($Password)) {
    foreach ($_REQUEST as $key => $val) {
        $k = strtolower(trim((string)$key));
        if (in_array($k, ['txtpassword', 'password', 'pass', 'txtpass', 'pwd', 'txt_password'])) {
            $Password = $val;
            break;
        }
    }
}

$Username = trim((string)$Username);
$Password = trim((string)$Password);
$Flag     = trim((string)$Flag);

if (empty($Username)) {
    echo "Please enter username or email";
    exit();
}
if (empty($Password)) {
    echo "Please enter password";
    exit();
}

// Query tblusers directly
$escapedUser = mysqli_real_escape_string($conn, $Username);
$sql = "SELECT * FROM tblusers WHERE (Username = '$escapedUser' OR Email = '$escapedUser') LIMIT 1";
$result = mysqli_query($conn, $sql);

if (!$result) {
    echo "Database Error: " . mysqli_error($conn);
    exit();
}

if (mysqli_num_rows($result) === 0) {
    echo "Username or Email not found";
    exit();
}

$user = mysqli_fetch_assoc($result);

// Check active status if present
if (isset($user['Status'])) {
    $status = strtolower(trim((string)$user['Status']));
    if (!empty($status) && $status !== 'active' && $status !== '1') {
        echo "Account is inactive. Please contact administrator.";
        exit();
    }
}

// Retrieve stored password hash
$dbHash = trim((string)($user['Password'] ?? ''));

// Verify Password
$passwordMatches = false;

// Method 1: Bcrypt / Argon2 verification
if (!empty($dbHash) && function_exists('password_verify') && password_verify($Password, $dbHash)) {
    $passwordMatches = true;
}
// Method 2: MD5 hash match
elseif (!empty($dbHash) && md5($Password) === $dbHash) {
    $passwordMatches = true;
}
// Method 3: SHA1 hash match
elseif (!empty($dbHash) && sha1($Password) === $dbHash) {
    $passwordMatches = true;
}
// Method 4: Plain text match
elseif ($Password === $dbHash) {
    $passwordMatches = true;
}
// Method 5: Encrypted string match via decryptString
elseif (!empty($dbHash) && function_exists('decryptString') && decryptString($dbHash) === $Password) {
    $passwordMatches = true;
}

if (!$passwordMatches) {
    echo "Wrong password";
    exit();
}

// Only Admin role is allowed in Management portal
$UserType = trim((string)($user["UserType"] ?? ''));
if (strtolower($UserType) !== 'admin') {
    echo "Access denied! Only administrators can log in to the Management portal.";
    exit();
}

// Build user details & Set Cookies
$userId    = $user["UserId"] ?? 1;
$UserUId   = $user["UserUId"] ?? ('usr-' . $userId);
$UserEmail = $user["Email"] ?? '';
$ActualUser= $user["Username"] ?? $Username;
$FirstName = !empty($user["FirstName"]) ? $user["FirstName"] : ($user["Username"] ?? 'Admin');
$LastName  = $user["LastName"] ?? '';
$UserType  = 'Admin';

// Set encrypted cookies for 30 days
$cookieExpiry = time() + (86400 * 30);
setcookie("UserUId",    encryptString($UserUId),    $cookieExpiry, "/");
setcookie("Username",   encryptString($ActualUser), $cookieExpiry, "/");
setcookie("UserType",   encryptString($UserType),   $cookieExpiry, "/");
setcookie("FirstName",  encryptString($FirstName),  $cookieExpiry, "/");
setcookie("LastName",   encryptString($LastName),   $cookieExpiry, "/");

echo "Success";
exit();
