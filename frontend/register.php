<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - AI Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        .register-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 450px;
            transition: transform 0.3s ease;
        }
        .register-card:hover {
            transform: translateY(-5px);
        }
        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .register-header h1 {
            font-weight: 700;
            color: #333;
            font-size: 24px;
            margin-bottom: 8px;
        }
        .register-header p {
            color: #666;
            font-size: 14px;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #ddd;
        }
        .btn-register {
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
            color: white;
            background: #667eea;
            transition: background 0.3s ease;
        }
        .btn-register:hover {
            background: #5567d5;
            color: white;
        }
        .brand-logo {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 28px;
            font-weight: 700;
            background: #667eea;
        }
    </style>
</head>
<body>

<div class="register-card">
    <div class="register-header">
        <div class="brand-logo"><i class="bi bi-person-plus"></i></div>
        <h1>Create Account</h1>
        <p>Join the AI Attendance System as a User.</p>
    </div>

    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger py-2" role="alert" style="font-size: 14px;">
            <?php 
                if($_GET['error'] == '1') echo "All fields are required.";
                elseif($_GET['error'] == '2') echo "Passwords do not match.";
                elseif($_GET['error'] == '3') echo "Email is already registered.";
                else echo "An error occurred. Please try again.";
            ?>
        </div>
    <?php endif; ?>

    <form id="registerForm" action="../backend/register_action.php" method="POST">
        <div class="mb-3">
            <label for="name" class="form-label small fw-bold">Full Name</label>
            <input type="text" name="name" class="form-control" id="name" placeholder="John Doe" required>
        </div>
        <div class="mb-3">
            <label for="email" class="form-label small fw-bold">Email Address</label>
            <input type="email" name="email" class="form-control" id="email" placeholder="name@example.com" required>
        </div>
        <div class="mb-3">
            <label for="password" class="form-label small fw-bold">Password</label>
            <input type="password" name="password" class="form-control" id="password" placeholder="Create a password" required minlength="6">
        </div>
        <div class="mb-4">
            <label for="confirm_password" class="form-label small fw-bold">Confirm Password</label>
            <input type="password" name="confirm_password" class="form-control" id="confirm_password" placeholder="Confirm your password" required minlength="6">
        </div>
        <button type="submit" class="btn btn-register">
            <i class="bi bi-person-plus-fill me-2"></i>Register Now
        </button>
    </form>

    <div class="text-center mt-4">
        <p class="small text-muted mb-1">Already have an account?</p>
        <a href="login.php" class="text-decoration-none fw-bold" style="color: #667eea;">Back to Login</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        const pass = document.getElementById('password').value;
        const conf = document.getElementById('confirm_password').value;
        if(pass !== conf) {
            e.preventDefault();
            alert("Passwords do not match!");
        }
    });
</script>
</body>
</html>
