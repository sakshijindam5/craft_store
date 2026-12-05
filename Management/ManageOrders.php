<?php
$pageTitle = "Manage Orders";
include_once("Header.php");

// Fetch products for walk-in order selection
$productsRes = mysqli_query($conn, "SELECT ProductId AS id, Name AS name, Price AS price, ImagePath AS image FROM tblproducts WHERE Status = 'Active' ORDER BY Name ASC");
$productList = [];
if ($productsRes) {
    while ($pRow = mysqli_fetch_assoc($productsRes)) {
        $productList[] = $pRow;
    }
}

// Fetch orders with split payment fields & order fulfillment status
$ordersRes = mysqli_query($conn, "SELECT OrderId AS id, OrderUId, UserUId AS user_id, Name AS name, Number AS number, Email AS email, Method AS method, PaymentType AS payment_type, Address AS address, TotalProducts AS total_products, TotalPrice AS total_price, PaidAmount AS paid_amount, RemainingAmount AS remaining_amount, PlacedOn AS placed_on, PaymentStatus AS payment_status, COALESCE(OrderStatus, 'Pending') AS order_status FROM tblorders ORDER BY OrderId DESC");

$ordersList = [];
if ($ordersRes) {
    while ($row = mysqli_fetch_assoc($ordersRes)) {
        $ordersList[] = $row;
    }
}
?>

