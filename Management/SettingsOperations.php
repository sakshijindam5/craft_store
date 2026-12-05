<?php
include_once("db.php");

header('Content-Type: application/json; charset=utf-8');

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Database Connection Failed']);
    exit();
}

$flag = $_POST['Flag'] ?? ($_POST['flag'] ?? ($_GET['Flag'] ?? ($_GET['flag'] ?? '')));

if ($flag === 'update_settings') {
    $store_name    = trim($_POST['StoreName'] ?? ($_POST['SchoolName'] ?? ($_POST['store_name'] ?? 'Shruti\'s Craft Corner')));
    $store_address = trim($_POST['StoreAddress'] ?? ($_POST['SchoolAddress'] ?? ($_POST['store_address'] ?? '')));
    $store_phone   = trim($_POST['StorePhone'] ?? ($_POST['SchoolPhone'] ?? ($_POST['store_phone'] ?? '')));
    $store_phone_2 = trim($_POST['StorePhone2'] ?? ($_POST['SchoolPhone2'] ?? ($_POST['store_phone_2'] ?? '')));
    $store_email   = trim($_POST['StoreEmail'] ?? ($_POST['SchoolEmail'] ?? ($_POST['store_email'] ?? '')));
    $office_hours  = trim($_POST['OfficeHours'] ?? ($_POST['office_hours'] ?? ''));
    $facebook      = trim($_POST['SocialFacebook'] ?? ($_POST['Facebook'] ?? ($_POST['facebook'] ?? '')));
    $instagram     = trim($_POST['SocialInstagram'] ?? ($_POST['Instagram'] ?? ($_POST['instagram'] ?? '')));
    $youtube       = trim($_POST['SocialYoutube'] ?? ($_POST['Youtube'] ?? ($_POST['youtube'] ?? '')));

    $escName    = mysqli_real_escape_string($conn, $store_name);
    $escAddr    = mysqli_real_escape_string($conn, $store_address);
    $escPhone   = mysqli_real_escape_string($conn, $store_phone);
    $escPhone2  = mysqli_real_escape_string($conn, $store_phone_2);
    $escEmail   = mysqli_real_escape_string($conn, $store_email);
    $escHours   = mysqli_real_escape_string($conn, $office_hours);
    $escFb      = mysqli_real_escape_string($conn, $facebook);
    $escInsta   = mysqli_real_escape_string($conn, $instagram);
    $escYt      = mysqli_real_escape_string($conn, $youtube);

    $logo_name = '';
    $logoInput = $_FILES['StoreLogo'] ?? ($_FILES['SchoolLogo'] ?? ($_FILES['store_logo'] ?? null));
    if (isset($logoInput) && $logoInput['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($logoInput['name'], PATHINFO_EXTENSION));
        $logo_name = 'logo_' . time() . '.' . $ext;
        $target_dir = "../assets/images/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        move_uploaded_file($logoInput['tmp_name'], $target_dir . $logo_name);
    }

    $logoSql = !empty($logo_name) ? ", SchoolLogo = '$logo_name'" : "";

    $sql = "UPDATE tblsettings SET 
            SchoolName = '$escName', 
            SchoolAddress = '$escAddr', 
            SchoolPhone = '$escPhone', 
            SchoolPhone2 = '$escPhone2', 
            SchoolEmail = '$escEmail', 
            OfficeHours = '$escHours', 
            SocialFacebook = '$escFb', 
            SocialInstagram = '$escInsta', 
            SocialYoutube = '$escYt'
            $logoSql 
            WHERE SettingId = 1";

    $res = mysqli_query($conn, $sql);
    if (!$res) {
        mysqli_query($conn, "INSERT INTO tblsettings (SettingId, SettingUId, SchoolName, SchoolAddress, SchoolPhone, SchoolPhone2, SchoolEmail, OfficeHours, SocialFacebook, SocialInstagram, SocialYoutube, Status) VALUES (1, UUID(), '$escName', '$escAddr', '$escPhone', '$escPhone2', '$escEmail', '$escHours', '$escFb', '$escInsta', '$escYt', 'Active') ON DUPLICATE KEY UPDATE SchoolName = '$escName', SchoolAddress = '$escAddr', SchoolPhone = '$escPhone', SchoolPhone2 = '$escPhone2', SchoolEmail = '$escEmail', OfficeHours = '$escHours', SocialInstagram = '$escInsta'");
    }

    echo json_encode(['status' => 'success', 'message' => 'Store settings saved successfully']);
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Invalid Action Flag']);
exit();
