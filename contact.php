<?php

include_once 'db.php';


if(isset($_POST['Send'])){

    $Name = mysqli_real_escape_string($Conn, trim(strip_tags($_POST['Name'] ?? '')));
    $Email = mysqli_real_escape_string($Conn, trim(strip_tags($_POST['Email'] ?? '')));
    $Number = mysqli_real_escape_string($Conn, trim(strip_tags($_POST['Number'] ?? '')));
    $Msg = mysqli_real_escape_string($Conn, trim(strip_tags($_POST['Message'] ?? '')));

    if(!empty($Name) && !empty($Email) && !empty($Msg)){
        $SelectMessage = mysqli_query($Conn, "SELECT * FROM `tblcontactus` WHERE Name = '$Name' AND Email = '$Email' AND Number = '$Number' AND Message = '$Msg'");

        if($SelectMessage && mysqli_num_rows($SelectMessage) > 0){
            $Message[] = 'You have already sent this message!';
        }else{
            $CurrentUserId = !empty($UserId) ? $UserId : null;
            $AuthUId = !empty($CurrentUserId) ? 'usr-' . $CurrentUserId : null;
            
            $InsQuery = "INSERT INTO `tblcontactus` (MessageUId, UserUId, Name, Email, Number, Message) VALUES (UUID(), " . ($AuthUId ? "'$AuthUId'" : "NULL") . ", '$Name', '$Email', '$Number', '$Msg')";
            
            if(mysqli_query($Conn, $InsQuery)){
                $Message[] = 'Your message has been sent successfully! We will get back to you soon.';
            }else{
                $Message[] = 'Could not send message. Please try again.';
            }
        }
    }else{
        $Message[] = 'Please fill out all required fields!';
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Contact & Custom Inquiries — Shruti's Craft Corner</title>
   <link rel="icon" type="image/png" href="assets/images/favicon.png">

   <!-- Open Graph / Facebook / WhatsApp -->
   <meta property="og:type"             content="website">
   <meta property="og:site_name"        content="Shruti's Craft Corner">
   <meta property="og:title"            content="Contact &amp; Custom Inquiries — Shruti's Craft Corner">
   <meta property="og:description"      content="Get in touch with Shruti's Craft Corner for custom orders, inquiries, and handmade gift ideas in Solapur, Maharashtra.">
   <meta property="og:url"              content="<?php echo 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '/'); ?>">
   <meta property="og:image"            content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:secure_url" content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:type"       content="image/png">
   <meta property="og:image:width"      content="600">
   <meta property="og:image:height"     content="600">
   <meta property="og:locale"           content="en_IN">

   <!-- Twitter Cards -->
   <meta name="twitter:card"        content="summary_large_image">
   <meta name="twitter:title"       content="Contact &amp; Custom Inquiries — Shruti's Craft Corner">
   <meta name="twitter:description" content="Get in touch with Shruti's Craft Corner for custom orders, inquiries, and handmade gift ideas in Solapur, Maharashtra.">
   <meta name="twitter:image"       content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">

   <!-- Canonical URL -->
   <link rel="canonical" href="https://shrutiscraftcorner.ct.ws/contact.php">

   <!-- Font Awesome -->
   <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">

   <!-- Custom CSS -->
   <link rel="stylesheet" href="assets/css/style.css">

</head>
<body class="contact-page">
   
<?php include_once 'header.php'; ?>

<!-- Heading Start -->
<section class="heading">
    <h3>Get In Touch</h3>
    <p><a href="index.php">Home</a> / Contact Us</p>
</section>
<!-- Heading End -->

<!-- Contact Section Start -->
<section class="contact-section">

    <div class="contact-container">

        <!-- Left Column: Contact Information Card -->
        <div class="contact-info-card">
            <h3>Let's Connect</h3>
            <p class="subtitle">Have a custom order idea or question? Reach out to us directly or send us a message.</p>
            
            <div class="info-item">
                <div class="icon-chip"><i class="fas fa-map-marker-alt"></i></div>
                <div class="info-text">
                    <h4>Studio Location</h4>
                    <p><?php echo htmlspecialchars($SiteAddress ?? 'Solapur, Maharashtra, India'); ?></p>
                </div>
            </div>

            <div class="info-item">
                <div class="icon-chip"><i class="fas fa-phone-alt"></i></div>
                <div class="info-text">
                    <h4>Call / WhatsApp</h4>
                    <?php if(!empty($SitePhone1)): ?>
                        <p><a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $SitePhone1)); ?>"><?php echo htmlspecialchars($SitePhone1); ?></a></p>
                    <?php endif; ?>
                    <?php if(!empty($SitePhone2)): ?>
                        <p><a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $SitePhone2)); ?>"><?php echo htmlspecialchars($SitePhone2); ?></a></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="info-item">
                <div class="icon-chip"><i class="fas fa-envelope"></i></div>
                <div class="info-text">
                    <h4>Email Address</h4>
                    <p><a href="mailto:<?php echo htmlspecialchars($SiteEmail ?? 'shrutiscraftcorner@gmail.com'); ?>"><?php echo htmlspecialchars($SiteEmail ?? 'shrutiscraftcorner@gmail.com'); ?></a></p>
                </div>
            </div>

            <div class="info-item">
                <div class="icon-chip"><i class="fas fa-clock"></i></div>
                <div class="info-text">
                    <h4>Working Hours</h4>
                    <p><?php echo htmlspecialchars($SiteHours ?? 'Mon – Sat: 9:00 AM – 8:00 PM'); ?></p>
                </div>
            </div>

            <div class="contact-wa-action">
                <a 
                    href="https://api.whatsapp.com/send?phone=<?php echo $SiteWa1; ?>&text=Hi%20Shruti%21%20I%20would%20like%20to%20inquire%20about%20a%20custom%20craft%20order." 
                    target="_blank" 
                    class="whatsapp-btn"
                >
                    <i class="fab fa-whatsapp"></i> Chat Live on WhatsApp
                </a>
            </div>
        </div>

        <!-- Right Column: Message Form -->
        <div class="contact-form-card">
            <h3>Send A Message</h3>
            <p class="subtitle">Fill out the form below and we will get back to you promptly.</p>

            <form action="" method="POST">
                <div class="form-group">
                    <label for="name">Your Name *</label>
                    <input type="text" id="name" name="Name" placeholder="Enter your full name" class="form-control" value="<?php echo htmlspecialchars((string)($UserName ?? ($user_name ?? '')), ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="Email" placeholder="Enter your email" class="form-control" value="<?php echo htmlspecialchars((string)($UserEmail ?? ($user_email ?? '')), ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="number">Phone / WhatsApp Number *</label>
                    <input type="tel" id="number" name="Number" pattern="[0-9]{10}" placeholder="10-digit mobile number" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="message">Your Message or Custom Craft Idea *</label>
                    <textarea id="message" name="Message" class="form-control" placeholder="Describe your requirement (e.g. Memory Album, Custom Scrapbook, Birthday Hamper...)" required rows="4"></textarea>
                </div>

                <button type="submit" name="Send" class="btn send-msg-btn">
                    <i class="fas fa-paper-plane"></i> Send Message
                </button>
            </form>
        </div>

    </div>

</section>
<!-- Contact Section End -->

<?php include_once 'footer.php'; ?>

</body>
</html>

