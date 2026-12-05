<?php
include_once("db.php");
include_once("Encryption.php");

$cookieUid  = $_COOKIE["UserUId"] ?? '';
$cookieType = $_COOKIE["UserType"] ?? '';
$UserUId    = !empty($cookieUid) ? decryptString($cookieUid) : '';
$UserType   = !empty($cookieType) ? decryptString($cookieType) : '';

if (empty($UserUId) || strtolower($UserType) !== 'admin') {
    header("Location: Login.php");
    exit();
}

$Username  = !empty($_COOKIE["Username"]) ? decryptString($_COOKIE["Username"]) : 'admin';
$UserType  = 'Admin';
$FirstName = !empty($_COOKIE["FirstName"]) ? decryptString($_COOKIE["FirstName"]) : 'Admin';
$LastName  = !empty($_COOKIE["LastName"]) ? decryptString($_COOKIE["LastName"]) : '';

if (empty($FirstName)) $FirstName = 'Admin';

// Fetch settings if database is connected
$settings = [];
if (isset($conn) && $conn) {
    $settingsResult = mysqli_query($conn, "SELECT * FROM tblsettings WHERE Status = 'Active' LIMIT 1");
    if ($settingsResult) {
        $settings = mysqli_fetch_assoc($settingsResult) ?: [];
        mysqli_free_result($settingsResult);
    }
}

$storeName    = !empty($settings['SchoolName']) ? $settings['SchoolName'] : 'Shruti\'s Craft Corner';
$adminFavicon = !empty($settings['SchoolFavicon']) ? '../assets/images/' . $settings['SchoolFavicon'] : (!empty($settings['StoreFavicon']) ? '../assets/images/' . $settings['StoreFavicon'] : '../assets/images/favicon.png');
$adminLogo    = !empty($settings['SchoolLogo']) ? '../assets/images/' . $settings['SchoolLogo'] : $adminFavicon;
$displayName  = trim($FirstName . ' ' . $LastName);
if (empty($displayName)) {
    $displayName = !empty($Username) ? $Username : 'Admin';
}
$initials     = strtoupper(substr($FirstName, 0, 1) . (!empty($LastName) ? substr($LastName, 0, 1) : ''));
if (empty($initials)) $initials = 'A';

// 1. Live Badge Counts for Sidebar
$sideCategoriesCount = 0;
$sideProductsCount   = 0;
$sideOrdersCount     = 0;
$sideUsersCount      = 0;
if (isset($conn) && $conn) {
    $cCountRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tblcategories WHERE Status = 'Active'");
    if ($cCountRes && ($cRow = mysqli_fetch_assoc($cCountRes))) {
        $sideCategoriesCount = (int)($cRow['cnt'] ?? 0);
    }
    $pCountRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tblproducts WHERE Status = 'Active'");
    if ($pCountRes && ($pRow = mysqli_fetch_assoc($pCountRes))) {
        $sideProductsCount = (int)($pRow['cnt'] ?? 0);
    }
    $oCountRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tblorders");
    if ($oCountRes && ($oRow = mysqli_fetch_assoc($oCountRes))) {
        $sideOrdersCount = (int)($oRow['cnt'] ?? 0);
    }
    $uCountRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tblusers WHERE LOWER(UserType) = 'user'");
    if ($uCountRes && ($uRow = mysqli_fetch_assoc($uCountRes))) {
        $sideUsersCount = (int)($uRow['cnt'] ?? 0);
    }
}

// 2. Fetch Live Messages from tblcontactus (or fallback to tblmessages if not yet renamed)
$messagesList = [];
if (isset($conn) && $conn) {
    $msgRes = mysqli_query($conn, "SELECT MessageId, Name, Email, Number, Message, InsertedDateTime FROM tblcontactus ORDER BY MessageId DESC");
    if (!$msgRes) {
        $msgRes = mysqli_query($conn, "SELECT MessageId, Name, Email, Number, Message, InsertedDateTime FROM tblmessages ORDER BY MessageId DESC");
    }
    if ($msgRes) {
        while ($mRow = mysqli_fetch_assoc($msgRes)) {
            $messagesList[] = $mRow;
        }
    }
}
$unreadMsgCount = count($messagesList);

