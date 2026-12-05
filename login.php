<?php

include_once 'db.php';

if(isset($_POST['Submit'])){

   $FilterEmail = filter_var($_POST['Email'] ?? '', FILTER_SANITIZE_STRING);
   $Email = mysqli_real_escape_string($Conn, $FilterEmail);
   $FilterPass = filter_var($_POST['Pass'] ?? '', FILTER_SANITIZE_STRING);
   $Pass = mysqli_real_escape_string($Conn, md5($FilterPass));

   $SelectUsers = mysqli_query($Conn, "SELECT * FROM `tblusers` WHERE (Email = '$Email' OR Username = '$Email') AND Password = '$Pass' AND Status != 'Inactive'");

   if($SelectUsers && mysqli_num_rows($SelectUsers) > 0){
      
      $UserRow = mysqli_fetch_assoc($SelectUsers);
      $CookieExpiry = time() + (86400 * 30); // 30 Days

      $UserTypeValue = $UserRow['UserType'] ?? 'User';
      $UserIdValue   = $UserRow['UserId'];
      $UserNameValue = $UserRow['Username'];
      $UserEmailValue= $UserRow['Email'];
      $UserUIdValue  = $UserRow['UserUId'];

      if(strtolower((string)$UserTypeValue) === 'admin'){

         $Message[] = 'Admin accounts cannot log in on the customer website. Please use the Management portal.';

      }elseif(strtolower((string)$UserTypeValue) === 'user'){

         setcookie("UserId",    encryptString((string)$UserIdValue),    $CookieExpiry, "/");
         setcookie("UserName",  encryptString((string)$UserNameValue),  $CookieExpiry, "/");
         setcookie("UserEmail", encryptString((string)$UserEmailValue), $CookieExpiry, "/");

         header('location:index.php');
         exit();

      }else{
         $Message[] = 'No user found with this role!';
      }

   }else{
      $Message[] = 'Incorrect email or password!';
   }

}

?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <meta name="description" content="Login to Shruti's Craft Corner to manage your custom orders, cart, and delivery addresses.">
   <title>Customer Login — Shruti's Craft Store</title>
   <link rel="icon" type="image/png" href="assets/images/favicon.png">

   <!-- Open Graph / Facebook / WhatsApp -->
   <meta property="og:type"             content="website">
   <meta property="og:site_name"        content="Shruti's Craft Corner">
   <meta property="og:title"            content="Customer Login — Shruti's Craft Corner">
   <meta property="og:description"      content="Login to Shruti's Craft Corner to manage your custom orders, cart, and delivery addresses.">
   <meta property="og:image"            content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:secure_url" content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:type"       content="image/png">
   <meta property="og:locale"           content="en_IN">
   <meta name="robots"                  content="noindex, nofollow">

   <!-- Twitter Cards -->
   <meta name="twitter:card"        content="summary_large_image">
   <meta name="twitter:title"       content="Customer Login — Shruti's Craft Corner">
   <meta name="twitter:description" content="Login to Shruti's Craft Corner to manage your custom orders, cart, and delivery addresses.">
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
$LoginMessages = !empty($Message) ? $Message : (!empty($message) ? $message : []);
if(!empty($LoginMessages) && is_array($LoginMessages)){
   echo '<script>';
   echo 'document.addEventListener("DOMContentLoaded", function() {';
   echo '  if(typeof alertify !== "undefined"){';
   echo '    alertify.set("notifier","position", "top-right");';
   foreach($LoginMessages as $msg){
      $msg_clean = addslashes((string)$msg);
      $is_err = preg_match('/(error|incorrect|failed|invalid|already|cannot|not found|no user)/i', $msg_clean);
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
      <p class="auth-subtitle">Welcome back! Please enter your account credentials.</p>

      <div style="text-align: left; margin-bottom: 0.85rem;">
         <label style="font-size: 0.85rem; font-weight: 600; color: var(--ink-secondary); display: block; margin-bottom: 4px;">Email Address</label>
         <input type="email" name="Email" class="form-control" placeholder="name@example.com" required autofocus>
      </div>

      <div style="text-align: left; margin-bottom: 1.25rem;">
         <label style="font-size: 0.85rem; font-weight: 600; color: var(--ink-secondary); display: block; margin-bottom: 4px;">Password</label>
         <input type="password" name="Pass" class="form-control" placeholder="••••••••" required>
      </div>

      <button type="submit" class="btn" name="Submit" style="width: 100%; padding: 0.85rem; font-size: 1rem; margin-bottom: 1.25rem;">
         <i class="fas fa-sign-in-alt"></i> Login to Account
      </button>

      <p style="font-size: 0.9rem; color: var(--muted); margin-bottom: 0.75rem;">
         Don't have an account yet? <a href="register.php" style="font-weight: 700;">Create Account</a>
      </p>

      <p style="font-size: 0.85rem;">
         <a href="index.php" style="color: var(--muted);"><i class="fas fa-arrow-left"></i> Return to Homepage</a>
      </p>
   </form>
</div>

</body>
</html>