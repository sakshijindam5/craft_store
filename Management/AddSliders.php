<?php
$pageTitle = "Home Sliders";
include_once("Header.php");

// Fetch sliders
$slidersRes = mysqli_query($conn, "SELECT SliderId AS id, Title AS title, LinkUrl AS link_url, ImagePath AS image, DisplayOrder AS sort_order, CASE WHEN LOWER(Status) = 'active' THEN 1 ELSE 0 END AS is_active FROM tblsliders ORDER BY DisplayOrder ASC");
?>

<!-- Sliders List Card -->
<div class="admin-card">
    <div class="card-header flex-wrap gap-2">
        <span><i class="fas fa-photo-video me-1"></i> Active Banners</span>
        <span data-bs-toggle="tooltip" data-bs-placement="top" title="Add New Banner Slider">
            <button class="btn-admin-primary btn-sm" data-bs-toggle="modal" data-bs-target="#sliderModal">
                <i class="fas fa-plus"></i> Add Banner Slider
            </button>
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="sliderTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th class="ps-3" style="width: 160px;">Banner Preview</th>
                        <th>Title / Caption</th>
                        <th>Redirect Link</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($slidersRes && mysqli_num_rows($slidersRes) > 0): ?>
                        <?php while ($sld = mysqli_fetch_assoc($slidersRes)): ?>
                            <?php
                                $imgName = $sld['image'] ?? '';
                                $imgPath = !empty($imgName) ? '../assets/images/' . $imgName : '../assets/images/no-image.png';
                            ?>
                            <tr id="slider-row-<?php echo $sld['id']; ?>">
                                <td class="ps-3">
                                    <img src="<?php echo htmlspecialchars($imgPath); ?>" alt="Banner" style="width: 140px; height: 55px; object-fit: cover; border-radius: 6px; border: 1px solid var(--admin-border);" onerror="this.src='../assets/images/no-image.png'">
                                </td>
                                <td class="fw-bold text-dark"><?php echo htmlspecialchars($sld['title'] ?? '—'); ?></td>
                                <td class="text-muted small"><?php echo htmlspecialchars($sld['link_url'] ?? '—'); ?></td>
                                <td><span class="badge-custom badge-category"><?php echo (int)($sld['sort_order'] ?? 0); ?></span></td>
                                <td>
                                    <?php if (!empty($sld['is_active'])): ?>
                                        <span class="badge-custom badge-completed"><i class="fas fa-check"></i> Active</span>
                                    <?php else: ?>
                                        <span class="badge-custom badge-pending"><i class="fas fa-pause"></i> Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-3">
                                    <button class="btn btn-sm btn-outline-danger py-1 px-2" onclick="deleteSlider(<?php echo $sld['id']; ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete Banner">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fas fa-images fa-3x mb-3 opacity-50"></i>
                                <p class="m-0 fw-semibold">No promotional banners added yet.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Slider Modal -->
<div class="modal fade" id="sliderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-md); overflow: hidden;">
            <div class="modal-header" style="background: var(--admin-sidebar-bg); border-bottom: 1px solid var(--admin-border);">
                <h5 class="modal-title fw-bold" style="color: var(--admin-dark);">Add Slider Banner</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="sliderForm" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="flag" value="add_slider">

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Banner Image <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="image" required accept="image/*" onchange="previewSliderImage(this)">
                        <div class="form-text">Recommended Size: High quality landscape image (e.g. 1920x600 px).</div>
                        <div id="sliderPreviewContainer" class="mt-2" style="display: none;">
                            <img id="sliderPreview" src="" alt="Banner Preview" style="width: 100%; height: 100px; object-fit: cover; border-radius: 6px; border: 1px solid var(--admin-border);">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Banner Title / Caption</label>
                        <input type="text" class="form-control" name="title">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Target Redirect Link</label>
                        <input type="text" class="form-control" name="link_url">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-uppercase">Display Order</label>
                            <input type="number" class="form-control" name="sort_order" value="1">
                        </div>
                        <div class="col-md-6 mb-3 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="isActiveCheck" checked>
                                <label class="form-check-label fw-bold small" for="isActiveCheck">Active Banner</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="background: var(--admin-sidebar-bg); border-top: 1px solid var(--admin-border);">
                    <button type="button" class="btn btn-admin-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-admin-primary" id="btnUploadSlider">Upload Banner</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("Footer.php"); ?>

<script>
function previewSliderImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            $('#sliderPreview').attr('src', e.target.result);
            $('#sliderPreviewContainer').show();
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        $('#sliderPreviewContainer').hide();
    }
}

function deleteSlider(id) {
    alertify.confirm('Delete Banner', 'Are you sure you want to delete this promotional banner?',
        function() {
            $.ajax({
                url: 'SliderOperations.php',
                type: 'POST',
                data: { flag: 'delete_slider', id: id },
                success: function(res) {
                    if (res.status === 'success') {
                        alertify.success('Banner deleted successfully');
                        $('#slider-row-' + id).fadeOut(300, function() { $(this).remove(); });
                    } else {
                        alertify.error(res.message);
                    }
                },
                error: function() {
                    alertify.error('An error occurred while deleting the banner.');
                }
            });
        },
        function() {
            // Cancelled
        }
    ).set('labels', {ok:'Delete', cancel:'Cancel'});
}

$(document).ready(function() {
    $('#sliderTable').DataTable({
        pageLength: 10,
        order: [[3, 'asc']],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search banners...",
            lengthMenu: "Show _MENU_ entries"
        },
        columnDefs: [
            { orderable: false, targets: [0, 5] }
        ]
    });

    $('#sliderForm').on('submit', function(e) {
        e.preventDefault();
        var formData = new FormData(this);
        $('#btnUploadSlider').prop('disabled', true).text('Uploading...');

        $.ajax({
            url: 'SliderOperations.php',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(res) {
                $('#btnUploadSlider').prop('disabled', false).text('Upload Banner');
                if (res.status === 'success') {
                    alertify.success(res.message);
                    $('#sliderModal').modal('hide');
                    setTimeout(function() { location.reload(); }, 600);
                } else {
                    alertify.error(res.message);
                }
            },
            error: function() {
                $('#btnUploadSlider').prop('disabled', false).text('Upload Banner');
                alertify.error('An error occurred while uploading.');
            }
        });
    });
});
</script>