// 3. Fetch Live Recent Notifications (Orders + Recent Inquiries)
$notificationsList = [];
if (isset($conn) && $conn) {
    $notifOrdRes = mysqli_query($conn, "SELECT OrderId, Name, TotalProducts, TotalPrice, PaidAmount, RemainingAmount, PlacedOn, PaymentStatus FROM tblorders ORDER BY OrderId DESC LIMIT 4");
    if ($notifOrdRes) {
        while ($nRow = mysqli_fetch_assoc($notifOrdRes)) {
            $pStatus   = strtolower((string)($nRow['PaymentStatus'] ?? 'pending'));
            $totalAmt  = (float)($nRow['TotalPrice'] ?? 0);
            $paidAmt   = isset($nRow['PaidAmount']) ? (float)$nRow['PaidAmount'] : ($pStatus === 'completed' ? $totalAmt : round($totalAmt / 2, 2));
            $remAmt    = isset($nRow['RemainingAmount']) ? (float)$nRow['RemainingAmount'] : max(0, $totalAmt - $paidAmt);
            $custName  = !empty($nRow['Name']) ? $nRow['Name'] : 'Customer';

            if ($pStatus === 'completed') {
                $nTitle = 'Order Paid — ' . $custName;
                $nSub   = 'Full payment of ₹' . number_format($totalAmt, 2) . ' received';
                $nIcon  = 'fas fa-check-circle';
                $nBg    = '#ecfdf5';
                $nColor = '#10b981';
            } elseif ($pStatus === 'half_paid') {
                $nTitle = 'Half Payment — ' . $custName;
                $nSub   = '₹' . number_format($paidAmt, 2) . ' paid • ₹' . number_format($remAmt, 2) . ' due';
                $nIcon  = 'fas fa-clock';
                $nBg    = '#fffbeb';
                $nColor = '#d97706';
            } else {
                $nTitle = 'Pending Order — ' . $custName;
                $nSub   = 'Order total ₹' . number_format($totalAmt, 2) . ' awaiting payment';
                $nIcon  = 'fas fa-shopping-bag';
                $nBg    = '#fef2f2';
                $nColor = '#ef4444';
            }

            $notificationsList[] = [
                'type' => 'order',
                'title' => $nTitle,
                'subtitle' => htmlspecialchars($nSub),
                'time' => htmlspecialchars($nRow['PlacedOn'] ?? 'Recently'),
                'icon' => $nIcon,
                'icon_bg' => $nBg,
                'icon_color' => $nColor,
                'link' => 'ManageOrders.php'
            ];
        }
    }

    // Include latest 2 customer inquiries in Notifications as well
    foreach (array_slice($messagesList, 0, 2) as $m) {
        $mName = !empty($m['Name']) ? $m['Name'] : 'Customer';
        $mPreview = trim((string)($m['Message'] ?? ''));
        if (strlen($mPreview) > 45) {
            $mPreview = substr($mPreview, 0, 45) . '...';
        }
        $notificationsList[] = [
            'type' => 'inquiry',
            'title' => 'New Inquiry — ' . $mName,
            'subtitle' => htmlspecialchars($mPreview),
            'time' => !empty($m['InsertedDateTime']) ? date('d M Y, h:i A', strtotime($m['InsertedDateTime'])) : 'Recently',
            'icon' => 'fas fa-comment-dots',
            'icon_bg' => '#eff6ff',
            'icon_color' => '#2563eb',
            'link' => '#',
            'msg_name' => $m['Name'] ?? 'Customer',
            'msg_email' => $m['Email'] ?? '',
            'msg_phone' => $m['Number'] ?? '',
            'msg_text' => $m['Message'] ?? '',
            'msg_date' => !empty($m['InsertedDateTime']) ? date('d M Y, h:i A', strtotime($m['InsertedDateTime'])) : 'Recently'
        ];
    }
}
$unreadNotifCount = count($notificationsList);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : ''; ?>Craft Store Admin Panel</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars($adminFavicon); ?>">
    
    <!-- Google Fonts: Inter, Plus Jakarta Sans, Montserrat -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Montserrat:wght@600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
    <!-- AlertifyJS CSS & JS -->
    <link rel="stylesheet" href="../assets/vendor/alertify/alertify.min.css"/>
    <link rel="stylesheet" href="../assets/vendor/alertify/default.min.css"/>
    <script src="../assets/vendor/alertify/alertify.min.js"></script>
    <!-- DataTables Bootstrap 5 CSS -->
    <link rel="stylesheet" href="../assets/vendor/datatables/dataTables.bootstrap5.min.css"/>
    <link rel="stylesheet" href="../assets/vendor/datatables/responsive.bootstrap5.min.css"/>
    <!-- Select2 CSS & Bootstrap 5 Theme -->
    <link rel="stylesheet" href="../assets/vendor/select2/select2.min.css"/>
    <link rel="stylesheet" href="../assets/vendor/select2/select2-bootstrap-5-theme.min.css"/>
    <!-- Chart.js 4 -->
    <script src="../assets/vendor/chartjs/chart.umd.min.js"></script>
    <!-- Consolidated Admin Styles -->
    <link rel="stylesheet" href="../assets/css/admin.css?v=5">
