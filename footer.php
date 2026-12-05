<footer class="footer">

    <div class="box-container">

        <!-- Column 1: Brand Story & Mission -->
        <div class="box footer-brand">
            <h3 style="font-family: var(--font-cursive); font-size: 1.75rem; color: var(--primary-light);"><?php echo htmlspecialchars($SiteName ?? 'Shruti\'s Craft Corner'); ?></h3>
            <p>
                Handmade with love and passion in Solapur. We specialize in customized greeting cards, vintage memory albums, bespoke frames, polaroids, and personalized gift hampers for all your cherished moments.
            </p>
            <?php if (!empty($SiteInsta)): ?>
            <div style="margin-top: 1rem;">
                <a href="<?php echo htmlspecialchars($SiteInsta); ?>" target="_blank" style="display: inline-flex; align-items: center; gap: 8px; color: #e879f9; font-weight: 600;">
                    <i class="fab fa-instagram" style="font-size: 1.2rem; color: #e879f9;"></i> Follow on Instagram
                </a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Column 2: Quick Links -->
        <div class="box">
            <h3>Explore</h3>
            <a href="index.php"><i class="fas fa-chevron-right"></i> Home</a>
            <a href="shop.php"><i class="fas fa-chevron-right"></i> All Products</a>
            <a href="about.php"><i class="fas fa-chevron-right"></i> About Us</a>
            <a href="contact.php"><i class="fas fa-chevron-right"></i> Contact & Custom Orders</a>
        </div>

        <!-- Column 3: Customer Account & Orders -->
        <div class="box">
            <h3>My Account</h3>
            <a href="cart.php"><i class="fas fa-chevron-right"></i> Shopping Cart</a>
            <a href="orders.php"><i class="fas fa-chevron-right"></i> Track Orders</a>
            <a href="favorites.php"><i class="fas fa-chevron-right"></i> My Favourites</a>
            <a href="addresses.php"><i class="fas fa-chevron-right"></i> Saved Addresses</a>
            <?php if(!empty($UserId)): ?>
                <a href="logout.php"><i class="fas fa-chevron-right"></i> Logout</a>
            <?php else: ?>
                <a href="login.php"><i class="fas fa-chevron-right"></i> Login / Register</a>
            <?php endif; ?>
        </div>

        <!-- Column 4: Contact & Custom Inquiries -->
        <div class="box contact-box">
            <h3>Get In Touch</h3>
            <!-- WhatsApp No 1 -->
            <?php if(!empty($SitePhone1)): ?>
                <a href="https://api.whatsapp.com/send?phone=<?php echo $SiteWa1; ?>&text=Hi%20Shruti%21%20I%20came%20across%20your%20craft%20store%20and%20would%20love%20to%20discuss%20a%20custom%20order." target="_blank" title="Chat on WhatsApp">
                    <i class="fab fa-whatsapp" style="color: #25D366;"></i> <span><?php echo htmlspecialchars($SitePhone1); ?></span>
                </a>
            <?php endif; ?>
            
            <!-- WhatsApp No 2 (If provided in Management Settings) -->
            <?php if(!empty($SitePhone2)): ?>
                <a href="https://api.whatsapp.com/send?phone=<?php echo $SiteWa2; ?>&text=Hi%20Shruti%21%20I%20came%20across%20your%20craft%20store%20and%20would%20love%20to%20discuss%20a%20custom%20order." target="_blank" title="Chat on WhatsApp">
                    <i class="fab fa-whatsapp" style="color: #25D366;"></i> <span><?php echo htmlspecialchars($SitePhone2); ?></span>
                </a>
            <?php endif; ?>

            <?php if(!empty($SiteEmail)): ?>
                <a href="mailto:<?php echo htmlspecialchars($SiteEmail); ?>" target="_blank">
                    <i class="fas fa-envelope"></i> <span><?php echo htmlspecialchars($SiteEmail); ?></span>
                </a>
            <?php endif; ?>

            <?php if(!empty($SiteAddress)): ?>
                <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($SiteAddress); ?>" target="_blank">
                    <i class="fas fa-map-marker-alt"></i> <span><?php echo htmlspecialchars($SiteAddress); ?></span>
                </a>
            <?php endif; ?>
        </div>

    </div>

    <div class="footer-divider"></div>
    
    <div class="credit">
        © <?php echo date('Y'); ?> <strong><?php echo htmlspecialchars($SiteName ?? 'Shruti\'s Craft Corner'); ?></strong>. All Rights Reserved. Crafted with <i class="fas fa-heart" style="color: #ef4444;"></i> for art lovers.
    </div>
    
</footer>

<!-- Floating WhatsApp Support Button -->
<a 
    href="https://api.whatsapp.com/send?phone=<?php echo $SiteWa1; ?>&text=Hi%20Shruti%27s%20Craft%20Corner%21%20I%20am%20interested%20in%20custom%20handmade%20gifts.%20Can%20you%20help%20me%3F" 
    target="_blank" 
    rel="noopener noreferrer" 
    class="floating-whatsapp"
    title="Need a Custom Gift? Chat on WhatsApp"
>
    <i class="fab fa-whatsapp"></i>
</a>

<script src="assets/js/script.js"></script>