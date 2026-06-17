<?php 
session_start();
require_once '../database/config.php';
/** @var mysqli $con */

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$uid = intval($_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $image = $_POST['image'] ?? '';
    if (!empty($image)) {
        // Fetch user name for structured directory
        $name_query = mysqli_query($con, "SELECT name FROM users WHERE id = $uid LIMIT 1");
        $user_data = mysqli_fetch_assoc($name_query);
        $user_name = $user_data['name'] ?? 'User_' . $uid;
        $safe_name = preg_replace('/[^A-Za-z0-9_\-]/', '_', $user_name);

        $folder_path = '../uploads/users/' . $safe_name . '/Profile';
        if (!is_dir($folder_path)) {
            mkdir($folder_path, 0777, true);
        }

        $image_parts = explode(";base64,", $image);
        $image_type_aux = explode("image/", $image_parts[0]);
        $image_type = isset($image_type_aux[1]) ? $image_type_aux[1] : 'png';
        $image_base64 = base64_decode(isset($image_parts[1]) ? $image_parts[1] : $image);

        $filename = 'profile_' . time() . '.' . $image_type;
        $filepath = $folder_path . '/' . $filename;

        if (file_put_contents($filepath, $image_base64)) {
            $db_path = 'uploads/users/' . $safe_name . '/Profile/' . $filename;
            $escaped_image = mysqli_real_escape_string($con, $db_path);
            $sql = "UPDATE users SET profile_photo = '$escaped_image' WHERE id = $uid";
            if (mysqli_query($con, $sql)) {
                echo json_encode(['success' => true, 'message' => 'Profile photo successfully registered!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Database update failed.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to save image file.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No image provided.']);
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Profile Photo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8f9fc; }
        .video-container { position: relative; background: #000; width: 100%; height: 350px; display: flex; align-items: center; justify-content: center; overflow: hidden; border-radius: 12px; }
        #webcam { width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1); }
        .face-guide { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 200px; height: 260px; border: 3px solid #1cc88a; border-radius: 50%; pointer-events: none; box-shadow: 0 0 0 9999px rgba(0,0,0,0.5); }
        #snapshot-canvas { display: none; }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold m-0"><i class="bi bi-person-bounding-box text-primary me-2"></i>Register Profile Photo</h5>
                    </div>
                    <div class="card-body p-4">
                        <p class="text-muted text-center mb-4">This photo will be the master photo used to verify your attendance.</p>
                        
                        <!-- Nav Tabs -->
                        <ul class="nav nav-tabs nav-fill mb-3" id="profileTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active fw-bold" id="camera-tab" data-bs-toggle="tab" data-bs-target="#camera-pane" type="button" role="tab" aria-controls="camera-pane" aria-selected="true"><i class="bi bi-camera me-1"></i> Live Camera</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-bold" id="upload-tab" data-bs-toggle="tab" data-bs-target="#upload-pane" type="button" role="tab" aria-controls="upload-pane" aria-selected="false"><i class="bi bi-image me-1"></i> Upload Photo</button>
                            </li>
                        </ul>

                        <div class="tab-content" id="profileTabsContent">
                            <!-- Camera Tab Pane -->
                            <div class="tab-pane fade show active" id="camera-pane" role="tabpanel" aria-labelledby="camera-tab">
                                <div class="video-container mb-3">
                                    <video id="webcam" autoplay playsinline></video>
                                    <div class="face-guide"></div>
                                    <canvas id="snapshot-canvas"></canvas>
                                </div>
                                <button id="capture-btn" class="btn btn-primary btn-lg w-100"><i class="bi bi-camera me-2"></i>Capture & Save Profile Photo</button>
                            </div>
                            
                            <!-- Upload Tab Pane -->
                            <div class="tab-pane fade" id="upload-pane" role="tabpanel" aria-labelledby="upload-tab">
                                <div class="p-4 border rounded mb-3 text-center" style="background: rgba(0,0,0,0.02);">
                                    <label for="file-upload" class="form-label fw-bold">Select an image from your device</label>
                                    <input class="form-control mb-3" type="file" id="file-upload" accept="image/*">
                                    <img id="upload-preview" class="img-fluid rounded shadow-sm d-none" style="max-height: 250px; border: 3px solid #fff;">
                                </div>
                                <button id="upload-btn" class="btn btn-primary btn-lg w-100" disabled><i class="bi bi-cloud-arrow-up me-2"></i>Upload & Save Profile Photo</button>
                            </div>
                        </div>

                        <a href="user_dashboard.php" class="btn btn-outline-secondary w-100 mt-3">Go Back</a>
                        <div id="status-message" class="alert mt-3" style="display:none;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const video = document.getElementById('webcam');
        const canvas = document.getElementById('snapshot-canvas');
        const statusBox = document.getElementById('status-message');
        const fileInput = document.getElementById('file-upload');
        const uploadPreview = document.getElementById('upload-preview');
        const uploadBtn = document.getElementById('upload-btn');
        let selectedBase64Image = null;

        // Camera Logic
        async function startCamera() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" }});
                video.srcObject = stream;
            } catch (err) {
                statusBox.innerHTML = "Camera error: " + err.message;
                statusBox.className = "alert alert-danger mt-3";
                statusBox.style.display = "block";
            }
        }
        window.addEventListener('load', startCamera);

        function saveProfilePhoto(base64Data, btnElement, loadingText) {
            btnElement.disabled = true;
            const originalText = btnElement.innerHTML;
            btnElement.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>${loadingText}`;
            
            $.post('register_face.php', { image: base64Data }, function(response) {
                try {
                    const res = JSON.parse(response);
                    statusBox.innerHTML = res.message;
                    statusBox.className = "alert mt-3 " + (res.success ? "alert-success" : "alert-danger");
                    statusBox.style.display = "block";
                    if(res.success) setTimeout(() => window.location.href = 'user_dashboard.php', 1500);
                    else {
                        btnElement.disabled = false;
                        btnElement.innerHTML = originalText;
                    }
                } catch(e) {
                    statusBox.innerHTML = "Error saving photo.";
                    statusBox.className = "alert alert-danger mt-3";
                    statusBox.style.display = "block";
                    btnElement.disabled = false;
                    btnElement.innerHTML = originalText;
                }
            });
        }

        // Capture Button Event
        document.getElementById('capture-btn').addEventListener('click', function() {
            if (!video.srcObject) return;
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            const imageData = canvas.toDataURL('image/jpeg', 0.9);
            saveProfilePhoto(imageData, this, "Saving...");
        });

        // File Upload Logic
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    selectedBase64Image = event.target.result;
                    uploadPreview.src = selectedBase64Image;
                    uploadPreview.classList.remove('d-none');
                    uploadBtn.disabled = false;
                };
                reader.readAsDataURL(file);
            } else {
                selectedBase64Image = null;
                uploadPreview.classList.add('d-none');
                uploadBtn.disabled = true;
            }
        });

        // Upload Button Event
        uploadBtn.addEventListener('click', function() {
            if (!selectedBase64Image) return;
            saveProfilePhoto(selectedBase64Image, this, "Uploading...");
        });
    </script>
</body>
</html>
