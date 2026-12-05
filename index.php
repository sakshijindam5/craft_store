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

// Direct Slider Items Query
$SliderItems = [];
$SliderRes = mysqli_query($Conn, "SELECT SliderId AS id, ImagePath AS image, Title AS title, LinkUrl AS link_url FROM `tblsliders` WHERE Status = 'Active' ORDER BY DisplayOrder ASC, SliderId DESC");
if($SliderRes && mysqli_num_rows($SliderRes) > 0){
   while($Row = mysqli_fetch_assoc($SliderRes)){
      $SliderItems[] = $Row;
   }
}
$slider_items = $SliderItems;
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <meta name="description" content="Shop handmade crafts, customized gifts, personalized greeting cards, polaroids, and art at Shruti's Craft Corner.">
   <meta name="keywords" content="Shruti's Craft Corner, handmade crafts, custom gifts, DIY kits, art, personalized gifts, greeting cards, polaroids, Solapur crafts">
   <meta name="robots" content="index, follow">
   <link rel="icon" type="image/png" href="assets/images/favicon.png">
   <title>Shruti's Craft Corner – Handcrafted Gifts & Personalized Creations</title>
   <!-- Open Graph / Facebook / WhatsApp -->
   <meta property="og:type"             content="website">
   <meta property="og:site_name"        content="Shruti's Craft Corner">
   <meta property="og:title"            content="Shruti's Craft Corner – Handcrafted Gifts &amp; Personalized Creations">
   <meta property="og:description"      content="Shop handmade crafts, customized gifts, personalized greeting cards, polaroids, and art at Shruti's Craft Corner.">
   <meta property="og:url"              content="<?php echo 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '/'); ?>">
   <meta property="og:image"            content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:secure_url" content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:type"       content="image/png">
   <meta property="og:image:width"      content="600">
   <meta property="og:image:height"     content="600">
   <meta property="og:locale"           content="en_IN">

   <!-- Twitter Cards -->
   <meta name="twitter:card"        content="summary_large_image">
   <meta name="twitter:title"       content="Shruti's Craft Corner – Handcrafted Gifts &amp; Personalized Creations">
   <meta name="twitter:description" content="Shop handmade crafts, customized gifts, personalized greeting cards, polaroids, and art at Shruti's Craft Corner.">
   <meta name="twitter:image"       content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">

   <!-- Canonical URL -->
   <link rel="canonical" href="https://shrutiscraftcorner.ct.ws/">

   <!-- Google Fonts &amp; Font Awesome -->
   <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">

   <!-- Custom CSS -->
   <link rel="stylesheet" href="assets/css/style.css">

</head>
<body class="home-page">
   <?php include_once 'header.php'; ?>

<!-- Hero Slider Section -->
<section class="home-media">
   <?php if (!empty($SliderItems)): ?>
      <div
         class="home-slider"
         data-autoplay="1"
         data-speed="3500"
      >
         <div class="slides" aria-label="Featured slider">
            <?php foreach ($SliderItems as $Idx => $Slide): ?>
               <?php $Active = $Idx === 0 ? 'active' : ''; ?>
               <div class="slide <?php echo $Active; ?>">
                  <?php
                     $ImgSrc = 'assets/images/' . $Slide['image'];
                  ?>
                  <img src="<?php echo htmlspecialchars($ImgSrc, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)($Slide['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                  <div class="caption">
                     <span class="badge-tag badge-handmade" style="margin-bottom: 0.75rem; display: inline-flex;"><i class="fas fa-magic"></i> Artisanal & Made with Love</span>
                     <h3><?php echo htmlspecialchars((string)($Slide['title'] ?: "Shruti's Craft Corner"), ENT_QUOTES, 'UTF-8'); ?></h3>
                     <p>Discover personalized greeting cards, memory photo frames, hampers & bespoke handcrafted creations.</p>
                     <div class="slider-cta-group">
                        <a href="shop.php" class="btn"><i class="fas fa-gift"></i> Explore Shop</a>
                        <a href="https://api.whatsapp.com/send?phone=<?php echo $SiteWa1; ?>&text=Hi%20Shruti%21%20I%20would%20love%20to%20discuss%20a%20custom%20gift%20order." target="_blank" class="whatsapp-btn"><i class="fab fa-whatsapp"></i> Custom Order</a>
                     </div>
                  </div>
               </div>
            <?php endforeach; ?>
         </div>

         <div class="controls" aria-hidden="true">
            <button type="button" class="prev" aria-label="Previous Slide"><i class="fas fa-chevron-left"></i></button>
            <button type="button" class="next" aria-label="Next Slide"><i class="fas fa-chevron-right"></i></button>
         </div>

         <div class="dots" role="tablist" aria-label="Slider pagination">
            <?php foreach ($SliderItems as $Idx => $Slide): ?>
               <button
                  type="button"
                  class="dot <?php echo $Idx === 0 ? 'active' : ''; ?>"
                  data-index="<?php echo (int)$Idx; ?>"
                  aria-label="Go to slide <?php echo (int)($Idx + 1); ?>"
               ></button>
            <?php endforeach; ?>
         </div>
      </div>
   <?php endif; ?>
