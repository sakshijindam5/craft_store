<?php
$pageTitle = "Dashboard Overview";
include_once("Header.php");

// 1. Live Collected Revenue (from actual orders only)
$total_revenue = 0.0;
$res = mysqli_query($conn, "SELECT SUM(CASE WHEN LOWER(PaymentStatus) = 'completed' THEN TotalPrice ELSE COALESCE(PaidAmount, 0) END) AS sum FROM tblorders");
if ($res && ($row = mysqli_fetch_assoc($res))) {
    $total_revenue = (float)($row['sum'] ?? 0);
}
$total_revenue_display = '₹' . number_format($total_revenue, 2);

// 2. Live Customer Signups Count (non-admin accounts)
$number_of_users = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tblusers WHERE LOWER(UserType) = 'user'");
if ($res && ($row = mysqli_fetch_assoc($res))) {
    $number_of_users = (int)($row['cnt'] ?? 0);
}
$signups_display = (string)$number_of_users;

// 3. Live Orders Placed Count
$number_of_orders = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tblorders");
if ($res && ($row = mysqli_fetch_assoc($res))) {
    $number_of_orders = (int)($row['cnt'] ?? 0);
}
$orders_display = (string)$number_of_orders;

// 4. Live Active Products Count
$number_of_products = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tblproducts WHERE Status = 'Active'");
if ($res && ($row = mysqli_fetch_assoc($res))) {
    $number_of_products = (int)($row['cnt'] ?? 0);
}
$products_display = (string)$number_of_products;

// 5. Fetch Live Recent Orders
$recentOrders = [];
$rOrdRes = mysqli_query($conn, "SELECT OrderId AS id, Name AS name, Number AS number, TotalProducts AS total_products, TotalPrice AS total_price, PaidAmount AS paid_amount, PlacedOn AS placed_on, PaymentStatus AS payment_status, COALESCE(OrderStatus, 'Pending') AS order_status, InsertedDateTime AS created_at FROM tblorders ORDER BY OrderId DESC LIMIT 6");
if ($rOrdRes) {
    while ($rRow = mysqli_fetch_assoc($rOrdRes)) {
        $recentOrders[] = $rRow;
    }
}

// 6. Last 7 Days Revenue & Order Value Trend (Real DB Data)
$dailyTrend = [];
for ($i = 6; $i >= 0; $i--) {
    $dateKey = date('Y-m-d', strtotime("-$i days"));
    $dailyTrend[$dateKey] = [
        'label'     => date('d M', strtotime($dateKey)),
        'collected' => 0.0,
        'total'     => 0.0
    ];
}

$hasTrendOrders = false;
$trendRes = mysqli_query($conn, "SELECT DATE(InsertedDateTime) AS ord_date, SUM(CASE WHEN LOWER(PaymentStatus) = 'completed' THEN TotalPrice ELSE COALESCE(PaidAmount, 0) END) AS collected_sum, SUM(TotalPrice) AS total_sum FROM tblorders WHERE InsertedDateTime >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(InsertedDateTime)");
if ($trendRes) {
    while ($tRow = mysqli_fetch_assoc($trendRes)) {
        $dKey = (string)($tRow['ord_date'] ?? '');
        if (isset($dailyTrend[$dKey])) {
            $dailyTrend[$dKey]['collected'] = (float)($tRow['collected_sum'] ?? 0);
            $dailyTrend[$dKey]['total']     = (float)($tRow['total_sum'] ?? 0);
            if ($dailyTrend[$dKey]['total'] > 0 || $dailyTrend[$dKey]['collected'] > 0) {
                $hasTrendOrders = true;
            }
        }
    }
}

$chartLabels    = array_column($dailyTrend, 'label');
$chartCollected = array_column($dailyTrend, 'collected');
$chartTotal     = array_column($dailyTrend, 'total');
?>

<!-- 1. Dashboard Overview Top Header -->
<div class="dash-overview-header">
    <h2 class="dash-overview-title">Dashboard Overview</h2>
</div>

<!-- 2. Top Metric Stat Cards (4-column row) -->
<div class="row g-3 mb-3">
    <!-- Stat 1: Total Revenue -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dash-stat-card">
            <div class="dash-stat-label">Collected Revenue</div>
            <div class="dash-stat-value"><?php echo $total_revenue_display; ?></div>
        </div>
    </div>

    <!-- Stat 2: Customers -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dash-stat-card">
            <div class="dash-stat-label">Customers</div>
            <div class="dash-stat-value"><?php echo $signups_display; ?></div>
        </div>
    </div>

    <!-- Stat 3: Orders -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dash-stat-card">
            <div class="dash-stat-label">Orders</div>
            <div class="dash-stat-value"><?php echo $orders_display; ?></div>
        </div>
    </div>

    <!-- Stat 4: Active Products -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dash-stat-card">
            <div class="dash-stat-label">Active Products</div>
            <div class="dash-stat-value"><?php echo $products_display; ?></div>
        </div>
    </div>
</div>