</head>
<body>
    <!-- Preloader -->
    <div id="preloader">
       <div class="preloader-inner">
          <div class="preloader-spinner"></div>
       </div>
    </div>
    <script>
    (function(){
       function dismiss(){
          var p = document.getElementById('preloader');
          if(p){ p.classList.add('preloader-done'); setTimeout(function(){ if(p && p.parentNode) p.parentNode.removeChild(p); }, 300); }
       }
       if(document.readyState === 'complete'){ dismiss(); }
       else {
          window.addEventListener('load', dismiss);
          document.addEventListener('DOMContentLoaded', dismiss);
          setTimeout(dismiss, 800);
       }
    })();
    </script>

    <div class="admin-container">
        <!-- Sidebar Overlay (Mobile) -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- Sidebar -->
        <aside class="admin-sidebar" id="adminSidebar">
            <!-- Sidebar Header / Brand with Logo -->
            <div class="sidebar-header">
                <a href="index.php" class="sidebar-brand" title="Dashboard">
                    <div class="brand-logo-badge">
                        <img src="<?php echo htmlspecialchars($adminFavicon); ?>" alt="Logo" onerror="this.onerror=null; this.src='../assets/images/favicon.png';">
                    </div>
                    <div class="brand-user-meta">
                        <div class="brand-user-name"><?php echo htmlspecialchars($storeName); ?></div>
                        <div class="brand-status-indicator">
                            <span class="status-pulse-dot"></span>
                            <span>Admin Panel</span>
                        </div>
                    </div>
                </a>
                <button class="sidebar-close" id="sidebarClose" type="button" title="Close Sidebar">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Navigation Links with Rich Badges and Icons -->
            <nav class="sidebar-nav">
                <div class="sidebar-section-label">MAIN NAVIGATION</div>

                <a href="index.php" class="nav-link" data-nav="index.php">
                    <span class="nav-icon-wrap"><i class="fas fa-th-large"></i></span>
                    <span class="nav-label-text">Dashboard</span>
                </a>

                <a href="ManageCategories.php" class="nav-link" data-nav="ManageCategories.php">
                    <span class="nav-icon-wrap"><i class="fas fa-tags"></i></span>
                    <span class="nav-label-text">Categories</span>
                    <?php if ($sideCategoriesCount > 0): ?>
                        <span class="nav-pill-badge"><?php echo $sideCategoriesCount; ?></span>
                    <?php endif; ?>
                </a>

                <a href="AddProducts.php" class="nav-link" data-nav="AddProducts.php">
                    <span class="nav-icon-wrap"><i class="fas fa-box-open"></i></span>
                    <span class="nav-label-text">Products</span>
                    <?php if ($sideProductsCount > 0): ?>
                        <span class="nav-pill-badge"><?php echo $sideProductsCount; ?></span>
                    <?php endif; ?>
                </a>

                <a href="ManageOrders.php" class="nav-link" data-nav="ManageOrders.php">
                    <span class="nav-icon-wrap"><i class="fas fa-shopping-cart"></i></span>
                    <span class="nav-label-text">Orders</span>
                    <?php if ($sideOrdersCount > 0): ?>
                        <span class="nav-pill-badge active-orders"><?php echo $sideOrdersCount; ?></span>
                    <?php endif; ?>
                </a>

                <a href="ManageUsers.php" class="nav-link" data-nav="ManageUsers.php">
                    <span class="nav-icon-wrap"><i class="far fa-user"></i></span>
                    <span class="nav-label-text">Users</span>
                    <?php if ($sideUsersCount > 0): ?>
                        <span class="nav-pill-badge"><?php echo $sideUsersCount; ?></span>
                    <?php endif; ?>
                </a>

                <a href="CustomerReports.php" class="nav-link" data-nav="CustomerReports.php">
                    <span class="nav-icon-wrap"><i class="far fa-file-alt"></i></span>
                    <span class="nav-label-text">Reports</span>
                </a>

                <div class="sidebar-section-label mt-2">STOREFRONT & SYSTEM</div>

                <a href="AddSliders.php" class="nav-link" data-nav="AddSliders.php">
                    <span class="nav-icon-wrap"><i class="far fa-images"></i></span>
                    <span class="nav-label-text">Home Banners</span>
                </a>

                <a href="Settings.php" class="nav-link" data-nav="Settings.php">
                    <span class="nav-icon-wrap"><i class="fas fa-cog"></i></span>
                    <span class="nav-label-text">Store Settings</span>
                </a>

                <a href="../" class="nav-link nav-link-external" target="_blank">
                    <span class="nav-icon-wrap"><i class="fas fa-external-link-alt"></i></span>
                    <span class="nav-label-text">Live Store</span>
                    <span class="nav-pill-badge live-tag">Live</span>
                </a>

                <a href="logout.php" class="nav-link text-danger mt-auto">
                    <span class="nav-icon-wrap text-danger" style="background: rgba(239, 68, 68, 0.1);"><i class="fas fa-sign-out-alt"></i></span>
                    <span class="nav-label-text">Logout</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content Wrapper -->
        <div class="admin-main">
            <!-- Top Header Bar -->
            <header class="admin-header">
                <div class="admin-header-left">
                    <button class="sidebar-toggle" id="sidebarToggle" type="button" title="Toggle Sidebar">
                        <i class="fas fa-bars"></i>
                    </button>

                    <!-- Global Live Search Bar & Floating Dropdown -->
                    <div class="header-search-wrap position-relative">
                        <i class="fas fa-search header-search-icon"></i>
                        <input type="text" class="header-search-input" id="globalAdminSearch" placeholder="Search products, orders, customers..." autocomplete="off">
                        <button type="button" class="search-clear-btn" id="searchClearBtn" title="Clear search" style="display: none;">
                            <i class="fas fa-times"></i>
                        </button>
                        
                        <!-- Real-time Live Search Results Floating Dropdown -->
                        <div class="global-search-results-dropdown shadow-lg" id="globalSearchResults" style="display: none;">
                            <div class="search-results-inner" id="searchResultsContent">
                                <!-- Populated dynamically by AJAX -->
                            </div>
                        </div>
                    </div>
                </div>

                <div class="admin-header-right">
                    <!-- Notification Bell Dropdown -->
                    <div class="dropdown header-dropdown">
                        <button class="header-icon-btn position-relative" type="button" id="notifDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
                            <i class="far fa-bell"></i>
                            <?php if ($unreadNotifCount > 0): ?>
                                <span class="notification-badge-count"><?php echo $unreadNotifCount; ?></span>
                            <?php else: ?>
                                <span class="notification-badge-dot"></span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 header-menu-panel" aria-labelledby="notifDropdownBtn">
                            <div class="menu-panel-header d-flex align-items-center justify-content-between">
                                <span class="fw-bold text-dark"><i class="fas fa-bell me-2 text-primary"></i> Notifications</span>
                                <span class="badge-custom badge-completed"><?php echo $unreadNotifCount; ?> New</span>
                            </div>
                            <div class="menu-panel-list">
                                <?php if (!empty($notificationsList)): ?>
                                    <?php foreach ($notificationsList as $n): ?>
                                        <?php if ($n['type'] === 'inquiry'): ?>
                                            <a href="#" class="menu-panel-item"
                                               data-name="<?php echo htmlspecialchars((string)$n['msg_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                               data-email="<?php echo htmlspecialchars((string)$n['msg_email'], ENT_QUOTES, 'UTF-8'); ?>"
                                               data-phone="<?php echo htmlspecialchars((string)$n['msg_phone'], ENT_QUOTES, 'UTF-8'); ?>"
                                               data-msg="<?php echo htmlspecialchars((string)$n['msg_text'], ENT_QUOTES, 'UTF-8'); ?>"
                                               data-date="<?php echo htmlspecialchars((string)$n['msg_date'], ENT_QUOTES, 'UTF-8'); ?>"
                                               onclick="event.preventDefault(); openMessageModalFromEl(this);">
                                        <?php else: ?>
                                            <a href="<?php echo htmlspecialchars($n['link']); ?>" class="menu-panel-item">
                                        <?php endif; ?>
                                            <div class="menu-panel-icon" style="background: <?php echo $n['icon_bg']; ?>; color: <?php echo $n['icon_color']; ?>;">
                                                <i class="<?php echo htmlspecialchars($n['icon']); ?>"></i>
                                            </div>
                                            <div class="menu-panel-content">
                                                <div class="menu-panel-title"><?php echo htmlspecialchars($n['title']); ?></div>
                                                <div class="menu-panel-sub"><?php echo $n['subtitle']; ?></div>
                                                <div class="menu-panel-time"><?php echo htmlspecialchars($n['time']); ?></div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted small">
                                        <i class="fas fa-bell-slash fa-2x mb-2 opacity-50"></i>
                                        <p class="m-0">No new notifications</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="menu-panel-footer text-center">
                                <a href="ManageOrders.php" class="text-decoration-none fw-bold" style="color: var(--admin-primary); font-size: 0.82rem;">
                                    View All Orders <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Messages Dropdown -->
                    <div class="dropdown header-dropdown">
                        <button class="header-icon-btn position-relative" type="button" id="msgDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false" title="Customer Inquiries">
                            <i class="far fa-envelope"></i>
                            <?php if ($unreadMsgCount > 0): ?>
                                <span class="notification-badge-count bg-amber"><?php echo $unreadMsgCount; ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 header-menu-panel" aria-labelledby="msgDropdownBtn">
                            <div class="menu-panel-header d-flex align-items-center justify-content-between">
                                <span class="fw-bold text-dark"><i class="fas fa-envelope me-2 text-primary"></i> Customer Inquiries</span>
                                <span class="badge-custom badge-category"><?php echo $unreadMsgCount; ?> Messages</span>
                            </div>
                            <div class="menu-panel-list">
                                <?php if (!empty($messagesList)): ?>
                                    <?php foreach ($messagesList as $m): 
                                        $mSender = htmlspecialchars((string)($m['Name'] ?? 'Customer'), ENT_QUOTES, 'UTF-8');
                                        $mEmail  = htmlspecialchars((string)($m['Email'] ?? ''), ENT_QUOTES, 'UTF-8');
                                        $mPhone  = htmlspecialchars((string)($m['Number'] ?? ''), ENT_QUOTES, 'UTF-8');
                                        $mText   = htmlspecialchars((string)($m['Message'] ?? ''), ENT_QUOTES, 'UTF-8');
                                        $mDate   = !empty($m['InsertedDateTime']) ? date('d M Y, h:i A', strtotime($m['InsertedDateTime'])) : 'Recently';
                                    ?>
                                        <div class="menu-panel-item message-panel-item" role="button"
                                             data-name="<?php echo $mSender; ?>"
                                             data-email="<?php echo $mEmail; ?>"
                                             data-phone="<?php echo $mPhone; ?>"
                                             data-msg="<?php echo $mText; ?>"
                                             data-date="<?php echo htmlspecialchars($mDate, ENT_QUOTES, 'UTF-8'); ?>"
                                             onclick="openMessageModalFromEl(this)">
                                            <div class="menu-panel-avatar">
                                                <?php echo strtoupper(substr((string)($m['Name'] ?? 'C'), 0, 1)); ?>
                                            </div>
                                            <div class="menu-panel-content">
                                                <div class="menu-panel-title"><?php echo $mSender; ?></div>
                                                <div class="menu-panel-sub text-truncate" style="max-width: 210px;"><?php echo $mText; ?></div>
                                                <div class="menu-panel-time"><?php echo htmlspecialchars($mDate, ENT_QUOTES, 'UTF-8'); ?></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted small">
                                        <i class="fas fa-envelope-open fa-2x mb-2 opacity-50"></i>
                                        <p class="m-0">No customer messages yet</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($messagesList)): ?>
                                <div class="menu-panel-footer text-center">
                                    <a href="#" class="text-decoration-none fw-bold" style="color: var(--admin-primary); font-size: 0.82rem;" data-bs-toggle="modal" data-bs-target="#allInquiriesModal">
                                        View All Inquiries (<?php echo $unreadMsgCount; ?>) <i class="fas fa-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- User Profile Dropdown -->
                    <div class="dropdown user-profile-dropdown">
                        <button class="btn user-profile-btn dropdown-toggle" type="button" id="adminUserDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="header-avatar">
                                <img src="../assets/images/favicon.png" alt="Avatar" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="header-avatar-fallback" style="display:none;"><?php echo htmlspecialchars($initials); ?></div>
                            </div>
                            <span class="header-user-name d-none d-sm-inline-block"><?php echo htmlspecialchars($displayName); ?></span>
                            <i class="fas fa-chevron-down ms-1 text-muted" style="font-size: 0.75rem;"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 user-dropdown-menu" aria-labelledby="adminUserDropdown">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-bold text-dark" style="font-size: 0.9rem;"><?php echo htmlspecialchars($displayName); ?></div>
                                <div class="text-muted small"><?php echo htmlspecialchars($UserType); ?></div>
                            </li>
                            <li><a class="dropdown-item py-2" href="Settings.php"><i class="fas fa-cog me-2 text-muted"></i> Settings</a></li>
                            <li><a class="dropdown-item py-2" href="../" target="_blank"><i class="fas fa-external-link-alt me-2 text-muted"></i> View Store</a></li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li><a class="dropdown-item py-2 text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                        </ul>
                    </div>
                </div>
            </header>

            <!-- Message Details Modal -->
            <div class="modal fade" id="msgDetailModal" tabindex="-1" aria-labelledby="msgDetailModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header" style="background: var(--admin-sidebar-bg); border-bottom: 1px solid var(--admin-border);">
                            <h5 class="modal-title fw-bold" id="msgDetailModalLabel">
                                <i class="fas fa-envelope-open-text me-2" style="color: var(--admin-primary);"></i> Customer Inquiry
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                                <div class="menu-panel-avatar" id="modalSenderAvatar" style="width: 44px; height: 44px; font-size: 1.1rem;">C</div>
                                <div>
                                    <div class="fw-bold fs-6 text-dark" id="modalSenderName">Customer Name</div>
                                    <div class="text-muted small" id="modalSenderEmail">email@example.com</div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="text-muted small fw-bold text-uppercase">Contact Phone</label>
                                <div class="fw-semibold text-dark" id="modalSenderPhone">—</div>
                            </div>
                            <div class="mb-3">
                                <label class="text-muted small fw-bold text-uppercase">Message Content</label>
                                <div class="message-detail-box" id="modalMessageText" style="font-size: 0.92rem; line-height: 1.6; white-space: pre-wrap;"></div>
                            </div>
                            <div class="text-end text-muted small" id="modalMessageDate">Date</div>
                        </div>
                        <div class="modal-footer" style="background: var(--admin-sidebar-bg); border-top: 1px solid var(--admin-border);">
                            <button type="button" class="btn btn-sm btn-admin-secondary" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- All Customer Inquiries Modal -->
            <div class="modal fade" id="allInquiriesModal" tabindex="-1" aria-labelledby="allInquiriesModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header" style="background: var(--admin-sidebar-bg); border-bottom: 1px solid var(--admin-border);">
                            <h5 class="modal-title fw-bold" id="allInquiriesModalLabel">
                                <i class="fas fa-envelope-open-text me-2" style="color: var(--admin-primary);"></i> All Customer Inquiries (<?php echo $unreadMsgCount; ?>)
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-0">
                            <?php if (!empty($messagesList)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th class="ps-3">Customer</th>
                                                <th>Contact</th>
                                                <th>Message</th>
                                                <th class="pe-3">Received On</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($messagesList as $m):
                                                $mSender = htmlspecialchars((string)($m['Name'] ?? 'Customer'), ENT_QUOTES, 'UTF-8');
                                                $mEmail  = htmlspecialchars((string)($m['Email'] ?? ''), ENT_QUOTES, 'UTF-8');
                                                $mPhone  = htmlspecialchars((string)($m['Number'] ?? ''), ENT_QUOTES, 'UTF-8');
                                                $mText   = htmlspecialchars((string)($m['Message'] ?? ''), ENT_QUOTES, 'UTF-8');
                                                $mDate   = !empty($m['InsertedDateTime']) ? date('d M Y, h:i A', strtotime($m['InsertedDateTime'])) : 'Recently';
                                            ?>
                                                <tr>
                                                    <td class="ps-3 fw-bold text-dark"><?php echo $mSender; ?></td>
                                                    <td>
                                                        <?php if (!empty($m['Email'])): ?>
                                                            <div class="small text-muted"><?php echo $mEmail; ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($m['Number'])): ?>
                                                            <div class="small text-muted"><?php echo $mPhone; ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td style="max-width: 280px; white-space: pre-wrap;"><?php echo $mText; ?></td>
                                                    <td class="pe-3 small text-muted text-nowrap"><?php echo htmlspecialchars($mDate, ENT_QUOTES, 'UTF-8'); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5 text-muted small">
                                    No customer inquiries yet.
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="modal-footer" style="background: var(--admin-sidebar-bg); border-top: 1px solid var(--admin-border);">
                            <button type="button" class="btn btn-sm btn-admin-secondary" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>

            <script>
            function openMessageModalFromEl(el) {
                if (!el) return;
                openMessageModal(
                    el.getAttribute('data-name') || 'Customer',
                    el.getAttribute('data-email') || '',
                    el.getAttribute('data-phone') || '',
                    el.getAttribute('data-msg') || '',
                    el.getAttribute('data-date') || ''
                );
            }

            function openMessageModal(name, email, phone, msg, date) {
                var senderName = name || 'Customer';
                var senderEmail = (email || '').trim();

                document.getElementById('modalSenderName').textContent = senderName;
                document.getElementById('modalSenderAvatar').textContent = senderName.charAt(0).toUpperCase();
                document.getElementById('modalSenderEmail').textContent = senderEmail || 'No email provided';
                document.getElementById('modalSenderPhone').textContent = phone || 'Not provided';
                document.getElementById('modalMessageText').textContent = msg;
                document.getElementById('modalMessageDate').textContent = 'Received on: ' + date;

                var modalEl = document.getElementById('msgDetailModal');
                var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();
            }
            </script>

            <!-- Main Body Content -->
            <div class="admin-body-content">
