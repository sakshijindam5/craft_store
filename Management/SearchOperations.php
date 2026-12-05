<?php
include_once("db.php");
include_once("Encryption.php");

header('Content-Type: application/json');

$cookieUid  = $_COOKIE["UserUId"] ?? '';
$cookieType = $_COOKIE["UserType"] ?? '';
$UserUId    = !empty($cookieUid) ? decryptString($cookieUid) : '';
$UserType   = !empty($cookieType) ? decryptString($cookieType) : '';

if (empty($UserUId) || strtolower($UserType) !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$query = trim($_GET['q'] ?? '');
if (strlen($query) < 1) {
    echo json_encode(['status' => 'success', 'results' => []]);
    exit();
}

$escaped = mysqli_real_escape_string($conn, $query);

$results = [
    'products' => [],
    'orders'   => [],
    'users'    => [],
    'messages' => [],
    'pages'    => []
];

// 1. Navigation Pages match
$navPages = [
    ['title' => 'Dashboard Overview', 'url' => 'index.php', 'icon' => 'fas fa-th-large', 'category' => 'Navigation'],
    ['title' => 'Manage Categories', 'url' => 'ManageCategories.php', 'icon' => 'fas fa-tags', 'category' => 'Navigation'],
    ['title' => 'Manage Products & Inventory', 'url' => 'AddProducts.php', 'icon' => 'fas fa-box-open', 'category' => 'Navigation'],
    ['title' => 'Manage Customer Orders', 'url' => 'ManageOrders.php', 'icon' => 'fas fa-shopping-cart', 'category' => 'Navigation'],
    ['title' => 'User Management & Admins', 'url' => 'ManageUsers.php', 'icon' => 'far fa-user', 'category' => 'Navigation'],
    ['title' => 'Customer Reports & Analytics', 'url' => 'CustomerReports.php', 'icon' => 'fas fa-chart-line', 'category' => 'Navigation'],
    ['title' => 'Home Sliders & Banners', 'url' => 'AddSliders.php', 'icon' => 'far fa-images', 'category' => 'Navigation'],
    ['title' => 'Store Settings & Info', 'url' => 'Settings.php', 'icon' => 'fas fa-cog', 'category' => 'Navigation']
];

foreach ($navPages as $page) {
    if (stripos($page['title'], $query) !== false) {
        $results['pages'][] = $page;
    }
}

// 2. Search Products
$pRes = mysqli_query($conn, "SELECT ProductId, Name, Price, Category, ImagePath FROM tblproducts WHERE Name LIKE '%$escaped%' OR Category LIKE '%$escaped%' LIMIT 5");
if ($pRes) {
    while ($row = mysqli_fetch_assoc($pRes)) {
        $img = !empty($row['ImagePath']) ? '../assets/images/' . $row['ImagePath'] : '../assets/images/favicon.png';
        $results['products'][] = [
            'id' => $row['ProductId'],
            'name' => $row['Name'],
            'category' => $row['Category'] ?? 'General',
            'price' => '₹' . number_format((float)$row['Price'], 2),
            'image' => $img,
            'url' => 'AddProducts.php?search=' . urlencode($row['Name'])
        ];
    }
}

// 3. Search Orders
$oRes = mysqli_query($conn, "SELECT OrderId, Name, Number, TotalPrice, PaymentStatus, PlacedOn FROM tblorders WHERE OrderId LIKE '%$escaped%' OR Name LIKE '%$escaped%' OR Number LIKE '%$escaped%' OR Email LIKE '%$escaped%' LIMIT 5");
if ($oRes) {
    while ($row = mysqli_fetch_assoc($oRes)) {
        $results['orders'][] = [
            'id' => $row['OrderId'],
            'name' => $row['Name'],
            'phone' => $row['Number'],
            'price' => '₹' . number_format((float)$row['TotalPrice'], 2),
            'status' => ucfirst($row['PaymentStatus']),
            'date' => $row['PlacedOn'],
            'url' => 'ManageOrders.php?search=' . urlencode($row['Name'])
        ];
    }
}

// 4. Search Users
$uRes = mysqli_query($conn, "SELECT UserId, Username, FirstName, LastName, Email, UserType FROM tblusers WHERE Username LIKE '%$escaped%' OR FirstName LIKE '%$escaped%' OR LastName LIKE '%$escaped%' OR Email LIKE '%$escaped%' LIMIT 5");
if ($uRes) {
    while ($row = mysqli_fetch_assoc($uRes)) {
        $uName = trim(($row['FirstName'] ?? '') . ' ' . ($row['LastName'] ?? ''));
        if (empty($uName)) $uName = $row['Username'];
        $results['users'][] = [
            'id' => $row['UserId'],
            'name' => $uName,
            'email' => $row['Email'],
            'role' => $row['UserType'] ?? 'User',
            'url' => 'CustomerReports.php?search=' . urlencode($uName)
        ];
    }
}

// 5. Search Messages
$mRes = mysqli_query($conn, "SELECT MessageId, Name, Email, Message, InsertedDateTime FROM tblcontactus WHERE Name LIKE '%$escaped%' OR Email LIKE '%$escaped%' OR Message LIKE '%$escaped%' LIMIT 5");
if ($mRes) {
    while ($row = mysqli_fetch_assoc($mRes)) {
        $results['messages'][] = [
            'id' => $row['MessageId'],
            'name' => $row['Name'],
            'email' => $row['Email'],
            'message' => substr($row['Message'], 0, 60) . '...',
            'date' => date('d M Y', strtotime($row['InsertedDateTime'] ?? 'now')),
            'url' => 'CustomerReports.php'
        ];
    }
}

echo json_encode([
    'status' => 'success',
    'total' => count($results['products']) + count($results['orders']) + count($results['users']) + count($results['messages']) + count($results['pages']),
    'results' => $results
]);
exit();
