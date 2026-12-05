<?php
include_once 'db.php';

// Check authentication (Customer or Admin)
$CookieAdminUId  = $_COOKIE['UserUId'] ?? '';
$CookieAdminType = $_COOKIE['UserType'] ?? '';
$AdminUId        = !empty($CookieAdminUId) ? decryptString($CookieAdminUId) : '';
$AdminType       = !empty($CookieAdminType) ? decryptString($CookieAdminType) : '';
$IsAdmin         = (!empty($AdminUId) && strtolower($AdminType) === 'admin');

if (!$IsAdmin && empty($UserId)) {
    header('Location: login.php');
    exit();
}

$OrderRefParam = trim((string)($_GET['ref'] ?? ''));
$OrderData     = null;

if ($DbConnected && !empty($OrderRefParam)) {
    $EscRef = mysqli_real_escape_string($Conn, $OrderRefParam);
    if ($IsAdmin) {
        $Sql = "SELECT OrderId, OrderUId, UserUId, Name, Number, Email, Method, PaymentType, Address, TotalProducts, TotalPrice, PaidAmount, RemainingAmount, PlacedOn, PaymentStatus, COALESCE(OrderStatus, 'Pending') AS OrderStatus, InsertedDateTime FROM `tblorders` WHERE OrderUId = '$EscRef' LIMIT 1";
    } else {
        $Cid = (int)$UserId;
        $Sql = "SELECT OrderId, OrderUId, UserUId, Name, Number, Email, Method, PaymentType, Address, TotalProducts, TotalPrice, PaidAmount, RemainingAmount, PlacedOn, PaymentStatus, COALESCE(OrderStatus, 'Pending') AS OrderStatus, InsertedDateTime FROM `tblorders` WHERE OrderUId = '$EscRef' AND (UserUId = '$Cid' OR UserUId = 'usr-$Cid') LIMIT 1";
    }
    $Res = mysqli_query($Conn, $Sql);
    if ($Res && ($Row = mysqli_fetch_assoc($Res))) {
        $OrderData = $Row;
    }
}

// Store details from tblsettings
$StoreName    = "Shruti's Craft Corner";
$StoreAddress = "Solapur, Maharashtra, India";
$StorePhone   = "+91 9028565352";
$StoreEmail   = "shrutiscraftcorner@gmail.com";
$StoreLogo    = "assets/images/favicon.png";

if ($DbConnected) {
    $StgRes = mysqli_query($Conn, "SELECT SchoolName, SchoolAddress, SchoolPhone, SchoolEmail, SchoolLogo FROM `tblsettings` WHERE Status = 'Active' LIMIT 1");
    if ($StgRes && ($StgRow = mysqli_fetch_assoc($StgRes))) {
        if (!empty($StgRow['SchoolName']))    $StoreName    = $StgRow['SchoolName'];
        if (!empty($StgRow['SchoolAddress'])) $StoreAddress = $StgRow['SchoolAddress'];
        if (!empty($StgRow['SchoolPhone']))   $StorePhone   = $StgRow['SchoolPhone'];
        if (!empty($StgRow['SchoolEmail']))   $StoreEmail   = $StgRow['SchoolEmail'];
        if (!empty($StgRow['SchoolLogo']) && file_exists(__DIR__ . '/assets/images/' . $StgRow['SchoolLogo'])) {
            $StoreLogo = 'assets/images/' . $StgRow['SchoolLogo'];
        }
    }
}

// Lookup product catalog prices for itemized receipt breakdown
$ProductPriceMap = [];
if ($DbConnected) {
    $ProdRes = mysqli_query($Conn, "SELECT Name, Price FROM `tblproducts`");
    if ($ProdRes) {
        while ($PRow = mysqli_fetch_assoc($ProdRes)) {
            $NormName = strtolower(trim(preg_replace('/\s+/', ' ', (string)($PRow['Name'] ?? ''))));
            if ($NormName !== '') {
                $ProductPriceMap[$NormName] = (float)($PRow['Price'] ?? 0);
            }
        }
    }
}

