<?php
/**
 * toggle_favorite.php — AJAX endpoint to add/remove a product favorite
 * Expects POST: ProductId (int)
 * Returns JSON: { status: 'added'|'removed'|'error'|'login', favoriteCount: int }
 */
header('Content-Type: application/json');

include_once __DIR__ . '/db.php';

if (empty($UserId)) {
    echo json_encode(['status' => 'login', 'message' => 'Please login to save favourites.']);
    exit();
}

$ProductId = (int)($_POST['ProductId'] ?? 0);
if ($ProductId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid product.']);
    exit();
}

$UserUIdVal = 'usr-' . $UserId;

// Step 1: Always get the real ProductUId from the products table
$ProdRes = mysqli_query($Conn, "SELECT ProductUId FROM `tblproducts` WHERE ProductId = '$ProductId' AND Status = 'Active' LIMIT 1");
if (!$ProdRes || mysqli_num_rows($ProdRes) === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Product not found.']);
    exit();
}
$ProdRow       = mysqli_fetch_assoc($ProdRes);
$ProductUIdVal = mysqli_real_escape_string($Conn, $ProdRow['ProductUId']);

// Step 2: Check if this exact record already exists in favourites
$CheckFav = mysqli_query($Conn, "SELECT FavoriteId FROM `tblfavorites` WHERE UserUId = '$UserUIdVal' AND ProductUId = '$ProductUIdVal' LIMIT 1");

if ($CheckFav && mysqli_num_rows($CheckFav) > 0) {
    // Already a favourite → REMOVE it
    mysqli_query($Conn, "DELETE FROM `tblfavorites` WHERE UserUId = '$UserUIdVal' AND ProductUId = '$ProductUIdVal'");
    $action = 'removed';
} else {
    // Not a favourite → ADD it
    mysqli_query($Conn, "INSERT IGNORE INTO `tblfavorites`(FavoriteUId, UserUId, ProductUId) VALUES(UUID(), '$UserUIdVal', '$ProductUIdVal')");
    $action = 'added';
}

// Step 3: Return updated count
$CountRes = mysqli_query($Conn, "SELECT COUNT(*) AS total FROM `tblfavorites` WHERE UserUId = '$UserUIdVal'");
$FavCount = 0;
if ($CountRes && ($CountRow = mysqli_fetch_assoc($CountRes))) {
    $FavCount = (int)$CountRow['total'];
}

echo json_encode([
    'status'        => $action,
    'favoriteCount' => $FavCount,
    'message'       => $action === 'added' ? 'Added to favourites! ❤️' : 'Removed from favourites'
]);
