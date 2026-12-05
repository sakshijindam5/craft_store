<?php

include_once 'db.php';

if(empty($UserId)){
   header('location:login.php');
   exit();
}

$CurrentUserId = $UserId;
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>My Orders — Shruti's Craft Corner</title>
   <link rel="icon" type="image/png" href="assets/images/favicon.png">

   <!-- Open Graph / Facebook / WhatsApp -->
   <meta property="og:type"             content="website">
   <meta property="og:site_name"        content="Shruti's Craft Corner">
   <meta property="og:title"            content="My Orders — Shruti's Craft Corner">
   <meta property="og:description"      content="Track and manage your handcrafted orders at Shruti's Craft Corner.">
   <meta property="og:image"            content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:secure_url" content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:type"       content="image/png">
   <meta property="og:locale"           content="en_IN">
   <meta name="robots"                  content="noindex, nofollow">

   <!-- Twitter Cards -->
   <meta name="twitter:card"        content="summary_large_image">
   <meta name="twitter:title"       content="My Orders — Shruti's Craft Corner">
   <meta name="twitter:description" content="Track and manage your handcrafted orders at Shruti's Craft Corner.">
   <meta name="twitter:image"       content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">

   <!-- Font Awesome -->
   <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">

   <!-- Custom CSS -->
   <link rel="stylesheet" href="assets/css/style.css">
   <style>
       .status-badge.half-paid {
           background: #fffbeb;
           color: #b45309;
           border: 1px solid #fde68a;
       }
       .status-badge.crafting {
           background: #f5f3ff;
           color: #6d28d9;
           border: 1px solid #ddd6fe;
       }
       .status-badge.confirmed {
           background: #eff6ff;
           color: #1d4ed8;
           border: 1px solid #bfdbfe;
       }
       .status-badge.shipped {
           background: #ecfeff;
           color: #0e7490;
           border: 1px solid #a5f3fc;
       }
       .status-badge.cancelled {
           background: #fef2f2;
           color: #b91c1c;
           border: 1px solid #fecaca;
       }
       .order-tracking-box {
           background: #fffdfb;
           border: 1px solid #f1e6df;
           border-radius: 10px;
           padding: 0.75rem 0.8rem;
           margin: 0.75rem 0;
       }
       .tracking-summary-line {
           display: flex;
           align-items: center;
           justify-content: space-between;
           gap: 0.5rem;
           margin-bottom: 0.65rem;
           font-size: 0.8rem;
           color: var(--ink-secondary);
           font-weight: 600;
       }
       .tracking-steps {
           display: grid;
           grid-template-columns: repeat(5, 1fr);
           gap: 4px;
           position: relative;
       }
       .tracking-step {
           text-align: center;
           position: relative;
       }
       .tracking-step-dot {
           width: 24px;
           height: 24px;
           border-radius: 50%;
           margin: 0 auto 4px;
           display: flex;
           align-items: center;
           justify-content: center;
           font-size: 0.68rem;
           background: #f3f4f6;
           color: #9ca3af;
           border: 1px solid #e5e7eb;
       }
       .tracking-step.is-done .tracking-step-dot {
           background: #16a34a;
           color: #ffffff;
           border-color: #16a34a;
       }
       .tracking-step.is-current .tracking-step-dot {
           background: var(--rose, #9d5c63);
           color: #ffffff;
           border-color: var(--rose, #9d5c63);
           box-shadow: 0 0 0 3px rgba(157, 92, 99, 0.16);
       }
       .tracking-step-label {
           display: block;
           font-size: 0.66rem;
           line-height: 1.15;
           color: #9ca3af;
           font-weight: 600;
       }
       .tracking-step.is-done .tracking-step-label,
       .tracking-step.is-current .tracking-step-label {
           color: var(--ink);
       }
       .tracking-cancelled-banner {
           background: #fef2f2;
           border: 1px solid #fecaca;
           color: #991b1b;
           border-radius: 8px;
           padding: 0.65rem 0.8rem;
           font-size: 0.82rem;
           font-weight: 600;
           display: flex;
           align-items: center;
           gap: 0.5rem;
       }
       .payment-breakdown-box {
           background: #fafaf9;
           border-radius: 8px;
           padding: 0.85rem;
           margin: 0.85rem 0;
           border: 1px dashed #d6d3d1;
           font-size: 0.88rem;
       }
       .modal-overlay {
           position: fixed;
           top: 0; left: 0; width: 100%; height: 100%;
           background: rgba(0,0,0,0.6);
           backdrop-filter: blur(4px);
           display: none;
           align-items: center;
           justify-content: center;
           z-index: 99999;
           padding: 1rem;
       }
       .modal-overlay.active {
           display: flex;
       }
       .modal-container {
           background: #ffffff;
           border-radius: 16px;
           max-width: 480px;
           width: 100%;
           padding: 1.75rem;
           text-align: center;
           box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);
           position: relative;
           animation: popIn 0.25s ease-out;
       }
       @keyframes popIn {
           from { transform: scale(0.92); opacity: 0; }
           to { transform: scale(1); opacity: 1; }
       }
   </style>
</head>
<body class="orders-page">
   
<?php include_once 'header.php'; ?>

<section class="heading">
    <h3>My Placed Orders</h3>
    <p><a href="index.php">Home</a> / Order History</p>
</section>

<section class="placed-orders">

    <div class="orders-grid">

    <?php
        $SelectOrders = mysqli_query($Conn, "SELECT OrderId AS id, OrderUId, UserUId AS user_id, Name AS name, Number AS number, Email AS email, Method AS method, PaymentType AS payment_type, Address AS address, TotalProducts AS total_products, TotalPrice AS total_price, PaidAmount AS paid_amount, RemainingAmount AS remaining_amount, PlacedOn AS placed_on, PaymentStatus AS payment_status, COALESCE(OrderStatus, 'Pending') AS order_status FROM `tblorders` WHERE UserUId = '$CurrentUserId' OR UserUId = 'usr-$CurrentUserId' ORDER BY OrderId DESC");
        if($SelectOrders && mysqli_num_rows($SelectOrders) > 0){
            $CustomerStatusMeta = [
                'Pending'   => ['label' => 'Order Placed', 'hint' => 'Awaiting studio confirmation', 'badge' => 'pending', 'step' => 1],
                'Confirmed' => ['label' => 'Confirmed by Studio', 'hint' => 'In our crafting queue', 'badge' => 'confirmed', 'step' => 2],
                'Crafting'  => ['label' => 'Handcrafting in Progress', 'hint' => 'Shruti is crafting your order', 'badge' => 'crafting', 'step' => 3],
                'Shipped'   => ['label' => 'Shipped / Ready', 'hint' => 'On the way or ready for pickup', 'badge' => 'shipped', 'step' => 4],
                'Delivered' => ['label' => 'Delivered', 'hint' => 'Hope you love your handmade piece!', 'badge' => 'completed', 'step' => 5],
                'Cancelled' => ['label' => 'Cancelled', 'hint' => 'This order was cancelled', 'badge' => 'cancelled', 'step' => 0],
            ];
            $CustomerSteps = [
                1 => ['label' => 'Placed'],
                2 => ['label' => 'Confirmed'],
                3 => ['label' => 'Crafting'],
                4 => ['label' => 'Ready/Sent'],
                5 => ['label' => 'Delivered'],
            ];
            while($FetchOrder = mysqli_fetch_assoc($SelectOrders)){
                $PaymentStatus = strtolower($FetchOrder['payment_status'] ?? 'pending');
                $OrderStatus   = trim((string)($FetchOrder['order_status'] ?? 'Pending'));
                if (!isset($CustomerStatusMeta[$OrderStatus])) {
                    $OrderStatus = 'Pending';
                }
                $StatusInfo    = $CustomerStatusMeta[$OrderStatus];
                $TotalPrice    = (float)($FetchOrder['total_price'] ?? 0);
                $PaidAmount    = isset($FetchOrder['paid_amount']) ? (float)$FetchOrder['paid_amount'] : ($PaymentStatus === 'completed' ? $TotalPrice : round($TotalPrice / 2, 2));
                $Remaining     = isset($FetchOrder['remaining_amount']) ? (float)$FetchOrder['remaining_amount'] : max(0, $TotalPrice - $PaidAmount);
                $PaymentType   = $FetchOrder['payment_type'] ?? ($Remaining > 0 ? 'Half Payment (50% Advance)' : 'Full Payment');

                $IsHalfPaid = ($Remaining > 0 && ($PaymentStatus === 'half_paid' || $PaidAmount > 0));
                $IsCompleted = ($PaymentStatus === 'completed' || $Remaining <= 0);
                $OrderRef = $FetchOrder['OrderUId'] ?? ('ORD-' . $FetchOrder['id']);
                
                $WaOrderMsg = urlencode("Hi Shruti! I'm inquiring about my order (" . $OrderRef . " — Status: " . $StatusInfo['label'] . ") placed on " . $FetchOrder['placed_on'] . " for total ₹" . $TotalPrice . ($Remaining > 0 ? " (Remaining balance: ₹" . $Remaining . ")" : ""));
    ?>
    <div class="order-card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <div class="order-card-header" style="align-items: flex-start; gap: 0.5rem;">
                <div>
                    <span class="status-badge <?php echo $StatusInfo['badge']; ?>">
                        <?php echo $StatusInfo['label']; ?>
                    </span>
                    <div style="font-size: 0.78rem; color: var(--muted); margin-top: 4px;">
                        Placed on <?php echo htmlspecialchars((string)$FetchOrder['placed_on'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>
                <?php if ($IsCompleted): ?>
                    <span class="status-badge completed" style="font-size: 0.72rem;">
                        Paid in Full
                    </span>
                <?php elseif ($IsHalfPaid): ?>
                    <span class="status-badge half-paid" style="font-size: 0.72rem;">
                        50% Advance (₹<?php echo number_format($Remaining, 2); ?> Due)
                    </span>
                <?php else: ?>
                    <span class="status-badge pending" style="font-size: 0.72rem;">
                        Payment Due
                    </span>
                <?php endif; ?>
            </div>

            <div class="order-card-body">
                <!-- Customer Order Journey Tracker -->
                <div class="order-tracking-box">
                    <div class="tracking-summary-line">
                        <span><?php echo $StatusInfo['hint']; ?></span>
                    </div>
                    <?php if ($OrderStatus === 'Cancelled'): ?>
                        <div class="tracking-cancelled-banner">
                            <span>This order has been cancelled. Contact us on WhatsApp if you need help.</span>
                        </div>
                    <?php else: ?>
                        <div class="tracking-steps">
                            <?php foreach ($CustomerSteps as $StepNum => $StepData):
                                $StepClass = '';
                                if ($StepNum < $StatusInfo['step'] || ($OrderStatus === 'Delivered' && $StepNum === 5)) {
                                    $StepClass = 'is-done';
                                } elseif ($StepNum === $StatusInfo['step']) {
                                    $StepClass = 'is-current';
                                }
                            ?>
                                <div class="tracking-step <?php echo $StepClass; ?>">
                                    <div class="tracking-step-dot">
                                        <?php echo $StepNum; ?>
                                    </div>
                                    <span class="tracking-step-label"><?php echo $StepData['label']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <p><span style="color: var(--muted); font-size: 0.85rem;">Delivery To:</span> <?php echo htmlspecialchars((string)$FetchOrder['address'], ENT_QUOTES, 'UTF-8'); ?></p>
                
                <div style="background: var(--warm-bg); border-radius: var(--radius-sm); padding: 0.85rem; margin: 0.75rem 0;">
                    <span style="font-size: 0.78rem; font-weight: 700; color: var(--ink-secondary); display: block; margin-bottom: 0.25rem; text-transform: uppercase;">ITEMS ORDERED:</span>
                    <p style="font-size: 0.88rem; color: var(--ink); margin-bottom: 0; line-height: 1.4;">
                        <?php echo htmlspecialchars((string)$FetchOrder['total_products'], ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                </div>

                <!-- Payment Breakdown Box -->
                <div class="payment-breakdown-box">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                        <span style="color: var(--muted);">Total Order Amount:</span>
                        <strong>₹<?php echo number_format($TotalPrice, 2); ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; color: #15803d; margin-bottom: 4px;">
                        <span>Advance Paid:</span>
                        <strong>₹<?php echo number_format($PaidAmount, 2); ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; color: <?php echo ($Remaining > 0) ? '#b45309' : '#6b7280'; ?>; font-weight: 700; border-top: 1px solid #e5e7eb; padding-top: 4px; margin-top: 4px;">
                        <span>Remaining Balance:</span>
                        <span>₹<?php echo number_format($Remaining, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div style="margin-top: 0.5rem; display: flex; flex-direction: column; gap: 0.5rem;">
                <?php if ($Remaining > 0): ?>
                    <button 
                        type="button" 
                        class="btn" 
                        style="width: 100%; font-size: 0.88rem; padding: 0.75rem; background: #ea580c; border-color: #ea580c;"
                        onclick="openRemainingPayModal('<?php echo $FetchOrder['id']; ?>', '<?php echo htmlspecialchars($OrderRef, ENT_QUOTES); ?>', <?php echo $Remaining; ?>)"
                    >
                        <i class="fas fa-qrcode"></i> Pay Remaining Balance (₹<?php echo number_format($Remaining, 2); ?>)
                    </button>
                <?php endif; ?>

                <?php if ($OrderStatus !== 'Delivered'): ?>
                <a 
                    href="https://api.whatsapp.com/send?phone=<?php echo $SiteWa1; ?>&text=<?php echo $WaOrderMsg; ?>" 
                    target="_blank" 
                    class="whatsapp-btn" 
                    style="width: 100%; font-size: 0.82rem; padding: 0.6rem;"
                >
                    <i class="fab fa-whatsapp"></i> Track / Chat on WhatsApp
                </a>
                <?php endif; ?>

                <a 
                    href="receipt.php?ref=<?php echo urlencode((string)$OrderRef); ?>" 
                    target="_blank" 
                    class="option-btn" 
                    style="width: 100%; font-size: 0.84rem; padding: 0.62rem;"
                >
                    <i class="fas fa-file-invoice"></i> View / Print Receipt
                </a>
            </div>
        </div>
    </div>
    <?php
        }
    }else{
        echo '<div class="empty-state" style="grid-column: 1/-1;">';
        echo '<i class="fas fa-box-open"></i>';
        echo '<h3>No Orders Placed Yet</h3>';
        echo '<p>You have not placed any orders yet. Discover our handmade creations today!</p>';
        echo '<a href="shop.php" class="btn" style="margin-top: 1rem;"><i class="fas fa-gift"></i> Start Shopping</a>';
        echo '</div>';
    }
    ?>
    </div>

</section>

<!-- Remaining Payment Modal -->
<div class="modal-overlay" id="remainingPayModal">
    <div class="modal-container">
        <button type="button" onclick="closeRemainingPayModal()" style="position: absolute; top: 12px; right: 12px; background: none; border: none; font-size: 1.25rem; color: #9ca3af; cursor: pointer;">
            <i class="fas fa-times"></i>
        </button>

        <span class="badge-handmade" style="margin-bottom: 0.5rem; display: inline-block;">
            <i class="fas fa-truck"></i> Post-Delivery / Final Payment
        </span>
        <h3 style="font-size: 1.4rem; color: var(--ink); margin-bottom: 0.25rem;">Pay Remaining Balance</h3>
        <p style="color: var(--muted); font-size: 0.88rem; margin-bottom: 1.25rem;">Order <strong id="modalOrderRef">#ORD</strong> — Amount: <strong style="color: #ea580c; font-size: 1.15rem;" id="modalAmountText">₹0.00</strong></p>

        <div style="background: #ffffff; padding: 1rem; border-radius: 12px; display: inline-block; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border: 2px solid #e5e7eb; margin-bottom: 1.25rem;">
            <img id="modalQrImg" src="" alt="UPI QR Code" style="width: 190px; height: 190px; display: block; margin: 0 auto;">
        </div>

        <div style="margin-bottom: 1rem;">
            <a id="modalUpiLink" href="#" class="btn" style="background: #25D366; color: #fff; width: 100%; padding: 0.75rem; font-size: 0.95rem;">
                <i class="fas fa-mobile-alt"></i> Tap to Pay in UPI App
            </a>
        </div>

        <p style="font-size: 0.82rem; color: var(--muted); margin: 0;">
            After completing the payment, share the screenshot with us on WhatsApp and the studio will update your order balance.
        </p>
    </div>
</div>

<script>
function openRemainingPayModal(orderId, orderRef, amount) {
    document.getElementById('modalOrderRef').innerText = '#' + orderRef;
    document.getElementById('modalAmountText').innerText = '₹' + Number(amount).toFixed(2);

    var upiLink = "upi://pay?pa=shrutidyawarshetti18-1@oksbi&pn=Shruti%20Dyawarshetti&am=" + Number(amount).toFixed(2) + "&cu=INR&tn=Final%20Payment%20Order%20" + encodeURIComponent(orderRef);
    document.getElementById('modalUpiLink').href = upiLink;
    document.getElementById('modalQrImg').src = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&margin=8&data=" + encodeURIComponent(upiLink);

    document.getElementById('remainingPayModal').classList.add('active');
}

function closeRemainingPayModal() {
    document.getElementById('remainingPayModal').classList.remove('active');
}

document.getElementById('remainingPayModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeRemainingPayModal();
    }
});
</script>

<?php include_once 'footer.php'; ?>

</body>
</html>