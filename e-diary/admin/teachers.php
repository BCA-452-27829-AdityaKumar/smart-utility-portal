<?php
require_once '../config.php';
requireRole('admin');

// Handle CRUD operations
$message = '';
$error = '';

// Add/Edit Teacher
if (isset($_POST['save_teacher'])) {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $employee_id = sanitize($_POST['employee_id']);
    $qualification = sanitize($_POST['qualification']);
    $experience_years = intval($_POST['experience_years']);
    $subject = sanitize($_POST['subject']);
    $salary = floatval($_POST['salary']);
    $joining_date = $_POST['joining_date'];
    $teacher_id = isset($_POST['teacher_id']) ? intval($_POST['teacher_id']) : 0;
    
    // Validation
    if (empty($name) || empty($email) || empty($employee_id)) {
        $error = 'Name, email, and employee ID are required';
    } elseif (!validateEmail($email)) {
        $error = 'Please enter a valid email address';
    } else {
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            if ($teacher_id > 0) {
                // Update existing teacher
                $stmt = $pdo->prepare("
                    UPDATE users u, teachers t 
                    SET u.name = ?, u.email = ?, u.phone = ?, u.address = ?,
                        t.employee_id = ?, t.qualification = ?, t.experience_years = ?, 
                        t.subject = ?, t.salary = ?, t.joining_date = ?
                    WHERE t.user_id = ? AND u.id = t.user_id
                ");
                $stmt->execute([$name, $email, $phone, $address, $employee_id, $qualification, $experience_years, $subject, $salary, $joining_date, $teacher_id]);
                $message = 'Teacher updated successfully';
                logActivity('teacher_updated', "Updated teacher: $name");
            } else {
                // Add new user and teacher
                $password = 'password'; // Default password for new teachers
                $hashed_password = hashPassword($password);
                
                // Insert into users table
                $stmt = $pdo->prepare("
                    INSERT INTO users (name, email, password, role, phone, address) 
                    VALUES (?, ?, ?, 'teacher', ?, ?)
                ");
                $stmt->execute([$name, $email, $hashed_password, $phone, $address]);
                $user_id = $pdo->lastInsertId();
                
                // Insert into teachers table
                $stmt = $pdo->prepare("
                    INSERT INTO teachers (user_id, employee_id, qualification, experience_years, subject, salary, joining_date) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$user_id, $employee_id, $qualification, $experience_years, $subject, $salary, $joining_date]);
                
                $message = 'Teacher added successfully';
                logActivity('teacher_added', "Added teacher: $name");
            }
            
            $pdo->commit();
            
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Delete Teacher
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $teacher_id = intval($_GET['delete']);
    try {
        // Get teacher info for logging
        $stmt = $pdo->prepare("
            SELECT u.name, t.employee_id 
            FROM teachers t 
            JOIN users u ON t.user_id = u.id 
            WHERE t.id = ?
        ");
        $stmt->execute([$teacher_id]);
        $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Delete teacher record (will cascade delete user due to foreign key)
        $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ?");
        $stmt->execute([$teacher_id]);
        
        // Delete user record
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = (SELECT user_id FROM teachers WHERE id = ?)");
        $stmt->execute([$teacher_id]);
        
        $message = 'Teacher deleted successfully';
        logActivity('teacher_deleted', "Deleted teacher: " . ($teacher['name'] ?? 'Unknown'));
    } catch(PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Get teacher data for editing
$edit_teacher = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $teacher_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("
        SELECT t.*, u.name, u.email, u.phone, u.address 
        FROM teachers t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.id = ?
    ");
    $stmt->execute([$teacher_id]);
    $edit_teacher = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all teachers
$teachers_list = [];
try {
    $stmt = $pdo->query("
        SELECT t.*, u.name, u.email, u.phone, u.address,
               COUNT(c.id) as class_count
        FROM teachers t 
        JOIN users u ON t.user_id = u.id 
        LEFT JOIN classes c ON c.teacher_id = u.id
        GROUP BY t.id, u.id, u.name, u.email, u.phone, u.address
        ORDER BY u.name
    ");
    $teachers_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = 'Error fetching teachers: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teachers Management - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4 class="mb-0">Admin Panel</h4>
            <small><?php echo $_SESSION['user_name']; ?></small>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="sidebar-nav-link">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a href="students.php" class="sidebar-nav-link">
                <i class="fas fa-user-graduate"></i>
                Students
            </a>
            <a href="teachers.php" class="sidebar-nav-link active">
                <i class="fas fa-chalkboard-teacher"></i>
                Teachers
            </a>
            <a href="classes.php" class="sidebar-nav-link">
                <i class="fas fa-school"></i>
                Classes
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
            <a href="notices.php" class="sidebar-nav-link">
                <i class="fas fa-bullhorn"></i>
                Notices
            </a>
            <a href="activities.php" class="sidebar-nav-link">
                <i class="fas fa-camera"></i>
                Activities
            </a>
            <a href="messages.php" class="sidebar-nav-link">
                <i class="fas fa-envelope"></i>
                Messages
            </a>
            <a href="reports.php" class="sidebar-nav-link">
                <i class="fas fa-chart-bar"></i>
                Reports
            </a>
            <a href="profile.php" class="sidebar-nav-link">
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
                    <i class="fas fa-chalkboard-teacher me-2"></i>
                    Teachers Management
                </div>
                <div class="d-flex align-items-center gap-3">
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
                    <h1 class="h3 mb-0">Teachers Management</h1>
                    <p class="text-muted">Manage teaching staff and assignments</p>
                </div>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#teacherModal">
                        <i class="fas fa-plus me-2"></i>
                        Add Teacher
                    </button>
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

            <!-- Teachers Table -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">All Teachers</h5>
                    <span class="badge bg-info">
                        <?php echo count($teachers_list); ?> Teachers
                    </span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Employee ID</th>
                                    <th>Subject</th>
                                    <th>Qualification</th>
                                    <th>Experience</th>
                                    <th>Classes</th>
                                    <th>Salary</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($teachers_list)): ?>
                                    <tr>
                                        <td colspan="10" class="text-center text-muted">No teachers found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($teachers_list as $teacher): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($teacher['name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($teacher['email']); ?></small>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($teacher['phone']); ?></td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo htmlspecialchars($teacher['employee_id']); ?></span>
                                            </td>
                                            <td><?php echo htmlspecialchars($teacher['subject']); ?></td>
                                            <td><?php echo htmlspecialchars($teacher['qualification']); ?></td>
                                            <td>
                                                <?php echo $teacher['experience_years']; ?> years
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $teacher['class_count']; ?></span>
                                            </td>
                                            <td>₹<?php echo number_format($teacher['salary']); ?></td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('M j, Y', strtotime($teacher['joining_date'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="?edit=<?php echo $teacher['id']; ?>" class="btn btn-outline-primary">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="?delete=<?php echo $teacher['id']; ?>" class="btn btn-outline-danger" 
                                                       onclick="return confirm('Are you sure you want to delete this teacher? This will also delete their user account.')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Teacher Modal -->
    <div class="modal fade" id="teacherModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <?php echo $edit_teacher ? 'Edit Teacher' : 'Add New Teacher'; ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="teacher_id" value="<?php echo $edit_teacher['id'] ?? 0; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo $edit_teacher['name'] ?? ''; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email" class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo $edit_teacher['email'] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo $edit_teacher['phone'] ?? ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="employee_id" class="form-label">Employee ID *</label>
                                    <input type="text" class="form-control" id="employee_id" name="employee_id" 
                                           value="<?php echo $edit_teacher['employee_id'] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="2"><?php echo $edit_teacher['address'] ?? ''; ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="qualification" class="form-label">Qualification</label>
                                    <input type="text" class="form-control" id="qualification" name="qualification" 
                                           value="<?php echo $edit_teacher['qualification'] ?? ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="experience_years" class="form-label">Experience (Years)</label>
                                    <input type="number" class="form-control" id="experience_years" name="experience_years" 
                                           value="<?php echo $edit_teacher['experience_years'] ?? 0; ?>" min="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="subject" class="form-label">Subject</label>
                                    <input type="text" class="form-control" id="subject" name="subject" 
                                           value="<?php echo $edit_teacher['subject'] ?? ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="salary" class="form-label">Salary (₹)</label>
                                    <input type="number" class="form-control" id="salary" name="salary" 
                                           value="<?php echo $edit_teacher['salary'] ?? 0; ?>" step="0.01" min="0">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="joining_date" class="form-label">Joining Date</label>
                                    <input type="date" class="form-control" id="joining_date" name="joining_date" 
                                           value="<?php echo $edit_teacher['joining_date'] ?? date('Y-m-d'); ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_teacher" class="btn btn-primary">
                            <?php echo $edit_teacher ? 'Update Teacher' : 'Add Teacher'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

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

        // Auto-open modal for editing
        <?php if ($edit_teacher): ?>
            document.addEventListener('DOMContentLoaded', function() {
                const modal = new bootstrap.Modal(document.getElementById('teacherModal'));
                modal.show();
            });
        <?php endif; ?>
    </script>
</body>
</html>
