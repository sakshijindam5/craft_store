<?php

include_once 'db.php';

if (empty($UserId)) {
    header('location:login.php');
    exit();
}

$CurrentUserId = $UserId;

// Delete a single item
if (isset($_POST['DeleteItem'])) {
    $DeleteId = (int)($_POST['CartId'] ?? 0);
    $DelQuery = mysqli_query($Conn, "DELETE FROM `tblcart` WHERE `CartId` = '$DeleteId' AND (`UserUId` = '$CurrentUserId' OR `UserUId` = 'usr-$CurrentUserId')");
    if ($DelQuery) {
        $Message[] = 'Item removed from cart!';
    } else {
        $Message[] = 'Failed to remove item.';
    }
}

// Clear all items
if (isset($_POST['DeleteAll'])) {
    $DelAllQuery = mysqli_query($Conn, "DELETE FROM `tblcart` WHERE `UserUId` = '$CurrentUserId' OR `UserUId` = 'usr-$CurrentUserId'");
    if ($DelAllQuery) {
        $Message[] = 'All items removed from cart!';
    } else {
        $Message[] = 'Failed to clear cart.';
    }
}

// Update item quantity
if (isset($_POST['UpdateQuantity'])) {
    $CartId = (int)($_POST['CartId'] ?? 0);
    $CartQuantity = max(1, min(99, (int)($_POST['CartQuantity'] ?? 1)));
    $UpdQuery = mysqli_query($Conn, "UPDATE `tblcart` SET `Quantity` = '$CartQuantity' WHERE `CartId` = '$CartId' AND (`UserUId` = '$CurrentUserId' OR `UserUId` = 'usr-$CurrentUserId')");
    if ($UpdQuery) {
        $Message[] = 'Cart quantity updated!';
    }
}

// Fetch current cart items
$CartItems = [];
$CartQuery = mysqli_query($Conn, "SELECT CartId AS id, ProductUId AS pid, Name AS name, Price AS price, Quantity AS quantity, ImagePath AS image FROM `tblcart` WHERE UserUId = '$CurrentUserId' OR UserUId = 'usr-$CurrentUserId' ORDER BY CartId DESC");
if ($CartQuery && mysqli_num_rows($CartQuery) > 0) {
    while ($Row = mysqli_fetch_assoc($CartQuery)) {
        $CartItems[] = $Row;
    }
}
$cart_items = $CartItems;
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Shopping Cart — Shruti's Craft Corner</title>
   <link rel="icon" type="image/png" href="assets/images/favicon.png">

   <!-- Open Graph / Facebook / WhatsApp -->
   <meta property="og:type"             content="website">
   <meta property="og:site_name"        content="Shruti's Craft Corner">
   <meta property="og:title"            content="Shopping Cart — Shruti's Craft Corner">
   <meta property="og:description"      content="Review your selected handcrafted items and proceed to checkout at Shruti's Craft Corner.">
   <meta property="og:image"            content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:secure_url" content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:type"       content="image/png">
   <meta property="og:locale"           content="en_IN">
   <meta name="robots"                  content="noindex, nofollow">

   <!-- Twitter Cards -->
   <meta name="twitter:card"        content="summary_large_image">
   <meta name="twitter:title"       content="Shopping Cart — Shruti's Craft Corner">
   <meta name="twitter:description" content="Review your selected handcrafted items and proceed to checkout at Shruti's Craft Corner.">
   <meta name="twitter:image"       content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">

   <!-- Font Awesome CDN link -->
   <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
   
   <!-- Custom CSS file link -->
   <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="cart-page">
   
<?php include_once 'header.php'; ?>

<!-- Heading Start -->
<section class="heading">
    <h3>Your Shopping Cart</h3>
    <p><a href="index.php">Home</a> / Shopping Cart</p>
</section>
<!-- Heading End -->

