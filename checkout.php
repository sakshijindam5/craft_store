<?php

include_once 'db.php';

if(empty($UserId)){
   header('location:login.php');
   exit();
}

$CurrentUserId = $UserId;

$ShowPayment = false;
$Message = [];

// Fetch Logged-in User Profile from tblusers
$UserProfile = [];
$UserQuery = mysqli_query($Conn, "SELECT * FROM `tblusers` WHERE `UserId` = '$CurrentUserId' OR `UserUId` = '$CurrentUserId' OR `UserUId` = 'usr-$CurrentUserId' LIMIT 1");
if ($UserQuery && ($UserRow = mysqli_fetch_assoc($UserQuery))) {
    $UserProfile = $UserRow;
}

// Determine prefill defaults for logged-in user
$SavedAddresses = [];
$DefaultAddress = null;
$PrefillName  = trim(($UserProfile['FirstName'] ?? '') . ' ' . ($UserProfile['LastName'] ?? ''));
if (empty($PrefillName)) {
    $PrefillName = $UserProfile['Username'] ?? ($UserName ?? '');
}
$PrefillEmail = $UserProfile['Email'] ?? ($UserEmail ?? '');
$PrefillPhone = '';
$PrefillAddr1 = '';
$PrefillAddr2 = '';
$PrefillCity  = '';
$PrefillState = '';
$PrefillZip   = '';
$PrefillCountry = 'India';

// Prefill from past orders if available
$PastOrderQuery = mysqli_query($Conn, "SELECT Name, Number, Email, Address FROM `tblorders` WHERE `UserUId` = '$CurrentUserId' OR `UserUId` = 'usr-$CurrentUserId' ORDER BY `OrderId` DESC LIMIT 1");
if ($PastOrderQuery && ($PastOrd = mysqli_fetch_assoc($PastOrderQuery))) {
    if (!empty($PastOrd['Name']))   $PrefillName  = $PastOrd['Name'];
    if (!empty($PastOrd['Number'])) $PrefillPhone = $PastOrd['Number'];
    if (!empty($PastOrd['Email']))  $PrefillEmail = $PastOrd['Email'];
}

// Calculate grand total and items
$CartItemsForDisplay = [];
$GrandTotal = 0;
$DispCart = mysqli_query($Conn, "SELECT CartId AS id, Name AS name, Price AS price, Quantity AS quantity FROM `tblcart` WHERE UserUId = '$CurrentUserId' OR UserUId = 'usr-$CurrentUserId'");
if ($DispCart) {
    while ($Item = mysqli_fetch_assoc($DispCart)) {
        $CartItemsForDisplay[] = $Item;
        $GrandTotal += ((float)$Item['price'] * (int)$Item['quantity']);
    }
}

// Payment Option: 'half' (50% advance) or 'full' (100%)
$PaymentOption = trim((string)($_POST['PaymentOption'] ?? 'half'));
if ($PaymentOption !== 'full') {
    $PaymentOption = 'half';
}

$PayableNow = ($PaymentOption === 'half') ? round($GrandTotal / 2, 2) : $GrandTotal;
$PayableLater = ($PaymentOption === 'half') ? round($GrandTotal - $PayableNow, 2) : 0.00;