</section>

<!-- Trust & Value Proposition Bar -->
<div class="trust-bar">
   <div class="trust-bar-grid">
      <div class="trust-card">
         <div class="trust-icon"><i class="fas fa-heart"></i></div>
         <div class="trust-content">
            <h4>200% Handcrafted</h4>
            <p>Every single item is made by hand with precision and heart.</p>
         </div>
      </div>
      <div class="trust-card">
         <div class="trust-icon"><i class="fas fa-paint-brush"></i></div>
         <div class="trust-content">
            <h4>Custom Personalized</h4>
            <p>Tailor your photos, names, dates, and special heartfelt messages.</p>
         </div>
      </div>
      <div class="trust-card">
         <div class="trust-icon"><i class="fas fa-box-open"></i></div>
         <div class="trust-content">
            <h4>Secure Aesthetic Packing</h4>
            <p>Packed with gift wraps, ribbons, and sturdy protection for transit.</p>
         </div>
      </div>
      <div class="trust-card">
         <div class="trust-icon"><i class="fas fa-truck-fast"></i></div>
         <div class="trust-content">
            <h4>All-India Delivery</h4>
            <p>Reliable door-step shipping to make memories anywhere across India.</p>
         </div>
      </div>
   </div>
</div>

<!-- Category Showcase Grid -->
<div class="category-showcase">
   <h2 class="title">Popular Categories</h2>
   <p class="subtitle-desc">Browse through our handmade collections curated for birthdays, anniversaries, and all special occasions.</p>

   <div class="category-grid">
      <a href="shop.php?category=<?php echo urlencode('Greeting Cards'); ?>" class="category-card">
         <div class="cat-icon"><i class="fas fa-envelope-open-text"></i></div>
         <span>Greeting Cards</span>
      </a>
      <a href="shop.php?category=<?php echo urlencode('Photo Frames'); ?>" class="category-card">
         <div class="cat-icon"><i class="fas fa-portrait"></i></div>
         <span>Photo Frames</span>
      </a>
      <a href="shop.php?category=<?php echo urlencode('Gift Hampers'); ?>" class="category-card">
         <div class="cat-icon"><i class="fas fa-gift"></i></div>
         <span>Gift Hampers</span>
      </a>
      <a href="shop.php?category=<?php echo urlencode('Polaroids'); ?>" class="category-card">
         <div class="cat-icon"><i class="fas fa-camera-retro"></i></div>
         <span>Polaroids</span>
      </a>
      <a href="shop.php?category=<?php echo urlencode('Photo Albums'); ?>" class="category-card">
         <div class="cat-icon"><i class="fas fa-book-open"></i></div>
         <span>Photo Albums</span>
      </a>
      <a href="shop.php?category=<?php echo urlencode('Wall Calendars'); ?>" class="category-card">
         <div class="cat-icon"><i class="fas fa-calendar-alt"></i></div>
         <span>Calendars</span>
      </a>
   </div>
</div>

<!-- About Section -->
<section class="about" id="about">
    <div class="image">
        <img src="assets/images/blog-1.jpg" alt="Shruti's Craft Studio">
    </div>

    <div class="content">
        <span class="badge-tag badge-handmade"><i class="fas fa-hand-holding-heart"></i> Our Story</span>
        <h3>Welcome to Shruti's Craft Corner</h3>
        <p>
           Hello! I'm <strong>Shruti Dyawarshetti</strong>, founder of Shruti's Craft Corner. Together with my sister Shreya, we turn feelings and cherished memories into tangible, handmade keepsakes. 
        </p>
        <p>
           From vintage photo albums, custom greeting cards, and bespoke gift hampers to personalized desk calendars and polaroid collections — everything is carefully created by hand to bring joy to your loved ones.
        </p>
        <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
            <a href="about.php" class="btn"><i class="fas fa-sparkles"></i> Meet The Artisans</a>
            <a href="shop.php" class="option-btn"><i class="fas fa-box-open"></i> View All Products</a>
        </div>
    </div>
</section>

