<?php
$pageTitle = "Manage Products";
include_once("Header.php");

// Fetch Categories
$categories = [];
$catRes = mysqli_query($conn, "SELECT Name AS name FROM tblcategories WHERE Status = 'Active' ORDER BY Name ASC");
if ($catRes) {
    while ($row = mysqli_fetch_assoc($catRes)) {
        $categories[] = $row['name'];
    }
}

// Fetch Products
$productsRes = mysqli_query($conn, "SELECT ProductId AS id, Name AS name, Price AS price, Category AS category, Description AS description, ImagePath AS image FROM tblproducts ORDER BY ProductId DESC");
?>

<!-- Product Table Card -->
<div class="admin-card">
    <div class="card-header flex-wrap gap-2">
        <span><i class="fas fa-list me-1"></i> Catalog Inventory</span>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge-custom badge-category" id="productCountBadge">Products</span>
            <span data-bs-toggle="tooltip" data-bs-placement="top" title="Add New Product">
                <button class="btn-admin-primary btn-sm" data-bs-toggle="modal" data-bs-target="#productModal" onclick="resetForm()">
                    <i class="fas fa-plus"></i> Add Product
                </button>
            </span>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="productTable">
                <thead>
                    <tr>
                        <th class="ps-3" style="width: 70px;">Image</th>
                        <th>Product Details</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Description</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($productsRes && mysqli_num_rows($productsRes) > 0): ?>
                        <?php while ($prod = mysqli_fetch_assoc($productsRes)): ?>
                            <?php 
                                $imgName = $prod['image'] ?? '';
                                $imgPath = !empty($imgName) ? '../assets/images/' . $imgName : '../assets/images/no-image.png';
                            ?>
                            <tr id="row-<?php echo $prod['id']; ?>" class="product-row" data-name="<?php echo strtolower(htmlspecialchars($prod['name'])); ?>" data-category="<?php echo strtolower(htmlspecialchars($prod['category'] ?? '')); ?>">
                                <td class="ps-3">
                                    <img src="<?php echo htmlspecialchars($imgPath); ?>" alt="Product" style="width: 48px; height: 48px; object-fit: cover; border-radius: 8px; border: 1px solid var(--admin-border);" onerror="this.src='../assets/images/no-image.png'">
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($prod['name']); ?></div>
                                    <div class="text-muted small">ID: #<?php echo $prod['id']; ?></div>
                                </td>
                                <td>
                                    <span class="badge-custom badge-category"><?php echo htmlspecialchars($prod['category'] ?? 'Uncategorized'); ?></span>
                                </td>
                                <td class="fw-bold" style="color: var(--admin-primary); font-size: 1rem;">
                                    ₹<?php echo number_format((float)$prod['price'], 2); ?>
                                </td>
                                <td class="text-muted small" style="max-width: 250px;">
                                    <div class="text-truncate"><?php echo htmlspecialchars($prod['description'] ?? '—'); ?></div>
                                </td>
                                <td class="text-end pe-3">
                                    <button class="btn btn-sm btn-outline-warning py-1 px-2 me-1" onclick="editProduct(<?php echo $prod['id']; ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="Edit Product">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger py-1 px-2" onclick="deleteProduct(<?php echo $prod['id']; ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete Product">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fas fa-box-open fa-3x mb-3 opacity-50"></i>
                                <p class="m-0 fw-semibold">No products found in catalog.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Product Add/Edit Modal -->
<div class="modal fade" id="productModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-md); overflow: hidden;">
            <div class="modal-header" style="background: var(--admin-sidebar-bg); border-bottom: 1px solid var(--admin-border);">
                <h5 class="modal-title fw-bold" id="modalTitle" style="color: var(--admin-dark);">Add New Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="productForm" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" id="prodId" name="id" value="0">
                    <input type="hidden" id="flag" name="flag" value="add">

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Product Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="prodName" name="name" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-uppercase">Price (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="1" class="form-control" id="prodPrice" name="price" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-uppercase">Category</label>
                            <select class="form-select" id="prodCategory" name="category">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Description</label>
                        <textarea class="form-control" id="prodDescription" name="description" rows="3"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Product Image</label>
                        <input type="file" class="form-control" id="prodImage" name="image" accept="image/*" onchange="previewProductImage(this)">
                        <div class="form-text">Formats: JPG, PNG, WEBP, GIF. Leave empty when editing to keep existing image.</div>
                        <div id="imagePreviewContainer" class="mt-2" style="display: none;">
                            <img id="imagePreview" src="" alt="Preview" style="max-height: 100px; border-radius: 8px; border: 1px solid var(--admin-border);">
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="background: var(--admin-sidebar-bg); border-top: 1px solid var(--admin-border);">
                    <button type="button" class="btn btn-admin-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-admin-primary" id="btnSave">
                        <span id="btnSaveText">Save Product</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("Footer.php"); ?>

