<?php
include_once("db.php");

header('Content-Type: application/json; charset=utf-8');

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Database Connection Failed']);
    exit();
}

$flag = $_POST['Flag'] ?? ($_POST['flag'] ?? ($_GET['Flag'] ?? ($_GET['flag'] ?? '')));

if ($flag === 'create_order') {
    $name     = trim((string)($_POST['name'] ?? ''));
    $number   = trim((string)($_POST['number'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $address  = trim((string)($_POST['address'] ?? 'Store Walk-in / Pickup'));
    $method   = trim((string)($_POST['payment_method'] ?? 'Cash at Shop'));
    $plan     = trim((string)($_POST['payment_type'] ?? 'Full Payment'));
    
    $total_price = (float)($_POST['total_price'] ?? 0);
    $paid_amount = (float)($_POST['paid_amount'] ?? $total_price);
    $remaining_amount = max(0, $total_price - $paid_amount);

    $items_summary = trim((string)($_POST['items_summary'] ?? ''));

    if (empty($name)) {
        echo json_encode(['status' => 'error', 'message' => 'Customer name is required.']);
        exit();
    }
    if (empty($number)) {
        echo json_encode(['status' => 'error', 'message' => 'Customer contact number is required.']);
        exit();
    }
    if ($total_price <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Please select at least one product with valid price.']);
        exit();
    }
    if (empty($items_summary)) {
        echo json_encode(['status' => 'error', 'message' => 'Please add items to this order.']);
        exit();
    }

    // Determine status based on remaining
    if ($remaining_amount <= 0) {
        $payment_status = 'completed';
    } elseif ($paid_amount > 0) {
        $payment_status = 'half_paid';
    } else {
        $payment_status = 'pending';
    }

    // Check if user exists with phone or email
    $userUId = 'usr-walkin';
    $escNumber = mysqli_real_escape_string($conn, $number);
    $escEmail = mysqli_real_escape_string($conn, $email);
    
    $findUser = mysqli_query($conn, "SELECT UserUId FROM tblusers WHERE (Email = '$escEmail' AND '$escEmail' != '') OR Username = '$escNumber' LIMIT 1");
    if ($findUser && ($uRow = mysqli_fetch_assoc($findUser))) {
        $userUId = $uRow['UserUId'];
    }

    $allowedOrderStatuses = ['Pending', 'Confirmed', 'Crafting', 'Shipped', 'Delivered', 'Cancelled'];
    $order_status = trim((string)($_POST['order_status'] ?? 'Confirmed'));
    if (!in_array($order_status, $allowedOrderStatuses, true)) {
        $order_status = 'Confirmed';
    }

    $nameEsc        = mysqli_real_escape_string($conn, $name);
    $numberEsc      = mysqli_real_escape_string($conn, $number);
    $emailEsc       = mysqli_real_escape_string($conn, $email);
    $addressEsc     = mysqli_real_escape_string($conn, $address);
    $methodEsc      = mysqli_real_escape_string($conn, $method);
    $planEsc        = mysqli_real_escape_string($conn, $plan);
    $itemsEsc       = mysqli_real_escape_string($conn, $items_summary);
    $orderStatusEsc = mysqli_real_escape_string($conn, $order_status);
    $placedOn       = date('d-M-Y');
    $sql = "INSERT INTO `tblorders` (OrderUId, UserUId, Name, Number, Email, Method, PaymentType, Address, TotalProducts, TotalPrice, PaidAmount, RemainingAmount, PlacedOn, PaymentStatus, OrderStatus) 
            VALUES (UUID(), '$userUId', '$nameEsc', '$numberEsc', '$emailEsc', '$methodEsc', '$planEsc', '$addressEsc', '$itemsEsc', '$total_price', '$paid_amount', '$remaining_amount', '$placedOn', '$payment_status', '$orderStatusEsc')";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Walk-in / Shop order created successfully!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
    }
    exit();
}

if ($flag === 'update_status') {
    $order_id       = (int)($_POST['OrderId'] ?? ($_POST['order_id'] ?? 0));
    $payment_status = trim($_POST['PaymentStatus'] ?? ($_POST['payment_status'] ?? ''));

    if ($order_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Order ID']);
        exit();
    }
    if (empty($payment_status)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Payment Status']);
        exit();
    }

    $escStatus = mysqli_real_escape_string($conn, $payment_status);
    
    // If marking completed, also set remaining amount to 0 and paid amount to total
    if ($payment_status === 'completed') {
        $sql = "UPDATE tblorders SET PaymentStatus = '$escStatus', PaidAmount = TotalPrice, RemainingAmount = 0.00 WHERE OrderId = $order_id";
    } elseif ($payment_status === 'half_paid') {
        $sql = "UPDATE tblorders SET PaymentStatus = '$escStatus', PaidAmount = ROUND(TotalPrice / 2, 2), RemainingAmount = (TotalPrice - ROUND(TotalPrice / 2, 2)) WHERE OrderId = $order_id";
    } else {
        $sql = "UPDATE tblorders SET PaymentStatus = '$escStatus', PaidAmount = 0.00, RemainingAmount = TotalPrice WHERE OrderId = $order_id";
    }

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Payment status updated successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
    }
    exit();
}

if ($flag === 'update_order_status') {
    $order_id     = (int)($_POST['OrderId'] ?? ($_POST['order_id'] ?? 0));
    $order_status = trim((string)($_POST['OrderStatus'] ?? ($_POST['order_status'] ?? '')));

    $allowedOrderStatuses = ['Pending', 'Confirmed', 'Crafting', 'Shipped', 'Delivered', 'Cancelled'];
    if ($order_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Order ID']);
        exit();
    }
    if (!in_array($order_status, $allowedOrderStatuses, true)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Order Status']);
        exit();
    }

    $escOrderStatus = mysqli_real_escape_string($conn, $order_status);
    $sql = "UPDATE tblorders SET OrderStatus = '$escOrderStatus' WHERE OrderId = $order_id";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Order status updated to ' . $order_status]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
    }
    exit();
}

if ($flag === 'mark_full_paid') {
    $order_id = (int)($_POST['OrderId'] ?? ($_POST['order_id'] ?? 0));
    if ($order_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Order ID']);
        exit();
    }

    $sql = "UPDATE tblorders SET PaymentStatus = 'completed', PaidAmount = TotalPrice, RemainingAmount = 0.00 WHERE OrderId = $order_id";
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Full payment recorded! Order marked completed.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
    }
    exit();
}

if ($flag === 'delete') {
    $order_id = (int)($_POST['OrderId'] ?? ($_POST['order_id'] ?? 0));
    if ($order_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid order ID']);
        exit();
    }

    $sql = "DELETE FROM tblorders WHERE OrderId = $order_id";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Order deleted successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
    }
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Invalid Action Flag']);
exit();