<!-- Featured Products Section -->
<section class="products">
   <h2 class="title">Featured Creations</h2>
   <p class="subtitle-desc">Hand-picked treasures crafted with premium art materials and unmatched passion.</p>

   <div class="box-container">
      <?php
         // Load user's favorite product IDs for heart icons
         $IndexFavIds = [];
         if (!empty($UserId) && isset($Conn) && $Conn) {
            $IndexUIdVal = 'usr-' . $UserId;
            $IndexFavRes = mysqli_query($Conn, "SELECT p.ProductId FROM `tblfavorites` f INNER JOIN `tblproducts` p ON p.ProductUId = f.ProductUId WHERE f.UserUId = '$IndexUIdVal'");
            if ($IndexFavRes) {
               while ($IndexFavRow = mysqli_fetch_assoc($IndexFavRes)) {
                  $IndexFavIds[] = (int)$IndexFavRow['ProductId'];
               }
            }
         }

         $SelectProducts = mysqli_query($Conn, "SELECT ProductId AS id, Name AS name, Price AS price, Description AS description, Category AS category, ImagePath AS image FROM `tblproducts` WHERE Status = 'Active' ORDER BY ProductId DESC LIMIT 6");
         if($SelectProducts && mysqli_num_rows($SelectProducts) > 0){
            while($FetchProduct = mysqli_fetch_assoc($SelectProducts)){
               $ProductId          = (int)($FetchProduct['id'] ?? 0);
               $ProductName        = (string)($FetchProduct['name'] ?? '');
               $ProductPrice       = (int)($FetchProduct['price'] ?? 0);
               $ProductImage       = (string)($FetchProduct['image'] ?? '');
               $ProductCategory    = (string)($FetchProduct['category'] ?? '');
               $ProductDescription = (string)($FetchProduct['description'] ?? '');

               $WaMessage = urlencode('Hi! I am interested in custom order / inquiry for "' . $ProductName . '" (₹' . $ProductPrice . '). Could you please share customization details?');
               $WaTargetPhone = !empty($SiteWa1) ? $SiteWa1 : '919028565352';
               $WaLink = "https://api.whatsapp.com/send?phone=$WaTargetPhone&text=$WaMessage";
               $IsFav = in_array($ProductId, $IndexFavIds);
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
         }else{
            echo '<div class="empty-state" style="grid-column: 1/-1;"><i class="fas fa-box-open"></i><h3>No creations found</h3><p>New handmade products will be added soon!</p></div>';
         }
      ?>
   </div>

   <div style="text-align: center; margin-top: 2.5rem;">
      <a href="shop.php" class="btn" style="padding: 0.9rem 2.25rem; font-size: 1rem;">
         <i class="fas fa-th"></i> View All Products
      </a>
   </div>
</section>

<!-- Customer Reviews Section -->
<div class="reviews-section">
   <h2 class="title">What Our Customers Say</h2>
   <p class="subtitle-desc">Real stories and love from our craft family across India.</p>

   <div class="reviews-grid">
      <div class="review-card">
         <div>
            <div class="review-stars">
               <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
            </div>
            <p class="review-text">"The customized anniversary album exceeded all my expectations! Shruti's attention to detail with the polaroids and vintage lettering made it so special."</p>
         </div>
         <div class="review-author">
            <div class="review-avatar">A</div>
            <div>
               <h5>Ananya Patel</h5>
               <span>Mumbai, India</span>
            </div>
         </div>
      </div>

      <div class="review-card">
         <div>
            <div class="review-stars">
               <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
            </div>
            <p class="review-text">"Ordered a birthday greeting card and a customized hamper. The packaging was so aesthetic and delivered right on time. Highly recommended!"</p>
         </div>
         <div class="review-author">
            <div class="review-avatar">R</div>
            <div>
               <h5>Rohan Kulkarni</h5>
               <span>Pune, India</span>
            </div>
         </div>
      </div>

      <div class="review-card">
         <div>
            <div class="review-stars">
               <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
            </div>
            <p class="review-text">"Amazing craftsmanship and smooth WhatsApp communication for customization. Shruti understood exactly what I needed for my sister's wedding gift."</p>
         </div>
         <div class="review-author">
            <div class="review-avatar">P</div>
            <div>
               <h5>Pooja Sharma</h5>
               <span>Solapur, India</span>
            </div>
         </div>
      </div>
   </div>
</div>

<!-- Custom Order CTA Banner -->
<section class="home-contact">
   <div class="content">
      <span class="badge-tag" style="background: rgba(255,255,255,0.15); color: #fff; margin-bottom: 1rem;"><i class="fas fa-magic"></i> Have A Custom Concept?</span>
      <h3>Looking for a Bespoke Custom Gift?</h3>
      <p>Have specific photos, themes, or personalized messages in mind? We love creating customized craft orders tailored specifically for you.</p>
      <div class="cta-buttons">
         <a href="contact.php" class="btn" style="background: var(--primary);"><i class="fas fa-paper-plane"></i> Send Custom Request</a>
         <a href="https://api.whatsapp.com/send?phone=<?php echo $SiteWa1; ?>&text=Hi%20Shruti%21%20I%20have%20an%20idea%20for%20a%20custom%20order." target="_blank" class="whatsapp-btn"><i class="fab fa-whatsapp"></i> Chat on WhatsApp</a>
      </div>
   </div>
</section>

<?php include_once 'footer.php'; ?>

</body>
</html>

