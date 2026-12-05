<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once 'db.php';


// Redirect to login if not logged in
if (empty($UserId)) {
    header('location:login.php');
    exit();
}

// Handle Remove from Favorites
if (isset($_POST['RemoveFavorite'])) {
    $FavProductId = (int)($_POST['ProductId'] ?? 0);
    if ($FavProductId > 0) {
        $UserUIdVal = 'usr-' . $UserId;
        // Always look up the real ProductUId from tblproducts to ensure exact match
        $RealUIdRes = mysqli_query($Conn, "SELECT ProductUId FROM `tblproducts` WHERE ProductId = '$FavProductId' LIMIT 1");
        if ($RealUIdRes && mysqli_num_rows($RealUIdRes) > 0) {
            $RealUIdRow    = mysqli_fetch_assoc($RealUIdRes);
            $ProductUIdVal = mysqli_real_escape_string($Conn, $RealUIdRow['ProductUId']);
            mysqli_query($Conn, "DELETE FROM `tblfavorites` WHERE UserUId = '$UserUIdVal' AND ProductUId = '$ProductUIdVal'");
        }
    }
    $Message[] = 'Removed from favourites!';
}

// Handle Add to Cart from favorites page
if (isset($_POST['AddToCart'])) {
    $CartProductId = (int)($_POST['ProductId'] ?? 0);
    $ProductQuantity = 1;
    $SelectProduct = mysqli_query($Conn, "SELECT ProductId AS id, Name AS name, Price AS price, ImagePath AS image FROM `tblproducts` WHERE ProductId = '$CartProductId'");
    if ($SelectProduct && mysqli_num_rows($SelectProduct) > 0) {
        $FetchProduct = mysqli_fetch_assoc($SelectProduct);
        $ProductName  = mysqli_real_escape_string($Conn, $FetchProduct['name']);
        $ProductPrice = (int)$FetchProduct['price'];
        $ProductImage = mysqli_real_escape_string($Conn, $FetchProduct['image']);
        $UserUIdVal   = 'usr-' . $UserId;
        $CheckCart = mysqli_query($Conn, "SELECT * FROM `tblcart` WHERE Name = '$ProductName' AND (UserUId = '$UserId' OR UserUId = '$UserUIdVal')");
        if (mysqli_num_rows($CheckCart) > 0) {
            $Message[] = 'Already in cart!';
        } else {
            $ProductUIdVal = 'prd-' . $CartProductId;
            mysqli_query($Conn, "INSERT INTO `tblcart`(CartUId, UserUId, ProductUId, Name, Price, Quantity, ImagePath) VALUES(UUID(), '$UserUIdVal', '$ProductUIdVal', '$ProductName', '$ProductPrice', '$ProductQuantity', '$ProductImage')");
            $Message[] = 'Added to cart!';
        }
    }
}

