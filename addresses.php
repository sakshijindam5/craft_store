<?php
include_once 'db.php';

if(empty($UserId)){
   header('location:login.php');
   exit();
}

$CurrentUserId = $UserId;
$Message = [];
$Addresses = [];
$addresses = $Addresses;
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>My Saved Addresses — Shruti's Craft Corner</title>
   <link rel="icon" type="image/png" href="assets/images/favicon.png">

   <!-- Open Graph / Facebook / WhatsApp -->
   <meta property="og:type"             content="website">
   <meta property="og:site_name"        content="Shruti's Craft Corner">
   <meta property="og:title"            content="My Saved Addresses — Shruti's Craft Corner">
   <meta property="og:description"      content="Manage your saved delivery addresses at Shruti's Craft Corner.">
   <meta property="og:image"            content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:secure_url" content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">
   <meta property="og:image:type"       content="image/png">
   <meta property="og:locale"           content="en_IN">
   <meta name="robots"                  content="noindex, nofollow">

   <!-- Twitter Cards -->
   <meta name="twitter:card"        content="summary_large_image">
   <meta name="twitter:title"       content="My Saved Addresses — Shruti's Craft Corner">
   <meta name="twitter:description" content="Manage your saved delivery addresses at Shruti's Craft Corner.">
   <meta name="twitter:image"       content="https://shrutiscraftcorner.ct.ws/assets/images/favicon.png">

   <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
   <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="addresses-page">
   
   <?php include_once 'header.php'; ?>

   <section class="heading">
      <h3>Address Book</h3>
      <p><a href="index.php">Home</a> / Manage Addresses</p>
   </section>

   <section class="address-section">
      <div class="address-layout">
         
         <!-- Add New Address Card -->
         <div class="checkout-card">
            <h3><i class="fas fa-plus-circle" style="color: var(--primary);"></i> Add New Address</h3>
            
            <form action="" method="POST">
               <div class="form-grid">
                  <div class="form-group">
                     <label for="name">Full Name *</label>
                     <input type="text" name="Name" id="name" required class="form-control" placeholder="Recipient's Name" value="<?php echo htmlspecialchars((string)($UserName ?? ($user_name ?? '')), ENT_QUOTES, 'UTF-8'); ?>">
                  </div>
                  <div class="form-group">
                     <label for="number">Phone Number *</label>
                     <input type="tel" name="Number" id="number" required class="form-control" pattern="[0-9]{10}" placeholder="10-digit mobile">
                  </div>
                  <div class="form-group full-width">
                     <label for="email">Email Address *</label>
                     <input type="email" name="Email" id="email" required class="form-control" placeholder="your.email@example.com" value="<?php echo htmlspecialchars((string)($UserEmail ?? ($user_email ?? '')), ENT_QUOTES, 'UTF-8'); ?>">
                  </div>
                  <div class="form-group full-width">
                     <label for="address_line1">Address Line 1 *</label>
                     <input type="text" name="AddressLine1" id="address_line1" required class="form-control" placeholder="House/Flat No., Building">
                  </div>
                  <div class="form-group full-width">
                     <label for="address_line2">Address Line 2 (Optional)</label>
                     <input type="text" name="AddressLine2" id="address_line2" class="form-control" placeholder="Street, Colony, Landmark">
                  </div>
                  <div class="form-group">
                     <label for="city">City *</label>
                     <input type="text" name="City" id="city" required class="form-control" placeholder="City">
                  </div>
                  <div class="form-group">
                     <label for="state">State *</label>
                     <input type="text" name="State" id="state" required class="form-control" placeholder="State">
                  </div>
                  <div class="form-group">
                     <label for="postal_code">Postal Code *</label>
                     <input type="text" name="PostalCode" id="postal_code" required class="form-control" placeholder="PIN Code">
                  </div>
                  <div class="form-group">
                     <label for="country">Country *</label>
                     <input type="text" name="Country" id="country" required class="form-control" value="India">
                  </div>
                  <div class="form-group full-width">
                     <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="IsDefault" id="is_default" value="1" style="width: 18px; height: 18px; accent-color: var(--primary);">
                        <span>Set as primary default address</span>
                     </label>
                  </div>
               </div>

               <div style="margin-top: 1.5rem;">
                  <button type="submit" name="SaveAddress" class="btn" style="width: 100%; padding: 0.85rem;">
                     <i class="fas fa-save"></i> Save Address
                  </button>
               </div>
            </form>
         </div>

         <!-- Saved Addresses List -->
         <div>
            <h3 style="font-family: var(--font-serif); font-size: 1.5rem; margin-bottom: 1.25rem;">
               <i class="fas fa-map-marked-alt" style="color: var(--primary);"></i> Saved Addresses (<?php echo count($Addresses); ?>)
            </h3>

            <?php if (empty($Addresses)): ?>
               <div class="empty-state" style="margin: 0;">
                  <i class="fas fa-map-marker-alt"></i>
                  <h4>No Saved Addresses</h4>
                  <p>Add your home or gift delivery address using the form.</p>
               </div>
            <?php else: ?>
               <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                  <?php foreach ($Addresses as $AddressItem): ?>
                     <div class="address-card-modern <?php echo $AddressItem['is_default'] ? 'is-default' : ''; ?>">
                        <h4>
                           <?php echo htmlspecialchars($AddressItem['name']); ?>
                           <?php if ($AddressItem['is_default']): ?>
                              <span class="badge-handmade" style="margin-left: 8px; font-size: 0.72rem; padding: 2px 8px;">Default Address</span>
                           <?php endif; ?>
                        </h4>
                        
                        <p><i class="fas fa-home" style="color: var(--primary); width: 18px;"></i> <?php echo htmlspecialchars($AddressItem['address_line1']); ?><?php if (!empty($AddressItem['address_line2'])) echo ', ' . htmlspecialchars($AddressItem['address_line2']); ?></p>
                        <p><i class="fas fa-city" style="color: var(--primary); width: 18px;"></i> <?php echo htmlspecialchars($AddressItem['city'] . ', ' . $AddressItem['state'] . ' - ' . $AddressItem['postal_code']); ?>, <?php echo htmlspecialchars($AddressItem['country']); ?></p>
                        <p><i class="fas fa-phone" style="color: var(--primary); width: 18px;"></i> <?php echo htmlspecialchars($AddressItem['number']); ?></p>
                        <p><i class="fas fa-envelope" style="color: var(--primary); width: 18px;"></i> <?php echo htmlspecialchars($AddressItem['email']); ?></p>
                        
                        <div class="address-actions-row">
                           <?php if (!$AddressItem['is_default']): ?>
                              <form action="" method="POST" style="display: inline;">
                                 <input type="hidden" name="AddressId" value="<?php echo (int)$AddressItem['id']; ?>">
                                 <button type="submit" name="SetDefault" class="option-btn" style="padding: 0.4rem 0.9rem; font-size: 0.82rem;">
                                    <i class="fas fa-check"></i> Make Default
                                 </button>
                              </form>
                           <?php endif; ?>
                           <form action="" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this address?');">
                              <input type="hidden" name="AddressId" value="<?php echo (int)$AddressItem['id']; ?>">
                              <button type="submit" name="DeleteAddress" class="delete-btn" style="padding: 0.4rem 0.9rem; font-size: 0.82rem;">
                                 <i class="fas fa-trash-alt"></i> Delete
                              </button>
                           </form>
                        </div>
                     </div>
                  <?php endforeach; ?>
               </div>
            <?php endif; ?>
         </div>

      </div>
   </section>

   <?php include_once 'footer.php'; ?>

</body>
</html>
