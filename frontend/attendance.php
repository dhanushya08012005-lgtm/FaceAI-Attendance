<?php 
require_once '../backend/auth.php'; 
require_once '../database/config.php';
/** @var mysqli $con */

// Fetch attendance logs with user names
$sql = "SELECT a.*, u.name, u.email FROM attendance a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.check_in DESC";
$result = mysqli_query($con, $sql);
$logs = [];
if ($result) { while ($row = mysqli_fetch_assoc($result)) { $logs[] = $row; } }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Logs - AI Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root { --primary-color: #4e73df; --sidebar-width: 250px; --topbar-height: 70px; --bg-light: #f8f9fc; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-light); }
        #sidebar { width: var(--sidebar-width); height: 100vh; position: fixed; left: 0; top: 0; background: linear-gradient(180deg, #4e73df 10%, #224abe 100%); color: white; z-index: 1000; }
        #sidebar .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        #sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 15px 20px; font-weight: 500; display: flex; align-items: center; }
        #sidebar .nav-link:hover, #sidebar .nav-link.active { color: #fff; background: rgba(255,255,255,0.1); }
        #sidebar .nav-link i { margin-right: 12px; }
        #content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); min-height: 100vh; }
        .topbar { height: var(--topbar-height); background: #fff; display: flex; align-items: center; padding: 0 25px; box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,0.15); margin-bottom: 24px; }
        .user-card { border: none; border-radius: 12px; box-shadow: 0 0.15rem 1.75rem 0 rgba(0,0,0,0.05); }
        
        /* Interactive photo thumbnail */
        .verification-photo {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e3e6f0;
            transition: transform 0.3s ease, box-shadow 0.3s ease, z-index 0s;
            position: relative;
            z-index: 1;
        }
        .verification-photo:hover {
            transform: scale(2.5);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            z-index: 1000;
        }
        
        @media (max-width: 768px) { #sidebar { display: none; } #content { margin-left: 0; width: 100%; } }
    </style>
</head>
<body>
<div class="d-flex">
    <nav id="sidebar">
        <div class="sidebar-header"><h4 class="mb-0 fw-bold"><i class="bi bi-robot me-2"></i>AI Attend</h4></div>
        <ul class="nav flex-column mt-3">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li class="nav-item"><a href="users.php" class="nav-link"><i class="bi bi-people"></i> User Management</a></li>
            <li class="nav-item"><a href="attendance.php" class="nav-link active"><i class="bi bi-calendar-check"></i> Attendance Logs</a></li>
            <li class="nav-item"><a href="reports.php" class="nav-link"><i class="bi bi-file-earmark-bar-graph"></i> Reports</a></li>
            <li class="nav-item mt-4"><a href="../backend/logout.php" class="nav-link text-warning"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </nav>

    <div id="content">
        <header class="topbar d-flex justify-content-between">
            <h5 class="mb-0 text-gray-800">Attendance Logs</h5>
            <div class="dropdown">
                <button class="btn btn-link text-decoration-none text-dark" type="button" data-bs-toggle="dropdown">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['admin_name']); ?>&background=4e73df&color=fff" class="rounded-circle me-2" width="30">
                    <span><?php echo $_SESSION['username']; ?></span>
                </button>
            </div>
        </header>

        <div class="container-fluid px-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="fw-bold m-0">Daily Logs <span class="badge bg-primary"><?php echo count($logs); ?></span></h3>
                <a href="reports.php" class="btn btn-outline-primary shadow-sm">
                    <i class="bi bi-file-earmark-bar-graph me-2"></i>Go to Reports
                </a>
            </div>

            <div class="card user-card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th class="px-4">User</th>
                                    <th>Photos (In / Out)</th>
                                    <th>Check-in</th>
                                    <th>Check-out</th>
                                    <th>Face Verified</th>
                                    <th>Geofence</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($logs)): ?>
                                    <tr><td colspan="6" class="text-center py-4 text-muted">No attendance records yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td class="px-4">
                                            <div class="d-flex align-items-center">
                                                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($log['name'] ?? 'U'); ?>&background=random" class="rounded-circle me-2" width="30">
                                                <div>
                                                    <span class="fw-semibold"><?php echo htmlspecialchars($log['name'] ?? 'Unknown'); ?></span><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($log['email'] ?? ''); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div>
                                                    <div class="small text-muted mb-1" style="font-size: 0.65rem;">IN</div>
                                                    <?php if (!empty($log['check_in_photo'])): ?>
                                                        <img src="<?php echo (strpos($log['check_in_photo'], 'data:image') === 0) ? $log['check_in_photo'] : '../' . $log['check_in_photo']; ?>" class="verification-photo" alt="Check-in Photo">
                                                    <?php else: ?>
                                                        <span class="text-muted small fst-italic">No Photo</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <div class="small text-muted mb-1" style="font-size: 0.65rem;">OUT</div>
                                                    <?php if (!empty($log['check_out_photo'])): ?>
                                                        <img src="<?php echo (strpos($log['check_out_photo'], 'data:image') === 0) ? $log['check_out_photo'] : '../' . $log['check_out_photo']; ?>" class="verification-photo" alt="Check-out Photo">
                                                    <?php else: ?>
                                                        <span class="text-muted small fst-italic">No Photo</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="fw-medium"><?php echo date('M d, Y', strtotime($log['check_in'])); ?></span><br>
                                            <small class="text-muted"><?php echo date('h:i A', strtotime($log['check_in'])); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($log['check_out'] && $log['check_out'] !== $log['check_in']): ?>
                                                <span><?php echo date('h:i A', strtotime($log['check_out'])); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($log['face_verified']): ?>
                                                <span class="text-success"><i class="bi bi-shield-check me-1"></i>Verified</span>
                                            <?php else: ?>
                                                <span class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i>No</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($log['is_within_geofence']): ?>
                                                <span class="badge bg-success px-3 py-2"><i class="bi bi-geo-alt-fill me-1"></i>Inside Office</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger px-3 py-2"><i class="bi bi-geo-alt me-1"></i>Outside Office</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center"><span class="badge bg-success">Present</span></td>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
