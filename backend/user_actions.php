<?php
require_once 'auth.php';
require_once '../database/config.php';
/** @var mysqli $con */

$action = $_REQUEST['action'] ?? '';

// Users table columns: id, name, email, password, face_embedding, created_at, status, role

if ($action === 'add') {
    $name = mysqli_real_escape_string($con, $_POST['name'] ?? '');
    $email = mysqli_real_escape_string($con, $_POST['email'] ?? '');
    $password = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);
    $role = mysqli_real_escape_string($con, $_POST['role'] ?? 'student');
    $status = mysqli_real_escape_string($con, $_POST['status'] ?? 'active');

    if (!empty($name) && !empty($email)) {
        $sql = "INSERT INTO users (name, email, password, role, status) VALUES ('$name', '$email', '$password', '$role', '$status')";
        if (mysqli_query($con, $sql)) {
            header("Location: ../frontend/users.php?success=added");
        } else {
            header("Location: ../frontend/users.php?error=" . urlencode(mysqli_error($con)));
        }
    }
    exit();
}

if ($action === 'edit') {
    $id = mysqli_real_escape_string($con, $_POST['id'] ?? '');
    $name = mysqli_real_escape_string($con, $_POST['name'] ?? '');
    $email = mysqli_real_escape_string($con, $_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = mysqli_real_escape_string($con, $_POST['role'] ?? 'student');
    $status = mysqli_real_escape_string($con, $_POST['status'] ?? 'active');

    if (!empty($id) && !empty($name)) {
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET name = '$name', email = '$email', password = '$hashed_password', role = '$role', status = '$status' WHERE id = '$id'";
        } else {
            $sql = "UPDATE users SET name = '$name', email = '$email', role = '$role', status = '$status' WHERE id = '$id'";
        }
        
        if (mysqli_query($con, $sql)) {
            header("Location: ../frontend/users.php?success=updated");
        } else {
            header("Location: ../frontend/users.php?error=" . urlencode(mysqli_error($con)));
        }
    }
    exit();
}

if ($action === 'delete') {
    $id = mysqli_real_escape_string($con, $_GET['id'] ?? '');
    if (!empty($id)) {
        $sql = "DELETE FROM users WHERE id = '$id'";
        if (mysqli_query($con, $sql)) {
            header("Location: ../frontend/users.php?success=deleted");
        } else {
            header("Location: ../frontend/users.php?error=" . urlencode(mysqli_error($con)));
        }
    }
    exit();
}

header("Location: ../frontend/users.php");
?>
