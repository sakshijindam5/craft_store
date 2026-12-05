<?php
include_once("db.php");

header('Content-Type: application/json; charset=utf-8');

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Database Connection Failed']);
    exit();
}

$flag = $_POST['Flag'] ?? ($_POST['flag'] ?? ($_GET['Flag'] ?? ($_GET['flag'] ?? '')));

if ($flag === 'add_slider') {
    $title      = trim($_POST['Title'] ?? ($_POST['title'] ?? ''));
    $link_url   = trim($_POST['LinkUrl'] ?? ($_POST['link_url'] ?? ''));
    $sort_order = (int)($_POST['DisplayOrder'] ?? ($_POST['SortOrder'] ?? ($_POST['sort_order'] ?? 0)));
    $is_active  = (isset($_POST['Status']) && strtolower((string)$_POST['Status']) === 'active') ? 1 : (isset($_POST['IsActive']) ? 1 : (isset($_POST['is_active']) ? 1 : 0));

    $image_name = '';
    $imgInput = $_FILES['Image'] ?? ($_FILES['image'] ?? null);
    if (isset($imgInput) && $imgInput['error'] === UPLOAD_ERR_OK) {
        $img_file = $imgInput['name'];
        $tmp_name = $imgInput['tmp_name'];
        $ext = strtolower(pathinfo($img_file, PATHINFO_EXTENSION));
        
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $allowed)) {
            $image_name = 'slider_' . uniqid() . '.' . $ext;
            $target_dir = "../assets/images/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            move_uploaded_file($tmp_name, $target_dir . $image_name);
        }
    }

    if (empty($image_name)) {
        echo json_encode(['status' => 'error', 'message' => 'Please select a valid banner image']);
        exit();
    }

    $escTitle = mysqli_real_escape_string($conn, $title);
    $escLink  = mysqli_real_escape_string($conn, $link_url);

    $sql = "INSERT INTO tblsliders (SliderUId, Title, LinkUrl, ImagePath, DisplayOrder, Status) 
            VALUES (UUID(), '$escTitle', '$escLink', '$image_name', '$sort_order', '" . ($is_active ? 'Active' : 'Inactive') . "')";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Slider item added successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
    }
    exit();
}

if ($flag === 'delete_slider') {
    $id = (int)($_POST['SliderId'] ?? ($_POST['Id'] ?? ($_POST['id'] ?? 0)));
    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Slider ID']);
        exit();
    }

    $sql = "DELETE FROM tblsliders WHERE SliderId = $id";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Slider item deleted successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
    }
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Invalid Action Flag']);
exit();
