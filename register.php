<?php

include_once 'db.php';

if(isset($_POST['Submit'])){

   $FilterName = filter_var($_POST['Name'] ?? '', FILTER_SANITIZE_STRING);
   $Name = mysqli_real_escape_string($Conn, $FilterName);
   $FilterEmail = filter_var($_POST['Email'] ?? '', FILTER_SANITIZE_STRING);
   $Email = mysqli_real_escape_string($Conn, $FilterEmail);
   $FilterPass = filter_var($_POST['Pass'] ?? '', FILTER_SANITIZE_STRING);
   $Pass = mysqli_real_escape_string($Conn, md5($FilterPass));
   $FilterCpass = filter_var($_POST['Cpass'] ?? '', FILTER_SANITIZE_STRING);
   $Cpass = mysqli_real_escape_string($Conn, md5($FilterCpass));

   $SelectUsers = mysqli_query($Conn, "SELECT * FROM `tblusers` WHERE Email = '$Email' OR Username = '$Name'");

   if($SelectUsers && mysqli_num_rows($SelectUsers) > 0){
      $Message[] = 'User already exists with this email address or name!';
   }else{
      if($Pass != $Cpass){
         $Message[] = 'Confirm password does not match!';
      }else{
         $InsUser = mysqli_query($Conn, "INSERT INTO `tblusers` (UserUId, Username, Password, UserType, FirstName, Email, Status) VALUES (UUID(), '$Name', '$Pass', 'User', '$Name', '$Email', 'Active')");
         if($InsUser){
            $Message[] = 'Registered successfully! Please login.';
            header('location:login.php');
            exit();
         }else{
            $Message[] = 'Registration failed. Please try again.';
         }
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
   <title>Create Account — Shruti's Craft Store</title>
   <link rel="icon" type="image/png" href="assets/images/favicon.png">

   <!-- Open Graph / Facebook / WhatsApp -->
   <meta property="og:type"             content="website">
   <meta property="og:site_name"        content="Shruti's Craft Corner">
   <meta property="og:title"            content="Create Account — Shruti's Craft Corner">
   <meta property="og:description"      content="Create your Shruti's Craft Corner account to place custom orders, save favourites, and track deliveries.">
   <meta property="og:image"            content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:secure_url" content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:type"       content="image/png">
   <meta property="og:locale"           content="en_IN">
   <meta name="robots"                  content="noindex, nofollow">

   <!-- Twitter Cards -->
   <meta name="twitter:card"        content="summary_large_image">
   <meta name="twitter:title"       content="Create Account — Shruti's Craft Corner">
   <meta name="twitter:description" content="Create your Shruti's Craft Corner account to place custom orders, save favourites, and track deliveries.">
   <meta name="twitter:image"       content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">

   <!-- Font Awesome -->
   <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">

   <!-- AlertifyJS CSS & JS -->
   <link rel="stylesheet" href="assets/vendor/alertify/alertify.min.css"/>
   <link rel="stylesheet" href="assets/vendor/alertify/default.min.css"/>
   <script src="assets/vendor/alertify/alertify.min.js"></script>

   <!-- Custom CSS -->
   <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">

<?php
if(isset($message) && is_array($message) && !empty($message)){
   echo '<script>';
   echo 'document.addEventListener("DOMContentLoaded", function() {';
   echo '  if(typeof alertify !== "undefined"){';
   echo '    alertify.set("notifier","position", "top-right");';
   foreach($message as $msg){
      $msg_clean = addslashes((string)$msg);
      $is_err = preg_match('/(error|incorrect|failed|invalid|already|cannot|not match)/i', $msg_clean);
      if($is_err){
         echo '    alertify.error("' . $msg_clean . '");';
      }else{
         echo '    alertify.success("' . $msg_clean . '");';
      }
   }
   echo '  }';
   echo '});';
   echo '</script>';
}
?>
   
<div class="form-container">
   <form action="" method="post">
      <a href="index.php" style="display: block; text-decoration: none;">
         <img src="assets/images/favicon.png" alt="Shruti's Craft Store" class="login-logo">
         <h2 class="login-title">Shruti's Craft Corner</h2>
      </a>
      <p class="auth-subtitle">Join our craft community for personalized gifts & seamless tracking.</p>

      <div style="text-align: left; margin-bottom: 0.85rem;">
         <label style="font-size: 0.85rem; font-weight: 600; color: var(--ink-secondary); display: block; margin-bottom: 4px;">Full Name *</label>
         <input type="text" name="Name" class="form-control" pattern="[A-Za-z\s]+" placeholder="Your Name" title="Please enter only alphabets" required autofocus>
      </div>

      <div style="text-align: left; margin-bottom: 0.85rem;">
         <label style="font-size: 0.85rem; font-weight: 600; color: var(--ink-secondary); display: block; margin-bottom: 4px;">Email Address *</label>
         <input type="email" name="Email" class="form-control" placeholder="name@example.com" required>
      </div>

      <div style="text-align: left; margin-bottom: 0.85rem;">
         <label style="font-size: 0.85rem; font-weight: 600; color: var(--ink-secondary); display: block; margin-bottom: 4px;">Create Password *</label>
         <input type="password" name="Pass" class="form-control" placeholder="••••••••" required>
      </div>

      <div style="text-align: left; margin-bottom: 1.25rem;">
         <label style="font-size: 0.85rem; font-weight: 600; color: var(--ink-secondary); display: block; margin-bottom: 4px;">Confirm Password *</label>
         <input type="password" name="Cpass" class="form-control" placeholder="••••••••" required>
      </div>

      <button type="submit" class="btn" name="Submit" style="width: 100%; padding: 0.85rem; font-size: 1rem; margin-bottom: 1.25rem;">
         <i class="fas fa-user-plus"></i> Create Account
      </button>

      <p style="font-size: 0.9rem; color: var(--muted); margin-bottom: 0.75rem;">
         Already have an account? <a href="login.php" style="font-weight: 700;">Login here</a>
      </p>

      <p style="font-size: 0.85rem;">
         <a href="index.php" style="color: var(--muted);"><i class="fas fa-arrow-left"></i> Return to Homepage</a>
      </p>
   </form>
</div>

</body>
</html>