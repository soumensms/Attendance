<?php
session_start();
require_once 'db.php';

// Check login
if (!isset($_SESSION['employee_code'])) {
    header("Location: login.html");
    exit();
}

$employee_code = $_SESSION['employee_code'];

// Get coordinates and photo
$punch_in_lat = $_POST['lat'] ?? null;
$punch_in_lng = $_POST['lng'] ?? null;
$photo_data = $_POST['photo'] ?? null;

if (!$punch_in_lat || !$punch_in_lng || !$photo_data) {
    $_SESSION['error'] = "Required data not provided.";
    header("Location: dashboard.php");
    exit();
}

// Find closest location based on coordinates
$sql = "SELECT location_id, location_name, 
        (6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) AS distance 
        FROM locations 
        ORDER BY distance 
        LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ddd", $punch_in_lat, $punch_in_lng, $punch_in_lat);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "No location found nearby.";
    header("Location: dashboard.php");
    exit();
}

$location = $result->fetch_assoc();
$location_id = $location['location_id'];
$distance = $location['distance'];

if ($distance > 0.04) { // 40 meters approx
    $_SESSION['error'] = "You are too far from any registered location.";
    header("Location: dashboard.php");
    exit();
}

// Decode and save the photo
$photo_data = preg_replace('#^data:image/\w+;base64,#i', '', $photo_data);
$photo_data = str_replace(' ', '+', $photo_data);
$decoded_photo = base64_decode($photo_data);

// Ensure uploads folder exists
$upload_dir = 'uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Save photo to file
$photo_filename = $upload_dir . uniqid('punch_in_', true) . '.jpg';
if (!file_put_contents($photo_filename, $decoded_photo)) {
    $_SESSION['error'] = "Failed to save photo.";
    header("Location: dashboard.php");
    exit();
}

// Check for existing punch-in today
$check_sql = "SELECT id FROM attendance 
              WHERE employee_code = ? 
              AND DATE(punch_in_time) = CURDATE()";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $employee_code);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows > 0) {
    $_SESSION['error'] = "You have already punched in today.";
    header("Location: dashboard.php");
    exit();
}

// Get employee's individual settings
$emp_settings_res = $conn->prepare("SELECT punch_in_time FROM employees WHERE employee_code = ?");
$emp_settings_res->bind_param("s", $employee_code);
$emp_settings_res->execute();
$emp_settings = $emp_settings_res->get_result()->fetch_assoc();

// Get attendance settings (global default)
$settings_res = $conn->query("SELECT * FROM attendance_settings WHERE setting_key = 'default_in_time'");
$default_in_time = '09:00:00';
if ($settings_res && $row = $settings_res->fetch_assoc()) {
    $default_in_time = $row['setting_value'];
}

// Prioritize individual punch-in time
$effective_in_time = (!empty($emp_settings['punch_in_time'])) ? $emp_settings['punch_in_time'] : $default_in_time;

$current_time = date('H:i:s');
$is_late = ($current_time > $effective_in_time) ? 1 : 0;

// Insert punch-in record with image file path
$sql = "INSERT INTO attendance 
        (employee_code, punch_in_time, punch_in_lat, punch_in_lng, location_id, punch_in_photo, is_late)
        VALUES (?, NOW(), ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sddisi", $employee_code, $punch_in_lat, $punch_in_lng, $location_id, $photo_filename, $is_late);

if ($stmt->execute()) {
    $_SESSION['success'] = "Punched in successfully.";
} else {
    $_SESSION['error'] = "Error: " . $stmt->error;
}

header("Location: dashboard.php");
exit();
?>
