<?php
require_once '../db.php';

// Admin user details
$username = 'admin';
$password = password_hash('admin123', PASSWORD_DEFAULT); // Change this password
$full_name = 'System Administrator';
$role = 'admin';

// Check if admin already exists
$check_sql = "SELECT user_id FROM users WHERE username = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $username);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows === 0) {
    // Insert admin user
    $sql = "INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $username, $password, $full_name, $role);
    
    if ($stmt->execute()) {
        echo "Admin user created successfully.";
    } else {
        echo "Error creating admin user.";
    }
} else {
    echo "Admin user already exists.";
}
?> 