<!-- jQuery CDN -->
<script src="assets/vendor/jquery/jquery.min.js"></script>

<!-- AlertifyJS CSS & JS -->
<link rel="stylesheet" href="assets/vendor/alertify/alertify.min.css"/>
<link rel="stylesheet" href="assets/vendor/alertify/default.min.css"/>
<script src="assets/vendor/alertify/alertify.min.js"></script>

<?php
if (isset($Message) && is_array($Message) && !empty($Message)) {
    $MessageList = $Message;
} elseif (isset($message) && is_array($message) && !empty($message)) {
    $MessageList = $message;
} else {
    $MessageList = [];
}

if (!empty($MessageList)) {
    echo '<script>';
    echo 'document.addEventListener("DOMContentLoaded", function() {';
    echo '  if(typeof alertify !== "undefined"){';
    echo '    alertify.set("notifier","position", "top-right");';
    foreach ($MessageList as $MsgItem) {
        $MsgClean = addslashes((string)$MsgItem);
        $IsErr = preg_match('/(error|incorrect|failed|invalid|already|cannot|not found)/i', $MsgClean);
        if ($IsErr) {
            echo '    alertify.error("' . $MsgClean . '");';
        } else {
            echo '    alertify.success("' . $MsgClean . '");';
        }
    }
    echo '  }';
    echo '});';
    echo '</script>';
}

// User context setup (PascalCase with alias)
$UserId    = (!empty($user_id) && (int)$user_id > 0) ? (int)$user_id : null;
$UserName  = (!empty($user_name) && !empty($UserId)) ? (string)$user_name : '';
$UserEmail = (!empty($user_email) && !empty($UserId)) ? (string)$user_email : '';

$user_id    = $UserId;
$user_name  = $UserName;
$user_email = $UserEmail;

// Calculate cart items count
$CartNumRows = 0;
if (!empty($UserId) && isset($Conn) && $Conn) {
    $UserPrefixed = 'usr-' . $UserId;
    $CartRes = mysqli_query($Conn, "SELECT COUNT(*) AS total FROM `tblcart` WHERE `UserUId` = '$UserId' OR `UserUId` = '$UserPrefixed'");
    if ($CartRes && ($CartRow = mysqli_fetch_assoc($CartRes))) {
        $CartNumRows = (int)$CartRow['total'];
    }
}
$cart_num_rows = $CartNumRows;

// Load Store Settings dynamically
$StoreSettings = [];
$SitePhone1    = '+91 9028565352';
$SitePhone2    = '+91 7588245258';
$SiteEmail     = 'shrutiscraftcorner@gmail.com';
$SiteAddress   = 'Solapur, Maharashtra, India';
$SiteHours     = 'Mon - Sat: 9:00 AM - 8:00 PM';
$SiteFb        = '';
$SiteInsta     = 'https://www.instagram.com/shrutis_craft_corner?igsh=MWhvam45MXN4cXBudQ==';
$SiteYt        = '';
$SiteName      = 'Shruti\'s Craft Corner';

if (isset($conn) && $conn) {
    $StgRes = mysqli_query($conn, "SELECT * FROM tblsettings WHERE Status = 'Active' LIMIT 1");
    if ($StgRes && ($StgRow = mysqli_fetch_assoc($StgRes))) {
        $StoreSettings = $StgRow;
        if (!empty($StgRow['SchoolName']))     $SiteName    = $StgRow['SchoolName'];
        if (!empty($StgRow['SchoolPhone']))    $SitePhone1  = $StgRow['SchoolPhone'];
        if (!empty($StgRow['SchoolPhone2']))   $SitePhone2  = $StgRow['SchoolPhone2'];
        if (!empty($StgRow['SchoolEmail']))    $SiteEmail   = $StgRow['SchoolEmail'];
        if (!empty($StgRow['SchoolAddress']))  $SiteAddress = $StgRow['SchoolAddress'];
        if (!empty($StgRow['OfficeHours']))    $SiteHours   = $StgRow['OfficeHours'];
        if (!empty($StgRow['SocialFacebook'])) $SiteFb      = $StgRow['SocialFacebook'];
        if (!empty($StgRow['SocialInstagram']))$SiteInsta   = $StgRow['SocialInstagram'];
        if (!empty($StgRow['SocialYoutube']))  $SiteYt      = $StgRow['SocialYoutube'];
    }
}

if (!function_exists('getWaDigits')) {
    function getWaDigits($Phone) {
        $Digits = preg_replace('/[^0-9]/', '', (string)$Phone);
        if (strlen($Digits) === 10) {
            $Digits = '91' . $Digits;
        }
        return !empty($Digits) ? $Digits : '919028565352';
    }
}

$SiteWa1 = getWaDigits($SitePhone1);
$SiteWa2 = getWaDigits($SitePhone2);

$siteWa1 = $SiteWa1;
$siteWa2 = $SiteWa2;
$sitePhone1 = $SitePhone1;
$sitePhone2 = $SitePhone2;
$siteEmail  = $SiteEmail;
$siteAddress= $SiteAddress;
$siteHours  = $SiteHours;
$siteName   = $SiteName;
$siteInsta  = $SiteInsta;

// Current page for active menu highlights
$CurrentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$current_page = $CurrentPage;
?>
<!-- Preloader -->
<div id="preloader">
   <div class="preloader-inner">
      <div class="preloader-logo"><i class="fas fa-gift"></i></div>
      <div class="preloader-spinner"></div>
   </div>
