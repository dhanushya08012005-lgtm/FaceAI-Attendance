<?php
session_start();
require_once '../database/config.php';

// Fetch all attendance records, joined with user info for readable names
$sql = "SELECT a.*, u.name, u.email 
        FROM attendance a 
        LEFT JOIN users u ON a.user_id = u.id 
        ORDER BY a.check_in DESC";
$result = mysqli_query($con, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Photo Attendance Logs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fc; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .thumbnail-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid #eaecf4;
            transition: transform 0.2s;
        }
        .thumbnail-img:hover {
            transform: scale(1.1);
            border-color: #4e73df;
        }
        .table-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        /* Style the modal image to maintain aspect ratio */
        #enlargedImg {
            width: 100%;
            height: auto;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <h2 class="fw-bold mb-4 text-gray-800"><i class="bi bi-person-video me-2 text-primary"></i>Photo Attendance Records</h2>
        
        <div class="table-card p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>User</th>
                            <th>Date</th>
                            <th>Check-in Time</th>
                            <th>Check-in Photo</th>
                            <th>Check-out Time</th>
                            <th>Check-out Photo</th>
                            <th>Location Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($result) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($row['name'] ?? 'Unknown User'); ?></div>
                                        <div class="small text-muted">ID: #<?php echo $row['user_id']; ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo date('M d, Y', strtotime($row['check_in'])); ?></span>
                                    </td>
                                    <td class="text-success fw-bold">
                                        <?php echo date('h:i:s A', strtotime($row['check_in'])); ?>
                                    </td>
                                    <td>
                                        <?php if(!empty($row['check_in_photo'])): ?>
                                            <!-- Valid base64 image string from DB -->
                                            <img src="<?php echo $row['check_in_photo']; ?>" class="thumbnail-img shadow-sm" alt="Check-in Photo" onclick="showImageModal(this.src, 'Check-in: <?php echo htmlspecialchars($row['name']); ?>')">
                                        <?php else: ?>
                                            <span class="text-muted small fst-italic">No Photo</span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td class="text-danger fw-bold">
                                        <?php if($row['check_out'] && $row['check_out'] !== $row['check_in']): ?>
                                            <?php echo date('h:i:s A', strtotime($row['check_out'])); ?>
                                        <?php else: ?>
                                            <span class="text-muted fw-normal">—</span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td>
                                        <?php if(!empty($row['check_out_photo'])): ?>
                                            <img src="<?php echo $row['check_out_photo']; ?>" class="thumbnail-img shadow-sm" alt="Check-out Photo" onclick="showImageModal(this.src, 'Check-out: <?php echo htmlspecialchars($row['name']); ?>')">
                                        <?php else: ?>
                                            <span class="text-muted small fst-italic">No Photo</span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td>
                                        <?php if($row['is_within_geofence']): ?>
                                            <span class="badge bg-success rounded-pill px-3"><i class="bi bi-geo-alt-fill me-1"></i>Office</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark rounded-pill px-3"><i class="bi bi-signpost-split-fill me-1"></i>Remote</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No attendance photo records found in the database.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="mt-4 text-end">
                <a href="dashboard.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Back to Admin Dashboard</a>
            </div>
        </div>
    </div>

    <!-- Bootstrap Modal for Enlarging Images -->
    <div class="modal fade" id="imageModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
          <div class="modal-header bg-dark text-white border-0">
            <h5 class="modal-title" id="imageModalLabel">Attendance Photo Snapshot</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body p-0 bg-dark text-center">
             <!-- The enlarged base64 image will be dynamically injected here -->
             <img id="enlargedImg" src="" alt="Enlarged photo">
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize Modal
        const imageModal = new bootstrap.Modal(document.getElementById('imageModal'));
        
        // Function called when a thumbnail is clicked
        function showImageModal(base64Source, titleText) {
            document.getElementById('enlargedImg').src = base64Source;
            document.getElementById('imageModalLabel').textContent = titleText;
            imageModal.show();
        }
    </script>
</body>
</html>
