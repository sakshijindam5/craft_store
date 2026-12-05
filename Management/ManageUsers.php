<?php
$pageTitle = "User Management";
include_once("Header.php");

// Fetch Admin users
$usersRes = mysqli_query($conn, "SELECT UserId AS id, UserUId AS user_uid, Username AS name, FirstName AS first_name, LastName AS last_name, Email AS email, UserType AS user_type, InsertedDateTime AS created_at FROM tblusers WHERE LOWER(UserType) = 'admin' ORDER BY UserId ASC");

$adminList = [];
if ($usersRes) {
    while ($row = mysqli_fetch_assoc($usersRes)) {
        $adminList[] = $row;
    }
}

// Fetch non-admin users for promotion dropdown
$custRes = mysqli_query($conn, "SELECT UserId AS id, Username AS name, FirstName AS first_name, LastName AS last_name, Email AS email FROM tblusers WHERE LOWER(UserType) != 'admin' ORDER BY FirstName ASC, Username ASC");
$customerUsers = [];
if ($custRes) {
    while ($cRow = mysqli_fetch_assoc($custRes)) {
        $customerUsers[] = $cRow;
    }
}
?>

<!-- Admins Table Card -->
<div class="admin-card">
    <div class="card-header flex-wrap gap-2">
        <span><i class="fas fa-users me-1"></i> System Administrators</span>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge-custom badge-category"><?php echo count($adminList); ?> Admins</span>
            <span data-bs-toggle="tooltip" data-bs-placement="top" title="Add or Promote Administrator">
                <button type="button" class="btn-admin-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAdminModal" onclick="resetAdminForms()">
                    <i class="fas fa-user-plus"></i> Add Admin
                </button>
            </span>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="adminsTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th class="ps-3" style="width: 70px;">ID</th>
                        <th>Administrator</th>
                        <th>Email / Username</th>
                        <th>Access Role</th>
                        <th>Created Date</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($adminList)): ?>
                        <?php foreach ($adminList as $adm): 
                            $admin_id    = (int)($adm['id'] ?? 0);
                            $admin_name  = trim(($adm['first_name'] ?? '') . ' ' . ($adm['last_name'] ?? ''));
                            if (empty($admin_name)) $admin_name = (string)($adm['name'] ?? 'Admin');
                            $admin_email = (string)($adm['email'] ?? '');
                            $admin_role  = (string)($adm['user_type'] ?? 'Admin');
                            $admin_date  = !empty($adm['created_at']) ? date('d M Y', strtotime($adm['created_at'])) : 'System Default';
                        ?>
                            <tr id="admin-row-<?php echo $admin_id; ?>">
                                <td class="ps-3 fw-bold" style="color: var(--admin-dark);">#<?php echo $admin_id; ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($admin_name); ?></div>
                                    <div class="small text-muted">Username: <?php echo htmlspecialchars((string)$adm['name']); ?></div>
                                </td>
                                <td>
                                    <div class="text-muted"><i class="fas fa-envelope small me-1"></i><?php echo htmlspecialchars($admin_email); ?></div>
                                </td>
                                <td>
                                    <span class="badge" style="background: rgba(99, 102, 241, 0.15); color: var(--admin-primary); font-size: 0.85rem; padding: 6px 14px; border-radius: 20px; font-weight: 600;">
                                        <i class="fas fa-shield-alt me-1"></i> <?php echo htmlspecialchars($admin_role); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="small text-muted"><?php echo htmlspecialchars($admin_date); ?></span>
                                </td>
                                <td class="text-end pe-3">
                                    <?php if (($adm['user_uid'] ?? '') !== $UserUId): ?>
                                        <button class="btn btn-sm btn-outline-danger py-1 px-2" onclick="deleteAdmin(<?php echo $admin_id; ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete Admin Account">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border px-2 py-1 small">Current Session</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Promote Admin Modal -->
