<?php
$pageTitle = "Customer Reports";
include_once("Header.php");

// Fetch customers (non-admin users)
$customersQuery = mysqli_query($conn, "SELECT UserId AS id, UserUId AS user_uid, Username AS name, FirstName AS first_name, LastName AS last_name, Email AS email, InsertedDateTime AS registered_on FROM tblusers WHERE LOWER(UserType) != 'admin' ORDER BY UserId DESC");

$customerList = [];

if ($customersQuery) {
    while ($c = mysqli_fetch_assoc($customersQuery)) {
        $cId = (int)$c['id'];
        $cUId = (string)($c['user_uid'] ?? ('usr-' . $cId));

        // Fetch aggregate orders info for this customer
        $ordAgg = mysqli_query($conn, "SELECT COUNT(*) AS total_orders, 
                                              COALESCE(SUM(TotalPrice), 0) AS total_spent, 
                                              COALESCE(SUM(CASE
                                                  WHEN LOWER(PaymentStatus) = 'completed' THEN TotalPrice
                                                  WHEN LOWER(PaymentStatus) = 'pending' THEN COALESCE(NULLIF(PaidAmount, TotalPrice), 0)
                                                  ELSE COALESCE(PaidAmount, ROUND(TotalPrice / 2, 2))
                                              END), 0) AS total_paid,
                                              COALESCE(SUM(CASE
                                                  WHEN LOWER(PaymentStatus) = 'completed' THEN 0
                                                  WHEN LOWER(PaymentStatus) = 'pending' THEN GREATEST(0, TotalPrice - COALESCE(NULLIF(PaidAmount, TotalPrice), 0))
                                                  ELSE GREATEST(0, COALESCE(RemainingAmount, TotalPrice - COALESCE(PaidAmount, ROUND(TotalPrice / 2, 2))))
                                              END), 0) AS total_due,
                                              MAX(Number) AS contact_phone
                                       FROM tblorders 
                                       WHERE UserUId = '$cId' OR UserUId = '$cUId' OR UserUId = 'usr-$cId'");
        
        $ordersCount = 0;
        $totalSpent = 0;
        $totalPaid = 0;
        $totalDue = 0;
        $phone = '';

        if ($ordAgg && ($aggRow = mysqli_fetch_assoc($ordAgg))) {
            $ordersCount = (int)($aggRow['total_orders'] ?? 0);
            $totalSpent  = (float)($aggRow['total_spent'] ?? 0);
            $totalPaid   = (float)($aggRow['total_paid'] ?? 0);
            $totalDue    = max((float)($aggRow['total_due'] ?? 0), max(0, $totalSpent - $totalPaid));
            $phone       = (string)($aggRow['contact_phone'] ?? '');
        }

        $fullName = trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''));
        if (empty($fullName)) $fullName = (string)($c['name'] ?? 'Customer');

        $customerList[] = [
            'id' => $cId,
            'user_uid' => $cUId,
            'username' => (string)($c['name'] ?? ''),
            'full_name' => $fullName,
            'email' => (string)($c['email'] ?? ''),
            'phone' => $phone,
            'registered_on' => (string)($c['registered_on'] ?? ''),
            'orders_count' => $ordersCount,
            'total_spent' => $totalSpent,
            'total_paid' => $totalPaid,
            'total_due' => $totalDue
        ];
    }
}
?>

