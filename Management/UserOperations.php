<?php
include_once("db.php");
include_once("Encryption.php");

header('Content-Type: application/json; charset=utf-8');

$cookieUid  = $_COOKIE["UserUId"] ?? '';
$cookieType = $_COOKIE["UserType"] ?? '';
$authUId    = !empty($cookieUid) ? decryptString($cookieUid) : '';
$authType   = !empty($cookieType) ? decryptString($cookieType) : '';

if (empty($authUId) || strtolower($authType) !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Database Connection Failed']);
    exit();
}

$flag = $_POST['Flag'] ?? ($_POST['flag'] ?? ($_GET['Flag'] ?? ($_GET['flag'] ?? '')));

if ($flag === 'add_admin') {
    $firstName = trim((string)($_POST['first_name'] ?? ''));
    $lastName  = trim((string)($_POST['last_name'] ?? ''));
    $email     = trim((string)($_POST['email'] ?? ''));
    $password  = trim((string)($_POST['password'] ?? ''));

    if (empty($firstName)) {
        echo json_encode(['status' => 'error', 'message' => 'First name is required.']);
        exit();
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
        exit();
    }
    if (strlen($password) < 3) {
        echo json_encode(['status' => 'error', 'message' => 'Password must be at least 3 characters.']);
        exit();
    }

    $escFirst = mysqli_real_escape_string($conn, $firstName);
    $escLast  = mysqli_real_escape_string($conn, $lastName);
    $escEmail = mysqli_real_escape_string($conn, $email);
    $escPass  = mysqli_real_escape_string($conn, md5($password));

    $dupCheck = mysqli_query($conn, "SELECT UserId FROM tblusers WHERE Email = '$escEmail' OR Username = '$escEmail' LIMIT 1");
    if ($dupCheck && mysqli_num_rows($dupCheck) > 0) {
        echo json_encode(['status' => 'error', 'message' => 'An account with this email already exists. Use "Promote Existing User" instead.']);
        exit();
    }

    $sql = "INSERT INTO tblusers (UserUId, Username, Password, UserType, FirstName, LastName, Email, Status)
            VALUES (UUID(), '$escEmail', '$escPass', 'Admin', '$escFirst', '$escLast', '$escEmail', 'Active')";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Administrator account created successfully!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
    }
    exit();
}

if ($flag === 'promote_to_admin') {
    $user_id = (int)($_POST['UserId'] ?? ($_POST['user_id'] ?? 0));
    if ($user_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Please select a user to make admin.']);
        exit();
    }

    $sql = "UPDATE tblusers SET UserType = 'Admin', Status = 'Active' WHERE UserId = $user_id";
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'User promoted to Administrator successfully!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
    }
    exit();
}

if ($flag === 'delete') {
    $user_id = (int)($_POST['UserId'] ?? ($_POST['user_id'] ?? 0));
    if ($user_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid user ID']);
        exit();
    }

    $escAuthUId = mysqli_real_escape_string($conn, $authUId);
    $selfRes = mysqli_query($conn, "SELECT UserId FROM tblusers WHERE UserUId = '$escAuthUId' LIMIT 1");
    if ($selfRes && ($selfRow = mysqli_fetch_assoc($selfRes)) && (int)$selfRow['UserId'] === $user_id) {
        echo json_encode(['status' => 'error', 'message' => 'You cannot delete your currently logged-in account.']);
        exit();
    }

    $sql = "DELETE FROM tblusers WHERE UserId = $user_id";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Account deleted successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
    }
    exit();
}

if ($flag === 'update_role') {
    echo json_encode(['status' => 'error', 'message' => 'Administrator roles are protected and cannot be modified.']);
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Invalid Action Flag']);
exit();
