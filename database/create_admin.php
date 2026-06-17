<?php
require_once 'config.php';
/** @var mysqli $con */

$username = 'admin';
$password = password_hash('admin123', PASSWORD_DEFAULT);
$fullname = 'System Administrator';

// Check if username exists
$check = mysqli_query($con, "SELECT * FROM admins WHERE username = '$username'");
if (mysqli_num_rows($check) > 0) {
    // Update password
    $sql = "UPDATE admins SET password = '$password' WHERE username = '$username'";
    if (mysqli_query($con, $sql)) {
        echo "Admin password updated.";
    } else {
        echo "Error updating admin: " . mysqli_error($con);
    }
} else {
    // Insert new admin
    $sql = "INSERT INTO admins (username, password, full_name) VALUES ('$username', '$password', '$fullname')";
    if (mysqli_query($con, $sql)) {
        echo "Admin user created successfully.";
    } else {
        echo "Error creating admin: " . mysqli_error($con);
    }
}
?>
