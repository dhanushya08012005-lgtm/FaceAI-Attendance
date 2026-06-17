<?php
// Database setup utility — no sample data
// Users table: id, name, email, password, face_embedding, created_at, status, role
// role 1 = Admin, role 0 = User
// All users are managed via the Admin dashboard (User Management page)
echo "<h2>AI Attendance System — Database Info</h2>";
echo "<p>Users table uses <code>role</code> column:</p>";
echo "<ul>";
echo "<li><strong>role = 1</strong> → Admin (full access to dashboard, user management, attendance logs)</li>";
echo "<li><strong>role = 0</strong> → User (can only view their own attendance logs)</li>";
echo "</ul>";
echo "<p>Add users via the Admin Dashboard → User Management page.</p>";
echo "<p><a href='../frontend/login.php'>👉 Go to Login</a></p>";
?>
