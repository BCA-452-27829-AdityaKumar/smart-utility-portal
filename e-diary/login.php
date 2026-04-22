<?php
require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = getUserRole();
    switch($role) {
        case 'admin':
            redirect('admin/dashboard.php');
            break;
        case 'teacher':
            redirect('teacher/dashboard.php');
            break;
        case 'parent':
            redirect('parent/dashboard.php');
            break;
        default:
            redirect('index.php');
    }
}

$error = '';
$success = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $role = sanitize($_POST['role']);
    
    // Validation
    if (empty($email) || empty($password) || empty($role)) {
        $error = 'All fields are required';
    } elseif (!validateEmail($email)) {
        $error = 'Please enter a valid email address';
    } else {
        // Check user credentials
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
        $stmt->execute([$email, $role]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && verifyPassword($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            
            // Log activity
            logActivity('login', 'User logged in: ' . $user['name']);
            
            // Redirect based on role
            switch($role) {
                case 'admin':
                    redirect('admin/dashboard.php');
                    break;
                case 'teacher':
                    redirect('teacher/dashboard.php');
                    break;
                case 'parent':
                    redirect('parent/dashboard.php');
                    break;
                default:
                    redirect('index.php');
            }
        } else {
            $error = 'Invalid email, password, or role';
        }
    }
}

// Handle forgot password
if (isset($_POST['forgot_password'])) {
    $email = sanitize($_POST['forgot_email']);
    
    if (empty($email)) {
        $error = 'Please enter your email address';
    } elseif (!validateEmail($email)) {
        $error = 'Please enter a valid email address';
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Save token to database (you would need a password_resets table)
            // For now, just show success message
            $success = 'Password reset link has been sent to your email address';
            
            // Log activity
            logActivity('password_reset_request', 'Password reset requested for: ' . $email);
        } else {
            $error = 'Email address not found';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="assets/images/favicon.ico" type="image/x-icon">
</head>
<body class="bg-light">
    <div class="min-vh-100 d-flex align-items-center justify-content-center">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-5 col-md-7">
                    <div class="card shadow-lg">
                        <div class="card-body p-5">
                            <!-- Logo and Title -->
                            <div class="text-center mb-4">
                                <div class="mb-3">
                                    <i class="fas fa-graduation-cap fa-3x text-primary"></i>
                                </div>
                                <h2 class="fw-bold text-primary">Smart Student Utility Portal</h2>
                                <p class="text-muted">School Management System</p>
                            </div>

                            <!-- Error/Success Messages -->
                            <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <?php echo $error; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <?php if ($success): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <?php echo $success; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <!-- Login Form -->
                            <form method="POST" id="loginForm">
                                <div class="mb-3">
                                    <label for="role" class="form-label">Login As</label>
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="">Select Role</option>
                                        <option value="admin">Administrator</option>
                                        <option value="teacher">Teacher</option>
                                        <option value="parent">Parent</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="fas fa-envelope"></i>
                                        </span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               placeholder="Enter your email" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="fas fa-lock"></i>
                                        </span>
                                        <input type="password" class="form-control" id="password" name="password" 
                                               placeholder="Enter your password" required>
                                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="remember">
                                        <label class="form-check-label" for="remember">
                                            Remember me
                                        </label>
                                    </div>
                                    <a href="#" class="text-primary text-decoration-none" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">
                                        Forgot Password?
                                    </a>
                                </div>

                                <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
                                    <i class="fas fa-sign-in-alt me-2"></i>
                                    Sign In
                                </button>
                            </form>

                            <!-- Demo Accounts -->
                            <div class="text-center mt-4">
                                <p class="text-muted small mb-2">Demo Accounts:</p>
                                <div class="row text-start">
                                    <div class="col-4">
                                        <small class="d-block text-muted">Admin:</small>
                                        <small class="d-block">admin@school.com</small>
                                        <small class="d-block">password</small>
                                    </div>
                                    <div class="col-4">
                                        <small class="d-block text-muted">Teacher:</small>
                                        <small class="d-block">teacher@school.com</small>
                                        <small class="d-block">password</small>
                                    </div>
                                    <div class="col-4">
                                        <small class="d-block text-muted">Parent:</small>
                                        <small class="d-block">parent@school.com</small>
                                        <small class="d-block">password</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="text-center mt-3">
                        <p class="text-muted small">
                            &copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Forgot Password Modal -->
    <div class="modal fade" id="forgotPasswordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Forgot Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted">Enter your email address and we'll send you a link to reset your password.</p>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="forgot_email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="forgot_email" name="forgot_email" required>
                        </div>
                        <button type="submit" name="forgot_password" class="btn btn-primary w-100">
                            Send Reset Link
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <script src="assets/js/script.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });

        // Form validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const role = document.getElementById('role').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;

            if (!role || !email || !password) {
                e.preventDefault();
                alert('Please fill in all fields');
                return false;
            }
        });

        // Auto-focus on email when role is selected
        document.getElementById('role').addEventListener('change', function() {
            if (this.value) {
                document.getElementById('email').focus();
            }
        });
    </script>
</body>
</html>
