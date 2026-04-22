<?php
require_once '../config.php';
requireRole('admin');

// Handle CRUD operations
$message = '';
$error = '';

// Add/Edit Class
if (isset($_POST['save_class'])) {
    $class_name = sanitize($_POST['class_name']);
    $section = sanitize($_POST['section']);
    $teacher_id = intval($_POST['teacher_id']);
    $max_students = intval($_POST['max_students']);
    $class_id = isset($_POST['class_id']) ? intval($_POST['class_id']) : 0;
    
    // Validation
    if (empty($class_name) || empty($section)) {
        $error = 'Class name and section are required';
    } else {
        try {
            if ($class_id > 0) {
                // Update existing class
                $stmt = $pdo->prepare("UPDATE classes SET class_name = ?, section = ?, teacher_id = ?, max_students = ? WHERE id = ?");
                $stmt->execute([$class_name, $section, $teacher_id, $max_students, $class_id]);
                $message = 'Class updated successfully';
                logActivity('class_updated', "Updated class: $class_name $section");
            } else {
                // Add new class
                $stmt = $pdo->prepare("INSERT INTO classes (class_name, section, teacher_id, max_students) VALUES (?, ?, ?, ?)");
                $stmt->execute([$class_name, $section, $teacher_id, $max_students]);
                $message = 'Class added successfully';
                logActivity('class_added', "Added class: $class_name $section");
            }
        } catch(PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Delete Class
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $class_id = intval($_GET['delete']);
    try {
        // Check if class has students
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE class_id = ?");
        $stmt->execute([$class_id]);
        $student_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($student_count > 0) {
            $error = 'Cannot delete class with enrolled students';
        } else {
            $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ?");
            $stmt->execute([$class_id]);
            $message = 'Class deleted successfully';
            logActivity('class_deleted', "Deleted class ID: $class_id");
        }
    } catch(PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Get class data for editing
$edit_class = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $class_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ?");
    $stmt->execute([$class_id]);
    $edit_class = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all classes with teacher and student info
$classes = [];
try {
    $stmt = $pdo->query("
        SELECT c.*, u.name as teacher_name, 
               COUNT(s.id) as student_count 
        FROM classes c 
        LEFT JOIN users u ON c.teacher_id = u.id 
        LEFT JOIN students s ON c.id = s.class_id 
        GROUP BY c.id 
        ORDER BY c.class_name, c.section
    ");
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = 'Error fetching classes: ' . $e->getMessage();
}

// Get teachers for dropdown
$teachers = [];
try {
    $stmt = $pdo->query("SELECT u.id, u.name FROM users u JOIN teachers t ON u.id = t.user_id ORDER BY u.name");
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classes Management - <?php echo APP_NAME; ?></title>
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
            <a href="teachers.php" class="sidebar-nav-link">
                <i class="fas fa-chalkboard-teacher"></i>
                Teachers
            </a>
            <a href="classes.php" class="sidebar-nav-link active">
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
                    <i class="fas fa-school me-2"></i>
                    Classes Management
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
                    <h1 class="h3 mb-0">Classes Management</h1>
                    <p class="text-muted">Manage class sections and assignments</p>
                </div>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#classModal">
                        <i class="fas fa-plus me-2"></i>Add Class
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

            <!-- Classes Table -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">All Classes</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Class Name</th>
                                    <th>Section</th>
                                    <th>Class Teacher</th>
                                    <th>Students</th>
                                    <th>Capacity</th>
                                    <th>Occupancy</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($classes)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No classes found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($classes as $class): ?>
                                        <?php 
                                        $occupancy = $class['max_students'] > 0 ? ($class['student_count'] / $class['max_students']) * 100 : 0;
                                        $occupancy_color = $occupancy >= 90 ? 'danger' : ($occupancy >= 70 ? 'warning' : 'success');
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($class['class_name']); ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo htmlspecialchars($class['section']); ?></span>
                                            </td>
                                            <td>
                                                <?php if ($class['teacher_name']): ?>
                                                    <?php echo htmlspecialchars($class['teacher_name']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Not Assigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $class['student_count']; ?></span>
                                            </td>
                                            <td><?php echo $class['max_students']; ?></td>
                                            <td>
                                                <div class="progress" style="width: 100px;">
                                                    <div class="progress-bar bg-<?php echo $occupancy_color; ?>" 
                                                         style="width: <?php echo $occupancy; ?>%">
                                                        <?php echo round($occupancy); ?>%
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="?edit=<?php echo $class['id']; ?>" class="btn btn-outline-primary">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="?delete=<?php echo $class['id']; ?>" class="btn btn-outline-danger" 
                                                       onclick="return confirm('Are you sure you want to delete this class?')">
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

    <!-- Class Modal -->
    <div class="modal fade" id="classModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <?php echo $edit_class ? 'Edit Class' : 'Add New Class'; ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="class_id" value="<?php echo $edit_class['id'] ?? 0; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="class_name" class="form-label">Class Name *</label>
                                    <input type="text" class="form-control" id="class_name" name="class_name" 
                                           value="<?php echo $edit_class['class_name'] ?? ''; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="section" class="form-label">Section *</label>
                                    <input type="text" class="form-control" id="section" name="section" 
                                           value="<?php echo $edit_class['section'] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="teacher_id" class="form-label">Class Teacher</label>
                                    <select class="form-select" id="teacher_id" name="teacher_id">
                                        <option value="">Select Teacher</option>
                                        <?php foreach ($teachers as $teacher): ?>
                                            <option value="<?php echo $teacher['id']; ?>" 
                                                    <?php echo (isset($edit_class['teacher_id']) && $edit_class['teacher_id'] == $teacher['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($teacher['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="max_students" class="form-label">Max Students</label>
                                    <input type="number" class="form-control" id="max_students" name="max_students" 
                                           value="<?php echo $edit_class['max_students'] ?? 40; ?>" min="1" max="100">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_class" class="btn btn-primary">
                            <?php echo $edit_class ? 'Update Class' : 'Add Class'; ?>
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
        <?php if ($edit_class): ?>
            document.addEventListener('DOMContentLoaded', function() {
                const modal = new bootstrap.Modal(document.getElementById('classModal'));
                modal.show();
            });
        <?php endif; ?>
    </script>
</body>
</html>
