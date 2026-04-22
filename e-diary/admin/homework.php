<?php
require_once '../config.php';
requireRole('admin');

// Get all classes for filter
$classes = [];
try {
    $stmt = $pdo->query("SELECT id, class_name, section FROM classes ORDER BY class_name, section");
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Get all teachers for filter
$teachers = [];
try {
    $stmt = $pdo->query("
        SELECT u.id, u.name, t.subject 
        FROM users u 
        JOIN teachers t ON u.id = t.user_id 
        WHERE u.role = 'teacher' 
        ORDER BY u.name
    ");
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Handle CRUD operations
$message = '';
$error = '';

// Add/Edit Homework
if (isset($_POST['save_homework'])) {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $class_id = intval($_POST['class_id']);
    $teacher_id = intval($_POST['teacher_id']);
    $subject = sanitize($_POST['subject']);
    $due_date = $_POST['due_date'];
    $homework_id = isset($_POST['homework_id']) ? intval($_POST['homework_id']) : 0;
    
    // Handle file attachment
    $attachment_path = '';
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === 0) {
        $allowed_types = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png'];
        $file_extension = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed_types)) {
            $filename = 'hw_' . time() . '.' . $file_extension;
            $upload_path = '../uploads/homework/' . $filename;
            
            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_path)) {
                $attachment_path = $filename;
            }
        }
    }
    
    // Validation
    if (empty($title) || empty($description) || empty($class_id) || empty($teacher_id) || empty($due_date)) {
        $error = 'All required fields must be filled';
    } else {
        try {
            if ($homework_id > 0) {
                // Update existing homework
                $stmt = $pdo->prepare("
                    UPDATE homework 
                    SET title = ?, description = ?, class_id = ?, teacher_id = ?, subject = ?, due_date = ?, attachment_path = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$title, $description, $class_id, $teacher_id, $subject, $due_date, $attachment_path, $homework_id]);
                $message = 'Homework updated successfully';
                logActivity('homework_updated', "Updated homework: $title");
            } else {
                // Add new homework
                $stmt = $pdo->prepare("
                    INSERT INTO homework (title, description, class_id, teacher_id, subject, due_date, attachment_path) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$title, $description, $class_id, $teacher_id, $subject, $due_date, $attachment_path]);
                $message = 'Homework added successfully';
                logActivity('homework_added', "Added homework: $title");
                
                // Send notifications to students in the class
                $stmt = $pdo->prepare("SELECT parent_id FROM students WHERE class_id = ? AND parent_id IS NOT NULL");
                $stmt->execute([$class_id]);
                $parent_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                foreach ($parent_ids as $parent_id) {
                    sendNotification(
                        $parent_id,
                        'New Homework Assigned',
                        "$title - Due: $due_date",
                        'info',
                        'parent/homework.php'
                    );
                }
            }
        } catch(PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Delete Homework
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $homework_id = intval($_GET['delete']);
    try {
        // Get homework info for logging
        $stmt = $pdo->prepare("SELECT title FROM homework WHERE id = ?");
        $stmt->execute([$homework_id]);
        $homework = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Delete attachment file if exists
        $stmt = $pdo->prepare("SELECT attachment_path FROM homework WHERE id = ?");
        $stmt->execute([$homework_id]);
        $hw = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($hw && $hw['attachment_path']) {
            $file_path = '../uploads/homework/' . $hw['attachment_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        $stmt = $pdo->prepare("DELETE FROM homework WHERE id = ?");
        $stmt->execute([$homework_id]);
        $message = 'Homework deleted successfully';
        logActivity('homework_deleted', "Deleted homework: " . ($homework['title'] ?? 'Unknown'));
    } catch(PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Get homework data for editing
$edit_homework = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $homework_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM homework WHERE id = ?");
    $stmt->execute([$homework_id]);
    $edit_homework = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all homework with filters
$homework_list = [];
$class_filter = intval($_GET['class'] ?? 0);
$teacher_filter = intval($_GET['teacher'] ?? 0);
$subject_filter = sanitize($_GET['subject'] ?? '');

try {
    $baseQuery = "
        SELECT h.*, c.class_name, c.section, u.name as teacher_name 
        FROM homework h 
        JOIN classes c ON h.class_id = c.id 
        JOIN users u ON h.teacher_id = u.id 
        WHERE 1=1
    ";
    
    $params = [];
    
    if ($class_filter > 0) {
        $baseQuery .= " AND h.class_id = ?";
        $params[] = $class_filter;
    }
    
    if ($teacher_filter > 0) {
        $baseQuery .= " AND h.teacher_id = ?";
        $params[] = $teacher_filter;
    }
    
    if (!empty($subject_filter)) {
        $baseQuery .= " AND h.subject LIKE ?";
        $params[] = "%$subject_filter%";
    }
    
    $baseQuery .= " ORDER BY h.due_date DESC, h.created_at DESC";
    
    $stmt = $pdo->prepare($baseQuery);
    $stmt->execute($params);
    $homework_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = 'Error fetching homework: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homework Management - <?php echo APP_NAME; ?></title>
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
            <a href="classes.php" class="sidebar-nav-link">
                <i class="fas fa-school"></i>
                Classes
            </a>
            <a href="attendance.php" class="sidebar-nav-link">
                <i class="fas fa-calendar-check"></i>
                Attendance
            </a>
            <a href="homework.php" class="sidebar-nav-link active">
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
                    <i class="fas fa-book me-2"></i>
                    Homework Management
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
                    <h1 class="h3 mb-0">Homework Management</h1>
                    <p class="text-muted">Manage homework assignments across all classes</p>
                </div>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#homeworkModal">
                        <i class="fas fa-plus me-2"></i>
                        Add Homework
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

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Filters</h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="class" class="form-label">Class</label>
                            <select class="form-select" id="class" name="class">
                                <option value="">All Classes</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo $class['id']; ?>" 
                                            <?php echo ($class_filter == $class['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['class_name'] . ' ' . $class['section']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="teacher" class="form-label">Teacher</label>
                            <select class="form-select" id="teacher" name="teacher">
                                <option value="">All Teachers</option>
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?php echo $teacher['id']; ?>" 
                                            <?php echo ($teacher_filter == $teacher['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($teacher['name'] . ' (' . $teacher['subject'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="subject" class="form-label">Subject</label>
                            <input type="text" class="form-control" id="subject" name="subject" 
                                   value="<?php echo $subject_filter; ?>" placeholder="Search by subject">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter me-2"></i>
                                Apply Filters
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Homework List -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">All Homework Assignments</h5>
                    <span class="badge bg-info">
                        <?php echo count($homework_list); ?> Assignments
                    </span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Class</th>
                                    <th>Teacher</th>
                                    <th>Subject</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($homework_list)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">No homework assignments found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($homework_list as $homework): ?>
                                        <?php 
                                        $is_overdue = strtotime($homework['due_date']) < time();
                                        $status_color = $is_overdue ? 'danger' : 'success';
                                        $status_text = $is_overdue ? 'Overdue' : 'Active';
                                        ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($homework['title']); ?></strong>
                                                    <?php if ($homework['attachment_path']): ?>
                                                        <i class="fas fa-paperclip text-muted ms-2"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-muted small mt-1">
                                                    <?php echo htmlspecialchars(substr($homework['description'], 0, 100)) . '...'; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary">
                                                    <?php echo htmlspecialchars($homework['class_name'] . ' ' . $homework['section']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div>
                                                    <?php echo htmlspecialchars($homework['teacher_name']); ?>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($homework['subject']); ?></small>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($homework['subject']); ?></td>
                                            <td>
                                                <div>
                                                    <?php echo date('M j, Y', strtotime($homework['due_date'])); ?>
                                                    <br>
                                                    <small class="<?php echo $is_overdue ? 'text-danger' : 'text-muted'; ?>">
                                                        <?php 
                                                        $days_left = ceil((strtotime($homework['due_date']) - time()) / (60 * 60 * 24));
                                                        echo $is_overdue ? 'Overdue' : ($days_left . ' days left');
                                                        ?>
                                                    </small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $status_color; ?>">
                                                    <?php echo $status_text; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('M j, Y g:i A', strtotime($homework['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="?edit=<?php echo $homework['id']; ?>" class="btn btn-outline-primary">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="?delete=<?php echo $homework['id']; ?>" class="btn btn-outline-danger" 
                                                       onclick="return confirm('Are you sure you want to delete this homework?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                    <?php if ($homework['attachment_path']): ?>
                                                        <a href="../uploads/homework/<?php echo htmlspecialchars($homework['attachment_path']); ?>" 
                                                           target="_blank" class="btn btn-outline-info">
                                                            <i class="fas fa-download"></i>
                                                        </a>
                                                    <?php endif; ?>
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

    <!-- Homework Modal -->
    <div class="modal fade" id="homeworkModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <?php echo $edit_homework ? 'Edit Homework' : 'Add New Homework'; ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="homework_id" value="<?php echo $edit_homework['id'] ?? 0; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="title" class="form-label">Title *</label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo $edit_homework['title'] ?? ''; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="subject" class="form-label">Subject *</label>
                                    <input type="text" class="form-control" id="subject" name="subject" 
                                           value="<?php echo $edit_homework['subject'] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="4" required><?php echo $edit_homework['description'] ?? ''; ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="class_id" class="form-label">Class *</label>
                                    <select class="form-select" id="class_id" name="class_id" required>
                                        <option value="">Select Class</option>
                                        <?php foreach ($classes as $class): ?>
                                            <option value="<?php echo $class['id']; ?>" 
                                                    <?php echo (isset($edit_homework['class_id']) && $edit_homework['class_id'] == $class['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($class['class_name'] . ' ' . $class['section']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="teacher_id" class="form-label">Teacher *</label>
                                    <select class="form-select" id="teacher_id" name="teacher_id" required>
                                        <option value="">Select Teacher</option>
                                        <?php foreach ($teachers as $teacher): ?>
                                            <option value="<?php echo $teacher['id']; ?>" 
                                                    <?php echo (isset($edit_homework['teacher_id']) && $edit_homework['teacher_id'] == $teacher['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($teacher['name'] . ' (' . $teacher['subject'] . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="due_date" class="form-label">Due Date *</label>
                                    <input type="date" class="form-control" id="due_date" name="due_date" 
                                           value="<?php echo $edit_homework['due_date'] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="attachment" class="form-label">Attachment (Optional)</label>
                            <input type="file" class="form-control" id="attachment" name="attachment" 
                                   accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png">
                            <small class="form-text">PDF, DOC, DOCX, TXT, JPG, PNG (Max 5MB)</small>
                            <?php if ($edit_homework && $edit_homework['attachment_path']): ?>
                                <div class="mt-2">
                                    <small class="text-muted">Current attachment:</small>
                                    <a href="../uploads/homework/<?php echo htmlspecialchars($edit_homework['attachment_path']); ?>" 
                                       target="_blank" class="btn btn-sm btn-outline-primary ms-2">
                                        <i class="fas fa-download me-1"></i>View
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_homework" class="btn btn-primary">
                            <?php echo $edit_homework ? 'Update Homework' : 'Add Homework'; ?>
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
        <?php if ($edit_homework): ?>
            document.addEventListener('DOMContentLoaded', function() {
                const modal = new bootstrap.Modal(document.getElementById('homeworkModal'));
                modal.show();
            });
        <?php endif; ?>
    </script>
</body>
</html>