<!-- Orders Table Card -->
<div class="admin-card">
    <div class="card-header flex-wrap gap-2">
        <span><i class="fas fa-list-alt me-1"></i> All Customer Orders & Payments</span>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge-custom badge-category"><?php echo count($ordersList); ?> Records</span>
            <span data-bs-toggle="tooltip" data-bs-placement="top" title="Create Walk-in / Shop Order">
                <button type="button" class="btn-admin-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createOrderModal" onclick="resetOrderForm()">
                    <i class="fas fa-plus-circle"></i> Add Walk-in / Shop Order
                </button>
            </span>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="ordersTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th class="ps-3" style="width: 110px;">Order Date</th>
                        <th>Customer Info</th>
                        <th>Items & Delivery Address</th>
                        <th>Financials (Total / Paid / Due)</th>
                        <th>Payment Settlement</th>
                        <th>Order Status</th>
                        <th class="text-end pe-3" style="min-width: 110px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($ordersList)): ?>
                        <?php foreach ($ordersList as $ord): 
                            $order_id       = (int)($ord['id'] ?? 0);
                            $order_ref      = (string)($ord['OrderUId'] ?? ('ord-' . $order_id));
                            $order_name     = (string)($ord['name'] ?? '');
                            $order_number   = (string)($ord['number'] ?? '');
                            $order_email    = (string)($ord['email'] ?? '');
                            $order_products = (string)($ord['total_products'] ?? '');
                            $order_address  = (string)($ord['address'] ?? '');
                            $order_total    = (float)($ord['total_price'] ?? 0);
                            $order_status   = strtolower((string)($ord['payment_status'] ?? 'pending'));
                            $fulfillment    = trim((string)($ord['order_status'] ?? 'Pending'));
                            if (!in_array($fulfillment, ['Pending', 'Confirmed', 'Crafting', 'Shipped', 'Delivered', 'Cancelled'], true)) {
                                $fulfillment = 'Pending';
                            }
                            $order_paid     = isset($ord['paid_amount']) ? (float)$ord['paid_amount'] : ($order_status === 'completed' ? $order_total : round($order_total / 2, 2));
                            $order_rem      = isset($ord['remaining_amount']) ? (float)$ord['remaining_amount'] : max(0, $order_total - $order_paid);
                            $order_date     = (string)($ord['placed_on'] ?? '');
                            $order_plan     = (string)($ord['payment_type'] ?? ($order_rem > 0 ? 'Half Payment' : 'Full Payment'));
                        ?>
                            <tr id="order-row-<?php echo $order_id; ?>">
                                <td class="ps-3" data-order="<?php echo $order_id; ?>">
                                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($order_date); ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($order_name); ?></div>
                                    <div class="small text-muted"><i class="fas fa-phone small me-1"></i><?php echo htmlspecialchars($order_number); ?></div>
                                    <?php if (!empty($order_email)): ?>
                                        <div class="small text-muted text-truncate" style="max-width: 160px;"><i class="fas fa-envelope small me-1"></i><?php echo htmlspecialchars($order_email); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="max-width: 240px;">
                                    <div class="fw-semibold small text-truncate" title="<?php echo htmlspecialchars($order_products); ?>" style="color: var(--admin-dark);">
                                        <?php echo htmlspecialchars($order_products); ?>
                                    </div>
                                    <div class="text-muted small text-truncate" style="font-size: 0.78rem;" title="<?php echo htmlspecialchars($order_address); ?>">
                                        <i class="fas fa-map-marker-alt text-danger me-1"></i><?php echo htmlspecialchars($order_address); ?>
                                    </div>
                                </td>
                                <td>
                                    <div><strong style="color: var(--admin-dark);">Total: ₹<?php echo number_format($order_total, 2); ?></strong></div>
                                    <div class="small text-success"><i class="fas fa-check-circle me-1"></i>Paid: ₹<?php echo number_format($order_paid, 2); ?></div>
                                    <?php if ($order_rem > 0): ?>
                                        <div class="small text-danger fw-bold"><i class="fas fa-exclamation-circle me-1"></i>Due: ₹<?php echo number_format($order_rem, 2); ?></div>
                                    <?php else: ?>
                                        <div class="small text-muted"><i class="fas fa-shield-alt me-1"></i>Balance: ₹0.00</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="mb-1">
                                        <span class="badge-custom <?php echo ($order_rem > 0) ? 'badge-warning' : 'badge-category'; ?>">
                                            <?php echo htmlspecialchars($order_plan); ?>
                                        </span>
                                    </div>
                                    <select class="form-select form-select-sm fw-bold status-select" onchange="updatePaymentStatus(<?php echo $order_id; ?>, this.value)">
                                        <option value="half_paid" <?php if ($order_status === 'half_paid') echo 'selected'; ?>>50% Advance</option>
                                        <option value="completed" <?php if ($order_status === 'completed') echo 'selected'; ?>>Full Paid</option>
                                        <option value="pending" <?php if ($order_status === 'pending') echo 'selected'; ?>>Unpaid</option>
                                    </select>
                                </td>
                                <td>
                                    <select class="form-select form-select-sm fw-bold order-status-select" onchange="updateOrderStatus(<?php echo $order_id; ?>, this.value)">
                                        <option value="Pending" <?php if ($fulfillment === 'Pending') echo 'selected'; ?>>Pending Review</option>
                                        <option value="Confirmed" <?php if ($fulfillment === 'Confirmed') echo 'selected'; ?>>Confirmed</option>
                                        <option value="Crafting" <?php if ($fulfillment === 'Crafting') echo 'selected'; ?>>In Production</option>
                                        <option value="Shipped" <?php if ($fulfillment === 'Shipped') echo 'selected'; ?>>Dispatched / Ready</option>
                                        <option value="Delivered" <?php if ($fulfillment === 'Delivered') echo 'selected'; ?>>Delivered</option>
                                        <option value="Cancelled" <?php if ($fulfillment === 'Cancelled') echo 'selected'; ?>>Cancelled</option>
                                    </select>
                                </td>
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex gap-1">
                                        <a href="../receipt.php?ref=<?php echo urlencode($order_ref); ?>&from=admin" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2" data-bs-toggle="tooltip" data-bs-placement="top" title="Generate Receipt">
                                            <i class="fas fa-receipt"></i>
                                        </a>
                                        <?php if ($order_rem > 0): ?>
                                            <button class="btn btn-sm btn-outline-success py-1 px-2" onclick="markFullPaid(<?php echo $order_id; ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="Mark Remaining ₹<?php echo number_format($order_rem, 2); ?> as Paid">
                                                <i class="fas fa-check-double"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-outline-danger py-1 px-2" onclick="deleteOrder(<?php echo $order_id; ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete Order">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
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

<!-- Modal: Create Walk-in / In-Store Order -->
<div class="modal fade" id="createOrderModal" tabindex="-1" aria-labelledby="createOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="createOrderModalLabel">
                    <i class="fas fa-store me-2"></i> Create Walk-in / Shop Order
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="createWalkinOrderForm">
                <div class="modal-body p-4">
                    <!-- Step 1: Customer Details -->
                    <h6 class="fw-bold text-uppercase small" style="color: var(--admin-primary); letter-spacing: 0.5px;">
                        <i class="fas fa-user me-1"></i> 1. Customer Information
                    </h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Customer Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Phone / WhatsApp Number <span class="text-danger">*</span></label>
                            <input type="tel" name="number" class="form-control" pattern="[0-9]{10}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Email Address (Optional)</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Delivery / Pickup Location <span class="text-danger">*</span></label>
                            <input type="text" name="address" class="form-control" value="Store Walk-in / Pickup" required>
                        </div>
                    </div>

                    <!-- Step 2: Select Items -->
                    <h6 class="fw-bold text-uppercase small" style="color: var(--admin-primary); letter-spacing: 0.5px;">
                        <i class="fas fa-boxes me-1"></i> 2. Select Products to Add
                    </h6>
                    <div class="p-3 mb-3" style="background: #fafaf9; border-radius: 10px; border: 1px dashed var(--admin-border);">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">Choose Product</label>
                                <select id="productSelect" class="form-select">
                                    <option value="">-- Choose a product from catalog --</option>
                                    <?php foreach ($productList as $prod): ?>
                                        <option value="<?php echo (int)$prod['id']; ?>" data-name="<?php echo htmlspecialchars($prod['name'], ENT_QUOTES); ?>" data-price="<?php echo (float)$prod['price']; ?>">
                                            <?php echo htmlspecialchars($prod['name']); ?> (₹<?php echo number_format((float)$prod['price'], 2); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Quantity</label>
                                <input type="number" id="productQty" class="form-control" value="1" min="1" max="100">
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-primary w-100" onclick="addItemToOrder()">
                                    <i class="fas fa-plus"></i> Add
                                </button>
                            </div>
                        </div>

                        <!-- Selected Items Table -->
                        <div class="table-responsive mt-3" id="orderItemsTableWrapper" style="display: none;">
                            <table class="table table-sm table-bordered bg-white mb-0" id="orderItemsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th style="width: 90px;">Price</th>
                                        <th style="width: 80px;">Qty</th>
                                        <th style="width: 100px;">Total</th>
                                        <th style="width: 40px;"></th>
                                    </tr>
                                </thead>
                                <tbody id="orderItemsTbody">
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Step 3: Payment & Settlement -->
                    <h6 class="fw-bold text-uppercase small" style="color: var(--admin-primary); letter-spacing: 0.5px;">
                        <i class="fas fa-credit-card me-1"></i> 3. Payment & Settlement
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Payment Mode <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-select" required>
                                <option value="Cash at Shop">💵 Cash at Shop</option>
                                <option value="Shop UPI QR">📱 Shop UPI QR (GPay / PhonePe / Paytm)</option>
                                <option value="Card Swipe">💳 Card Swipe / POS</option>
                                <option value="Bank Transfer">🏦 Bank Transfer</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Payment Plan <span class="text-danger">*</span></label>
                            <select name="payment_type" id="modalPaymentType" class="form-select" onchange="onPaymentPlanChange()">
                                <option value="Full Payment">100% Full Payment (Received)</option>
                                <option value="Half Payment (50% Advance)">50% Advance Payment (Half Paid)</option>
                                <option value="Custom Amount">Custom Partial / Unpaid</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Order Stage <span class="text-danger">*</span></label>
                            <select name="order_status" id="modalOrderStatus" class="form-select" required>
                                <option value="Confirmed">Confirmed</option>
                                <option value="Crafting">In Production</option>
                                <option value="Shipped">Dispatched / Ready</option>
                                <option value="Delivered">Delivered</option>
                                <option value="Pending">Pending Review</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Total Order Price (₹)</label>
                            <input type="number" step="0.01" name="total_price" id="modalTotalPrice" class="form-control fw-bold" readonly value="0.00" style="background: #f3f4f6;">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Amount Paid Now (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="paid_amount" id="modalPaidAmount" class="form-control fw-bold text-success" value="0.00" oninput="calculateBalance()">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Remaining Balance Due (₹)</label>
                            <input type="number" step="0.01" name="remaining_amount" id="modalRemainingAmount" class="form-control fw-bold text-danger" readonly value="0.00" style="background: #f3f4f6;">
                        </div>
                    </div>

                    <input type="hidden" name="items_summary" id="modalItemsSummary" value="">
                    <input type="hidden" name="flag" value="create_order">
                </div>
                <div class="modal-footer bg-light p-3" style="border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-admin-primary px-4" id="btnSubmitOrder">
                        <i class="fas fa-check-circle me-1"></i> Save Walk-in Order
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("Footer.php"); ?>

<script>
let orderCart = [];

function resetOrderForm() {
    orderCart = [];
    document.getElementById('createWalkinOrderForm').reset();
    $('#productSelect').val('').trigger('change');
    $('select[name="payment_method"]').val('Cash at Shop').trigger('change');
    $('#modalPaymentType').val('Full Payment').trigger('change');
    $('#modalOrderStatus').val('Confirmed').trigger('change');
    renderOrderItems();
}

function addItemToOrder() {
    const sel = document.getElementById('productSelect');
    const prodId = sel.value;
    if (!prodId) {
        alertify.warning('Please select a product from the list.');
        return;
    }
    const selectedOption = sel.options[sel.selectedIndex];
    const prodName = selectedOption.getAttribute('data-name');
    const prodPrice = parseFloat(selectedOption.getAttribute('data-price') || 0);
    const qty = parseInt(document.getElementById('productQty').value || 1, 10);

    // Check if already in order
    const existing = orderCart.find(i => i.id == prodId);
    if (existing) {
        existing.qty += qty;
    } else {
        orderCart.push({ id: prodId, name: prodName, price: prodPrice, qty: qty });
    }

    // Reset picker
    $('#productSelect').val('').trigger('change');
    document.getElementById('productQty').value = 1;
    renderOrderItems();
}

function removeItemFromOrder(index) {
    orderCart.splice(index, 1);
    renderOrderItems();
}

function renderOrderItems() {
    const tbody = document.getElementById('orderItemsTbody');
    const wrapper = document.getElementById('orderItemsTableWrapper');
    tbody.innerHTML = '';

    if (orderCart.length === 0) {
        wrapper.style.display = 'none';
        document.getElementById('modalTotalPrice').value = '0.00';
        document.getElementById('modalPaidAmount').value = '0.00';
        document.getElementById('modalRemainingAmount').value = '0.00';
        document.getElementById('modalItemsSummary').value = '';
        return;
    }

    wrapper.style.display = 'block';
    let grandTotal = 0;
    const summaryList = [];

    orderCart.forEach((item, idx) => {
        const itemTotal = item.price * item.qty;
        grandTotal += itemTotal;
        summaryList.push(`${item.name} (${item.qty})`);

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><strong>${item.name}</strong></td>
            <td>₹${item.price.toFixed(2)}</td>
            <td>${item.qty}</td>
            <td class="fw-bold">₹${itemTotal.toFixed(2)}</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" onclick="removeItemFromOrder(${idx})" data-bs-toggle="tooltip" data-bs-placement="top" title="Remove Item">
                    <i class="fas fa-times"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    document.getElementById('modalTotalPrice').value = grandTotal.toFixed(2);
    document.getElementById('modalItemsSummary').value = summaryList.join(', ');
    onPaymentPlanChange();
}

function onPaymentPlanChange() {
    const plan = document.getElementById('modalPaymentType').value;
    const total = parseFloat(document.getElementById('modalTotalPrice').value || 0);
    const paidInput = document.getElementById('modalPaidAmount');

    if (plan === 'Full Payment') {
        paidInput.value = total.toFixed(2);
    } else if (plan === 'Half Payment (50% Advance)') {
        paidInput.value = (total / 2).toFixed(2);
    }
    calculateBalance();
}

function calculateBalance() {
    const total = parseFloat(document.getElementById('modalTotalPrice').value || 0);
    let paid = parseFloat(document.getElementById('modalPaidAmount').value || 0);
    if (paid > total) {
        paid = total;
        document.getElementById('modalPaidAmount').value = total.toFixed(2);
    }
    const remain = Math.max(0, total - paid);
    document.getElementById('modalRemainingAmount').value = remain.toFixed(2);
}

function initStatusSelect2() {
    $('.status-select, .order-status-select').each(function() {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2({
                theme: 'bootstrap-5',
                minimumResultsForSearch: Infinity,
                width: '165px'
            });
        }
    });
}

$(document).ready(function() {
    $('#productSelect, select[name="payment_method"], #modalPaymentType, #modalOrderStatus').select2({
        theme: 'bootstrap-5',
        dropdownParent: $('#createOrderModal'),
        width: '100%'
    });

    var ordersTable = $('#ordersTable').DataTable({
        pageLength: 10,
        order: [[0, 'desc']],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search orders...",
            lengthMenu: "Show _MENU_ entries"
        },
        columnDefs: [
            { orderable: false, targets: [2, 6] }
        ]
    });

    initStatusSelect2();
    ordersTable.on('draw.dt', function() {
        initStatusSelect2();
    });

    $('#createWalkinOrderForm').on('submit', function(e) {
        e.preventDefault();
        if (orderCart.length === 0) {
            alertify.error('Please add at least one product to the order.');
            return;
        }

        const formData = $(this).serialize();
        $('#btnSubmitOrder').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

        $.ajax({
            url: 'OrderOperations.php',
            type: 'POST',
            data: formData,
            success: function(res) {
                $('#btnSubmitOrder').prop('disabled', false).html('<i class="fas fa-check-circle me-1"></i> Save Walk-in Order');
                if (res.status === 'success') {
                    alertify.success(res.message);
                    $('#createOrderModal').modal('hide');
                    setTimeout(function() { window.location.reload(); }, 600);
                } else {
                    alertify.error(res.message);
                }
            },
            error: function() {
                $('#btnSubmitOrder').prop('disabled', false).html('<i class="fas fa-check-circle me-1"></i> Save Walk-in Order');
                alertify.error('An error occurred while saving the walk-in order.');
            }
        });
    });
});

function updatePaymentStatus(orderId, status) {
    $.ajax({
        url: 'OrderOperations.php',
        type: 'POST',
        data: { flag: 'update_status', order_id: orderId, payment_status: status },
        success: function(res) {
            if (res.status === 'success') {
                alertify.success('Payment status updated');
                setTimeout(function() { window.location.reload(); }, 800);
            } else {
                alertify.error(res.message);
            }
        },
        error: function() {
            alertify.error('An error occurred while updating payment status.');
        }
    });
}

function updateOrderStatus(orderId, orderStatus) {
    $.ajax({
        url: 'OrderOperations.php',
        type: 'POST',
        data: { flag: 'update_order_status', order_id: orderId, order_status: orderStatus },
        success: function(res) {
            if (res.status === 'success') {
                alertify.success(res.message || 'Order status updated');
                setTimeout(function() { window.location.reload(); }, 700);
            } else {
                alertify.error(res.message);
            }
        },
        error: function() {
            alertify.error('An error occurred while updating order status.');
        }
    });
}

function markFullPaid(orderId) {
    alertify.confirm('Mark Full Payment', 'Did the customer pay the remaining balance? Mark this order as fully completed?',
        function() {
            $.ajax({
                url: 'OrderOperations.php',
                type: 'POST',
                data: { flag: 'mark_full_paid', order_id: orderId },
                success: function(res) {
                    if (res.status === 'success') {
                        alertify.success('Full payment recorded successfully!');
                        setTimeout(function() { window.location.reload(); }, 600);
                    } else {
                        alertify.error(res.message);
                    }
                },
                error: function() {
                    alertify.error('An error occurred while marking order as paid.');
                }
            });
        },
        function() {
            // Cancelled
        }
    ).set('labels', {ok:'Yes, Mark Paid', cancel:'Cancel'});
}

function deleteOrder(orderId) {
    alertify.confirm('Delete Order', 'Are you sure you want to permanently delete this order?',
        function() {
            $.ajax({
                url: 'OrderOperations.php',
                type: 'POST',
                data: { flag: 'delete', order_id: orderId },
                success: function(res) {
                    if (res.status === 'success') {
                        alertify.success('Order deleted successfully');
                        setTimeout(function() { window.location.reload(); }, 400);
                    } else {
                        alertify.error(res.message);
                    }
                },
                error: function() {
                    alertify.error('An error occurred while deleting the order.');
                }
            });
        },
        function() {
            // Cancelled
        }
    ).set('labels', {ok:'Delete', cancel:'Cancel'});
}
</script>
