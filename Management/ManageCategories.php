<?php
$pageTitle = "Manage Categories";
include_once("Header.php");

// Fetch categories with product counts
$categoriesRes = mysqli_query($conn, "SELECT c.CategoryId AS id, c.Name AS name, c.Status AS status, c.InsertedDateTime AS created_at, COUNT(p.ProductId) AS product_count FROM tblcategories c LEFT JOIN tblproducts p ON p.Category = c.Name GROUP BY c.CategoryId ORDER BY c.Name ASC");
$categoriesList = [];
if ($categoriesRes) {
    while ($row = mysqli_fetch_assoc($categoriesRes)) {
        $categoriesList[] = $row;
    }
}
?>

<!-- Categories Table Card -->
<div class="admin-card">
    <div class="card-header flex-wrap gap-2">
        <span><i class="fas fa-tags me-1"></i> Product Categories</span>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge-custom badge-category"><?php echo count($categoriesList); ?> Categories</span>
            <span data-bs-toggle="tooltip" data-bs-placement="top" title="Add New Category">
                <button class="btn-admin-primary btn-sm" data-bs-toggle="modal" data-bs-target="#categoryModal" onclick="resetCategoryForm()">
                    <i class="fas fa-plus"></i> Add Category
                </button>
            </span>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="categoryTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th class="ps-3">Category Name</th>
                        <th class="text-center">Products</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($categoriesList)): ?>
                        <?php foreach ($categoriesList as $cat):
                            $catId     = (int)$cat['id'];
                            $catName   = (string)($cat['name'] ?? '');
                            $prodCount = (int)($cat['product_count'] ?? 0);
                        ?>
                            <tr id="cat-row-<?php echo $catId; ?>">
                                <td class="ps-3 fw-bold text-dark"><?php echo htmlspecialchars($catName); ?></td>
                                <td class="text-center">
                                    <span class="badge-custom badge-category"><?php echo $prodCount; ?> <?php echo ($prodCount === 1) ? 'Product' : 'Products'; ?></span>
                                </td>
                                <td class="text-end pe-3">
                                    <button class="btn btn-sm btn-outline-warning py-1 px-2 me-1" onclick="editCategory(<?php echo $catId; ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="Edit Category">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger py-1 px-2" onclick="deleteCategory(<?php echo $catId; ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete Category">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Category Add/Edit Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-md); overflow: hidden;">
            <div class="modal-header" style="background: var(--admin-sidebar-bg); border-bottom: 1px solid var(--admin-border);">
                <h5 class="modal-title fw-bold" id="catModalTitle" style="color: var(--admin-dark);">Add New Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="categoryForm">
                <div class="modal-body p-4">
                    <input type="hidden" id="catId" name="id" value="0">
                    <input type="hidden" id="catFlag" name="flag" value="add">

                    <div class="mb-2">
                        <label class="form-label fw-bold small text-uppercase">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="catName" name="name" required>
                    </div>
                </div>
                <div class="modal-footer" style="background: var(--admin-sidebar-bg); border-top: 1px solid var(--admin-border);">
                    <button type="button" class="btn btn-admin-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-admin-primary" id="btnSaveCat">
                        <span id="btnSaveCatText">Save Category</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("Footer.php"); ?>

<script>
function resetCategoryForm() {
    $('#categoryForm')[0].reset();
    $('#catId').val(0);
    $('#catFlag').val('add');
    $('#catModalTitle').text('Add New Category');
    $('#btnSaveCatText').text('Save Category');
}

function editCategory(id) {
    $.ajax({
        url: 'CategoryOperations.php',
        type: 'GET',
        data: { flag: 'fetch_single', id: id },
        success: function(res) {
            if (res.status === 'success') {
                var d = res.data;
                $('#catId').val(d.id);
                $('#catName').val(d.name);
                $('#catFlag').val('update');
                $('#catModalTitle').text('Edit Category');
                $('#btnSaveCatText').text('Update Category');
                $('#categoryModal').modal('show');
            } else {
                alertify.error(res.message);
            }
        },
        error: function() {
            alertify.error('Failed to load category details');
        }
    });
}

function deleteCategory(id) {
    alertify.confirm('Confirm Deletion', 'Are you sure you want to delete this category?',
        function() {
            $.ajax({
                url: 'CategoryOperations.php',
                type: 'POST',
                data: { flag: 'delete', id: id },
                success: function(res) {
                    if (res.status === 'success') {
                        alertify.success('Category deleted successfully');
                        $('#cat-row-' + id).fadeOut(300, function() { $(this).remove(); });
                    } else {
                        alertify.error(res.message);
                    }
                },
                error: function() {
                    alertify.error('An error occurred during deletion.');
                }
            });
        },
        function() {}
    ).set('labels', {ok:'Delete', cancel:'Cancel'});
}

$(document).ready(function() {
    $('#categoryTable').DataTable({
        pageLength: 10,
        order: [[0, 'asc']],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search categories...",
            lengthMenu: "Show _MENU_ entries"
        },
        columnDefs: [
            { orderable: false, targets: [2] }
        ]
    });

    $('#categoryForm').on('submit', function(e) {
        e.preventDefault();
        $('#btnSaveCat').prop('disabled', true);
        $('#btnSaveCatText').text('Saving...');

        $.ajax({
            url: 'CategoryOperations.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#btnSaveCat').prop('disabled', false);
                $('#btnSaveCatText').text('Save Category');
                if (res.status === 'success') {
                    alertify.success(res.message);
                    $('#categoryModal').modal('hide');
                    setTimeout(function() { location.reload(); }, 600);
                } else {
                    alertify.error(res.message);
                }
            },
            error: function() {
                $('#btnSaveCat').prop('disabled', false);
                $('#btnSaveCatText').text('Save Category');
                alertify.error('An error occurred while saving.');
            }
        });
    });
});
</script>
