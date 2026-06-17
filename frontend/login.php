<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AI Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 420px;
            transition: transform 0.3s ease;
        }
        .login-card:hover {
            transform: translateY(-5px);
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h1 {
            font-weight: 700;
            color: #333;
            font-size: 24px;
            margin-bottom: 8px;
        }
        .login-header p {
            color: #666;
            font-size: 14px;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #ddd;
        }
        .btn-login {
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
            color: white;
            transition: background 0.3s ease;
        }
        .btn-user {
            background: #667eea;
        }
        .btn-user:hover {
            background: #5567d5;
            color: white;
        }
        .btn-admin {
            background: #764ba2;
        }
        .btn-admin:hover {
            background: #5a3a7f;
            color: white;
        }
        .brand-logo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            font-weight: 700;
            transition: background 0.3s ease;
        }
        .brand-logo-user { background: #667eea; }
        .brand-logo-admin { background: #764ba2; }
        .role-tabs {
            display: flex;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 25px;
            border: 2px solid #764ba2;
        }
        .role-tab {
            flex: 1;
            text-align: center;
            padding: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #fff;
            color: #764ba2;
        }
        .role-tab.active-user {
            background: #667eea;
            color: #fff;
        }
        .role-tab.active-admin {
            background: #764ba2;
            color: #fff;
        }
        .role-tab:hover {
            opacity: 0.85;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <div class="brand-logo brand-logo-user" id="brandLogo">AI</div>
        <h1 id="portalTitle">User Login</h1>
        <p id="portalDesc">Login with your registered email & password.</p>
    </div>

    <!-- Role Tabs -->
    <div class="role-tabs">
        <div class="role-tab active-user" id="tabUser" onclick="switchRole('user')">
            <i class="bi bi-person me-1"></i> User
        </div>
        <div class="role-tab" id="tabAdmin" onclick="switchRole('admin')">
            <i class="bi bi-shield-lock me-1"></i> Admin
        </div>
    </div>

    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger py-2" role="alert" style="font-size: 14px;">
            Invalid email or password.
        </div>
    <?php endif; ?>
    <?php if(isset($_GET['registered'])): ?>
        <div class="alert alert-success py-2" role="alert" style="font-size: 14px;">
            <i class="bi bi-check-circle me-1"></i> Registration successful! Please login.
        </div>
    <?php endif; ?>

    <form id="loginForm" action="../backend/login_action.php" method="POST">
        <input type="hidden" name="login_role" id="loginRole" value="0">
        <div class="mb-3">
            <label for="email" class="form-label small fw-bold">Email Address</label>
            <input type="email" name="email" class="form-control" id="email" placeholder="Enter your email" required>
        </div>
        <div class="mb-4">
            <label for="password" class="form-label small fw-bold">Password</label>
            <input type="password" name="password" class="form-control" id="password" placeholder="Enter your password" required>
        </div>
        <button type="submit" class="btn btn-login btn-user" id="loginBtn">
            <i class="bi bi-box-arrow-in-right me-2"></i>Login as User
        </button>
    </form>

    <div class="text-center mt-4">
        <a href="#" class="text-decoration-none small text-muted d-block mb-3">Forgot password?</a>
        <div id="registerLinkContainer">
            <p class="small text-muted mb-1">Don't have an account?</p>
            <a href="register.php" class="text-decoration-none fw-bold" style="color: #667eea;">Create a User Account</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function switchRole(role) {
        const tabUser = document.getElementById('tabUser');
        const tabAdmin = document.getElementById('tabAdmin');
        const portalTitle = document.getElementById('portalTitle');
        const portalDesc = document.getElementById('portalDesc');
        const loginBtn = document.getElementById('loginBtn');
        const loginRole = document.getElementById('loginRole');
        const brandLogo = document.getElementById('brandLogo');
        const registerLinkContainer = document.getElementById('registerLinkContainer');

        // Reset all tabs
        tabUser.className = 'role-tab';
        tabAdmin.className = 'role-tab';

        if (role === 'admin') {
            // Admin selected — role value = 1
            loginRole.value = '1';
            tabAdmin.classList.add('active-admin');
            portalTitle.textContent = 'Admin Login';
            portalDesc.textContent = 'Login with your admin credentials.';
            loginBtn.className = 'btn btn-login btn-admin';
            loginBtn.innerHTML = '<i class="bi bi-shield-lock me-2"></i>Login as Admin';
            brandLogo.className = 'brand-logo brand-logo-admin';
            registerLinkContainer.style.display = 'none'; // Hide register for admin
        } else {
            // User selected — role value = 0
            loginRole.value = '0';
            tabUser.classList.add('active-user');
            portalTitle.textContent = 'User Login';
            portalDesc.textContent = 'Login with your registered email & password.';
            loginBtn.className = 'btn btn-login btn-user';
            loginBtn.innerHTML = '<i class="bi bi-box-arrow-in-right me-2"></i>Login as User';
            brandLogo.className = 'brand-logo brand-logo-user';
            registerLinkContainer.style.display = 'block'; // Show register for user
        }
    }
</script>
</body>
</html>
