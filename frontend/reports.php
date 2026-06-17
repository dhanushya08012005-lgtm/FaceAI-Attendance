<?php 
require_once '../backend/auth.php'; 
require_once '../database/config.php';

// Date filters
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$sql = "SELECT a.*, u.name, u.email FROM attendance a 
        LEFT JOIN users u ON a.user_id = u.id 
        WHERE DATE(a.check_in) BETWEEN '$from' AND '$to' 
        ORDER BY a.check_in DESC";
$result = mysqli_query($con, $sql);
$logs = [];
if ($result) { while ($row = mysqli_fetch_assoc($result)) { $logs[] = $row; } }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - AI Attendance System</title>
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
        .report-card { border: none; border-radius: 12px; box-shadow: 0 0.15rem 1.75rem 0 rgba(0,0,0,0.05); }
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
            <li class="nav-item"><a href="attendance.php" class="nav-link"><i class="bi bi-calendar-check"></i> Attendance Logs</a></li>
            <li class="nav-item"><a href="reports.php" class="nav-link active"><i class="bi bi-file-earmark-bar-graph"></i> Reports</a></li>
            <li class="nav-item mt-4"><a href="../backend/logout.php" class="nav-link text-warning"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </nav>

    <div id="content">
        <header class="topbar d-flex justify-content-between">
            <h5 class="mb-0">Reports & Export</h5>
            <div class="dropdown">
                <button class="btn btn-link text-decoration-none text-dark" type="button" data-bs-toggle="dropdown">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['admin_name']); ?>&background=4e73df&color=fff" class="rounded-circle me-2" width="30">
                    <span><?php echo $_SESSION['username']; ?></span>
                </button>
            </div>
        </header>

        <div class="container-fluid px-4">
            <!-- Date Filter -->
            <div class="card report-card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">From Date</label>
                            <input type="date" name="from" class="form-control" value="<?php echo $from; ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">To Date</label>
                            <input type="date" name="to" class="form-control" value="<?php echo $to; ?>">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary me-2"><i class="bi bi-funnel me-1"></i>Filter</button>
                            <button type="button" class="btn btn-success" onclick="exportCSV()"><i class="bi bi-file-earmark-arrow-down me-1"></i>Export CSV</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold m-0">Filtered Results <span class="badge bg-primary"><?php echo count($logs); ?> records</span></h4>
            </div>

            <!-- Results Table -->
            <div class="card report-card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle" id="reportTable">
                            <thead class="bg-light">
                                <tr>
                                    <th class="px-4">#</th>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Check-in</th>
                                    <th>Check-out</th>
                                    <th>Face Verified</th>
                                    <th>Geofence</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($logs)): ?>
                                    <tr><td colspan="8" class="text-center py-4 text-muted">No records found for the selected date range.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($logs as $i => $log): ?>
                                    <tr>
                                        <td class="px-4"><?php echo $i + 1; ?></td>
                                        <td class="fw-semibold"><?php echo htmlspecialchars($log['name'] ?? 'Unknown'); ?></td>
                                        <td class="small text-muted"><?php echo htmlspecialchars($log['email'] ?? ''); ?></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($log['check_in'])); ?></td>
                                        <td><?php echo ($log['check_out'] && $log['check_out'] !== $log['check_in']) ? date('h:i A', strtotime($log['check_out'])) : '<span class="text-muted">—</span>'; ?></td>
                                        <td><?php echo $log['face_verified'] ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>'; ?></td>
                                        <td><?php echo $log['is_within_geofence'] ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-warning text-dark">No</span>'; ?></td>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function exportCSV() {
    const table = document.getElementById('reportTable');
    let csv = [];
    const rows = table.querySelectorAll('tr');
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        let rowData = [];
        cols.forEach(col => rowData.push('"' + col.textContent.trim().replace(/"/g, '""') + '"'));
        csv.push(rowData.join(','));
    });
    const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'attendance_report_<?php echo $from; ?>_to_<?php echo $to; ?>.csv';
    a.click();
    URL.revokeObjectURL(url);
}
</script>
</body>
</html>