// Fetch user's favorite products
$UserUIdVal = 'usr-' . $UserId;
$FavProducts = [];
$FavRes = mysqli_query($Conn, "
    SELECT p.ProductId AS id, p.Name AS name, p.Price AS price,
           p.Description AS description, p.Category AS category, p.ImagePath AS image,
           f.FavoriteId, f.ProductUId AS fav_product_uid
    FROM `tblfavorites` f
    INNER JOIN `tblproducts` p ON p.ProductUId = f.ProductUId AND p.Status = 'Active'
    WHERE f.UserUId = '$UserUIdVal'
    ORDER BY f.InsertedDateTime DESC
");
if ($FavRes && mysqli_num_rows($FavRes) > 0) {
    while ($Row = mysqli_fetch_assoc($FavRes)) {
        $FavProducts[] = $Row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>My Favourites — Shruti's Craft Corner</title>
   <meta name="description" content="View your favourite handcrafted gifts and creations at Shruti's Craft Corner.">
   <link rel="icon" type="image/png" href="assets/images/favicon.png">

   <!-- Open Graph / Facebook / WhatsApp -->
   <meta property="og:type"             content="website">
   <meta property="og:site_name"        content="Shruti's Craft Corner">
   <meta property="og:title"            content="My Favourites — Shruti's Craft Corner">
   <meta property="og:description"      content="View your favourite handcrafted gifts and creations at Shruti's Craft Corner.">
   <meta property="og:url"              content="<?php echo 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '/'); ?>">
   <meta property="og:image"            content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:secure_url" content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:type"       content="image/png">
   <meta property="og:image:width"      content="600">
   <meta property="og:image:height"     content="600">
   <meta property="og:locale"           content="en_IN">
   <meta name="robots"                  content="noindex, nofollow">

   <!-- Twitter Cards -->
   <meta name="twitter:card"        content="summary_large_image">
   <meta name="twitter:title"       content="My Favourites — Shruti's Craft Corner">
   <meta name="twitter:description" content="View your favourite handcrafted gifts and creations at Shruti's Craft Corner.">
   <meta name="twitter:image"       content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">

   <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
   <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="shop-page fav-page">

<?php include_once 'header.php'; ?>

<!-- Page Heading Banner -->
<section class="heading">
    <h3><i class="fas fa-heart" style="color:var(--accent-terracotta);"></i> My Favourites</h3>
    <p><a href="index.php">Home</a> / Favourites</p>
</section>

<!-- Favorites Section -->
<section class="products" style="padding-top: 1.5rem;">

   <?php if (!empty($FavProducts)): ?>
   <p class="subtitle-desc" style="text-align:center; margin-bottom:1.5rem;">
      You have <strong><?php echo count($FavProducts); ?></strong> item<?php echo count($FavProducts) !== 1 ? 's' : ''; ?> in your favourites.
   </p>

   <div class="box-container">
      <?php foreach ($FavProducts as $FetchProduct):
         $ProductId          = (int)($FetchProduct['id'] ?? 0);
         $ProductName        = (string)($FetchProduct['name'] ?? '');
         $ProductPrice       = (int)($FetchProduct['price'] ?? 0);
         $ProductImage       = (string)($FetchProduct['image'] ?? '');
         $ProductCategory    = (string)($FetchProduct['category'] ?? '');
         $ProductDescription = (string)($FetchProduct['description'] ?? '');
         $WaMessage     = urlencode('Hi! I am interested in "' . $ProductName . '" (₹' . $ProductPrice . '). Could you please share customization details?');
         $WaTargetPhone = !empty($SiteWa1) ? $SiteWa1 : '919028565352';
         $WaLink        = "https://api.whatsapp.com/send?phone=$WaTargetPhone&text=$WaMessage";
      ?>
         <div class="product-card" id="fav-card-<?php echo $ProductId; ?>">
            <div class="card-media-wrapper">
               <div class="badges-layer">
                  <span class="badge-handmade"><i class="fas fa-sparkles"></i> Handmade</span>
                  <?php if ($ProductCategory !== ''): ?>
                     <span class="category-pill"><?php echo htmlspecialchars($ProductCategory, ENT_QUOTES, 'UTF-8'); ?></span>
                  <?php endif; ?>
               </div>
               <img
                  src="assets/images/<?php echo htmlspecialchars($ProductImage, ENT_QUOTES, 'UTF-8'); ?>"
                  alt="<?php echo htmlspecialchars($ProductName, ENT_QUOTES, 'UTF-8'); ?>"
                  loading="lazy"
                  onerror="this.src='assets/images/favicon.png';"
               >
               <!-- Remove from Favourites via AJAX -->
               <button type="button"
                  class="fav-btn fav-btn-active"
                  data-product-id="<?php echo $ProductId; ?>"
                  title="Remove from Favourites"
                  onclick="toggleFavorite(this)">
                  <i class="fas fa-heart"></i>
               </button>
            </div>

            <div class="card-content">
               <?php if ($ProductCategory !== ''): ?>
                  <div class="card-category"><?php echo htmlspecialchars($ProductCategory, ENT_QUOTES, 'UTF-8'); ?></div>
               <?php endif; ?>
               <h3 class="name" title="<?php echo htmlspecialchars($ProductName, ENT_QUOTES, 'UTF-8'); ?>">
                  <?php echo htmlspecialchars($ProductName, ENT_QUOTES, 'UTF-8'); ?>
               </h3>
               <div class="price-row">
                  <span class="price">₹<?php echo number_format($ProductPrice); ?></span>
                  <span class="price-tax">incl. taxes</span>
               </div>
               <?php if (!empty($ProductDescription)): ?>
                  <div class="description">
                     <?php echo nl2br(htmlspecialchars($ProductDescription, ENT_QUOTES, 'UTF-8')); ?>
                  </div>
               <?php endif; ?>
            </div>

            <div class="card-actions">
               <form action="" method="POST" style="display:contents;">
                  <input type="hidden" name="ProductId" value="<?php echo $ProductId; ?>">
                  <input type="hidden" name="ProductQuantity" value="1">
                  <button type="submit" name="AddToCart" class="btn btn-cart" title="Add to Cart">
                     <i class="fas fa-shopping-bag"></i> <span>Add to Cart</span>
                  </button>
               </form>
               <a href="<?php echo $WaLink; ?>" target="_blank" rel="noopener noreferrer"
                  class="whatsapp-btn btn-wa-icon" title="Chat on WhatsApp for customization">
                  <i class="fab fa-whatsapp"></i>
               </a>
            </div>
         </div>
      <?php endforeach; ?>
   </div>

   <?php else: ?>
   <div class="empty-state" style="margin: 3rem auto; text-align:center;">
      <i class="fas fa-heart" style="font-size: 3.5rem; color: var(--border-color); margin-bottom: 1rem;"></i>
      <h3>No Favourites Yet</h3>
      <p>Start saving your favourite handcrafted items by clicking the <i class="fas fa-heart" style="color:var(--accent-terracotta);"></i> heart icon on any product.</p>
      <a href="shop.php" class="btn" style="margin-top: 1.25rem;">
         <i class="fas fa-th"></i> Explore Products
      </a>
   </div>
   <?php endif; ?>

</section>

<?php include_once 'footer.php'; ?>

</body>
</html>



