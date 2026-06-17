<?php
session_start();
require_once '../database/config.php';
/** @var mysqli $con */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = mysqli_real_escape_string($con, trim($_POST['email'] ?? ''));
    $password = trim($_POST['password'] ?? '');
    $login_role = $_POST['login_role'] ?? '0'; // 0 = user, 1 = admin

    if (empty($email) || empty($password)) {
        header("Location: ../frontend/login.php?error=1");
        exit();
    }

    // Query users table — role 1 = admin, role 0 = user
    $sql = "SELECT * FROM users WHERE email = '$email' AND role = '$login_role' LIMIT 1";
    $result = mysqli_query($con, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $stored_password = $user['password'];
        $password_ok = false;

        // Check if password is bcrypt hashed (starts with $2y$)
        if (password_get_info($stored_password)['algoName'] !== 'unknown') {
            // It's a hashed password — verify properly
            $password_ok = password_verify($password, $stored_password);
        } else {
            // It's plain text — compare directly and auto-upgrade to hash
            if ($password === $stored_password) {
                $password_ok = true;
                // Auto-upgrade: hash the password now
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $uid = intval($user['id']);
                mysqli_query($con, "UPDATE users SET password = '$new_hash' WHERE id = $uid");
            }
        }

        if ($password_ok) {
            // Set common session variables
            $_SESSION['user_id']            = $user['id'];
            $_SESSION['user_name']          = $user['name'];
            $_SESSION['username']           = $user['name'];
            $_SESSION['user_email']         = $user['email'];
            $_SESSION['user_role']          = $user['role'];
            $_SESSION['user_status']        = $user['status'];
            $_SESSION['user_face_embedding']= !empty($user['face_embedding']) ? $user['face_embedding'] : '';

            if ($user['role'] == 1) {
                // Admin — role 1
                $_SESSION['role']       = 'admin';
                $_SESSION['admin_id']   = $user['id'];
                $_SESSION['admin_name'] = $user['name'];
                header("Location: ../frontend/dashboard.php");
                exit();
            } else {
                // User — role 0
                $_SESSION['role'] = 'user';
                header("Location: ../frontend/user_dashboard.php");
                exit();
            }
        }
    }

    // Invalid credentials or wrong role tab selected
    header("Location: ../frontend/login.php?error=1");
    exit();
} else {
    header("Location: ../frontend/login.php");
    exit();
}
?>
