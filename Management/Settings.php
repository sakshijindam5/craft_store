<?php
$pageTitle = "Store Settings";
include_once("Header.php");

// Fetch settings
$setRes = mysqli_query($conn, "SELECT * FROM tblsettings WHERE Status = 'Active' LIMIT 1");
$stg = ($setRes) ? (mysqli_fetch_assoc($setRes) ?: []) : [];
?>

<div class="admin-card">
    <div class="card-header">
        <span><i class="fas fa-sliders-h me-1"></i> Configuration Details</span>
    </div>
    <div class="card-body p-4">
        <form id="settingsForm" enctype="multipart/form-data">
            <input type="hidden" name="flag" value="update_settings">

            <div class="row g-3">
                <!-- Store Name -->
                <div class="col-md-12">
                    <label class="form-label fw-bold small text-uppercase">Store / Brand Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="store_name" value="<?php echo htmlspecialchars($stg['SchoolName'] ?? 'Shruti\'s Craft Corner'); ?>" required>
                </div>

                <!-- Primary Phone / WhatsApp 1 -->
                <div class="col-md-6">
                    <label class="form-label fw-bold small text-uppercase">
                        <i class="fab fa-whatsapp text-success me-1"></i> Primary WhatsApp / Phone No. 1 <span class="text-danger">*</span>
                        <i class="fas fa-info-circle text-muted ms-1" style="cursor: help;" data-bs-toggle="tooltip" data-bs-placement="top" title="Primary contact number displayed in header, footer, product customization, and floating WhatsApp."></i>
                    </label>
                    <input type="text" class="form-control" name="store_phone" value="<?php echo htmlspecialchars($stg['SchoolPhone'] ?? '+91 9028565352'); ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="Primary contact number displayed in header, footer, product customization, and floating WhatsApp." required>
                </div>

                <!-- Secondary Phone / WhatsApp 2 -->
                <div class="col-md-6">
                    <label class="form-label fw-bold small text-uppercase">
                        <i class="fab fa-whatsapp text-success me-1"></i> Secondary WhatsApp / Phone No. 2
                        <i class="fas fa-info-circle text-muted ms-1" style="cursor: help;" data-bs-toggle="tooltip" data-bs-placement="top" title="Secondary contact number displayed in footer and contact page. Leave empty if only using one number."></i>
                    </label>
                    <input type="text" class="form-control" name="store_phone_2" value="<?php echo htmlspecialchars($stg['SchoolPhone2'] ?? '+91 7588245258'); ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="Secondary contact number displayed in footer and contact page. Leave empty if only using one number.">
                </div>

                <!-- Support Email -->
                <div class="col-md-6">
                    <label class="form-label fw-bold small text-uppercase">Support Email Address</label>
                    <input type="email" class="form-control" name="store_email" value="<?php echo htmlspecialchars($stg['SchoolEmail'] ?? 'shrutiscraftcorner@gmail.com'); ?>">
                </div>

                <!-- Working Hours -->
                <div class="col-md-6">
                    <label class="form-label fw-bold small text-uppercase">Business / Working Hours</label>
                    <input type="text" class="form-control" name="office_hours" value="<?php echo htmlspecialchars($stg['OfficeHours'] ?? 'Mon - Sat: 9:00 AM - 8:00 PM'); ?>">
                </div>

                <!-- Address -->
                <div class="col-12">
                    <label class="form-label fw-bold small text-uppercase">Store / Workshop Address</label>
                    <textarea class="form-control" name="store_address" rows="2"><?php echo htmlspecialchars($stg['SchoolAddress'] ?? 'Solapur, Maharashtra, India'); ?></textarea>
                </div>

                <!-- Social Profiles Section -->
                <div class="col-12 mt-4">
                    <h6 class="fw-bold mb-3" style="color: var(--admin-dark);"><i class="fas fa-share-alt me-2" style="color: var(--admin-primary);"></i> Social Media Channels</h6>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold small text-uppercase"><i class="fab fa-facebook text-primary me-1"></i> Facebook Page URL</label>
                    <input type="url" class="form-control" name="facebook" value="<?php echo htmlspecialchars($stg['SocialFacebook'] ?? ''); ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold small text-uppercase"><i class="fab fa-instagram text-danger me-1"></i> Instagram Profile URL</label>
                    <input type="url" class="form-control" name="instagram" value="<?php echo htmlspecialchars($stg['SocialInstagram'] ?? 'https://www.instagram.com/shrutis_craft_corner?igsh=MWhvam45MXN4cXBudQ=='); ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold small text-uppercase"><i class="fab fa-youtube text-danger me-1"></i> YouTube Channel URL</label>
                    <input type="url" class="form-control" name="youtube" value="<?php echo htmlspecialchars($stg['SocialYoutube'] ?? ''); ?>">
                </div>
            </div>

            <hr class="my-4" style="border-color: var(--admin-border);">

            <div class="d-flex justify-content-end">
                <button type="submit" class="btn-admin-primary px-4 py-2" id="btnSaveSettings" data-bs-toggle="tooltip" data-bs-placement="top" title="Save Store Settings">
                    <i class="fas fa-save me-1"></i> <span id="btnSaveSettingsText">Save Settings</span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php include_once("Footer.php"); ?>

<script>
$(document).ready(function() {
    $('#settingsForm').on('submit', function(e) {
        e.preventDefault();
        var formData = new FormData(this);
        $('#btnSaveSettings').prop('disabled', true);
        $('#btnSaveSettingsText').text('Saving...');

        $.ajax({
            url: 'SettingsOperations.php',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(res) {
                $('#btnSaveSettings').prop('disabled', false);
                $('#btnSaveSettingsText').text('Save Settings');
                if (res.status === 'success') {
                    alertify.success('Store settings saved successfully!');
                } else {
                    alertify.error(res.message);
                }
            },
            error: function() {
                $('#btnSaveSettings').prop('disabled', false);
                $('#btnSaveSettingsText').text('Save Settings');
                alertify.error('An error occurred while saving settings.');
            }
        });
    });
});
</script>
