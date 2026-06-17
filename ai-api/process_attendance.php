<?php
session_start();
require_once '../database/config.php';
/** @var mysqli $con */
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$user_id   = intval($_POST['user_id'] ?? 0);
$image     = $_POST['image'] ?? '';
$latitude  = floatval($_POST['latitude'] ?? 0);
$longitude = floatval($_POST['longitude'] ?? 0);
$action    = $_POST['action'] ?? 'checkin';
$is_within_geofence_passed = intval($_POST['is_within_geofence'] ?? -1);


if ($user_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing user data']);
    exit();
}

if ($user_id !== intval($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// ========== PROFILE PHOTO EXISTENCE CHECK ==========
$user_check_sql = "SELECT name, profile_photo FROM users WHERE id = $user_id LIMIT 1";
$user_check_result = mysqli_query($con, $user_check_sql);
$user_row = mysqli_fetch_assoc($user_check_result);

$photo = $user_row ? $user_row['profile_photo'] : null;
$user_name = $user_row ? $user_row['name'] : 'User_' . $user_id;
$safe_name = preg_replace('/[^A-Za-z0-9_\-]/', '_', $user_name);

// Explicitly check for NULL, empty string, or '0'
if ($photo === null || trim($photo) === '' || $photo === '0') {
    echo json_encode(['success' => false, 'message' => 'Profile photo missing. Please upload a profile photo to enable attendance features.']);
    exit();
}


// ========== GEOFENCE CHECK ==========
// Fetch your office/school coordinates and radius from settings table
$office_lat = 0;
$office_lng = 0;
$geofence_radius = 50;

$settings_sql = "SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('office_lat', 'office_lng', 'geofence_radius')";
$settings_result = mysqli_query($con, $settings_sql);
if ($settings_result) {
    while ($row = mysqli_fetch_assoc($settings_result)) {
        if ($row['setting_key'] === 'office_lat') $office_lat = floatval($row['setting_value']);
        if ($row['setting_key'] === 'office_lng') $office_lng = floatval($row['setting_value']);
        if ($row['setting_key'] === 'geofence_radius') $geofence_radius = floatval($row['setting_value']);
    }
}

function haversine(float $lat1, float $lng1, float $lat2, float $lng2)
{
    $R = 6371000; // Earth radius in meters
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) * sin($dLng / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $R * $c;
}

$is_within_geofence = 0;
if ($is_within_geofence_passed !== -1) {
    $is_within_geofence = $is_within_geofence_passed;
} elseif ($office_lat != 0 && $office_lng != 0 && $latitude != 0 && $longitude != 0) {
    $distance = haversine($latitude, $longitude, $office_lat, $office_lng);
    $is_within_geofence = ($distance <= $geofence_radius) ? 1 : 0;
} elseif ($latitude != 0 && $longitude != 0) {
    $is_within_geofence = 1;
}

// ========== FACE VERIFICATION VIA PYTHON API ==========
$face_verified = 0;
$python_api_url = 'http://127.0.0.1:5000/verify';


// Prepare profile image data for API (handle file path vs base64)
$profile_image_data = $photo;
if ($photo && !preg_match('/^data:image/', $photo) && file_exists('../' . $photo)) {
    $ext = pathinfo($photo, PATHINFO_EXTENSION);
    $file_content = file_get_contents('../' . $photo);
    $profile_image_data = 'data:image/' . $ext . ';base64,' . base64_encode($file_content);
}

$post_data = json_encode([
    'user_id' => $user_id,
    'image' => $image,
    'profile_image' => $profile_image_data
]);

$ch = curl_init($python_api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_TIMEOUT, 60); // Increased timeout to 60s for PythonAnywhere
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Fixes SSL cert errors on local XAMPP

$api_response = curl_exec($ch);
$http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if ($api_response === false || $http_status !== 200) {
    $curl_err = curl_error($ch);
    // API is down or returned error
    echo json_encode(['success' => false, 'message' => "Verification failed: AI Server error. (Status: $http_status, cURL Error: $curl_err)"]);
    exit();
}

$api_result = json_decode($api_response, true);
if (isset($api_result['match']) && $api_result['match'] === true) {
    $face_verified = 1;
} else {
    // Match failed or no face detected
    echo json_encode(['success' => false, 'message' => 'Face verification failed. Access denied.']);
    exit();
}

$today = date('Y-m-d');
$now   = date('Y-m-d H:i:s');

if ($action === 'checkout') {
    // ========== CHECK-OUT ==========
    $check_sql = "SELECT id FROM attendance WHERE user_id = $user_id AND DATE(check_in) = '$today' LIMIT 1";
    $check_result = mysqli_query($con, $check_sql);

    if (!$check_result || mysqli_num_rows($check_result) === 0) {
        echo json_encode(['success' => false, 'message' => 'No check-in found for today. Please check in first.']);
        exit();
    }

    $record = mysqli_fetch_assoc($check_result);
    $record_id = intval($record['id']);

    $folder_path = '../uploads/users/' . $safe_name . '/Check-Out';
    if (!is_dir($folder_path)) {
        mkdir($folder_path, 0777, true);
    }

    $image_parts = explode(";base64,", $image);
    $image_type_aux = explode("image/", $image_parts[0]);
    $image_type = isset($image_type_aux[1]) ? $image_type_aux[1] : 'png';
    $image_base64 = base64_decode(isset($image_parts[1]) ? $image_parts[1] : $image);

    $filename = 'checkout_' . time() . '.' . $image_type;
    $filepath = $folder_path . '/' . $filename;

    $db_path = '';
    if (file_put_contents($filepath, $image_base64)) {
        $db_path = 'uploads/users/' . $safe_name . '/Check-Out/' . $filename;
    }

    $escaped_image = mysqli_real_escape_string($con, $db_path);
    $update_sql = "UPDATE attendance SET check_out = '$now', lattitude = $latitude, longtitute = $longitude, is_within_geofence = $is_within_geofence, check_out_photo = '$escaped_image' WHERE id = $record_id";

    if (mysqli_query($con, $update_sql)) {
        // Log into dedicated geofence table as requested
        $geofence_log_sql = "INSERT INTO geofence (user_id, latitude, longitude, radius_meters, status) 
                             VALUES ($user_id, $latitude, $longitude, $geofence_radius, $is_within_geofence)";
        mysqli_query($con, $geofence_log_sql);

        echo json_encode([
            'success' => true,
            'message' => 'Check-out recorded at ' . date('h:i A') . '. Have a great day!'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($con)]);
    }
} else {
    // ========== CHECK-IN ==========
    $check_sql = "SELECT id FROM attendance WHERE user_id = $user_id AND DATE(check_in) = '$today' LIMIT 1";
    $check_result = mysqli_query($con, $check_sql);

    if ($check_result && mysqli_num_rows($check_result) > 0) {
        echo json_encode(['success' => false, 'message' => 'You have already checked in today!']);
        exit();
    }

    $folder_path = '../uploads/users/' . $safe_name . '/Check-In';
    if (!is_dir($folder_path)) {
        mkdir($folder_path, 0777, true);
    }

    $image_parts = explode(";base64,", $image);
    $image_type_aux = explode("image/", $image_parts[0]);
    $image_type = isset($image_type_aux[1]) ? $image_type_aux[1] : 'png';
    $image_base64 = base64_decode(isset($image_parts[1]) ? $image_parts[1] : $image);

    $filename = 'checkin_' . time() . '.' . $image_type;
    $filepath = $folder_path . '/' . $filename;

    $db_path = '';
    if (file_put_contents($filepath, $image_base64)) {
        $db_path = 'uploads/users/' . $safe_name . '/Check-In/' . $filename;
    }

    $escaped_image = mysqli_real_escape_string($con, $db_path);
    $insert_sql = "INSERT INTO attendance (user_id, check_in, check_out, lattitude, longtitute, is_within_geofence, face_verified, biometric_verified, status, check_in_photo) 
                   VALUES ($user_id, '$now', '$now', $latitude, $longitude, $is_within_geofence, $face_verified, 0, 1, '$escaped_image')";

    if (mysqli_query($con, $insert_sql)) {
        // Log into dedicated geofence table as requested
        $geofence_log_sql = "INSERT INTO geofence (user_id, latitude, longitude, radius_meters, status) 
                             VALUES ($user_id, $latitude, $longitude, $geofence_radius, $is_within_geofence)";
        mysqli_query($con, $geofence_log_sql);

        echo json_encode([
            'success' => true,
            'match'   => true,
            'message' => 'Check-in successful at ' . date('h:i A') . '! Face verified ✓'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($con)]);
    }
}
