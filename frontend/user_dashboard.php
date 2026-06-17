<?php 
session_start();
require_once '../database/config.php';
/** @var mysqli $con */

// Only users can access this page
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

// Fetch fresh user data from DB
$uid = intval($_SESSION['user_id']);
$sql = "SELECT * FROM users WHERE id = $uid LIMIT 1";
$result = mysqli_query($con, $sql);
$user = mysqli_fetch_assoc($result);

// Fetch personal attendance logs
$sql_logs = "SELECT * FROM attendance WHERE user_id = $uid ORDER BY check_in DESC";
$logs_result = mysqli_query($con, $sql_logs);
$attendance_logs = [];
if ($logs_result) {
    while ($row = mysqli_fetch_assoc($logs_result)) {
        $attendance_logs[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - AI Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f8f9fc;
            min-height: 100vh;
        }
        .user-navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 15px 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 16px;
            color: white;
            padding: 40px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        .welcome-card::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 300px;
            height: 300px;
            background: rgba(255,255,255,0.08);
            border-radius: 50%;
        }
        .info-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            transition: transform 0.2s;
        }
        .info-card:hover {
            transform: translateY(-3px);
        }
        .face-status {
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }
        .face-registered {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            border: 1px solid #28a745;
        }
        .face-not-registered {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            border: 1px solid #dc3545;
        }
        .status-badge-active {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .status-badge-inactive {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Interactive photo thumbnail */
        .verification-photo {
            width: 45px;
            height: 45px;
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
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar user-navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand text-white fw-bold" href="#">
                <i class="bi bi-robot me-2"></i>AI Attend
            </a>
            <div class="d-flex align-items-center">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['name']); ?>&background=fff&color=764ba2" class="rounded-circle me-2" width="35">
                <span class="text-white me-3 d-none d-md-inline"><?php echo htmlspecialchars($user['name']); ?></span>
                <a href="../backend/logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <!-- Welcome Card -->
        <div class="welcome-card text-center text-md-start">
            <div class="d-md-flex justify-content-between align-items-center position-relative" style="z-index: 10;">
                <div>
                    <h2 class="fw-bold mb-2">Welcome back, <?php echo htmlspecialchars($user['name']); ?>! 👋</h2>
                    <p class="mb-0 opacity-75">Here's your profile and attendance overview.</p>
                </div>
                <div class="mt-4 mt-md-0">
                    <a href="mark_attendance.php" class="btn btn-light btn-lg px-4 shadow-sm fw-bold pt-2 pb-2" style="color: #764ba2;">
                        <i class="bi bi-camera-fill me-2"></i> Mark Attendance
                    </a>
                </div>
            </div>
        </div>

        <!-- Profile Info Cards -->
        <div class="row">
            <div class="col-md-3 mb-4">
                <div class="card info-card h-100">
                    <div class="card-body text-center py-4">
                        <div class="mb-3">
                            <i class="bi bi-person-badge fs-1 text-primary"></i>
                        </div>
                        <h6 class="fw-bold text-muted mb-1">Name</h6>
                        <p class="fs-6 fw-semibold mb-0"><?php echo htmlspecialchars($user['name']); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card info-card h-100">
                    <div class="card-body text-center py-4">
                        <div class="mb-3">
                            <i class="bi bi-envelope fs-1 text-info"></i>
                        </div>
                        <h6 class="fw-bold text-muted mb-1">Email</h6>
                        <p class="fs-6 fw-semibold mb-0"><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card info-card h-100">
                    <div class="card-body text-center py-4">
                        <div class="mb-3">
                            <i class="bi bi-shield-check fs-1 text-success"></i>
                        </div>
                        <h6 class="fw-bold text-muted mb-1">Role</h6>
                        <p class="fs-6 fw-semibold mb-0"><?php echo ($user['role'] == '1') ? 'Admin' : 'User'; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card info-card h-100">
                    <div class="card-body text-center py-4">
                        <div class="mb-3">
                            <i class="bi bi-circle-fill fs-1 <?php echo ($user['status'] == 'active' || $user['status'] == '1') ? 'text-success' : 'text-danger'; ?>"></i>
                        </div>
                        <h6 class="fw-bold text-muted mb-1">Status</h6>
                        <span class="badge px-3 py-2 <?php echo ($user['status'] == 'active' || $user['status'] == '1') ? 'status-badge-active' : 'status-badge-inactive'; ?>">
                            <?php echo ($user['status'] == 'active' || $user['status'] == '1') ? 'Active' : 'Inactive'; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>



        <!-- Registered Profile Photo Check -->
        <div class="card info-card mb-4 border-0 shadow-sm">
            <div class="card-body d-flex align-items-center justify-content-between p-4">
                <div class="d-flex align-items-center">
                    <?php if (!empty($user['profile_photo'])): ?>
                        <img src="<?php echo (strpos($user['profile_photo'], 'data:image') === 0) ? $user['profile_photo'] : '../' . $user['profile_photo']; ?>" class="rounded-circle me-4 shadow" style="width: 80px; height: 80px; object-fit: cover; border: 3px solid #1cc88a;" alt="Profile Photo">
                        <div>
                            <h5 class="fw-bold text-success mb-1"><i class="bi bi-check-circle-fill me-2"></i>Profile Photo Registered</h5>
                            <p class="text-muted mb-0 small">This photo is actively used by AI to verify your identity during check-ins.</p>
                        </div>
                    <?php else: ?>
                        <div class="rounded-circle me-4 bg-light d-flex align-items-center justify-content-center shadow-inner" style="width: 80px; height: 80px; border: 3px dashed #e74a3b;">
                            <i class="bi bi-person-x fs-1 text-danger"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-danger mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>No Profile Photo Registered</h5>
                            <p class="text-muted mb-0 small">You must register a master profile photo before you can verify attendance.</p>
                        </div>
                    <?php endif; ?>
                </div>
                <a href="register_face.php" class="btn <?php echo empty($user['profile_photo']) ? 'btn-danger' : 'btn-outline-primary'; ?> px-4 shadow-sm">
                    <i class="bi bi-camera me-2"></i> <?php echo empty($user['profile_photo']) ? 'Register Face Now' : 'Update Photo'; ?>
                </a>
            </div>
        </div>

        <!-- Attendance Status -->
        <div class="card info-card">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-calendar-check me-2 text-primary"></i>My Attendance Logs</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th class="px-4">Date</th>
                                <th>Photos (In / Out)</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Location</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($attendance_logs)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <i class="bi bi-clock-history fs-1 text-muted mb-3 d-block"></i>
                                        <p class="text-muted mb-0">Your attendance will appear here once recorded by the AI system.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($attendance_logs as $log): ?>
                                    <tr>
                                        <td class="px-4">
                                            <span class="fw-semibold text-dark"><?php echo date('M d, Y', strtotime($log['check_in'])); ?></span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="me-2 text-center">
                                                    <div class="small text-muted mb-1" style="font-size: 0.65rem;">IN</div>
                                                    <?php if (!empty($log['check_in_photo'])): ?>
                                                        <img src="<?php echo (strpos($log['check_in_photo'], 'data:image') === 0) ? $log['check_in_photo'] : '../' . $log['check_in_photo']; ?>" class="verification-photo" alt="Check-in Photo">
                                                    <?php else: ?>
                                                        <span class="text-muted small fst-italic">No Photo</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-center">
                                                    <div class="small text-muted mb-1" style="font-size: 0.65rem;">OUT</div>
                                                    <?php if (!empty($log['check_out_photo'])): ?>
                                                        <img src="<?php echo (strpos($log['check_out_photo'], 'data:image') === 0) ? $log['check_out_photo'] : '../' . $log['check_out_photo']; ?>" class="verification-photo" alt="Check-out Photo">
                                                    <?php else: ?>
                                                        <span class="text-muted small fst-italic">No Photo</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge bg-success"><?php echo date('h:i A', strtotime($log['check_in'])); ?></span></td>
                                        <td>
                                            <?php if ($log['check_out'] && $log['check_out'] !== $log['check_in']): ?>
                                                <span class="badge bg-danger"><?php echo date('h:i A', strtotime($log['check_out'])); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($log['is_within_geofence']): ?>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="bi bi-geo-alt-fill me-1"></i>Inside Office</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="bi bi-geo-alt me-1"></i>Outside Office</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Present</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Account Info -->
        <div class="card info-card mt-4">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-info-circle me-2 text-primary"></i>Account Details</h5>
            </div>
            <div class="card-body">
                <table class="table table-borderless mb-0">
                    <tr>
                        <td class="fw-bold text-muted" style="width: 200px;">User ID</td>
                        <td>#<?php echo $user['id']; ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-muted">Full Name</td>
                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-muted">Email</td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-muted">Role</td>
                        <td><span class="badge bg-primary"><?php echo ($user['role'] == '1') ? 'Admin' : 'User'; ?></span></td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-muted">Status</td>
                        <td>
                            <span class="badge <?php echo ($user['status'] == 'active' || $user['status'] == '1') ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo ($user['status'] == 'active' || $user['status'] == '1') ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-muted">Face Embedding</td>
                        <td>
                            <?php if(!empty($user['face_embedding'])): ?>
                                <span class="badge bg-success"><i class="bi bi-check me-1"></i>Registered</span>
                            <?php else: ?>
                                <span class="badge bg-danger"><i class="bi bi-x me-1"></i>Not Registered</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-muted">Registered On</td>
                        <td><?php echo date('M d, Y h:i A', strtotime($user['created_at'])); ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