if(isset($_POST['ConfirmPayment'])){
    $Name = trim((string)($_POST['Name'] ?? ''));
    $Number = trim((string)($_POST['Number'] ?? ''));
    $Email = trim((string)($_POST['Email'] ?? ''));
    $AddressLine1 = trim((string)($_POST['AddressLine1'] ?? ''));
    $AddressLine2 = trim((string)($_POST['AddressLine2'] ?? ''));
    $City = trim((string)($_POST['City'] ?? ''));
    $State = trim((string)($_POST['State'] ?? ''));
    $PostalCode = trim((string)($_POST['PostalCode'] ?? ''));
    $Country = trim((string)($_POST['Country'] ?? 'India'));
    $SaveAddress = 0;
    $PaymentOption = trim((string)($_POST['PaymentOption'] ?? 'half'));
    if ($PaymentOption !== 'full') {
        $PaymentOption = 'half';
    }

    $PayableNow = ($PaymentOption === 'half') ? round($GrandTotal / 2, 2) : $GrandTotal;
    $PayableLater = ($PaymentOption === 'half') ? round($GrandTotal - $PayableNow, 2) : 0.00;

    // Validation
    $RequiredFields = [
        'Name' => ['val' => $Name, 'label' => 'Full Name'],
        'Number' => ['val' => $Number, 'label' => 'Phone Number'],
        'Email' => ['val' => $Email, 'label' => 'Email'],
        'AddressLine1' => ['val' => $AddressLine1, 'label' => 'Address Line 1'],
        'City' => ['val' => $City, 'label' => 'City'],
        'State' => ['val' => $State, 'label' => 'State'],
        'PostalCode' => ['val' => $PostalCode, 'label' => 'Postal Code'],
        'Country' => ['val' => $Country, 'label' => 'Country']
    ];
    $IsValid = true;
    foreach($RequiredFields as $Field => $Data) {
        if(empty($Data['val'])) {
            $Message[] = $Data['label'] . ' is required.';
            $IsValid = false;
        }
    }
    // Email format
    if(!empty($Email) && !filter_var($Email, FILTER_VALIDATE_EMAIL)) {
        $Message[] = 'Please enter a valid email address.';
        $IsValid = false;
    }
    // Phone format
    if(!empty($Number) && !preg_match('/^[0-9]{10}$/', $Number)) {
        $Message[] = 'Please enter a valid 10-digit phone number.';
        $IsValid = false;
    }

    if(!$IsValid) {
        $ShowPayment = true;
    } else {
        // Escape strings for mysqli
        $NameEsc = mysqli_real_escape_string($Conn, $Name);
        $NumberEsc = mysqli_real_escape_string($Conn, $Number);
        $EmailEsc = mysqli_real_escape_string($Conn, $Email);
        $Addr1Esc = mysqli_real_escape_string($Conn, $AddressLine1);
        $Addr2Esc = mysqli_real_escape_string($Conn, $AddressLine2);
        $CityEsc = mysqli_real_escape_string($Conn, $City);
        $StateEsc = mysqli_real_escape_string($Conn, $State);
        $PostalEsc = mysqli_real_escape_string($Conn, $PostalCode);
        $CountryEsc = mysqli_real_escape_string($Conn, $Country);

        $Address = "$AddressLine1, " . (!empty($AddressLine2) ? "$AddressLine2, " : '') . "$City, $State $PostalCode, $Country";
        $AddressEsc = mysqli_real_escape_string($Conn, $Address);
        $PlacedOn = date('d-M-Y');

        // Fetch cart items
        $CartQuery = mysqli_query($Conn, "SELECT CartId AS id, ProductUId AS pid, Name AS name, Price AS price, Quantity AS quantity, ImagePath AS image FROM `tblcart` WHERE UserUId = '$CurrentUserId' OR UserUId = 'usr-$CurrentUserId'");
        $CartTotal = 0;
        $CartProducts = [];

        if ($CartQuery) {
            while ($CartItem = mysqli_fetch_assoc($CartQuery)) {
                $CartProducts[] = $CartItem['name'] . ' (' . $CartItem['quantity'] . ')';
                $CartTotal += ((float)$CartItem['price'] * (int)$CartItem['quantity']);
            }
        }

        $TotalProducts = implode(', ', $CartProducts);
        $TotalProductsEsc = mysqli_real_escape_string($Conn, $TotalProducts);

        if ($CartTotal > 0) {
            $PaidVal = ($PaymentOption === 'half') ? round($CartTotal / 2, 2) : $CartTotal;
            $RemainVal = ($PaymentOption === 'half') ? round($CartTotal - $PaidVal, 2) : 0.00;

            if ($RemainVal > 0) {
                $Method = 'Online (50% Advance) + Cash/UPI on Delivery (50%)';
                $PaymentType = 'Half Payment (50% Advance)';
                $PaymentStatus = 'half_paid';
            } else {
                $Method = 'Online Payment (Full)';
                $PaymentType = 'Full Payment (100%)';
                $PaymentStatus = 'completed';
            }

            $UserUId = 'usr-' . $CurrentUserId;
            
            $InsSql = "INSERT INTO `tblorders` (OrderUId, UserUId, Name, Number, Email, Method, PaymentType, Address, TotalProducts, TotalPrice, PaidAmount, RemainingAmount, PlacedOn, PaymentStatus, OrderStatus) 
                       VALUES (UUID(), '$UserUId', '$NameEsc', '$NumberEsc', '$EmailEsc', '$Method', '$PaymentType', '$AddressEsc', '$TotalProductsEsc', '$CartTotal', '$PaidVal', '$RemainVal', '$PlacedOn', '$PaymentStatus', 'Pending')";
            
            mysqli_query($Conn, $InsSql);

            // Clear cart
            mysqli_query($Conn, "DELETE FROM `tblcart` WHERE UserUId = '$CurrentUserId' OR UserUId = 'usr-$CurrentUserId'");

            $Message[] = 'Order Placed Successfully!';
            echo '<script>window.location.href = "orders.php";</script>';
            exit();
        } else {
            $Message[] = 'Your Cart Is Empty!';
            $ShowPayment = false;
        }
    }
} elseif(isset($_POST['Order'])) {
    $ShowPayment = true;
}

