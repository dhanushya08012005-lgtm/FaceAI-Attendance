<?php 
require_once '../backend/auth.php'; 
require_once '../database/config.php';
/** @var mysqli $con */

// Fetch admins
$sql = "SELECT id, username, full_name, created_at FROM admins ORDER BY created_at DESC";
$result = mysqli_query($con, $sql);
$admins = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $admins[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Management - AI Attendance System</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --sidebar-width: 250px;
            --topbar-height: 70px;
            --bg-light: #f8f9fc;
        }

        body { font-family: 'Inter', sans-serif; background-color: var(--bg-light); }

        #sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: linear-gradient(180deg, #4e73df 10%, #224abe 100%);
            color: white;
            z-index: 1000;
        }

        #sidebar .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }

        #sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 15px 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
        }

        #sidebar .nav-link:hover, #sidebar .nav-link.active {
            color: #fff;
            background: rgba(255,255,255,0.1);
        }

        #sidebar .nav-link i { margin-right: 12px; }

        #content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); min-height: 100vh; }

        .topbar {
            height: var(--topbar-height);
            background: #fff;
            display: flex;
            align-items: center;
            padding: 0 25px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            margin-bottom: 24px;
        }

        .user-card { border: none; border-radius: 10px; box-shadow: 0 0.15rem 1.75rem 0 rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<div class="d-flex">
    <!-- Sidebar -->
    <nav id="sidebar">
        <div class="sidebar-header">
            <h4 class="mb-0 fw-bold"><i class="bi bi-robot me-2"></i>AI Attend</h4>
        </div>
        <ul class="nav flex-column mt-3">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li class="nav-item"><a href="users.php" class="nav-link"><i class="bi bi-people"></i> User Management</a></li>
            <li class="nav-item"><a href="admins.php" class="nav-link active"><i class="bi bi-shield-lock"></i> Admin Management</a></li>
            <li class="nav-item"><a href="attendance.php" class="nav-link"><i class="bi bi-calendar-check"></i> Attendance Logs</a></li>
            <li class="nav-item mt-4"><a href="../backend/logout.php" class="nav-link text-warning"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </nav>

    <!-- Main Content -->
    <div id="content">
        <header class="topbar d-flex justify-content-between">
            <h5 class="mb-0 text-gray-800">Admin Management</h5>
            <div class="dropdown">
                <button class="btn btn-link text-decoration-none text-dark" type="button" data-bs-toggle="dropdown">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['admin_name']); ?>&amp;background=4e73df&amp;color=fff" class="rounded-circle me-2" width="30">
                    <span><?php echo $_SESSION['username']; ?></span>
                </button>
            </div>
        </header>

        <div class="container-fluid px-4">
            <!-- Success/Error Alerts -->
            <?php if(isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Admin successfully <?php echo $_GET['success']; ?>!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="fw-bold m-0">Administrators</h3>
                <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addAdminModal">
                    <i class="bi bi-person-plus-fill me-2"></i> Add New Admin
                </button>
            </div>

            <div class="card user-card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th class="px-4">ID</th>
                                    <th>Full Name</th>
                                    <th>Username</th>
                                    <th>Created At</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($admins)): ?>
                                    <tr><td colspan="5" class="text-center py-4 text-muted">No admins found.</td></tr>
                                <?php else: ?>
                                    <?php foreach($admins as $admin): ?>
                                    <tr>
                                        <td class="px-4">#<?php echo $admin['id']; ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($admin['full_name']); ?>&amp;background=4e73df&amp;color=fff" class="rounded-circle me-2" width="30">
                                                <span class="fw-semibold"><?php echo $admin['full_name']; ?></span>
                                            </div>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo $admin['username']; ?></span></td>
                                        <td class="small text-muted"><?php echo date('M d, Y', strtotime($admin['created_at'])); ?></td>
                                        <td class="text-center">
                                            <button class="btn btn-sm btn-outline-info me-1 edit-admin" 
                                                    data-id="<?php echo $admin['id']; ?>"
                                                    data-fullname="<?php echo $admin['full_name']; ?>"
                                                    data-username="<?php echo $admin['username']; ?>"
                                                    data-bs-toggle="modal" data-bs-target="#editAdminModal">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <?php if($_SESSION['admin_id'] != $admin['id']): ?>
                                            <a href="../backend/admin_actions.php?action=delete&id=<?php echo $admin['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this admin?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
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
        </div>
    </div>
</div>

<!-- Add Admin Modal -->
<div class="modal fade" id="addAdminModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title fw-bold">Add New Admin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="../backend/admin_actions.php" method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Full Name</label>
                        <input type="text" name="full_name" class="form-control" placeholder="Enter Full Name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="Enter Username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Enter Password" required>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4">Create Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Admin Modal -->
<div class="modal fade" id="editAdminModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title fw-bold">Edit Admin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="../backend/admin_actions.php" method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Full Name</label>
                        <input type="text" name="full_name" id="edit_fullname" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Username</label>
                        <input type="text" name="username" id="edit_username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">New Password (leave blank to keep current)</label>
                        <input type="password" name="password" class="form-control" placeholder="Optional">
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4">Update Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.querySelectorAll('.edit-admin').forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('edit_id').value = this.dataset.id;
            document.getElementById('edit_fullname').value = this.dataset.fullname;
            document.getElementById('edit_username').value = this.dataset.username;
        });
    });
</script>
</body>
</html>