<style>
@media print {
    .admin-sidebar, .admin-header, .btn-no-print, .dataTables_length, .dataTables_filter, .dataTables_info, .dataTables_paginate, .action-col {
        display: none !important;
    }
    .admin-main {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    .admin-card {
        box-shadow: none !important;
        border: 1px solid #ccc !important;
    }
}
</style>

<!-- Customer Report Table Card -->
<div class="admin-card">
    <div class="card-header flex-wrap gap-2">
        <span><i class="fas fa-address-book me-1"></i> Registered Customer Directory & Financial Summary</span>
        <div class="d-flex align-items-center gap-2 flex-wrap btn-no-print">
            <span class="badge-custom badge-category"><?php echo count($customerList); ?> Customers</span>
            <button type="button" class="btn btn-outline-primary btn-sm" onclick="exportCustomerCSV()" data-bs-toggle="tooltip" data-bs-placement="top" title="Export Customer Report as CSV">
                <i class="fas fa-file-csv me-1"></i> Export CSV
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()" data-bs-toggle="tooltip" data-bs-placement="top" title="Print Customer Report">
                <i class="fas fa-print me-1"></i> Print
            </button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="customerReportTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th class="ps-3">Customer Name</th>
                        <th>Contact Email & Phone</th>
                        <th class="text-center">Orders</th>
                        <th>Total Spent</th>
                        <th>Paid Amount</th>
                        <th>Payment Status</th>
                        <th>Joined Date</th>
                        <th class="text-end pe-3 action-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($customerList)): ?>
                        <?php foreach ($customerList as $cust): 
                            $c_id      = (int)$cust['id'];
                            $c_uid     = (string)$cust['user_uid'];
                            $c_name    = (string)$cust['full_name'];
                            $c_uname   = (string)$cust['username'];
                            $c_email   = (string)$cust['email'];
                            $c_phone   = (string)$cust['phone'];
                            $c_orders  = (int)$cust['orders_count'];
                            $c_spent   = (float)$cust['total_spent'];
                            $c_paid    = (float)$cust['total_paid'];
                            $c_due     = (float)$cust['total_due'];
                            $c_joined  = !empty($cust['registered_on']) ? date('d M Y', strtotime($cust['registered_on'])) : 'N/A';
                        ?>
                            <tr class="cust-row">
                                <td class="ps-3">
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($c_name); ?></div>
                                </td>
                                <td>
                                    <div class="text-muted small"><i class="fas fa-envelope small me-1"></i><?php echo htmlspecialchars($c_email); ?></div>
                                    <?php if (!empty($c_phone)): ?>
                                        <div class="small fw-semibold text-dark"><i class="fas fa-phone small me-1 text-muted"></i><?php echo htmlspecialchars($c_phone); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?php echo ($c_orders > 0) ? 'bg-primary' : 'bg-light text-muted border'; ?> px-2 py-1">
                                        <?php echo $c_orders; ?> <?php echo ($c_orders === 1) ? 'Order' : 'Orders'; ?>
                                    </span>
                                </td>
                                <td>
                                    <strong style="color: var(--admin-dark);">₹<?php echo number_format($c_spent, 2); ?></strong>
                                </td>
                                <td>
                                    <span class="text-success fw-semibold">₹<?php echo number_format($c_paid, 2); ?></span>
                                </td>
                                <td>
                                    <?php if ($c_orders === 0): ?>
                                        <span class="text-muted small">—</span>
                                    <?php elseif ($c_due > 0 || $c_paid < $c_spent): ?>
                                        <span class="badge bg-danger px-2 py-1">₹<?php echo number_format(max($c_due, $c_spent - $c_paid), 2); ?> Due</span>
                                    <?php else: ?>
                                        <span class="text-success small fw-semibold"><i class="fas fa-check-circle me-1"></i>Settled</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="small text-muted"><?php echo htmlspecialchars($c_joined); ?></span>
                                </td>
                                <td class="text-end pe-3 action-col">
                                    <div class="d-inline-flex gap-1">
                                        <?php if (!empty($c_phone)): ?>
                                            <a href="https://api.whatsapp.com/send?phone=91<?php echo preg_replace('/[^0-9]/', '', $c_phone); ?>&text=Hi%20<?php echo urlencode($c_name); ?>%21%20We%20are%20reaching%20out%20from%20Shruti%27s%20Craft%20Corner." target="_blank" class="btn btn-sm btn-outline-success py-1 px-2" data-bs-toggle="tooltip" data-bs-placement="top" title="Chat on WhatsApp">
                                                <i class="fab fa-whatsapp"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once("Footer.php"); ?>

<script>
$(document).ready(function() {
    $('#customerReportTable').DataTable({
        pageLength: 10,
        order: [[2, 'desc']],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search customer report...",
            lengthMenu: "Show _MENU_ entries"
        },
        columnDefs: [
            { orderable: false, targets: [7] }
        ]
    });
});

function exportCustomerCSV() {
    var csv = [];
    csv.push(['Customer Name', 'Contact Email & Phone', 'Orders Count', 'Total Spent (INR)', 'Paid Amount (INR)', 'Payment Status', 'Joined Date']);

    $('#customerReportTable tbody tr').each(function() {
        var row = [];
        $(this).find('td:not(.action-col)').each(function() {
            var text = $(this).text().replace(/(\r\n|\n|\r)/gm, ' ').replace(/\s+/g, ' ').trim();
            text = text.replace(/"/g, '""');
            row.push('"' + text + '"');
        });
        if (row.length > 0) {
            csv.push(row.join(','));
        }
    });

    var csvContent = "data:text/csv;charset=utf-8," + csv.join("\n");
    var encodedUri = encodeURI(csvContent);
    var link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "customer_report_" + new Date().toISOString().slice(0,10) + ".csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>
