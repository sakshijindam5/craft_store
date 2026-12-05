<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once 'db.php';


if(isset($_POST['AddToCart'])){
   if(empty($UserId)){
      header('location:login.php');
      exit();
   }
   $CurrentUserId = $UserId;
   $ProductId = (int)($_POST['ProductId'] ?? 0);
   $ProductQuantity = (int)($_POST['ProductQuantity'] ?? 1);

   $SelectProduct = mysqli_query($Conn, "SELECT ProductId AS id, Name AS name, Price AS price, ImagePath AS image FROM `tblproducts` WHERE ProductId = '$ProductId'");

   if($SelectProduct && mysqli_num_rows($SelectProduct) > 0){
      $FetchProduct = mysqli_fetch_assoc($SelectProduct);
      $ProductName = mysqli_real_escape_string($Conn, $FetchProduct['name']);
      $ProductPrice = (int)$FetchProduct['price'];
      $ProductImage = mysqli_real_escape_string($Conn, $FetchProduct['image']);

      $CheckCart = mysqli_query($Conn, "SELECT * FROM `tblcart` WHERE Name = '$ProductName' AND (UserUId = '$CurrentUserId' OR UserUId = 'usr-$CurrentUserId')");
      if(mysqli_num_rows($CheckCart) > 0){
         $Message[] = 'already added to cart!';
      } else {
         $UserUIdVal = 'usr-' . $CurrentUserId;
         $ProductUIdVal = 'prd-' . $ProductId;
         mysqli_query($Conn, "INSERT INTO `tblcart`(CartUId, UserUId, ProductUId, Name, Price, Quantity, ImagePath) VALUES(UUID(), '$UserUIdVal', '$ProductUIdVal', '$ProductName', '$ProductPrice', '$ProductQuantity', '$ProductImage')");
         $Message[] = 'product added to cart!';
      }
   }
}

// Get selected category and search term
$SelectedCategory = trim((string)($_GET['Category'] ?? ($_GET['category'] ?? ($_POST['Category'] ?? ($_POST['category'] ?? '')))));
$SearchQuery = trim((string)($_GET['Search'] ?? ($_GET['search'] ?? ($_POST['Search'] ?? ($_POST['search'] ?? '')))));

$selected_category = $SelectedCategory;
$search_query = $SearchQuery;

