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

if (in_array($flag, ['add', 'update'])) {
    $id     = (int)($_POST['CategoryId'] ?? ($_POST['id'] ?? 0));
    $name   = trim((string)($_POST['Name'] ?? ($_POST['name'] ?? '')));
    $status = trim((string)($_POST['Status'] ?? ($_POST['status'] ?? 'Active')));
    if (!in_array($status, ['Active', 'Inactive'], true)) {
        $status = 'Active';
    }

    if (empty($name)) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter Category Name.']);
        exit();
    }

    $escName   = mysqli_real_escape_string($conn, $name);
    $escStatus = mysqli_real_escape_string($conn, $status);

    if ($flag === 'add') {
        $dup = mysqli_query($conn, "SELECT CategoryId FROM tblcategories WHERE LOWER(Name) = LOWER('$escName') LIMIT 1");
        if ($dup && mysqli_num_rows($dup) > 0) {
            echo json_encode(['status' => 'error', 'message' => 'This category already exists.']);
            exit();
        }

        $sql = "INSERT INTO tblcategories (CategoryUId, Name, Status) VALUES (UUID(), '$escName', '$escStatus')";
        if (mysqli_query($conn, $sql)) {
            echo json_encode(['status' => 'success', 'message' => 'Category added successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
        }
    } else {
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid Category ID']);
            exit();
        }

        $dup = mysqli_query($conn, "SELECT CategoryId FROM tblcategories WHERE LOWER(Name) = LOWER('$escName') AND CategoryId != $id LIMIT 1");
        if ($dup && mysqli_num_rows($dup) > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Another category with this name already exists.']);
            exit();
        }

        $oldName = '';
        $oldRes = mysqli_query($conn, "SELECT Name FROM tblcategories WHERE CategoryId = $id LIMIT 1");
        if ($oldRes && ($oldRow = mysqli_fetch_assoc($oldRes))) {
            $oldName = (string)($oldRow['Name'] ?? '');
        }

        $sql = "UPDATE tblcategories SET Name = '$escName', Status = '$escStatus' WHERE CategoryId = $id";
        if (mysqli_query($conn, $sql)) {
            if (!empty($oldName) && $oldName !== $name) {
                $escOld = mysqli_real_escape_string($conn, $oldName);
                mysqli_query($conn, "UPDATE tblproducts SET Category = '$escName' WHERE Category = '$escOld'");
            }
            echo json_encode(['status' => 'success', 'message' => 'Category updated successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
        }
    }
    exit();
}

if ($flag === 'delete') {
    $id = (int)($_POST['CategoryId'] ?? ($_POST['id'] ?? 0));
    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Category ID']);
        exit();
    }

    $sql = "DELETE FROM tblcategories WHERE CategoryId = $id";
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Category deleted successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
    }
    exit();
}

if ($flag === 'fetch_single') {
    $id = (int)($_GET['CategoryId'] ?? ($_GET['id'] ?? 0));
    $res = mysqli_query($conn, "SELECT CategoryId AS id, Name AS name, Status AS status FROM tblcategories WHERE CategoryId = $id LIMIT 1");
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        echo json_encode(['status' => 'success', 'data' => $row]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Category not found']);
    }
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Invalid Action Flag']);
exit();