<!-- Shopping Cart Section Start -->
<section class="shopping-cart">

    <?php if (!empty($CartItems)): ?>

        <div class="cart-layout">

            <!-- Left Column: Items List -->
            <div class="cart-items-list">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <h2 style="font-size: 1.35rem; font-weight: 700;">Cart Items (<?php echo count($CartItems); ?>)</h2>
                    
                    <form action="" method="POST" onsubmit="return confirm('Are you sure you want to clear your entire cart?');">
                        <button type="submit" name="DeleteAll" class="delete-btn" style="padding: 0.4rem 0.9rem; font-size: 0.82rem;">
                            <i class="fas fa-trash-alt"></i> Clear All
                        </button>
                    </form>
                </div>

                <?php
                    $GrandTotal = 0;
                    foreach ($CartItems as $FetchCart):
                        $ItemPrice = (int)$FetchCart['price'];
                        $ItemQty = (int)$FetchCart['quantity'];
                        $SubTotal = $ItemPrice * $ItemQty;
                        $GrandTotal += $SubTotal;
                        $ImageFile = !empty($FetchCart['image']) ? $FetchCart['image'] : 'placeholder.png';
                ?>
                <div class="cart-item-card">
                    <img 
                    src="assets/images/<?php echo htmlspecialchars((string)$ImageFile, ENT_QUOTES, 'UTF-8'); ?>" 
                    alt="<?php echo htmlspecialchars((string)$FetchCart['name'], ENT_QUOTES, 'UTF-8'); ?>" 
                    class="cart-item-img" 
                    onerror="this.src='assets/images/favicon.png';"
                    >
                    
                    <div class="cart-item-info">
                        <div class="item-name"><?php echo htmlspecialchars((string)$FetchCart['name'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="item-price">₹<?php echo number_format($ItemPrice); ?> each</div>
                        
                        <div class="cart-item-controls">
                            <form action="" method="POST" class="qty-control-form">
                                <input type="hidden" value="<?php echo (int)$FetchCart['id']; ?>" name="CartId">
                                <label style="font-size: 0.85rem; color: var(--muted); margin-right: 4px;">Qty:</label>
                                <input type="number" min="1" max="99" value="<?php echo $ItemQty; ?>" name="CartQuantity" class="qty-input" aria-label="Quantity">
                                <button type="submit" name="UpdateQuantity" class="option-btn" style="padding: 0.35rem 0.75rem; font-size: 0.8rem;" title="Update Quantity">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="cart-item-subtotal">
                        ₹<?php echo number_format($SubTotal); ?>
                    </div>

                    <form action="" method="POST" onsubmit="return confirm('Remove this item from your cart?');" style="margin-left: 0.5rem;">
                        <input type="hidden" name="CartId" value="<?php echo (int)$FetchCart['id']; ?>">
                        <button type="submit" name="DeleteItem" class="delete-item-btn" title="Remove item">
                            <i class="fas fa-times"></i>
                        </button>
                    </form>
                </div>
                <?php endforeach; ?>

                <div style="margin-top: 1rem;">
                    <a href="shop.php" class="option-btn" style="display: inline-flex;">
                        <i class="fas fa-arrow-left"></i> Continue Shopping
                    </a>
                </div>
            </div>

            <!-- Right Column: Order Summary Card -->
            <div class="cart-summary-card">
                <h3>Order Summary</h3>

                <div class="summary-row">
                    <span>Items Subtotal</span>
                    <span>₹<?php echo number_format($GrandTotal); ?></span>
                </div>

                <div class="summary-row">
                    <span>Delivery</span>
                    <span style="color: var(--success); font-weight: 600;">Free / Standard</span>
                </div>

                <div class="summary-row">
                    <span>Customization Help</span>
                    <span style="color: #25D366; font-weight: 600;">Included (WhatsApp)</span>
                </div>

                <div class="summary-row total">
                    <span>Total Amount</span>
                    <span>₹<?php echo number_format($GrandTotal); ?></span>
                </div>

                <div class="cart-actions">
                    <a href="checkout.php" class="btn" style="width: 100%; padding: 0.9rem; font-size: 1.05rem;">
                        <i class="fas fa-lock"></i> Proceed to Checkout
                    </a>
                    
                    <a 
                        href="https://api.whatsapp.com/send?phone=<?php echo $SiteWa1; ?>&text=Hi%20Shruti%21%20I%20have%20items%20in%20my%20cart%20and%20need%20assistance." 
                        target="_blank" 
                        class="whatsapp-btn" 
                        style="width: 100%; font-size: 0.88rem;"
                    >
                        <i class="fab fa-whatsapp"></i> Need Help with this Order?
                    </a>
                </div>
            </div>

        </div>

    <?php else: ?>

        <div class="empty-state">
            <i class="fas fa-shopping-bag"></i>
            <h3>Your Shopping Cart is Empty</h3>
            <p>Looks like you haven't added any handmade creations to your cart yet.</p>
            <a href="shop.php" class="btn" style="margin-top: 1rem;">
                <i class="fas fa-sparkles"></i> Explore Creations
            </a>
        </div>

    <?php endif; ?>

</section>
<!-- Shopping Cart Section End -->

<?php include_once 'footer.php'; ?>

</body>
</html>