// Load user's favorite product IDs for this session
$UserFavoriteProductIds = [];
if (!empty($UserId) && isset($Conn) && $Conn) {
    $UserUIdVal = 'usr-' . $UserId;
    $FavRes = mysqli_query($Conn, "SELECT p.ProductId FROM `tblfavorites` f INNER JOIN `tblproducts` p ON p.ProductUId = f.ProductUId WHERE f.UserUId = '$UserUIdVal'");
    if ($FavRes) {
        while ($FavRow = mysqli_fetch_assoc($FavRes)) {
            $UserFavoriteProductIds[] = (int)$FavRow['ProductId'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Handmade Products & Gifts — Shruti's Craft Corner</title>
   <meta name="description" content="Explore handcrafted gifts, greeting cards, photo albums, polaroids, frames, and hampers at Shruti's Craft Corner.">
   <link rel="icon" type="image/png" href="assets/images/favicon.png">

   <!-- Open Graph / Facebook / WhatsApp -->
   <meta property="og:type"             content="website">
   <meta property="og:site_name"        content="Shruti's Craft Corner">
   <meta property="og:title"            content="Handmade Products &amp; Gifts — Shruti's Craft Corner">
   <meta property="og:description"      content="Explore handcrafted gifts, greeting cards, photo albums, polaroids, frames, and hampers at Shruti's Craft Corner.">
   <meta property="og:url"              content="<?php echo 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '/'); ?>">
   <meta property="og:image"            content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:secure_url" content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:type"       content="image/png">
   <meta property="og:image:width"      content="600">
   <meta property="og:image:height"     content="600">
   <meta property="og:locale"           content="en_IN">

   <!-- Twitter Cards -->
   <meta name="twitter:card"        content="summary_large_image">
   <meta name="twitter:title"       content="Handmade Products &amp; Gifts — Shruti's Craft Corner">
   <meta name="twitter:description" content="Explore handcrafted gifts, greeting cards, photo albums, polaroids, frames, and hampers at Shruti's Craft Corner.">
   <meta name="twitter:image"       content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">

   <!-- Canonical URL -->
   <link rel="canonical" href="https://shrutiscraftcorner.ct.ws/shop.php">

   <!-- Font Awesome -->
   <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">

   <!-- Custom CSS -->
   <link rel="stylesheet" href="assets/css/style.css">

</head>
<body class="shop-page">
   
<?php include_once 'header.php'; ?>

<!-- Page Heading Banner -->
<section class="heading">
    <h3>Handmade Creations</h3>
    <p><a href="index.php">Home</a> / Products</p>
</section>

<!-- Products Section -->
<section class="products" style="padding-top: 1.5rem;">
   
   <!-- In-Page Product Search Bar -->
   <div class="shop-search-wrapper">
      <form action="shop.php" method="GET" class="shop-search-form">
         <?php if(!empty($SelectedCategory)): ?>
            <input type="hidden" name="category" value="<?php echo htmlspecialchars($SelectedCategory, ENT_QUOTES, 'UTF-8'); ?>">
         <?php endif; ?>
         <div class="search-input-group">
            <i class="fas fa-search search-icon"></i>
            <input 
               type="text" 
               name="search" 
               placeholder="Search handcrafted gifts, frames, albums..." 
               value="<?php echo htmlspecialchars($SearchQuery, ENT_QUOTES, 'UTF-8'); ?>" 
               class="search-input"
               autocomplete="off"
            >
            <?php if(!empty($SearchQuery)): ?>
               <a href="shop.php<?php echo !empty($SelectedCategory) ? '?category=' . urlencode($SelectedCategory) : ''; ?>" class="clear-search-btn" title="Clear Search">
                  <i class="fas fa-times"></i>
               </a>
            <?php endif; ?>
            <button type="submit" class="search-submit-btn">Search</button>
         </div>
      </form>
   </div>

   <!-- Category Filter Chips -->
   <div class="category-filter">
      <a href="shop.php<?php echo !empty($SearchQuery) ? '?search=' . urlencode($SearchQuery) : ''; ?>" class="filter-chip <?php echo empty($SelectedCategory) ? 'active' : ''; ?>">
         <i class="fas fa-th-large" style="margin-right: 4px;"></i> All Items
      </a>
      <?php
      $CatRes = mysqli_query($Conn, "SELECT CategoryId AS id, Name AS name FROM `tblcategories` WHERE Status = 'Active' ORDER BY Name");

      if($CatRes && mysqli_num_rows($CatRes) > 0){
         while($CatRow = mysqli_fetch_assoc($CatRes)){
            $CatName = (string)$CatRow['name'];
            $IsActive = ($SelectedCategory === $CatName) ? 'active' : '';
            $CatUrl = 'shop.php?category=' . urlencode($CatName);
            if(!empty($SearchQuery)){
               $CatUrl .= '&search=' . urlencode($SearchQuery);
            }
            echo '<a href="' . htmlspecialchars($CatUrl, ENT_QUOTES, 'UTF-8') . '" class="filter-chip ' . $IsActive . '">';
            echo htmlspecialchars($CatName, ENT_QUOTES, 'UTF-8');
            echo '</a>';
         }
      }
      ?>
   </div>

   <!-- Products Grid -->
   <div class="box-container">
      <?php
      $WhereParts = ["Status = 'Active'"];
      if ($SelectedCategory !== '') {
         $CatEsc = mysqli_real_escape_string($Conn, $SelectedCategory);
         $WhereParts[] = "Category = '$CatEsc'";
      }
      if ($SearchQuery !== '') {
         $SearchEsc = mysqli_real_escape_string($Conn, $SearchQuery);
         $WhereParts[] = "(Name LIKE '%$SearchEsc%' OR Description LIKE '%$SearchEsc%' OR Category LIKE '%$SearchEsc%')";
      }
      $WhereSql = !empty($WhereParts) ? 'WHERE ' . implode(' AND ', $WhereParts) : '';
      $SelectProducts = mysqli_query($Conn, "SELECT ProductId AS id, Name AS name, Price AS price, Description AS description, Category AS category, ImagePath AS image FROM `tblproducts` $WhereSql ORDER BY ProductId DESC");

      if ($SelectProducts && mysqli_num_rows($SelectProducts) > 0) {
         while ($FetchProduct = mysqli_fetch_assoc($SelectProducts)) {
            $ProductId          = (int)($FetchProduct['id'] ?? 0);
            $ProductName        = (string)($FetchProduct['name'] ?? '');
            $ProductPrice       = (int)($FetchProduct['price'] ?? 0);
            $ProductImage       = (string)($FetchProduct['image'] ?? '');
            $ProductCategory    = (string)($FetchProduct['category'] ?? '');
            $ProductDescription = (string)($FetchProduct['description'] ?? '');

            $WaMessage = urlencode('Hi! I am interested in custom order / inquiry for "' . $ProductName . '" (₹' . $ProductPrice . '). Could you please share customization details?');
            $WaTargetPhone = !empty($SiteWa1) ? $SiteWa1 : '919028565352';
            $WaLink = "https://api.whatsapp.com/send?phone=$WaTargetPhone&text=$WaMessage";
      ?>
            <form action="" method="POST" class="product-card">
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
                  <?php $IsFav = in_array($ProductId, $UserFavoriteProductIds); ?>
                  <button type="button"
                     class="fav-btn<?php echo $IsFav ? ' fav-btn-active' : ''; ?>"
                     data-product-id="<?php echo $ProductId; ?>"
                     title="<?php echo $IsFav ? 'Remove from Favourites' : 'Add to Favourites'; ?>"
                     onclick="toggleFavorite(this)">
                     <i class="<?php echo $IsFav ? 'fas' : 'far'; ?> fa-heart"></i>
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

               <input type="hidden" name="ProductId" value="<?php echo $ProductId; ?>">
               <input type="hidden" name="ProductQuantity" value="1">

               <div class="card-actions">
                  <button type="submit" name="AddToCart" class="btn btn-cart" title="Add to Cart">
                     <i class="fas fa-shopping-bag"></i> <span>Add to Cart</span>
                  </button>

                  <a
                     href="<?php echo $WaLink; ?>"
                     target="_blank"
                     rel="noopener noreferrer"
                     class="whatsapp-btn btn-wa-icon"
                     title="Chat on WhatsApp for customization"
                     aria-label="Customize on WhatsApp"
                  >
                     <i class="fab fa-whatsapp"></i>
                  </a>
               </div>
            </form>
      <?php
         }
      } else {
         echo '<div class="empty-state" style="grid-column: 1/-1;">';
         echo '<i class="fas fa-search" style="font-size: 3rem; color: var(--muted-light); margin-bottom: 0.75rem;"></i>';
         echo '<h3>No products found</h3>';
         if (!empty($SearchQuery)) {
            echo '<p>No results matching "<strong>' . htmlspecialchars($SearchQuery, ENT_QUOTES, 'UTF-8') . '</strong>". Try checking spelling or search a different keyword.</p>';
         } else {
            echo '<p>No products available in this category currently.</p>';
         }
         echo '<a href="shop.php" class="btn" style="margin-top: 1rem;"><i class="fas fa-th"></i> View All Products</a>';
         echo '</div>';
      }
      ?>
   </div>

</section>

<?php include_once 'footer.php'; ?>

</body>
</html>