$saved_addresses = $SavedAddresses;
$default_address = $DefaultAddress;
$grand_total = $GrandTotal;
$show_payment = $ShowPayment;
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Secure Checkout — Shruti's Craft Corner</title>
   <link rel="icon" type="image/png" href="assets/images/favicon.png">

   <!-- Open Graph / Facebook / WhatsApp -->
   <meta property="og:type"             content="website">
   <meta property="og:site_name"        content="Shruti's Craft Corner">
   <meta property="og:title"            content="Secure Checkout — Shruti's Craft Corner">
   <meta property="og:description"      content="Complete your order securely at Shruti's Craft Corner.">
   <meta property="og:image"            content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:secure_url" content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:type"       content="image/png">
   <meta property="og:locale"           content="en_IN">
   <meta name="robots"                  content="noindex, nofollow">

   <!-- Twitter Cards -->
   <meta name="twitter:card"        content="summary_large_image">
   <meta name="twitter:title"       content="Secure Checkout — Shruti's Craft Corner">
   <meta name="twitter:description" content="Complete your order securely at Shruti's Craft Corner.">
   <meta name="twitter:image"       content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">

   <!-- Font Awesome -->
   <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
   
   <!-- Custom CSS -->
   <link rel="stylesheet" href="assets/css/style.css">
   <style>
       .payment-option-card {
           border: 2px solid var(--border-color, #e5e7eb);
           border-radius: 12px;
           padding: 1.1rem;
           margin-bottom: 0.85rem;
           cursor: pointer;
           transition: all 0.2s ease;
           display: flex;
           align-items: flex-start;
           gap: 12px;
           background: #fff;
       }
       .payment-option-card:hover {
           border-color: var(--primary, #d97706);
           background: #fffbf5;
       }
       .payment-option-card.selected {
           border-color: var(--primary, #d97706);
           background: #fff7ed;
           box-shadow: 0 4px 12px rgba(217, 119, 6, 0.12);
       }
       .payment-option-card input[type="radio"] {
           margin-top: 4px;
           accent-color: var(--primary, #d97706);
           width: 18px;
           height: 18px;
       }
       .logged-in-chip {
           display: inline-flex;
           align-items: center;
           gap: 8px;
           background: #fff7ed;
           border: 1px solid #fed7aa;
           padding: 6px 14px;
           border-radius: 20px;
           font-size: 0.84rem;
           color: #9a3412;
           font-weight: 600;
           margin-bottom: 1rem;
       }
   </style>
</head>
<body class="checkout-page">
   
<?php include_once 'header.php'; ?>

<!-- Heading Start -->
<section class="heading">
    <h3>Secure Checkout</h3>
    <p><a href="index.php">Home</a> / <a href="cart.php">Cart</a> / Checkout</p>
</section>
<!-- Heading End -->

<section class="checkout" style="max-width: 1240px; margin: 0 auto; padding: 2rem 1.5rem 4rem;">

    <?php if ($GrandTotal <= 0): ?>
        <div class="empty-state">
            <i class="fas fa-shopping-cart"></i>
            <h3>Your Cart is Empty</h3>
            <p>Please add products to your cart before proceeding to checkout.</p>
            <a href="shop.php" class="btn"><i class="fas fa-sparkles"></i> Explore Creations</a>
        </div>
    <?php elseif (!$ShowPayment): ?>

        <div class="checkout-layout">

            <!-- Left Column: Shipping Address Details -->
            <div>
                <?php if (!empty($SavedAddresses)): ?>
                <div class="checkout-card">
                    <h3><i class="fas fa-map-marker-alt" style="color: var(--primary);"></i> 1. Select Saved Address</h3>
                    <p style="font-size: 0.9rem; color: var(--muted); margin-bottom: 1.25rem;">Choose one of your saved delivery addresses or edit the fields below.</p>
                    
                    <div class="saved-address-grid">
                        <?php foreach ($SavedAddresses as $Addr): ?>
                            <div class="saved-address-card <?php echo ($Addr['is_default']) ? 'selected' : ''; ?>" onclick="fillAddressFields(<?php echo htmlspecialchars(json_encode($Addr), ENT_QUOTES, 'UTF-8'); ?>)">
                                <input type="radio" name="saved_addr_radio" value="<?php echo (int)$Addr['id']; ?>" <?php echo ($Addr['is_default']) ? 'checked' : ''; ?>>
                                <h4 style="font-size: 1rem; font-weight: 700; margin-bottom: 0.35rem;">
                                    <?php echo htmlspecialchars($Addr['name'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if ($Addr['is_default']): ?>
                                        <span class="badge-handmade" style="font-size: 0.7rem; padding: 2px 8px; margin-left: 5px;">Default</span>
                                    <?php endif; ?>
                                </h4>
                                <p style="font-size: 0.85rem; color: var(--ink-secondary); line-height: 1.4;">
                                    <?php echo htmlspecialchars($Addr['address_line1'], ENT_QUOTES, 'UTF-8'); ?><br>
                                    <?php if(!empty($Addr['address_line2'])) echo htmlspecialchars($Addr['address_line2'], ENT_QUOTES, 'UTF-8') . '<br>'; ?>
                                    <?php echo htmlspecialchars($Addr['city'] . ', ' . $Addr['state'] . ' - ' . $Addr['postal_code'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                                <p style="font-size: 0.82rem; color: var(--muted); margin-top: 0.35rem;">
                                    <i class="fas fa-phone" style="font-size: 0.75rem;"></i> <?php echo htmlspecialchars($Addr['number'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="checkout-card">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 0.5rem;">
                        <h3 style="margin-bottom: 0;"><i class="fas fa-truck" style="color: var(--primary);"></i> 2. Delivery Address Information</h3>
                        <div class="logged-in-chip">
                            <i class="fas fa-user-check text-success"></i> Logged In as: <strong><?php echo htmlspecialchars($PrefillName); ?></strong>
                        </div>
                    </div>
                    
                    <form action="" method="POST" id="checkout-form">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="name">Full Name *</label>
                                <input type="text" name="Name" id="name" class="form-control" value="<?php echo htmlspecialchars((string)($_POST['Name'] ?? $PrefillName)); ?>" placeholder="Recipient's full name" required>
                            </div>

                            <div class="form-group">
                                <label for="number">Phone / WhatsApp Number *</label>
                                <input type="tel" name="Number" id="number" class="form-control" pattern="[0-9]{10}" value="<?php echo htmlspecialchars((string)($_POST['Number'] ?? $PrefillPhone)); ?>" placeholder="10-digit mobile number" required>
                            </div>

                            <div class="form-group full-width">
                                <label for="email">Email Address *</label>
                                <input type="email" name="Email" id="email" class="form-control" value="<?php echo htmlspecialchars((string)($_POST['Email'] ?? $PrefillEmail)); ?>" placeholder="For order receipt & tracking" required>
                            </div>

                            <div class="form-group full-width">
                                <label for="address_line1">Flat / House No. / Building Name *</label>
                                <input type="text" name="AddressLine1" id="address_line1" class="form-control" value="<?php echo htmlspecialchars((string)($_POST['AddressLine1'] ?? $PrefillAddr1)); ?>" placeholder="House / Flat No., Landmark" required>
                            </div>

                            <div class="form-group full-width">
                                <label for="address_line2">Street / Colony / Area</label>
                                <input type="text" name="AddressLine2" id="address_line2" class="form-control" value="<?php echo htmlspecialchars((string)($_POST['AddressLine2'] ?? $PrefillAddr2)); ?>" placeholder="Street Name, Area, Landmark">
                            </div>

                            <div class="form-group">
                                <label for="city">City *</label>
                                <input type="text" name="City" id="city" class="form-control" value="<?php echo htmlspecialchars((string)($_POST['City'] ?? $PrefillCity)); ?>" placeholder="e.g. Solapur, Pune, Mumbai" required>
                            </div>

                            <div class="form-group">
                                <label for="state">State *</label>
                                <input type="text" name="State" id="state" class="form-control" value="<?php echo htmlspecialchars((string)($_POST['State'] ?? $PrefillState)); ?>" placeholder="e.g. Maharashtra" required>
                            </div>

                            <div class="form-group">
                                <label for="postal_code">PIN / Postal Code *</label>
                                <input type="text" name="PostalCode" id="postal_code" class="form-control" value="<?php echo htmlspecialchars((string)($_POST['PostalCode'] ?? $PrefillZip)); ?>" placeholder="e.g. 413001" required>
                            </div>

                            <div class="form-group">
                                <label for="country">Country *</label>
                                <input type="text" name="Country" id="country" class="form-control" value="<?php echo htmlspecialchars((string)($_POST['Country'] ?? $PrefillCountry)); ?>" required>
                            </div>

                            <div class="form-group full-width" style="margin-top: 0.5rem;">
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: normal;">
                                    <input type="checkbox" name="SaveAddress" id="save_address" value="1" <?php echo empty($DefaultAddress) ? 'checked' : ''; ?> style="width: 18px; height: 18px; accent-color: var(--primary);">
                                    <span>Save this address in my address book for future orders</span>
                                </label>
                            </div>
                        </div>

                        <!-- Payment Plan Choice -->
                        <div style="margin-top: 2rem; border-top: 1px solid var(--border-color); padding-top: 1.5rem;">
                            <h3 style="font-size: 1.15rem; margin-bottom: 0.5rem;"><i class="fas fa-credit-card" style="color: var(--primary);"></i> 3. Select Payment Plan</h3>
                            <p style="font-size: 0.85rem; color: var(--muted); margin-bottom: 1rem;">Choose to pay 50% advance now or 100% full payment.</p>

                            <!-- Option 1: 50% Advance -->
                            <label class="payment-option-card <?php echo ($PaymentOption === 'half') ? 'selected' : ''; ?>" id="opt-half-label" onclick="selectPaymentOption('half')">
                                <input type="radio" name="PaymentOption" value="half" id="opt-half" <?php echo ($PaymentOption === 'half') ? 'checked' : ''; ?>>
                                <div style="flex: 1;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                                        <strong style="font-size: 0.98rem; color: var(--ink);">Pay Half (50% Advance Payment)</strong>
                                        <span class="badge-handmade" style="font-size: 0.72rem; padding: 2px 8px;">Recommended</span>
                                    </div>
                                    <p style="font-size: 0.85rem; color: var(--ink-secondary); margin: 0; line-height: 1.4;">
                                        Pay <strong>₹<?php echo number_format(round($GrandTotal / 2, 2), 2); ?></strong> advance now. The remaining <strong>₹<?php echo number_format(round($GrandTotal - round($GrandTotal / 2, 2), 2), 2); ?></strong> will be payable after delivery!
                                    </p>
                                </div>
                            </label>

                            <!-- Option 2: 100% Full Payment -->
                            <label class="payment-option-card <?php echo ($PaymentOption === 'full') ? 'selected' : ''; ?>" id="opt-full-label" onclick="selectPaymentOption('full')">
                                <input type="radio" name="PaymentOption" value="full" id="opt-full" <?php echo ($PaymentOption === 'full') ? 'checked' : ''; ?>>
                                <div style="flex: 1;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                                        <strong style="font-size: 0.98rem; color: var(--ink);">Pay Full Amount (100% Now)</strong>
                                        <span style="font-weight: 700; color: var(--primary);">₹<?php echo number_format($GrandTotal, 2); ?></span>
                                    </div>
                                    <p style="font-size: 0.85rem; color: var(--ink-secondary); margin: 0; line-height: 1.4;">
                                        Complete the entire payment in one step via instant UPI.
                                    </p>
                                </div>
                            </label>
                        </div>

                        <div style="margin-top: 1.5rem;">
                            <button type="submit" name="Order" class="btn" style="width: 100%; padding: 0.95rem; font-size: 1.05rem;">
                                <i class="fas fa-lock"></i> Proceed to Payment & Confirmation
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Column: Order Items Summary -->
            <div>
                <div class="cart-summary-card">
                    <h3>Order Summary (<?php echo count($CartItemsForDisplay); ?> items)</h3>

                    <div style="display: flex; flex-direction: column; gap: 0.85rem; margin-bottom: 1.5rem; max-height: 300px; overflow-y: auto; padding-right: 5px;">
                        <?php foreach($CartItemsForDisplay as $Item): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem;">
                                <div>
                                    <strong style="color: var(--ink);"><?php echo htmlspecialchars((string)$Item['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <div style="font-size: 0.8rem; color: var(--muted);">Qty: <?php echo (int)$Item['quantity']; ?> × ₹<?php echo number_format((int)$Item['price']); ?></div>
                                </div>
                                <span style="font-weight: 700; color: var(--ink);">₹<?php echo number_format((int)$Item['price'] * (int)$Item['quantity']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="summary-row">
                        <span>Total Order Value</span>
                        <span>₹<?php echo number_format($GrandTotal, 2); ?></span>
                    </div>

                    <div class="summary-row">
                        <span>Shipping & Delivery</span>
                        <span style="color: var(--success); font-weight: 700;">FREE</span>
                    </div>

                    <div class="summary-row" id="summary-half-breakdown" style="display: <?php echo ($PaymentOption === 'half') ? 'flex' : 'none'; ?>; flex-direction: column; gap: 4px; background: #fffbf0; padding: 10px; border-radius: 8px; border: 1px dashed #f59e0b; margin: 8px 0;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.88rem; color: #92400e;">
                            <span>Advance Payable Now (50%):</span>
                            <strong>₹<?php echo number_format(round($GrandTotal / 2, 2), 2); ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.84rem; color: #78350f;">
                            <span>Remaining Due on Delivery (50%):</span>
                            <strong>₹<?php echo number_format(round($GrandTotal - round($GrandTotal / 2, 2), 2), 2); ?></strong>
                        </div>
                    </div>

                    <div class="summary-row total">
                        <span id="payable-now-label"><?php echo ($PaymentOption === 'half') ? 'Payable Now (50%)' : 'Total Payable (100%)'; ?></span>
                        <span id="payable-now-val">₹<?php echo number_format($PayableNow, 2); ?>/-</span>
                    </div>
                </div>
            </div>

        </div>

    <?php else: ?>

        <!-- Payment Step -->
        <?php
            $PaymentLink = "upi://pay?pa=shrutidyawarshetti18-1@oksbi&pn=Shruti%20Dyawarshetti&am=" . $PayableNow . "&cu=INR&tn=Order%20Payment%20Craft%20Store%20" . uniqid();
        ?>
        <div style="max-width: 680px; margin: 0 auto;">
            <div class="checkout-card" style="text-align: center;">
                <span class="badge-tag badge-handmade" style="margin-bottom: 0.75rem;"><i class="fas fa-qrcode"></i> Instant UPI Payment</span>
                <h3 style="justify-content: center; font-size: 1.8rem; margin-bottom: 0.5rem;">Complete Your Order Payment</h3>
                
                <?php if ($PayableLater > 0): ?>
                    <div style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; border-radius: 8px; padding: 0.85rem; margin-bottom: 1.25rem; font-size: 0.9rem; text-align: left;">
                        <div style="display: flex; align-items: center; gap: 8px; font-weight: 700; margin-bottom: 4px;">
                            <i class="fas fa-info-circle"></i> 50% Advance Payment Plan Selected
                        </div>
                        <div>Total Order: <strong>₹<?php echo number_format($GrandTotal, 2); ?></strong> | Paying Now: <strong style="color: #15803d;">₹<?php echo number_format($PayableNow, 2); ?></strong></div>
                        <div style="font-size: 0.82rem; margin-top: 4px; color: #3b82f6;">Remaining Balance of <strong>₹<?php echo number_format($PayableLater, 2); ?></strong> is payable upon / after delivery.</div>
                    </div>
                <?php else: ?>
                    <p style="color: var(--muted); font-size: 0.95rem; margin-bottom: 1.75rem;">Scan with GPay, PhonePe, Paytm or any UPI app to transfer full amount <strong>₹<?php echo number_format($PayableNow, 2); ?></strong></p>
                <?php endif; ?>

                <div style="background: #ffffff; padding: 1.25rem; border-radius: var(--radius); display: inline-block; box-shadow: var(--shadow-sm); border: 2px solid var(--border-color); margin-bottom: 1.5rem;">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=10&data=<?php echo urlencode($PaymentLink); ?>" alt="UPI QR Code" style="width: 220px; height: 220px; margin: 0 auto;">
                </div>

                <div style="margin-bottom: 2rem;">
                    <a href="<?php echo $PaymentLink; ?>" class="btn" style="background: #25D366; color: #fff; font-size: 1.05rem; padding: 0.85rem 2rem;">
                        <i class="fas fa-mobile-alt"></i> Tap to Open UPI App (Pay ₹<?php echo number_format($PayableNow, 2); ?>)
                    </a>
                </div>

                <form action="" method="POST">
                    <input type="hidden" name="Name" value="<?php echo htmlspecialchars((string)($_POST['Name'] ?? $PrefillName)); ?>">
                    <input type="hidden" name="Number" value="<?php echo htmlspecialchars((string)($_POST['Number'] ?? $PrefillPhone)); ?>">
                    <input type="hidden" name="Email" value="<?php echo htmlspecialchars((string)($_POST['Email'] ?? $PrefillEmail)); ?>">
                    <input type="hidden" name="AddressLine1" value="<?php echo htmlspecialchars((string)($_POST['AddressLine1'] ?? $PrefillAddr1)); ?>">
                    <input type="hidden" name="AddressLine2" value="<?php echo htmlspecialchars((string)($_POST['AddressLine2'] ?? $PrefillAddr2)); ?>">
                    <input type="hidden" name="City" value="<?php echo htmlspecialchars((string)($_POST['City'] ?? $PrefillCity)); ?>">
                    <input type="hidden" name="State" value="<?php echo htmlspecialchars((string)($_POST['State'] ?? $PrefillState)); ?>">
                    <input type="hidden" name="PostalCode" value="<?php echo htmlspecialchars((string)($_POST['PostalCode'] ?? $PrefillZip)); ?>">
                    <input type="hidden" name="Country" value="<?php echo htmlspecialchars((string)($_POST['Country'] ?? $PrefillCountry)); ?>">
                    <input type="hidden" name="SaveAddress" value="<?php echo (!empty($_POST['SaveAddress'])) ? '1' : '0'; ?>">
                    <input type="hidden" name="PaymentOption" value="<?php echo htmlspecialchars($PaymentOption); ?>">
                    
                    <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                        <button type="submit" name="ConfirmPayment" class="btn" style="padding: 0.85rem 2rem; font-size: 1rem;">
                            <i class="fas fa-check-circle"></i> I Have Paid ₹<?php echo number_format($PayableNow, 2); ?>
                        </button>
                        <a href="checkout.php" class="option-btn" style="padding: 0.85rem 1.5rem;">
                            <i class="fas fa-arrow-left"></i> Edit Details
                        </a>
                    </div>
                </form>
            </div>
        </div>

    <?php endif; ?>

</section>

<script>
const grandTotal = <?php echo (float)$GrandTotal; ?>;

function selectPaymentOption(opt) {
    document.querySelectorAll('.payment-option-card').forEach(c => c.classList.remove('selected'));
    const halfCard = document.getElementById('opt-half-label');
    const fullCard = document.getElementById('opt-full-label');
    const halfBreakdown = document.getElementById('summary-half-breakdown');
    const payableLabel = document.getElementById('payable-now-label');
    const payableVal = document.getElementById('payable-now-val');

    if (opt === 'half') {
        if (halfCard) halfCard.classList.add('selected');
        document.getElementById('opt-half').checked = true;
        if (halfBreakdown) halfBreakdown.style.display = 'flex';
        if (payableLabel) payableLabel.innerText = 'Payable Now (50% Advance)';
        const halfAmount = (grandTotal / 2).toFixed(2);
        if (payableVal) payableVal.innerText = '₹' + Number(halfAmount).toLocaleString('en-IN', {minimumFractionDigits: 2}) + '/-';
    } else {
        if (fullCard) fullCard.classList.add('selected');
        document.getElementById('opt-full').checked = true;
        if (halfBreakdown) halfBreakdown.style.display = 'none';
        if (payableLabel) payableLabel.innerText = 'Total Payable (100%)';
        if (payableVal) payableVal.innerText = '₹' + Number(grandTotal.toFixed(2)).toLocaleString('en-IN', {minimumFractionDigits: 2}) + '/-';
    }
}

function fillAddressFields(address) {
    if (!address) return;
    if (document.getElementById('name')) document.getElementById('name').value = address.name || '';
    if (document.getElementById('number')) document.getElementById('number').value = address.number || '';
    if (document.getElementById('email')) document.getElementById('email').value = address.email || '';
    if (document.getElementById('address_line1')) document.getElementById('address_line1').value = address.address_line1 || '';
    if (document.getElementById('address_line2')) document.getElementById('address_line2').value = address.address_line2 || '';
    if (document.getElementById('city')) document.getElementById('city').value = address.city || '';
    if (document.getElementById('state')) document.getElementById('state').value = address.state || '';
    if (document.getElementById('postal_code')) document.getElementById('postal_code').value = address.postal_code || '';
    if (document.getElementById('country')) document.getElementById('country').value = address.country || 'India';
    
    if (document.getElementById('save_address')) {
        document.getElementById('save_address').checked = false;
    }
    
    const cards = document.querySelectorAll('.saved-address-card');
    cards.forEach(c => c.classList.remove('selected'));
    if (event && event.currentTarget) {
        event.currentTarget.classList.add('selected');
        const radio = event.currentTarget.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    <?php if ($DefaultAddress && empty($_POST)): ?>
        fillAddressFields(<?php echo json_encode($DefaultAddress); ?>);
    <?php endif; ?>
});
</script>

<?php include_once 'footer.php'; ?>

</body>
</html>