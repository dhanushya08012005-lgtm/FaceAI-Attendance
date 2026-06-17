<?php 
require_once '../backend/auth.php'; 
require_once '../database/config.php';
/** @var mysqli $con */

// Real stats from database
$user_count = 0;
$res = mysqli_query($con, "SELECT COUNT(*) as count FROM users WHERE role = 0");
if ($res) { $user_count = mysqli_fetch_assoc($res)['count']; }

$admin_count = 0;
$res = mysqli_query($con, "SELECT COUNT(*) as count FROM users WHERE role = 1");
if ($res) { $admin_count = mysqli_fetch_assoc($res)['count']; }

$today = date('Y-m-d');
$today_present = 0;
$res = mysqli_query($con, "SELECT COUNT(*) as count FROM attendance WHERE DATE(check_in) = '$today'");
if ($res) { $today_present = mysqli_fetch_assoc($res)['count']; }

$total_attendance = 0;
$res = mysqli_query($con, "SELECT COUNT(*) as count FROM attendance");
if ($res) { $total_attendance = mysqli_fetch_assoc($res)['count']; }

// Recent activity
$recent_sql = "SELECT a.*, u.name, u.email FROM attendance a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.check_in DESC LIMIT 5";
$recent_result = mysqli_query($con, $recent_sql);
$recent_logs = [];
if ($recent_result) { while ($r = mysqli_fetch_assoc($recent_result)) { $recent_logs[] = $r; } }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - AI Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root { --primary-color: #4e73df; --sidebar-width: 250px; --topbar-height: 70px; --bg-light: #f8f9fc; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-light); overflow-x: hidden; }
        #sidebar { width: var(--sidebar-width); height: 100vh; position: fixed; left: 0; top: 0; background: linear-gradient(180deg, #4e73df 10%, #224abe 100%); color: white; transition: all 0.3s; z-index: 1000; }
        #sidebar .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        #sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 15px 20px; font-weight: 500; display: flex; align-items: center; transition: all 0.2s; }
        #sidebar .nav-link:hover, #sidebar .nav-link.active { color: #fff; background: rgba(255,255,255,0.1); }
        #sidebar .nav-link i { margin-right: 12px; font-size: 1.1rem; }
        #content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); min-height: 100vh; }
        .topbar { height: var(--topbar-height); background: #fff; display: flex; align-items: center; padding: 0 25px; box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,0.15); margin-bottom: 24px; }
        .dashboard-card { border: none; border-radius: 12px; box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,0.1); transition: transform 0.3s; border-left: 5px solid var(--primary-color); }
        .dashboard-card:hover { transform: translateY(-5px); box-shadow: 0 0.5rem 2rem rgba(58,59,69,0.15); }
        .card-icon { font-size: 2.5rem; opacity: 0.25; }
        .stat-number { font-size: 1.8rem; font-weight: 700; }
        .activity-card { border: none; border-radius: 12px; box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,0.1); }
        .pulse-dot { width: 8px; height: 8px; background: #1cc88a; border-radius: 50%; display: inline-block; animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.3; } }
        @media (max-width: 768px) {
            #sidebar { margin-left: calc(-1 * var(--sidebar-width)); }
            #content { margin-left: 0; width: 100%; }
            #sidebar.active { margin-left: 0; }
        }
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
            <li class="nav-item"><a href="dashboard.php" class="nav-link active"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li class="nav-item"><a href="users.php" class="nav-link"><i class="bi bi-people"></i> User Management</a></li>
            <li class="nav-item"><a href="attendance.php" class="nav-link"><i class="bi bi-calendar-check"></i> Attendance Logs</a></li>
            <li class="nav-item"><a href="reports.php" class="nav-link"><i class="bi bi-file-earmark-bar-graph"></i> Reports</a></li>
            <li class="nav-item mt-4"><a href="../backend/logout.php" class="nav-link text-warning"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </nav>

    <!-- Main Content -->
    <div id="content">
        <header class="topbar d-flex justify-content-between">
            <div class="d-flex align-items-center">
                <button id="sidebarCollapse" class="btn btn-link d-md-none text-dark"><i class="bi bi-list fs-4"></i></button>
                <h5 class="mb-0 text-gray-800">Welcome, <?php echo $_SESSION['admin_name']; ?></h5>
            </div>
            <div class="dropdown">
                <button class="btn btn-link dropdown-toggle text-decoration-none text-dark d-flex align-items-center" type="button" data-bs-toggle="dropdown">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['admin_name']); ?>&background=4e73df&color=fff" class="rounded-circle me-2" width="35">
                    <span class="d-none d-md-inline"><?php echo $_SESSION['username']; ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                    <li><a class="dropdown-item" href="#"><i class="bi bi-person me-2"></i>Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger fw-semibold" href="../backend/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
            </div>
        </header>

        <div class="container-fluid px-4">
            <div class="row mb-4">
                <div class="col-12">
                    <h3 class="fw-bold">Overview</h3>
                    <p class="text-muted">Real-time statistics of your attendance system.</p>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card dashboard-card h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs fw-bold text-primary text-uppercase mb-1" style="font-size: 0.7rem;">Total Users</div>
                                    <div class="stat-number text-gray-800"><?php echo $user_count; ?></div>
                                </div>
                                <div class="col-auto"><i class="bi bi-people card-icon"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card dashboard-card h-100 py-2" style="border-left-color: #1cc88a;">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs fw-bold text-success text-uppercase mb-1" style="font-size: 0.7rem;">Present Today</div>
                                    <div class="stat-number text-gray-800"><?php echo $today_present; ?></div>
                                </div>
                                <div class="col-auto"><i class="bi bi-check-circle card-icon text-success"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card dashboard-card h-100 py-2" style="border-left-color: #36b9cc;">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs fw-bold text-info text-uppercase mb-1" style="font-size: 0.7rem;">Administrators</div>
                                    <div class="stat-number text-gray-800"><?php echo $admin_count; ?></div>
                                </div>
                                <div class="col-auto"><i class="bi bi-shield-lock card-icon text-info"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card dashboard-card h-100 py-2" style="border-left-color: #f6c23e;">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs fw-bold text-warning text-uppercase mb-1" style="font-size: 0.7rem;">Total Records</div>
                                    <div class="stat-number text-gray-800"><?php echo $total_attendance; ?></div>
                                </div>
                                <div class="col-auto"><i class="bi bi-journal-check card-icon text-warning"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="row">
                <div class="col-12">
                    <div class="card activity-card">
                        <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold mb-0"><span class="pulse-dot me-2"></span> Recent Activity</h5>
                            <a href="attendance.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 align-middle">
                                    <thead class="bg-light">
                                        <tr>
                                            <th class="px-4">User</th>
                                            <th>Check-in</th>
                                            <th>Face Verified</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($recent_logs)): ?>
                                            <tr><td colspan="4" class="text-center py-4 text-muted">No attendance activity recorded yet.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($recent_logs as $log): ?>
                                            <tr>
                                                <td class="px-4">
                                                    <div class="d-flex align-items-center">
                                                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($log['name'] ?? 'Unknown'); ?>&background=random" class="rounded-circle me-2" width="30">
                                                        <span class="fw-semibold"><?php echo htmlspecialchars($log['name'] ?? 'Unknown'); ?></span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="fw-medium"><?php echo date('M d, Y', strtotime($log['check_in'])); ?></span><br>
                                                    <small class="text-muted"><?php echo date('h:i A', strtotime($log['check_in'])); ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($log['face_verified']): ?>
                                                        <span class="text-success"><i class="bi bi-shield-check me-1"></i>Verified</span>
                                                    <?php else: ?>
                                                        <span class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i>Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><span class="badge bg-success">Present</span></td>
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
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('sidebarCollapse')?.addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('active');
    });
</script>
</body>
</html>
