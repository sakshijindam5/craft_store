<?php
include_once("db.php");

header('Content-Type: application/json; charset=utf-8');

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Database Connection Failed']);
    exit();
}

$flag = $_POST['Flag'] ?? ($_POST['flag'] ?? ($_GET['Flag'] ?? ($_GET['flag'] ?? '')));

if (in_array($flag, ['add', 'update'])) {
    $id          = (int)($_POST['ProductId'] ?? ($_POST['Id'] ?? ($_POST['id'] ?? 0)));
    $name        = trim($_POST['Name'] ?? ($_POST['name'] ?? ''));
    $price       = (int)($_POST['Price'] ?? ($_POST['price'] ?? 0));
    $category    = trim($_POST['Category'] ?? ($_POST['category'] ?? ''));
    $description = trim($_POST['Description'] ?? ($_POST['description'] ?? ''));

    if (empty($name)) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill in Product Name.']);
        exit();
    }
    if ($price <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter a valid Price.']);
        exit();
    }

    $image_name = '';
    $imgInput = $_FILES['Image'] ?? ($_FILES['image'] ?? null);
    if (isset($imgInput) && $imgInput['error'] === UPLOAD_ERR_OK) {
        $img_file = $imgInput['name'];
        $tmp_name = $imgInput['tmp_name'];
        $ext = strtolower(pathinfo($img_file, PATHINFO_EXTENSION));
        
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $allowed)) {
            $image_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $img_file);
            $target_dir = "../assets/images/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            move_uploaded_file($tmp_name, $target_dir . $image_name);
        }
    }

    $escName = mysqli_real_escape_string($conn, $name);
    $escCat  = mysqli_real_escape_string($conn, $category);
    $escDesc = mysqli_real_escape_string($conn, $description);

    if ($flag === 'add') {
        $sql = "INSERT INTO tblproducts (ProductUId, Name, Price, Category, Description, ImagePath, Status) 
                VALUES (UUID(), '$escName', '$price', '$escCat', '$escDesc', '$image_name', 'Active')";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(['status' => 'success', 'message' => 'Product added successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
        }
    } elseif ($flag === 'update') {
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid Product ID']);
            exit();
        }

        $imgSql = !empty($image_name) ? ", ImagePath = '$image_name'" : "";
        $sql = "UPDATE tblproducts SET Name = '$escName', Price = '$price', Category = '$escCat', Description = '$escDesc' $imgSql WHERE ProductId = $id";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(['status' => 'success', 'message' => 'Product updated successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
        }
    }
    exit();
}

if ($flag === 'delete') {
    $id = (int)($_POST['ProductId'] ?? ($_POST['Id'] ?? ($_POST['id'] ?? 0)));
    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Product ID']);
        exit();
    }

    $sql = "DELETE FROM tblproducts WHERE ProductId = $id";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Product deleted successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
    }
    exit();
}

if ($flag === 'fetch_single') {
    $id = (int)($_GET['ProductId'] ?? ($_GET['Id'] ?? ($_GET['id'] ?? 0)));
    $sql = "SELECT ProductId AS id, ProductId, Name AS name, Name, Price AS price, Price, Category AS category, Category, Description AS description, Description, ImagePath AS image, ImagePath FROM tblproducts WHERE ProductId = $id LIMIT 1";
    $res = mysqli_query($conn, $sql);
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        echo json_encode(['status' => 'success', 'data' => $row]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Product not found']);
    }
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Invalid Action Flag']);
exit();