<!-- 3. Middle Row: Revenue Trend Chart (Left 8 cols) & Recent Orders (Right 4 cols) -->
<div class="row g-3 mb-3">
    <!-- Main Chart Card -->
    <div class="col-12 col-lg-8">
        <div class="dash-panel-card">
            <div class="dash-panel-header">
                <h3 class="dash-panel-title">Last 7 Days Revenue (₹)</h3>
                <span class="small text-muted fw-semibold">
                    <?php echo $hasTrendOrders ? 'Live order totals' : 'No orders recorded in the last 7 days'; ?>
                </span>
            </div>
            <div class="position-relative" style="height: 250px; width: 100%;">
                <canvas id="mainAreaChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Orders Card -->
    <div class="col-12 col-lg-4">
        <div class="dash-panel-card">
            <div class="dash-panel-header">
                <h3 class="dash-panel-title">Recent Orders</h3>
                <a href="ManageOrders.php" class="small text-decoration-none fw-semibold" style="color: var(--admin-primary);">View All</a>
            </div>
            <div class="recent-sales-list">
                <?php if (!empty($recentOrders)): ?>
                    <?php
                    $dispCount = 0;
                    foreach ($recentOrders as $ro):
                        if ($dispCount >= 4) break;
                        $dispCount++;
                        $rName  = !empty($ro['name']) ? $ro['name'] : 'Customer';
                        $rDate  = !empty($ro['placed_on']) ? $ro['placed_on'] : '';
                        $rPrice = '₹' . number_format((float)($ro['total_price'] ?? 0), 2);
                    ?>
                        <div class="recent-sale-item">
                            <div class="recent-sale-user">
                                <div class="recent-sale-avatar">
                                    <i class="far fa-user"></i>
                                </div>
                                <div>
                                    <div class="recent-sale-name"><?php echo htmlspecialchars($rName); ?></div>
                                    <div class="recent-sale-date"><?php echo htmlspecialchars($rDate); ?></div>
                                </div>
                            </div>
                            <div class="recent-sale-price"><?php echo htmlspecialchars($rPrice); ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-5 small">
                        No orders placed yet.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- 4. Bottom Row: Recent Order Activity (Full width) -->
<div class="row g-3 mb-3">
    <!-- Recent Activity Card -->
    <div class="col-12">
        <div class="dash-panel-card">
            <div class="dash-panel-header">
                <h3 class="dash-panel-title">Recent Order Activity</h3>
            </div>

            <div class="table-responsive">
                <table class="activity-table">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Order Status</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentOrders)): ?>
                            <?php
                            $actCount = 0;
                            foreach ($recentOrders as $ro):
                                if ($actCount >= 4) break;
                                $actCount++;
                                $cName   = !empty($ro['name']) ? $ro['name'] : 'Customer';
                                $cItems  = !empty($ro['total_products']) ? $ro['total_products'] : '-';
                                $cStatus = !empty($ro['order_status']) ? $ro['order_status'] : 'Pending';
                                $cDate   = !empty($ro['placed_on']) ? $ro['placed_on'] : '';
                                $cPrice  = '₹' . number_format((float)($ro['total_price'] ?? 0), 2);
                            ?>
                                <tr>
                                    <td>
                                        <div class="activity-user-cell">
                                            <div class="activity-user-icon"><i class="far fa-user"></i></div>
                                            <span><?php echo htmlspecialchars($cName); ?></span>
                                        </div>
                                    </td>
                                    <td class="text-truncate" style="max-width: 220px;" title="<?php echo htmlspecialchars($cItems); ?>"><?php echo htmlspecialchars($cItems); ?></td>
                                    <td class="text-muted"><?php echo htmlspecialchars($cStatus . ($cDate ? ' • ' . $cDate : '')); ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($cPrice); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No order activity recorded yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Interactive Chart.js Initialization (Live DB Data Only) -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Main Area / Line Chart (Last 7 Days Real DB Data)
    const mainCtx = document.getElementById('mainAreaChart');
    if (mainCtx) {
        const ctx = mainCtx.getContext('2d');

        const primaryGradient = ctx.createLinearGradient(0, 0, 0, 240);
        primaryGradient.addColorStop(0, 'rgba(184, 109, 41, 0.24)');
        primaryGradient.addColorStop(1, 'rgba(184, 109, 41, 0.00)');

        const secondaryGradient = ctx.createLinearGradient(0, 0, 0, 240);
        secondaryGradient.addColorStop(0, 'rgba(217, 119, 6, 0.18)');
        secondaryGradient.addColorStop(1, 'rgba(217, 119, 6, 0.00)');

        new Chart(mainCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [
                    {
                        label: 'Collected Revenue (₹)',
                        data: <?php echo json_encode($chartCollected); ?>,
                        borderColor: '#b86d29',
                        borderWidth: 2.5,
                        backgroundColor: primaryGradient,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#b86d29',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2
                    },
                    {
                        label: 'Order Total (₹)',
                        data: <?php echo json_encode($chartTotal); ?>,
                        borderColor: '#f59e0b',
                        borderWidth: 2,
                        backgroundColor: secondaryGradient,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 2,
                        pointHoverRadius: 4,
                        pointBackgroundColor: '#f59e0b'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: { boxWidth: 10, font: { size: 11, family: 'Inter' } }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleFont: { size: 12, family: 'Inter' },
                        bodyFont: { size: 12, family: 'Inter' },
                        padding: 10,
                        cornerRadius: 8
                    }
                },
                scales: {
                    x: {
                        grid: { display: false, drawBorder: false },
                        ticks: { color: '#94a3b8', font: { size: 11, family: 'Inter' } }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { color: '#94a3b8', font: { size: 11, family: 'Inter' } },
                        grid: { color: '#f1f5f9', drawBorder: false }
                    }
                }
            }
        });
    }
});
</script>

<?php include_once("Footer.php"); ?>
