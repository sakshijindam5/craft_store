<?php

include_once 'db.php';


?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>About Us — Shruti's Craft Corner</title>
   <meta name="description" content="Meet Shruti & Shreya Dyawarshetti, the artisans behind Shruti's Craft Corner in Solapur creating handcrafted gifts & memories.">
   <link rel="icon" type="image/png" href="assets/images/favicon.png">

   <!-- Open Graph / Facebook / WhatsApp -->
   <meta property="og:type"             content="website">
   <meta property="og:site_name"        content="Shruti's Craft Corner">
   <meta property="og:title"            content="About Us — Shruti's Craft Corner">
   <meta property="og:description"      content="Meet Shruti &amp; Shreya Dyawarshetti, the artisans behind Shruti's Craft Corner in Solapur creating handcrafted gifts &amp; memories.">
   <meta property="og:url"              content="<?php echo 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '/'); ?>">
   <meta property="og:image"            content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:secure_url" content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:type"       content="image/png">
   <meta property="og:image:width"      content="600">
   <meta property="og:image:height"     content="600">
   <meta property="og:locale"           content="en_IN">

   <!-- Twitter Cards -->
   <meta name="twitter:card"        content="summary_large_image">
   <meta name="twitter:title"       content="About Us — Shruti's Craft Corner">
   <meta name="twitter:description" content="Meet Shruti &amp; Shreya Dyawarshetti, the artisans behind Shruti's Craft Corner in Solapur creating handcrafted gifts &amp; memories.">
   <meta name="twitter:image"       content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">

   <!-- Canonical URL -->
   <link rel="canonical" href="https://shrutiscraftcorner.ct.ws/about.php">

   <!-- Font Awesome -->
   <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
   
   <!-- Custom CSS -->
   <link rel="stylesheet" href="assets/css/style.css">

</head>
<body class="about-page">
   
<?php include_once 'header.php'; ?>

<!-- Heading Start -->
<section class="heading">
    <h3>About Shruti's Craft Corner</h3>
    <p><a href="index.php">Home</a> / Our Story & Artisans</p>
</section>
<!-- Heading End -->

<!-- About Story Section -->
<section class="about" id="about">

    <div class="image">
        <img src="assets/images/blog-1.jpg" alt="Craft Workshop Studio">
    </div>

    <div class="content">
        <span class="badge-tag badge-handmade"><i class="fas fa-heart"></i> Handcrafted In Solapur</span>
        <h3>Turning Precious Moments Into Timeless Keepsakes</h3>
        <p>
           Welcome to <strong>Shruti's Craft Corner</strong>! Founded by <strong>Shruti Dyawarshetti</strong> and co-crafted with sister <strong>Shreya</strong>, our studio is dedicated to the timeless charm of genuine handmade art. In a world full of mass-produced goods, we believe heartfelt handmade gifts create lasting memories that truly touch the soul.
        </p>
        <p>
           Every card is hand-lettered, every photo frame meticulously assembled, and every hamper custom-curated with attention to the smallest artistic details. Whether you are celebrating a birthday, wedding, anniversary, or a simple expression of gratitude, we are here to bring your thoughts to life.
        </p>
        <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
           <a href="shop.php" class="btn"><i class="fas fa-gift"></i> Explore Creations</a>
           <a href="contact.php" class="option-btn"><i class="fas fa-envelope"></i> Send A Message</a>
        </div>
    </div>

</section>

<!-- Values Bar -->
<div class="trust-bar" style="margin-top: 3rem;">
   <div class="trust-bar-grid">
      <div class="trust-card">
         <div class="trust-icon"><i class="fas fa-gem"></i></div>
         <div class="trust-content">
            <h4>Premium Art Materials</h4>
            <p>Acid-free archival papers, rich pigments, and durable vintage frames.</p>
         </div>
      </div>
      <div class="trust-card">
         <div class="trust-icon"><i class="fas fa-comments"></i></div>
         <div class="trust-content">
            <h4>Direct Artisan Chat</h4>
            <p>Collaborate one-on-one with us on WhatsApp to finalize design details.</p>
         </div>
      </div>
      <div class="trust-card">
         <div class="trust-icon"><i class="fas fa-ribbon"></i></div>
         <div class="trust-content">
            <h4>Gift-Ready Packaging</h4>
            <p>Ready to unbox with satin ribbons, custom tags, and sealed with love.</p>
         </div>
      </div>
   </div>
</div>

<!-- Team Section -->
<section class="team" id="team">

   <h1 class="title">Meet Our Creative Team</h1>
   <p class="subtitle-desc">The passionate sisters behind every handmade creation at Shruti's Craft Corner.</p>

   <div class="box-container">

      <!-- Shruti Dyawarshetti -->
      <div class="box">
         <img src="assets/images/nwdn_file_temp_1615733305430 (1).jpg" alt="Shruti Dyawarshetti">
         <h3>Shruti Dyawarshetti</h3>
         <span class="role">Founder & Lead Artisan</span>
         <p>Art director & craft creator with a deep love for vintage scrapbook aesthetics, customized gift hampers, personalized greeting cards, and delivering smiles across India.</p>
         <div class="share">
            <a href="https://api.whatsapp.com/send?phone=<?php echo $SiteWa1; ?>&text=Hi%20Shruti%21%20I%20came%20across%20your%20craft%20store%20and%20would%20love%20to%20discuss%20a%20custom%20order." class="fab fa-whatsapp" target="_blank" title="WhatsApp Shruti"></a>
            <a href="https://www.instagram.com/shruti_dyawarshetti/" class="fab fa-instagram" target="_blank" title="Instagram"></a>
         </div>
      </div>

      <!-- Shreya Dyawarshetti -->
      <div class="box">
         <img src="assets/images/shreya.jpeg" alt="Shreya Dyawarshetti">
         <h3>Shreya Dyawarshetti</h3>
         <span class="role">Creative Designer & Stylist</span>
         <p>Specialist in aesthetic layouts, modern polaroids, custom lettering, flower cards, and ensuring every hamper is wrapped to perfection.</p>
         <div class="share">
            <a href="https://api.whatsapp.com/send?phone=<?php echo $SiteWa2; ?>&text=Hi%20Shreya%21%20I%20would%20love%20to%20discuss%20a%20custom%20gift%20idea." class="fab fa-whatsapp" target="_blank" title="WhatsApp Shreya"></a>
            <a href="https://www.instagram.com/shreya_dyawarshetti/" class="fab fa-instagram" target="_blank" title="Instagram"></a>
         </div>
      </div>

   </div>

</section>

<?php include_once 'footer.php'; ?>

</body>
</html>


