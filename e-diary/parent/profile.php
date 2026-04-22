<?php
require_once '../config.php';
requireRole('parent');

// Get parent information
$parent_info = [];
try {
    $stmt = $pdo->prepare("
        SELECT u.*, p.occupation, p.work_phone, p.emergency_contact, p.emergency_relation 
        FROM users u 
        LEFT JOIN parents p ON u.id = p.user_id 
        WHERE u.id = ?
    ");
    $stmt->execute([getUserId()]);
    $parent_info = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Get parent's children
$children = [];
try {
    $stmt = $pdo->prepare("
        SELECT s.id, s.name, s.roll_number, c.class_name, c.section 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        WHERE s.parent_id = ?
        ORDER BY s.name
    ");
    $stmt->execute([getUserId()]);
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Handle profile update
$message = '';
$error = '';

if (isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $occupation = sanitize($_POST['occupation']);
    $work_phone = sanitize($_POST['work_phone']);
    $emergency_contact = sanitize($_POST['emergency_contact']);
    $emergency_relation = sanitize($_POST['emergency_relation']);
    
    // Validation
    if (empty($name) || empty($email)) {
        $error = 'Name and email are required';
    } elseif (!validateEmail($email)) {
        $error = 'Please enter a valid email address';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Update users table
            $stmt = $pdo->prepare("
                UPDATE users 
                SET name = ?, email = ?, phone = ?, address = ? 
                WHERE id = ?
            ");
            $stmt->execute([$name, $email, $phone, $address, getUserId()]);
            
            // Update or insert parents table
            $stmt = $pdo->prepare("
                INSERT INTO parents (user_id, occupation, work_phone, emergency_contact, emergency_relation) 
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                occupation = VALUES(occupation),
                work_phone = VALUES(work_phone),
                emergency_contact = VALUES(emergency_contact),
                emergency_relation = VALUES(emergency_relation)
            ");
            $stmt->execute([getUserId(), $occupation, $work_phone, $emergency_contact, $emergency_relation]);
            
            $pdo->commit();
            $message = 'Profile updated successfully';
            logActivity('profile_updated', 'Parent updated profile');
            
            // Refresh parent info
            $stmt = $pdo->prepare("
                SELECT u.*, p.occupation, p.work_phone, p.emergency_contact, p.emergency_relation 
                FROM users u 
                LEFT JOIN parents p ON u.id = p.user_id 
                WHERE u.id = ?
            ");
            $stmt->execute([getUserId()]);
            $parent_info = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All password fields are required';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } else {
        try {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([getUserId()]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && verifyPassword($current_password, $user['password'])) {
                // Update password
                $hashed_password = hashPassword($new_password);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, getUserId()]);
                
                $message = 'Password changed successfully';
                logActivity('password_changed', 'Parent changed password');
            } else {
                $error = 'Current password is incorrect';
            }
        } catch(PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Handle profile picture upload
if (isset($_POST['upload_picture'])) {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        $file_extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed_types)) {
            $filename = 'parent_' . getUserId() . '_' . time() . '.' . $file_extension;
            $upload_path = '../uploads/profiles/' . $filename;
            
            // Create profiles directory if it doesn't exist
            if (!file_exists('../uploads/profiles/')) {
                mkdir('../uploads/profiles/', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                // Delete old profile picture if exists
                if ($parent_info['profile_image']) {
                    $old_file = '../uploads/profiles/' . $parent_info['profile_image'];
                    if (file_exists($old_file)) {
                        unlink($old_file);
                    }
                }
                
                // Update database
                $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                $stmt->execute([$filename, getUserId()]);
                
                $message = 'Profile picture updated successfully';
                logActivity('profile_picture_updated', 'Parent updated profile picture');
                
                // Refresh parent info
                $stmt = $pdo->prepare("
                    SELECT u.*, p.occupation, p.work_phone, p.emergency_contact, p.emergency_relation 
                    FROM users u 
                    LEFT JOIN parents p ON u.id = p.user_id 
                    WHERE u.id = ?
                ");
                $stmt->execute([getUserId()]);
                $parent_info = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = 'Failed to upload profile picture';
            }
        } else {
            $error = 'Invalid file type. Please upload JPG, PNG, or GIF';
        }
    } else {
        $error = 'Please select a file to upload';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4 class="mb-0">Parent Panel</h4>
            <small><?php echo $_SESSION['user_name']; ?></small>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="sidebar-nav-link">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a href="attendance.php" class="sidebar-nav-link">
                <i class="fas fa-calendar-check"></i>
                Attendance
            </a>
            <a href="homework.php" class="sidebar-nav-link">
                <i class="fas fa-book"></i>
                Homework
            </a>
            <a href="fees.php" class="sidebar-nav-link">
                <i class="fas fa-money-bill-wave"></i>
                Fees
            </a>
            <a href="activities.php" class="sidebar-nav-link">
                <i class="fas fa-camera"></i>
                Activities
            </a>
            <a href="messages.php" class="sidebar-nav-link">
                <i class="fas fa-envelope"></i>
                Messages
            </a>
            <a href="profile.php" class="sidebar-nav-link active">
                <i class="fas fa-user"></i>
                My Profile
            </a>
            <a href="../logout.php" class="sidebar-nav-link">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Navigation -->
        <nav class="navbar">
            <div class="navbar-container">
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="navbar-brand">
                    <i class="fas fa-user me-2"></i>
                    My Profile
                </div>
                <div class="d-flex align-items-center gap-3">
                    <a href="../index.php" class="btn btn-outline-primary">
                        <i class="fas fa-home me-2"></i>
                        Home
                    </a>
                    <div class="position-relative">
                        <button class="btn btn-outline-secondary" id="notificationBtn">
                            <i class="fas fa-bell"></i>
                            <span class="badge bg-danger position-absolute top-0 start-100 translate-middle">
                                <?php echo getUnreadNotificationsCount(); ?>
                            </span>
                        </button>
                    </div>
                    
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-2"></i>
                            <?php echo $_SESSION['user_name']; ?>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="fas fa-user-cog me-2"></i>Profile
                            </a></li>
                            <li><a class="dropdown-item" href="../logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="container-fluid">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">My Profile</h1>
                    <p class="text-muted">Manage your personal information and account settings</p>
                </div>
            </div>

            <!-- Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- Profile Picture -->
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Profile Picture</h5>
                        </div>
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <?php if ($parent_info['profile_image']): ?>
                                    <img src="../uploads/profiles/<?php echo htmlspecialchars($parent_info['profile_image']); ?>" 
                                         alt="Profile Picture" 
                                         class="img-fluid rounded-circle" 
                                         style="width: 150px; height: 150px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" 
                                         style="width: 150px; height: 150px; margin: 0 auto;">
                                        <i class="fas fa-user fa-3x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <form method="POST" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <input type="file" class="form-control" name="profile_picture" 
                                           accept=".jpg,.jpeg,.png,.gif">
                                </div>
                                <button type="submit" name="upload_picture" class="btn btn-primary">
                                    <i class="fas fa-upload me-2"></i>
                                    Upload Picture
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Profile Information -->
                <div class="col-md-8 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Personal Information</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="name" class="form-label">Full Name</label>
                                            <input type="text" class="form-control" id="name" name="name" 
                                                   value="<?php echo htmlspecialchars($parent_info['name'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="email" class="form-label">Email Address</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($parent_info['email'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="phone" class="form-label">Phone Number</label>
                                            <input type="tel" class="form-control" id="phone" name="phone" 
                                                   value="<?php echo htmlspecialchars($parent_info['phone'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="occupation" class="form-label">Occupation</label>
                                            <input type="text" class="form-control" id="occupation" name="occupation" 
                                                   value="<?php echo htmlspecialchars($parent_info['occupation'] ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="address" class="form-label">Address</label>
                                    <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($parent_info['address'] ?? ''); ?></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="work_phone" class="form-label">Work Phone</label>
                                            <input type="tel" class="form-control" id="work_phone" name="work_phone" 
                                                   value="<?php echo htmlspecialchars($parent_info['work_phone'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="emergency_contact" class="form-label">Emergency Contact</label>
                                            <input type="tel" class="form-control" id="emergency_contact" name="emergency_contact" 
                                                   value="<?php echo htmlspecialchars($parent_info['emergency_contact'] ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="emergency_relation" class="form-label">Emergency Contact Relation</label>
                                    <input type="text" class="form-control" id="emergency_relation" name="emergency_relation" 
                                           value="<?php echo htmlspecialchars($parent_info['emergency_relation'] ?? ''); ?>">
                                </div>

                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>
                                    Update Profile
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Children Information -->
            <div class="row">
                <div class="col-md-12 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">My Children</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($children)): ?>
                                <p class="text-muted">No children registered under your account.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>Roll Number</th>
                                                <th>Class</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($children as $child): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($child['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($child['roll_number']); ?></td>
                                                    <td>
                                                        <span class="badge bg-primary">
                                                            <?php echo htmlspecialchars($child['class_name'] . ' ' . $child['section']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="attendance.php?student=<?php echo $child['id']; ?>" class="btn btn-outline-primary">
                                                                <i class="fas fa-calendar-check me-1"></i>Attendance
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Password Change -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Change Password</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="form-group">
                                    <label for="current_password" class="form-label">Current Password</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                </div>
                                <div class="form-group">
                                    <label for="new_password" class="form-label">New Password</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                                </div>
                                <div class="form-group">
                                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                                <button type="submit" name="change_password" class="btn btn-primary">
                                    <i class="fas fa-lock me-2"></i>
                                    Change Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="../assets/js/script.js"></script>
    <script>
        // Mobile menu toggle
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const sidebar = document.getElementById('sidebar');
        
        if (mobileMenuToggle) {
            mobileMenuToggle.addEventListener('click', () => {
                sidebar.classList.toggle('active');
            });
        }
    </script>
</body>
</html>