</div>
<script>
(function(){
   function dismiss(){
      var p = document.getElementById('preloader');
      if(p){ p.classList.add('preloader-done'); setTimeout(function(){ if(p && p.parentNode) p.parentNode.removeChild(p); }, 400); }
   }
   if(document.readyState === 'complete'){ dismiss(); }
   else {
      window.addEventListener('load', dismiss);
      document.addEventListener('DOMContentLoaded', dismiss);
      setTimeout(dismiss, 1000);
   }
})();
</script>

<header class="header">

    <!-- Main Navigation Bar -->
    <div class="flex">

        <a href="index.php" class="logo" title="Shruti's Craft Corner">
            <img src="assets/images/favicon.png" alt="Shruti's Craft Corner">
            <span>Shruti's Craft Corner</span>
        </a>

        <nav class="navbar" id="site-nav">
            <?php if(!empty($UserId)): ?>
                <div class="mobile-user-greeting mobile-only">
                    <div class="user-avatar-sm">
                        <?php echo strtoupper(substr((string)$UserName, 0, 1)); ?>
                    </div>
                    <div class="user-info-sm">
                        <strong><?php echo htmlspecialchars((string)$UserName, ENT_QUOTES, 'UTF-8'); ?></strong>
                        <span><?php echo htmlspecialchars((string)$UserEmail, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <ul>
                <li><a href="index.php" class="<?php echo ($CurrentPage == 'index.php') ? 'active' : ''; ?>">Home</a></li>
                <li><a href="about.php" class="<?php echo ($CurrentPage == 'about.php') ? 'active' : ''; ?>">About Us</a></li>
                <li><a href="shop.php" class="<?php echo ($CurrentPage == 'shop.php') ? 'active' : ''; ?>">Products</a></li>
                <li><a href="contact.php" class="<?php echo ($CurrentPage == 'contact.php') ? 'active' : ''; ?>">Contact</a></li>
                
                <?php if(!empty($UserId)): ?>
                    <li class="mobile-nav-divider mobile-only"></li>
                    <li class="mobile-only"><a href="orders.php" class="<?php echo ($CurrentPage == 'orders.php') ? 'active' : ''; ?>"><i class="fas fa-box-open"></i> My Orders</a></li>
                    <li class="mobile-only"><a href="favorites.php" class="<?php echo ($CurrentPage == 'favorites.php') ? 'active' : ''; ?>"><i class="fas fa-heart"></i> My Favourites</a></li>
                    <li class="mobile-only"><a href="addresses.php" class="<?php echo ($CurrentPage == 'addresses.php') ? 'active' : ''; ?>"><i class="fas fa-map-marker-alt"></i> Saved Addresses</a></li>
                    <li class="mobile-only"><a href="logout.php" style="color: #dc2626;"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                <?php else: ?>
                    <li class="mobile-nav-divider mobile-only"></li>
                    <li class="mobile-only"><a href="login.php" class="<?php echo ($CurrentPage == 'login.php') ? 'active' : ''; ?>"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <li class="mobile-only"><a href="register.php" class="<?php echo ($CurrentPage == 'register.php') ? 'active' : ''; ?>"><i class="fas fa-user-plus"></i> Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <!-- Header Actions: Always visible on Mobile & Desktop -->
        <div class="icons">
            <a href="cart.php" class="icon-btn" title="Shopping Cart">
                <i class="fas fa-shopping-bag"></i>
                <span class="badge-pill"><?php echo (int)$CartNumRows; ?></span>
            </a>
            
            <div id="user-btn" class="icon-btn desktop-only" title="Account Menu">
                <i class="fas fa-user"></i>
            </div>
            
            <div id="menu-btn" class="icon-btn" title="Toggle Navigation">
                <i class="fas fa-bars"></i>
            </div>
        </div>

        <!-- Account Dropdown Popup (Desktop) -->
        <div class="account-box">
            <?php if(!empty($UserId) && !empty($UserName)): ?>
                <div class="user-avatar">
                    <?php echo strtoupper(substr((string)$UserName, 0, 1)); ?>
                </div>
                <p>Hello, <span><?php echo htmlspecialchars((string)$UserName, ENT_QUOTES, 'UTF-8'); ?></span></p>
                <p style="font-size: 0.82rem; color: #8c827a; margin-bottom: 0.75rem;"><?php echo htmlspecialchars((string)$UserEmail, ENT_QUOTES, 'UTF-8'); ?></p>
                
                <div class="account-links">
                    <a href="orders.php"><i class="fas fa-box"></i> My Orders</a>
                    <a href="favorites.php"><i class="fas fa-heart"></i> My Favourites</a>
                    <a href="addresses.php"><i class="fas fa-map-marker-alt"></i> Saved Addresses</a>
                </div>
                
                <a href="logout.php" class="delete-btn" style="display: block; width: 100%;"><i class="fas fa-sign-out-alt"></i> Logout</a>
            <?php else: ?>
                <div class="user-avatar" style="background: var(--muted-light);">
                    <i class="fas fa-user" style="font-size: 1.25rem;"></i>
                </div>
                <p>Welcome, <span>Guest</span></p>
                <p style="font-size: 0.85rem; margin-bottom: 1.1rem; color: #8a624a;">Log in to access your cart, address book & orders.</p>
                <div class="account-links">
                    <a href="login.php" class="btn" style="display: flex; background: var(--primary); color: #fff !important;"><i class="fas fa-sign-in-alt"></i> Login</a>
                    <a href="register.php" class="option-btn" style="display: flex;"><i class="fas fa-user-plus"></i> Create Account</a>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Mobile Navigation Backdrop Overlay -->
    <div class="nav-backdrop" id="nav-backdrop"></div>

</header>