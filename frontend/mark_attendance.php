<?php 
session_start();
require_once '../database/config.php';
/** @var mysqli $con */

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$uid = intval($_SESSION['user_id']);
$today = date('Y-m-d');

// Fetch user details
$user_sql = "SELECT * FROM users WHERE id = $uid LIMIT 1";
$user_result = mysqli_query($con, $user_sql);
$user_data = mysqli_fetch_assoc($user_result);

// Check if already checked in today
$already_sql = "SELECT * FROM attendance WHERE user_id = $uid AND DATE(check_in) = '$today' LIMIT 1";
$already_result = mysqli_query($con, $already_sql);
$already_checked_in = ($already_result && mysqli_num_rows($already_result) > 0);
$existing_record = $already_checked_in ? mysqli_fetch_assoc($already_result) : null;

// Check if check-out already done
$already_checked_out = false;
if ($existing_record && $existing_record['check_out'] && $existing_record['check_out'] !== $existing_record['check_in']) {
    $already_checked_out = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance - AI Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #0f0f1a; min-height: 100vh; color: #fff; }
        .user-navbar { background: rgba(102,126,234,0.15); backdrop-filter: blur(10px); padding: 14px 0; border-bottom: 1px solid rgba(255,255,255,0.08); }
        
        /* Live Clock */
        .clock-panel {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 20px;
            padding: 25px 30px;
            text-align: center;
            margin-bottom: 20px;
        }
        .live-time {
            font-family: 'JetBrains Mono', monospace;
            font-size: 3.5rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: 3px;
            line-height: 1;
            text-shadow: 0 0 30px rgba(102,126,234,0.5);
        }
        .live-date {
            font-size: 0.95rem;
            color: rgba(255,255,255,0.55);
            margin-top: 8px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .live-dot {
            display: inline-block;
            width: 8px; height: 8px;
            background: #1cc88a;
            border-radius: 50%;
            margin-right: 6px;
            animation: blink 1s infinite;
        }
        @keyframes blink { 0%,100%{opacity:1} 50%{opacity:0.2} }

        /* Camera Card */
        .camera-card { border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; overflow: hidden; background: rgba(255,255,255,0.04); backdrop-filter: blur(10px); }
        .camera-header { padding: 18px 25px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .video-container { position: relative; background: #000; width: 100%; height: 360px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        #webcam { width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1); }
        
        /* Face oval guide */
        .face-guide {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 200px; height: 260px;
            border: 3px solid rgba(102,126,234,0.8);
            border-radius: 50%;
            pointer-events: none;
            box-shadow: 0 0 0 9999px rgba(0,0,0,0.35);
        }
        .face-guide.scanning {
            border-color: #1cc88a;
            animation: scanPulse 1.5s ease-in-out infinite;
        }
        @keyframes scanPulse {
            0%,100% { box-shadow: 0 0 0 9999px rgba(0,0,0,0.35), 0 0 20px rgba(28,200,138,0.4); }
            50% { box-shadow: 0 0 0 9999px rgba(0,0,0,0.35), 0 0 50px rgba(28,200,138,0.8); }
        }

        /* Scan line animation */
        .scan-line {
            display: none;
            position: absolute;
            left: calc(50% - 100px);
            width: 200px;
            height: 2px;
            background: linear-gradient(90deg, transparent, #1cc88a, transparent);
            animation: scanMove 2s linear infinite;
            top: 50%;
        }
        .scan-line.active { display: block; }
        @keyframes scanMove {
            0% { transform: translateY(-130px); }
            100% { transform: translateY(130px); }
        }

        /* Overlay time on video */
        .video-overlay-time {
            position: absolute;
            bottom: 15px;
            left: 0; right: 0;
            text-align: center;
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.4rem;
            font-weight: 700;
            color: #fff;
            text-shadow: 0 0 10px rgba(0,0,0,0.9);
            letter-spacing: 2px;
        }

        /* Buttons */
        .btn-checkin { background: linear-gradient(135deg, #1cc88a, #17a673); border: none; color: #fff; padding: 14px 35px; border-radius: 30px; font-weight: 700; font-size: 1rem; transition: all 0.3s; width: 100%; }
        .btn-checkin:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(28,200,138,0.4); color: #fff; }
        .btn-checkout { background: linear-gradient(135deg, #e74a3b, #c0392b); border: none; color: #fff; padding: 14px 35px; border-radius: 30px; font-weight: 700; font-size: 1rem; transition: all 0.3s; width: 100%; }
        .btn-checkout:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(231,74,59,0.4); color: #fff; }
        
        .status-box { display: none; padding: 15px 20px; border-radius: 12px; margin-top: 16px; text-align: center; font-weight: 600; }
        .location-info { background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.08); border-radius: 10px; padding: 10px 15px; font-size: 0.83rem; color: rgba(255,255,255,0.7); margin-bottom: 16px; }
        #snapshot-canvas { display: none; }

        /* Timestamp display */
        .timestamp-display {
            background: rgba(28,200,138,0.12);
            border: 1px solid rgba(28,200,138,0.3);
            border-radius: 12px;
            padding: 14px 20px;
            margin-bottom: 16px;
            text-align: center;
        }
        .timestamp-display .ts-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; color: rgba(255,255,255,0.5); }
        .timestamp-display .ts-value { font-family: 'JetBrains Mono', monospace; font-size: 1.3rem; font-weight: 700; color: #1cc88a; }

        /* Done card */
        .done-card { text-align: center; padding: 50px 30px; }
        .done-card i.done-icon { font-size: 5rem; }
        .time-pill { background: rgba(255,255,255,0.08); border-radius: 12px; padding: 12px 20px; display: inline-block; font-family: 'JetBrains Mono', monospace; font-size: 1.1rem; font-weight: 700; }

        @media (max-width: 576px) {
            .live-time { font-size: 2.5rem; }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar user-navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand text-white fw-bold" href="user_dashboard.php">
                <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
            </a>
            <span class="text-white opacity-75">
                <span class="live-dot"></span>Live Attendance
            </span>
        </div>
    </nav>

    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">



                <?php if ($already_checked_out): ?>
                    <!-- All done for today -->
                    <div class="camera-card">
                        <div class="card-body done-card">
                            <i class="bi bi-check-circle-fill text-success done-icon mb-4 d-block"></i>
                            <h4 class="fw-bold mb-3">All Done for Today! 🎉</h4>
                            <div class="row g-3 mb-4">
                                <div class="col-6">
                                    <div class="time-pill text-success" style="width:100%">
                                        <div style="font-size:0.68rem;opacity:0.6;letter-spacing:1px;text-transform:uppercase;margin-bottom:4px;">Check-in</div>
                                        <?php echo date('h:i:s A', strtotime($existing_record['check_in'])); ?>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="time-pill text-danger" style="width:100%">
                                        <div style="font-size:0.68rem;opacity:0.6;letter-spacing:1px;text-transform:uppercase;margin-bottom:4px;">Check-out</div>
                                        <?php echo date('h:i:s A', strtotime($existing_record['check_out'])); ?>
                                    </div>
                                </div>
                            </div>
                            <p class="text-muted small">
                                <?php
                                $ci = strtotime($existing_record['check_in']);
                                $co = strtotime($existing_record['check_out']);
                                $diff = $co - $ci;
                                $hours = floor($diff / 3600);
                                $mins = floor(($diff % 3600) / 60);
                                echo "Duration: <strong>{$hours}h {$mins}m</strong>";
                                ?>
                            </p>
                            <a href="user_dashboard.php" class="btn btn-checkin mt-2">
                                <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                            </a>
                        </div>
                    </div>

                <?php elseif ($already_checked_in): ?>
                    <!-- CHECK-OUT mode -->
                    <div class="camera-card">
                        <div class="camera-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold"><i class="bi bi-camera-video text-danger me-2"></i>Face Check-Out</h5>
                            <span class="badge bg-warning text-dark">In since <?php echo date('h:i A', strtotime($existing_record['check_in'])); ?></span>
                        </div>

                        <!-- Live camera feed -->
                        <div class="video-container">
                            <video id="webcam" autoplay playsinline></video>
                            <div class="face-guide" id="faceGuide"></div>
                            <div class="scan-line" id="scanLine"></div>
                            <canvas id="snapshot-canvas"></canvas>
                            <!-- Live time overlay on video -->
                            <div class="video-overlay-time" id="videoOverlayTime">00:00:00</div>
                        </div>

                        <div class="card-body p-4">
                            <!-- Timestamp indicator -->
                            <div class="timestamp-display">
                                <div class="ts-label">Check-out will be recorded at</div>
                                <div class="ts-value" id="checkoutTimeDisplay">--:--:--</div>
                            </div>
                            <div class="location-info" id="locationDisplay">
                                <i class="bi bi-geo-alt me-1"></i> Fetching location...
                            </div>
                            <button id="checkout-btn" class="btn btn-checkout btn-lg">
                                <i class="bi bi-box-arrow-right me-2"></i> Capture & Check-out Now
                            </button>
                            <div id="status-message" class="status-box"></div>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- CHECK-IN mode -->
                    <div class="camera-card">
                        <div class="camera-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold"><i class="bi bi-camera-video text-primary me-2"></i>Face Check-In</h5>
                            <span class="badge bg-primary rounded-pill">Not checked in</span>
                        </div>

                        <!-- Live camera feed -->
                        <div class="video-container">
                            <video id="webcam" autoplay playsinline></video>
                            <div class="face-guide" id="faceGuide"></div>
                            <div class="scan-line" id="scanLine"></div>
                            <canvas id="snapshot-canvas"></canvas>
                            <!-- Live time overlay on video -->
                            <div class="video-overlay-time" id="videoOverlayTime">00:00:00</div>
                        </div>

                        <div class="card-body p-4">
                            <!-- Timestamp indicator -->
                            <div class="timestamp-display">
                                <div class="ts-label">Check-in will be recorded at</div>
                                <div class="ts-value" id="checkinTimeDisplay">--:--:--</div>
                            </div>
                            <div class="location-info" id="locationDisplay">
                                <i class="bi bi-geo-alt me-1"></i> Fetching location...
                            </div>
                            <p class="text-white-50 small text-center mb-3">Align your face within the oval and click below.</p>
                            <button id="capture-btn" class="btn btn-checkin btn-lg">
                                <i class="bi bi-camera me-2"></i> Capture & Check-in Now
                            </button>
                            <div id="status-message" class="status-box"></div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="text-center mt-4">
                    <small style="color: rgba(255,255,255,0.3);">
                        <i class="bi bi-shield-lock me-1"></i>Biometric data processed securely
                    </small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    // ========== LIVE CLOCK ==========
    function updateClock() {
        const now = new Date();

        // Format: HH:MM:SS
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        const ss = String(now.getSeconds()).padStart(2, '0');
        const timeStr = `${hh}:${mm}:${ss}`;

        // Format: 12-hour with AM/PM for timestamp display
        const h12 = now.getHours() % 12 || 12;
        const ampm = now.getHours() >= 12 ? 'PM' : 'AM';
        const timeStr12 = `${String(h12).padStart(2,'0')}:${mm}:${ss} ${ampm}`;

        // Format date: Wednesday, April 16, 2026
        const days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
        const months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
        const dateStr = `${days[now.getDay()]}, ${months[now.getMonth()]} ${now.getDate()}, ${now.getFullYear()}`;

        // Update clock panel
        const clockEl = document.getElementById('liveClock');
        const dateEl = document.getElementById('liveDate');
        if (clockEl) clockEl.textContent = timeStr;
        if (dateEl) dateEl.textContent = dateStr;

        // Update video overlay
        const overlayEl = document.getElementById('videoOverlayTime');
        if (overlayEl) overlayEl.textContent = timeStr;

        // Update the check-in/check-out "will be recorded at" display
        const checkinDisplay = document.getElementById('checkinTimeDisplay');
        const checkoutDisplay = document.getElementById('checkoutTimeDisplay');
        if (checkinDisplay) checkinDisplay.textContent = timeStr12;
        if (checkoutDisplay) checkoutDisplay.textContent = timeStr12;
    }

    // Start ticking every second
    updateClock();
    setInterval(updateClock, 1000);

    <?php if (!$already_checked_out): ?>
    // ========== CAMERA & ATTENDANCE ==========
    const video = document.getElementById('webcam');
    const canvas = document.getElementById('snapshot-canvas');
    const statusBox = document.getElementById('status-message');
    const faceGuide = document.getElementById('faceGuide');
    const scanLine = document.getElementById('scanLine');
    const context = canvas ? canvas.getContext('2d') : null;
    let userLat = 0, userLng = 0;

    // Start Webcam
    async function startCamera() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ 
                video: { facingMode: "user", width: { ideal: 640 }, height: { ideal: 480 } } 
            });
            video.srcObject = stream;
        } catch (err) {
            showStatus('<i class="bi bi-exclamation-circle me-2"></i>Camera access denied: ' + err.message, 'danger');
        }
    }

    // Get Geolocation
    const OFFICE_LAT = 11.345787;
    const OFFICE_LNG = 77.711855;
    const GEOFENCE_RADIUS = 100; // meters
    let isWithinGeofence = 0;

    function haversineDistance(lat1, lon1, lat2, lon2) {
        const R = 6371e3; // Earth radius in meters
        const φ1 = lat1 * Math.PI / 180;
        const φ2 = lat2 * Math.PI / 180;
        const Δφ = (lat2 - lat1) * Math.PI / 180;
        const Δλ = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(Δφ / 2) * Math.sin(Δφ / 2) +
                  Math.cos(φ1) * Math.cos(φ2) *
                  Math.sin(Δλ / 2) * Math.sin(Δλ / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return R * c;
    }

    function getLocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                pos => {
                    userLat = pos.coords.latitude;
                    userLng = pos.coords.longitude;

                    const distance = haversineDistance(userLat, userLng, OFFICE_LAT, OFFICE_LNG);
                    isWithinGeofence = (distance <= GEOFENCE_RADIUS) ? 1 : 0;

                    if (isWithinGeofence) {
                        document.getElementById('locationDisplay').innerHTML = 
                            '<i class="bi bi-geo-alt-fill me-1" style="color:#1cc88a"></i> <span style="color:#1cc88a;font-weight:600;">Inside Office</span> <span style="opacity:0.5;">(' + Math.round(distance) + 'm away)</span>';
                    } else {
                        document.getElementById('locationDisplay').innerHTML = 
                            '<i class="bi bi-geo-alt-fill me-1" style="color:#e74a3b"></i> <span style="color:#e74a3b;font-weight:600;">Outside Office</span> <span style="opacity:0.5;">(' + Math.round(distance) + 'm away)</span>';
                    }
                },
                err => {
                    document.getElementById('locationDisplay').innerHTML = 
                        '<i class="bi bi-geo-alt me-1 text-warning"></i> Location unavailable';
                }
            );
        }
    }

    const actionType = '<?php echo $already_checked_in ? "checkout" : "checkin"; ?>';
    let isProcessing = false;

    // Auto-capture countdown loop
    function startAutoCaptureLoop() {
        if (isProcessing) return;
        
        let countdown = 3;
        showStatus('<div class="spinner-border spinner-border-sm me-2" role="status"></div> Auto-capturing in ' + countdown + '...', 'primary');
        
        const timer = setInterval(() => {
            countdown--;
            if (countdown > 0) {
                showStatus('<div class="spinner-border spinner-border-sm me-2" role="status"></div> Auto-capturing in ' + countdown + '...', 'primary');
            } else {
                clearInterval(timer);
                captureAndSend(actionType);
            }
        }, 1000);
    }

    // Start loop once location is ready
    window.addEventListener('load', () => { 
        startCamera(); 
        getLocation(); 
        // Small delay to allow camera and location to init
        setTimeout(startAutoCaptureLoop, 1500);
    });

    function captureAndSend(action) {
        if (isProcessing) return;
        isProcessing = true;

        if (!video || !video.srcObject) {
            showStatus('❌ Camera not ready. Please allow camera access.', 'danger');
            isProcessing = false;
            setTimeout(startAutoCaptureLoop, 2000);
            return;
        }

        // Snapshot current video frame
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        const imageData = canvas.toDataURL('image/jpeg', 0.9);

        // Start scanning animation
        faceGuide?.classList.add('scanning');
        scanLine?.classList.add('active');
        const locationLabel = isWithinGeofence ? '🟢 Inside Office' : '🔴 Outside Office';
        showStatus('<div class="spinner-border spinner-border-sm me-2" role="status"></div> Verifying Face... ' + locationLabel, 'primary');

        $.ajax({
            url: '../ai-api/process_attendance.php',
            method: 'POST',
            data: {
                user_id: <?php echo $_SESSION['user_id']; ?>,
                image: imageData,
                latitude: userLat,
                longitude: userLng,
                is_within_geofence: isWithinGeofence,
                action: action
            },
            success: function(response) {
                try {
                    const res = typeof response === 'string' ? JSON.parse(response) : response;
                    faceGuide?.classList.remove('scanning');
                    scanLine?.classList.remove('active');
                    if (res.success) {
                        showStatus('✅ ' + res.message + '<br><small>Redirecting in 3 seconds...</small>', 'success');
                        
                        // Countdown to redirect
                        let redirCount = 3;
                        const redirTimer = setInterval(() => {
                            redirCount--;
                            if (redirCount <= 0) {
                                clearInterval(redirTimer);
                                window.location.href = 'user_dashboard.php';
                            } else {
                                showStatus('✅ ' + res.message + '<br><small>Redirecting in ' + redirCount + ' seconds...</small>', 'success');
                            }
                        }, 1000);

                    } else {
                        showStatus('❌ ' + (res.message || 'Verification failed. Retrying...'), 'danger');
                        isProcessing = false;
                        setTimeout(startAutoCaptureLoop, 2000); // Retry loop
                    }
                } catch (e) {
                    faceGuide?.classList.remove('scanning');
                    scanLine?.classList.remove('active');
                    showStatus('⚠️ Unexpected server response. Retrying...', 'warning');
                    isProcessing = false;
                    setTimeout(startAutoCaptureLoop, 2000);
                }
            },
            error: function() {
                faceGuide?.classList.remove('scanning');
                scanLine?.classList.remove('active');
                showStatus('❌ Cannot connect to server. Is WAMP running?', 'danger');
                isProcessing = false;
                setTimeout(startAutoCaptureLoop, 3000);
            }
        });
    }

    // Optional manual fallback buttons
    document.getElementById('capture-btn')?.addEventListener('click', () => { if(!isProcessing) captureAndSend('checkin'); });
    document.getElementById('checkout-btn')?.addEventListener('click', () => { if(!isProcessing) captureAndSend('checkout'); });

    function showStatus(html, type) {
        const colorMap = { success: '#1cc88a', danger: '#e74a3b', primary: '#667eea', warning: '#f6c23e' };
        statusBox.innerHTML = html;
        statusBox.style.display = 'block';
        statusBox.style.background = (colorMap[type] || '#667eea') + '22';
        statusBox.style.border = '1px solid ' + (colorMap[type] || '#667eea') + '66';
        statusBox.style.color = '#fff';
        statusBox.className = 'status-box';
    }
    <?php endif; ?>
    </script>
</body>
</html>
