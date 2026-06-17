<?php
session_start();
require_once '../database/config.php';
/** @var mysqli $con */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($con, trim($_POST['name'] ?? ''));
    $email = mysqli_real_escape_string($con, trim($_POST['email'] ?? ''));
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // Basic Validation
    if (empty($name) || empty($email) || empty($password)) {
        header("Location: ../frontend/register.php?error=1");
        exit();
    }

    if ($password !== $confirm_password) {
        header("Location: ../frontend/register.php?error=2");
        exit();
    }

    // Check if email already exists
    $check_sql = "SELECT id FROM users WHERE email = '$email' LIMIT 1";
    $check_result = mysqli_query($con, $check_sql);
    
    if (mysqli_num_rows($check_result) > 0) {
        header("Location: ../frontend/register.php?error=3");
        exit();
    }

    // Hash the password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $now = date('Y-m-d H:i:s');

    // Insert new user
    // role = 0 (user), status = 'active'
    $insert_sql = "INSERT INTO users (name, email, password, role, status, created_at) 
                   VALUES ('$name', '$email', '$hashed_password', 0, 'active', '$now')";

    if (mysqli_query($con, $insert_sql)) {
        // Success
        header("Location: ../frontend/login.php?registered=1");
        exit();
    } else {
        // DB Error
        header("Location: ../frontend/register.php?error=4");
        exit();
    }
} else {
    header("Location: ../frontend/register.php");
    exit();
}
?>
