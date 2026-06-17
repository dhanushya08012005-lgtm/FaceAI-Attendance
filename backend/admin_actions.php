<?php
require_once 'auth.php';
require_once '../database/config.php';
/** @var mysqli $con */

$action = $_REQUEST['action'] ?? '';

if ($action === 'add') {
    $full_name = mysqli_real_escape_string($con, $_POST['full_name'] ?? '');
    $username = mysqli_real_escape_string($con, $_POST['username'] ?? '');
    $password = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);

    if (!empty($full_name) && !empty($username)) {
        $sql = "INSERT INTO admins (full_name, username, password) VALUES ('$full_name', '$username', '$password')";
        if (mysqli_query($con, $sql)) {
            header("Location: ../frontend/admins.php?success=added");
        } else {
            die("Error adding admin: " . mysqli_error($con));
        }
    }
}

if ($action === 'edit') {
    $id = mysqli_real_escape_string($con, $_POST['id'] ?? '');
    $full_name = mysqli_real_escape_string($con, $_POST['full_name'] ?? '');
    $username = mysqli_real_escape_string($con, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($id) && !empty($full_name)) {
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE admins SET full_name = '$full_name', username = '$username', password = '$hashed_password' WHERE id = '$id'";
        } else {
            $sql = "UPDATE admins SET full_name = '$full_name', username = '$username' WHERE id = '$id'";
        }
        
        if (mysqli_query($con, $sql)) {
            header("Location: ../frontend/admins.php?success=updated");
        } else {
            die("Error updating admin: " . mysqli_error($con));
        }
    }
}

if ($action === 'delete') {
    $id = mysqli_real_escape_string($con, $_GET['id'] ?? '');
    // Prevent deleting self
    if (!empty($id) && $id != $_SESSION['admin_id']) {
        $sql = "DELETE FROM admins WHERE id = '$id'";
        if (mysqli_query($con, $sql)) {
            header("Location: ../frontend/admins.php?success=deleted");
        } else {
            die("Error deleting admin: " . mysqli_error($con));
        }
    } else {
        header("Location: ../frontend/admins.php?error=self_delete");
    }
}

// Redirect back if no action or if handled
if (empty($action)) {
    header("Location: ../frontend/admins.php");
}
?>