<div class="modal fade" id="addAdminModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-md); overflow: hidden;">
            <div class="modal-header" style="background: var(--admin-sidebar-bg); border-bottom: 1px solid var(--admin-border);">
                <h5 class="modal-title fw-bold" style="color: var(--admin-dark);">
                    <i class="fas fa-user-shield me-2" style="color: var(--admin-primary);"></i> Add Administrator
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <ul class="nav nav-pills nav-fill mb-4" id="adminModalTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-semibold small" id="new-admin-tab" data-bs-toggle="pill" data-bs-target="#newAdminPane" type="button" role="tab">
                            <i class="fas fa-user-plus me-1"></i> Create New Admin
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold small" id="promote-user-tab" data-bs-toggle="pill" data-bs-target="#promoteUserPane" type="button" role="tab">
                            <i class="fas fa-level-up-alt me-1"></i> Existing User as Admin
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Tab 1: Create New Admin -->
                    <div class="tab-pane fade show active" id="newAdminPane" role="tabpanel">
                        <form id="createAdminForm">
                            <input type="hidden" name="flag" value="add_admin">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-uppercase">First Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="first_name" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-uppercase">Last Name</label>
                                    <input type="text" class="form-control" name="last_name">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-uppercase">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" name="email" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-uppercase">Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" name="password" required minlength="3">
                                </div>
                            </div>
                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <button type="button" class="btn btn-admin-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-admin-primary" id="btnCreateAdmin">Create Admin</button>
                            </div>
                        </form>
                    </div>

                    <!-- Tab 2: Promote Existing User -->
                    <div class="tab-pane fade" id="promoteUserPane" role="tabpanel">
                        <form id="promoteUserForm">
                            <input type="hidden" name="flag" value="promote_to_admin">
                            <div class="mb-3">
                                <label class="form-label fw-bold small text-uppercase">Select User <span class="text-danger">*</span></label>
                                <select class="form-select" id="promoteUserSelect" name="user_id" required>
                                    <option value="">Select User</option>
                                    <?php foreach ($customerUsers as $cu): 
                                        $cuName = trim(($cu['first_name'] ?? '') . ' ' . ($cu['last_name'] ?? ''));
                                        if (empty($cuName)) $cuName = (string)($cu['name'] ?? 'User');
                                    ?>
                                        <option value="<?php echo (int)$cu['id']; ?>">
                                            <?php echo htmlspecialchars($cuName . ' (' . ($cu['email'] ?? '') . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <button type="button" class="btn btn-admin-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-admin-primary" id="btnPromoteAdmin">Make Admin</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once("Footer.php"); ?>

<script>
function resetAdminForms() {
    $('#createAdminForm')[0].reset();
    $('#promoteUserForm')[0].reset();
    $('#promoteUserSelect').val('').trigger('change');
}

$(document).ready(function() {
    $('#promoteUserSelect').select2({
        theme: 'bootstrap-5',
        dropdownParent: $('#addAdminModal'),
        width: '100%'
    });

    $('#adminsTable').DataTable({
        pageLength: 10,
        order: [[0, 'asc']],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search users...",
            lengthMenu: "Show _MENU_ entries"
        },
        columnDefs: [
            { orderable: false, targets: [5] }
        ]
    });

    $('#createAdminForm').on('submit', function(e) {
        e.preventDefault();
        $('#btnCreateAdmin').prop('disabled', true).text('Creating...');
        $.ajax({
            url: 'UserOperations.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#btnCreateAdmin').prop('disabled', false).text('Create Admin');
                if (res.status === 'success') {
                    alertify.success(res.message);
                    $('#addAdminModal').modal('hide');
                    setTimeout(function() { window.location.reload(); }, 600);
                } else {
                    alertify.error(res.message);
                }
            },
            error: function() {
                $('#btnCreateAdmin').prop('disabled', false).text('Create Admin');
                alertify.error('An error occurred while creating admin.');
            }
        });
    });

    $('#promoteUserForm').on('submit', function(e) {
        e.preventDefault();
        $('#btnPromoteAdmin').prop('disabled', true).text('Updating...');
        $.ajax({
            url: 'UserOperations.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#btnPromoteAdmin').prop('disabled', false).text('Make Admin');
                if (res.status === 'success') {
                    alertify.success(res.message);
                    $('#addAdminModal').modal('hide');
                    setTimeout(function() { window.location.reload(); }, 600);
                } else {
                    alertify.error(res.message);
                }
            },
            error: function() {
                $('#btnPromoteAdmin').prop('disabled', false).text('Make Admin');
                alertify.error('An error occurred while promoting user.');
            }
        });
    });
});

function deleteAdmin(adminId) {
    alertify.confirm('Delete Administrator', 'Are you sure you want to remove this administrator account?',
        function() {
            $.ajax({
                url: 'UserOperations.php',
                type: 'POST',
                data: { flag: 'delete', user_id: adminId },
                success: function(res) {
                    if (res.status === 'success') {
                        alertify.success('Administrator removed successfully');
                        setTimeout(function() { window.location.reload(); }, 400);
                    } else {
                        alertify.error(res.message);
                    }
                },
                error: function() {
                    alertify.error('An error occurred while deleting the account.');
                }
            });
        },
        function() {
            // Cancelled
        }
    ).set('labels', {ok:'Delete', cancel:'Cancel'});
}
</script>