$CustomerStatusLabels = [
    'Pending'   => 'Order Placed',
    'Confirmed' => 'Confirmed by Studio',
    'Crafting'  => 'Handcrafting in Progress',
    'Shipped'   => 'Shipped / Ready',
    'Delivered' => 'Delivered',
    'Cancelled' => 'Cancelled',
];
$FromAdmin = (($_GET['from'] ?? '') === 'admin') && $IsAdmin;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Receipt — <?php echo htmlspecialchars($StoreName, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <style>
        @page {
            size: A4;
            margin: 12mm;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
            background: #f5efe6;
            color: #1f2937;
            padding: 28px 16px 40px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .receipt-toolbar {
            max-width: 820px;
            margin: 0 auto 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.2s ease;
        }
        .btn-back {
            background: #ffffff;
            color: #374151;
            border-color: #d6ccc2;
        }
        .btn-back:hover { background: #fdfaf4; color: #b86d29; border-color: #b86d29; }
        .btn-print {
            background: #b86d29;
            color: #ffffff;
        }
        .btn-print:hover { background: #9c581c; }

        .receipt-sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #eadfd2;
            border-top: 6px solid #b86d29;
            box-shadow: 0 12px 32px rgba(31, 41, 55, 0.08);
            overflow: hidden;
        }
        .receipt-header {
            background: #fdfaf4;
            border-bottom: 1px solid #eadfd2;
            padding: 26px 32px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 24px;
        }
        .store-brand {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .store-logo-wrap {
            width: 58px;
            height: 58px;
            border-radius: 12px;
            background: #ffffff;
            border: 1px solid #eadfd2;
            padding: 6px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .store-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .store-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 4px;
        }
        .store-contact {
            font-size: 0.82rem;
            color: #6b7280;
            line-height: 1.5;
        }
        .receipt-meta-box {
            text-align: right;
            flex-shrink: 0;
        }
        .receipt-title-tag {
            display: inline-block;
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.14em;
            color: #b86d29;
            background: #fff4e8;
            border: 1px solid #f2d5b6;
            padding: 4px 12px;
            border-radius: 999px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .receipt-no {
            font-size: 1.08rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 4px;
        }
        .receipt-submeta {
            font-size: 0.82rem;
            color: #6b7280;
            line-height: 1.5;
        }

        .receipt-body {
            padding: 26px 32px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin-bottom: 24px;
        }
        .info-panel {
            background: #fafaf9;
            border: 1px solid #e7e5e4;
            border-radius: 10px;
            padding: 15px 18px;
        }
        .info-panel-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #78716c;
            margin-bottom: 8px;
            border-bottom: 1px solid #eceae7;
            padding-bottom: 5px;
        }
        .info-line {
            font-size: 0.88rem;
            line-height: 1.55;
            color: #1c1917;
        }
        .info-line + .info-line { margin-top: 3px; }
        .muted-label { color: #6b7280; font-weight: 500; }

        .status-badge-pill {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            vertical-align: middle;
        }
        .pill-paid { background: #dcfce7; color: #166534; }
        .pill-half { background: #fef3c7; color: #92400e; }
        .pill-due  { background: #fee2e2; color: #991b1b; }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
            font-variant-numeric: tabular-nums;
        }
        .items-table thead th {
            background: #fdfaf4;
            color: #57534e;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 11px 12px;
            border-top: 1px solid #eadfd2;
            border-bottom: 2px solid #eadfd2;
            text-align: left;
        }
        .items-table tbody td {
            padding: 12px;
            border-bottom: 1px solid #f1efec;
            font-size: 0.9rem;
            color: #1f2937;
            vertical-align: middle;
        }
        .items-table .col-num { width: 48px; color: #6b7280; }
        .items-table .col-qty { width: 70px; text-align: center; font-weight: 600; }
        .items-table .col-money { width: 120px; text-align: right; font-weight: 600; white-space: nowrap; }

        .summary-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 20px;
            align-items: start;
        }
        .notes-box {
            background: #fafaf9;
            border: 1px dashed #d6d3d1;
            border-radius: 10px;
            padding: 14px 16px;
            font-size: 0.82rem;
            color: #57534e;
            line-height: 1.6;
        }
        .notes-box strong {
            display: block;
            color: #1c1917;
            margin-bottom: 4px;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .totals-card {
            background: #fdfaf4;
            border: 1px solid #eadfd2;
            border-radius: 10px;
            padding: 14px 18px;
            font-variant-numeric: tabular-nums;
        }
        .totals-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 0;
            font-size: 0.9rem;
            color: #374151;
        }
        .totals-line.divider {
            border-top: 1px solid #e2d5c5;
            margin-top: 6px;
            padding-top: 9px;
        }
        .totals-line.balance-row {
            border-top: 1px solid #d4c0aa;
            margin-top: 6px;
            padding-top: 10px;
            font-size: 1.02rem;
            font-weight: 700;
        }

        .receipt-footer {
            background: #fdfaf4;
            border-top: 1px solid #eadfd2;
            padding: 14px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 0.78rem;
            color: #78716c;
        }

        @media (max-width: 680px) {
            .receipt-header { flex-direction: column; padding: 20px; }
            .receipt-meta-box { text-align: left; }
            .receipt-body { padding: 20px; }
            .info-grid, .summary-grid { grid-template-columns: 1fr; }
            .receipt-footer { padding: 14px 20px; flex-direction: column; align-items: flex-start; }
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .receipt-toolbar { display: none !important; }
            .receipt-sheet {
                box-shadow: none;
                border: 1px solid #e5e7eb;
                border-top: 5px solid #b86d29;
                border-radius: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

<div class="receipt-toolbar">
    <a href="<?php echo $FromAdmin ? 'Management/ManageOrders.php' : 'orders.php'; ?>" class="btn-action btn-back">
        <i class="fas fa-arrow-left"></i> <?php echo $FromAdmin ? 'Back to Manage Orders' : 'Back to My Orders'; ?>
    </a>
    <?php if ($OrderData): ?>
        <button type="button" class="btn-action btn-print" onclick="window.print()">
            <i class="fas fa-print"></i> Print / Save as PDF
        </button>
    <?php endif; ?>
</div>

<?php if (!$OrderData): ?>
    <div class="receipt-sheet" style="padding: 48px 24px; text-align: center;">
        <h2 style="margin-bottom: 8px; font-family: 'Playfair Display', Georgia, serif;">Receipt Not Found</h2>
        <p style="color: #6b7280; font-size: 0.92rem;">This order receipt could not be loaded or you do not have permission to view it.</p>
    </div>
<?php else:
    $TotalPrice  = (float)($OrderData['TotalPrice'] ?? 0);
    $PaidAmount  = isset($OrderData['PaidAmount']) ? (float)$OrderData['PaidAmount'] : 0.0;
    $Remaining   = isset($OrderData['RemainingAmount']) ? (float)$OrderData['RemainingAmount'] : max(0, $TotalPrice - $PaidAmount);
    $PayStatus   = strtolower((string)($OrderData['PaymentStatus'] ?? 'pending'));
    $OrdStatus   = trim((string)($OrderData['OrderStatus'] ?? 'Pending'));
    $OrdLabel    = $CustomerStatusLabels[$OrdStatus] ?? $OrdStatus;

    if ($PayStatus === 'completed' || $Remaining <= 0) {
        $PayBadgeText  = 'Paid in Full';
        $PayBadgeClass = 'pill-paid';
    } elseif ($PayStatus === 'half_paid' || $PaidAmount > 0) {
        $PayBadgeText  = '50% Advance Paid';
        $PayBadgeClass = 'pill-half';
    } else {
        $PayBadgeText  = 'Payment Pending';
        $PayBadgeClass = 'pill-due';
    }

    // Parse comma-separated items into itemized rows with unit prices
    $RawItems = trim((string)($OrderData['TotalProducts'] ?? ''));
    $RawLines = array_filter(array_map('trim', explode(',', $RawItems)));
    if (empty($RawLines) && $RawItems !== '') {
        $RawLines = [$RawItems];
    }

    $ParsedItems   = [];
    $ItemsSubtotal = 0.0;
    $AllPricesKnown = true;

    foreach ($RawLines as $Line) {
        if (preg_match('/^(.*?)\s*\((\d+)\)\s*$/', $Line, $Matches)) {
            $ItemName = trim(preg_replace('/\s+/', ' ', $Matches[1]));
            $ItemQty  = max(1, (int)$Matches[2]);
        } else {
            $ItemName = trim(preg_replace('/\s+/', ' ', $Line));
            $ItemQty  = 1;
        }
        $LookupKey = strtolower($ItemName);
        $UnitPrice = $ProductPriceMap[$LookupKey] ?? null;
        $LineTotal = ($UnitPrice !== null) ? ($UnitPrice * $ItemQty) : null;

        if ($LineTotal === null) {
            $AllPricesKnown = false;
        } else {
            $ItemsSubtotal += $LineTotal;
        }

        $ParsedItems[] = [
            'name'       => $ItemName,
            'qty'        => $ItemQty,
            'unit_price' => $UnitPrice,
            'line_total' => $LineTotal,
        ];
    }

    $ShortRef = 'SCC-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', (string)$OrderData['OrderUId']), 0, 8));
    $ExtraDiff = $AllPricesKnown ? round($TotalPrice - $ItemsSubtotal, 2) : 0.0;
?>
    <div class="receipt-sheet">
        <!-- Brand & Receipt Header -->
        <div class="receipt-header">
            <div class="store-brand">
                <div class="store-logo-wrap">
                    <img src="<?php echo htmlspecialchars($StoreLogo, ENT_QUOTES, 'UTF-8'); ?>" alt="Store Logo">
                </div>
                <div>
                    <div class="store-title"><?php echo htmlspecialchars($StoreName, ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="store-contact">
                        <?php echo htmlspecialchars($StoreAddress, ENT_QUOTES, 'UTF-8'); ?><br>
                        <?php echo htmlspecialchars($StorePhone, ENT_QUOTES, 'UTF-8'); ?> &bull; <?php echo htmlspecialchars($StoreEmail, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>
            </div>
            <div class="receipt-meta-box">
                <span class="receipt-title-tag">Official Order Receipt</span>
                <div class="receipt-no"><?php echo htmlspecialchars($ShortRef, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="receipt-submeta">
                    Order Date: <strong><?php echo htmlspecialchars((string)$OrderData['PlacedOn'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                    Status: <strong><?php echo htmlspecialchars($OrdLabel, ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
            </div>
        </div>

        <!-- Customer, Payment & Line Items -->
        <div class="receipt-body">
            <div class="info-grid">
                <div class="info-panel">
                    <div class="info-panel-title">Billed &amp; Delivered To</div>
                    <div class="info-line"><strong><?php echo htmlspecialchars((string)$OrderData['Name'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
                    <div class="info-line"><span class="muted-label">Phone:</span> <?php echo htmlspecialchars((string)$OrderData['Number'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php if (!empty($OrderData['Email'])): ?>
                        <div class="info-line"><span class="muted-label">Email:</span> <?php echo htmlspecialchars((string)$OrderData['Email'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endif; ?>
                    <div class="info-line"><span class="muted-label">Address:</span> <?php echo htmlspecialchars((string)$OrderData['Address'], ENT_QUOTES, 'UTF-8'); ?></div>
                </div>

                <div class="info-panel">
                    <div class="info-panel-title">Payment Summary</div>
                    <div class="info-line"><span class="muted-label">Method:</span> <?php echo htmlspecialchars((string)$OrderData['Method'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="info-line"><span class="muted-label">Payment Plan:</span> <?php echo htmlspecialchars((string)($OrderData['PaymentType'] ?? 'Standard'), ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="info-line" style="margin-top: 6px;">
                        <span class="muted-label">Status:</span>
                        <span class="status-badge-pill <?php echo $PayBadgeClass; ?>"><?php echo $PayBadgeText; ?></span>
                    </div>
                </div>
            </div>

            <table class="items-table">
                <thead>
                    <tr>
                        <th class="col-num">#</th>
                        <th>Item Description</th>
                        <th class="col-qty">Qty</th>
                        <th class="col-money">Rate</th>
                        <th class="col-money">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ParsedItems as $Idx => $ItemRow): ?>
                        <tr>
                            <td class="col-num"><?php echo $Idx + 1; ?></td>
                            <td><strong><?php echo htmlspecialchars($ItemRow['name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            <td class="col-qty"><?php echo (int)$ItemRow['qty']; ?></td>
                            <td class="col-money"><?php echo ($ItemRow['unit_price'] !== null) ? '₹' . number_format($ItemRow['unit_price'], 2) : '—'; ?></td>
                            <td class="col-money"><?php echo ($ItemRow['line_total'] !== null) ? '₹' . number_format($ItemRow['line_total'], 2) : '—'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="summary-grid">
                <div class="notes-box">
                    <strong>Studio Notes</strong>
                    Each item is handcrafted with care.
                    <?php if ($Remaining > 0): ?>
                        Remaining balance of <strong>₹<?php echo number_format($Remaining, 2); ?></strong> is due on delivery / pickup.
                    <?php else: ?>
                        Full payment has been received. No balance is pending on this order.
                    <?php endif; ?>
                </div>

                <div class="totals-card">
                    <?php if ($AllPricesKnown && abs($ExtraDiff) > 0.01): ?>
                        <div class="totals-line">
                            <span>Items Subtotal</span>
                            <strong>₹<?php echo number_format($ItemsSubtotal, 2); ?></strong>
                        </div>
                        <div class="totals-line">
                            <span><?php echo ($ExtraDiff > 0) ? 'Delivery / Custom Charges' : 'Discount / Adjustment'; ?></span>
                            <strong><?php echo ($ExtraDiff < 0 ? '-' : '') . '₹' . number_format(abs($ExtraDiff), 2); ?></strong>
                        </div>
                    <?php endif; ?>
                    <div class="totals-line <?php echo ($AllPricesKnown && abs($ExtraDiff) > 0.01) ? 'divider' : ''; ?>">
                        <span>Total Order Amount</span>
                        <strong>₹<?php echo number_format($TotalPrice, 2); ?></strong>
                    </div>
                    <div class="totals-line" style="color: #15803d;">
                        <span>Amount Paid</span>
                        <strong>₹<?php echo number_format($PaidAmount, 2); ?></strong>
                    </div>
                    <div class="totals-line balance-row" style="color: <?php echo ($Remaining > 0) ? '#b45309' : '#111827'; ?>;">
                        <span>Balance Due</span>
                        <span>₹<?php echo number_format($Remaining, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="receipt-footer">
            <span>Thank you for shopping with <?php echo htmlspecialchars($StoreName, ENT_QUOTES, 'UTF-8'); ?>!</span>
            <span>Ref ID: <?php echo htmlspecialchars((string)$OrderData['OrderUId'], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    </div>
<?php endif; ?>

</body>
</html>