<script>
function previewProductImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            $('#imagePreview').attr('src', e.target.result);
            $('#imagePreviewContainer').show();
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        $('#imagePreviewContainer').hide();
    }
}

function resetForm() {
    $('#productForm')[0].reset();
    $('#prodCategory').val('').trigger('change');
    $('#prodId').val(0);
    $('#flag').val('add');
    $('#modalTitle').text('Add New Product');
    $('#btnSaveText').text('Save Product');
    $('#imagePreviewContainer').hide();
}

function editProduct(id) {
    $.ajax({
        url: 'ProductOperations.php',
        type: 'GET',
        data: { flag: 'fetch_single', id: id },
        success: function(res) {
            if (res.status === 'success') {
                var d = res.data;
                $('#prodId').val(d.id || d.ProductId);
                $('#prodName').val(d.name || d.Name);
                $('#prodPrice').val(d.price || d.Price);
                $('#prodCategory').val(d.category || d.Category).trigger('change');
                $('#prodDescription').val(d.description || d.Description);
                $('#flag').val('update');
                $('#modalTitle').text('Edit Product #' + (d.id || d.ProductId));
                $('#btnSaveText').text('Update Product');
                
                var img = d.image || d.ImagePath;
                if (img) {
                    $('#imagePreview').attr('src', '../assets/images/' + img);
                    $('#imagePreviewContainer').show();
                } else {
                    $('#imagePreviewContainer').hide();
                }
                
                $('#productModal').modal('show');
            } else {
                alertify.error(res.message);
            }
        },
        error: function() {
            alertify.error('Failed to load product details');
        }
    });
}

function deleteProduct(id) {
    alertify.confirm('Confirm Deletion', 'Are you sure you want to delete this product from your store catalog?',
        function() {
            $.ajax({
                url: 'ProductOperations.php',
                type: 'POST',
                data: { flag: 'delete', id: id },
                success: function(res) {
                    if (res.status === 'success') {
                        alertify.success('Product deleted successfully');
                        $('#row-' + id).fadeOut(300, function() { $(this).remove(); });
                    } else {
                        alertify.error(res.message);
                    }
                },
                error: function() {
                    alertify.error('An error occurred during deletion.');
                }
            });
        },
        function() {
            // Cancelled
        }
    ).set('labels', {ok:'Delete', cancel:'Cancel'});
}

$(document).ready(function() {
    $('#prodCategory').select2({
        theme: 'bootstrap-5',
        dropdownParent: $('#productModal'),
        width: '100%'
    });

    $('#productTable').DataTable({
        pageLength: 10,
        order: [[1, 'asc']],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search products...",
            lengthMenu: "Show _MENU_ entries"
        },
        columnDefs: [
            { orderable: false, targets: [0, 4, 5] }
        ]
    });

    // Handle form submission
    $('#productForm').on('submit', function(e) {
        e.preventDefault();
        var formData = new FormData(this);
        $('#btnSave').prop('disabled', true);
        $('#btnSaveText').text('Saving...');

        $.ajax({
            url: 'ProductOperations.php',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(res) {
                $('#btnSave').prop('disabled', false);
                $('#btnSaveText').text('Save Product');
                if (res.status === 'success') {
                    alertify.success(res.message);
                    $('#productModal').modal('hide');
                    setTimeout(function() { location.reload(); }, 600);
                } else {
                    alertify.error(res.message);
                }
            },
            error: function() {
                $('#btnSave').prop('disabled', false);
                $('#btnSaveText').text('Save Product');
                alertify.error('An error occurred while saving.');
            }
        });
    });
});
</script>
