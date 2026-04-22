<?php
require_once '../config.php';
requireRole('admin');

// Handle CRUD operations
$message = '';
$error = '';

// Add/Edit Notice
if (isset($_POST['save_notice'])) {
    $title = sanitize($_POST['title']);
    $content = sanitize($_POST['content']);
    $target_audience = sanitize($_POST['target_audience']);
    $priority = sanitize($_POST['priority']);
    $expires_at = $_POST['expires_at'] ?? null;
    $notice_id = isset($_POST['notice_id']) ? intval($_POST['notice_id']) : 0;
    
    // Handle file attachment
    $attachment_path = '';
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === 0) {
        $allowed_types = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif'];
        $file_extension = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed_types)) {
            $filename = 'notice_' . time() . '.' . $file_extension;
            $upload_path = '../uploads/notices/' . $filename;
            
            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_path)) {
                $attachment_path = $filename;
            }
        }
    }
    
    // Validation
    if (empty($title) || empty($content)) {
        $error = 'Title and content are required';
    } else {
        try {
            if ($notice_id > 0) {
                // Update existing notice
                $stmt = $pdo->prepare("
                    UPDATE notices 
                    SET title = ?, content = ?, target_audience = ?, priority = ?, expires_at = ?, attachment_path = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$title, $content, $target_audience, $priority, $expires_at, $attachment_path, $notice_id]);
                $message = 'Notice updated successfully';
                logActivity('notice_updated', "Updated notice: $title");
            } else {
                // Add new notice
                $stmt = $pdo->prepare("
                    INSERT INTO notices (title, content, target_audience, priority, expires_at, attachment_path, posted_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$title, $content, $target_audience, $priority, $expires_at, $attachment_path, $_SESSION['user_id']]);
                $message = 'Notice posted successfully';
                logActivity('notice_added', "Posted notice: $title");
                
                // Send notifications to target audience
                if ($target_audience === 'all') {
                    // Send to ALL users (admin, teacher, parent)
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('admin', 'teacher', 'parent')");
                    $stmt->execute();
                    $all_users = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    foreach ($all_users as $user_id) {
                        sendNotification($user_id, 'New Notice Posted', $title, 'info', 'notices.php');
                    }
                } elseif ($target_audience !== 'all') {
                    // Send to specific role only
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = ?");
                    $stmt->execute([$target_audience]);
                    $target_users = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    foreach ($target_users as $user_id) {
                        sendNotification($user_id, 'New Notice Posted', $title, 'info', 'notices.php');
                    }
                }
            }
        } catch(PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Delete Notice
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $notice_id = intval($_GET['delete']);
    try {
        // Get notice info for logging
        $stmt = $pdo->prepare("SELECT title FROM notices WHERE id = ?");
        $stmt->execute([$notice_id]);
        $notice = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("DELETE FROM notices WHERE id = ?");
        $stmt->execute([$notice_id]);
        $message = 'Notice deleted successfully';
        logActivity('notice_deleted', "Deleted notice: " . ($notice['title'] ?? 'Unknown'));
    } catch(PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Get notice data for editing
$edit_notice = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $notice_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM notices WHERE id = ?");
    $stmt->execute([$notice_id]);
    $edit_notice = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all notices
$notices = [];
try {
    $stmt = $pdo->query("
        SELECT n.*, u.name as posted_by_name 
        FROM notices n 
        LEFT JOIN users u ON n.posted_by = u.id 
        ORDER BY n.created_at DESC
    ");
    $notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = 'Error fetching notices: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notices Management - <?php echo APP_NAME; ?></title>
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
            <a href="homework.php" class="sidebar-nav-link">
                <i class="fas fa-book"></i>
                Homework
            </a>
            <a href="fees.php" class="sidebar-nav-link">
                <i class="fas fa-money-bill-wave"></i>
                Fees
            </a>
            <a href="notices.php" class="sidebar-nav-link active">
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
                    <i class="fas fa-bullhorn me-2"></i>
                    Notices Management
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
                    <h1 class="h3 mb-0">Notices Management</h1>
                    <p class="text-muted">Post and manage school announcements</p>
                </div>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#noticeModal">
                        <i class="fas fa-plus me-2"></i>Post Notice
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

            <!-- Notices Table -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">All Notices</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Content</th>
                                    <th>Target Audience</th>
                                    <th>Priority</th>
                                    <th>Posted By</th>
                                    <th>Expires</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($notices)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No notices found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($notices as $notice): ?>
                                        <?php 
                                        $is_expired = $notice['expires_at'] && strtotime($notice['expires_at']) < time();
                                        $priority_color = $notice['priority'] === 'high' ? 'danger' : ($notice['priority'] === 'medium' ? 'warning' : 'info');
                                        ?>
                                        <tr class="<?php echo $is_expired ? 'table-secondary' : ''; ?>">
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($notice['title']); ?></strong>
                                                    <?php if ($notice['attachment_path']): ?>
                                                        <i class="fas fa-paperclip text-muted ms-2"></i>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="text-truncate" style="max-width: 300px;">
                                                    <?php echo htmlspecialchars(substr($notice['content'], 0, 100)) . '...'; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary">
                                                    <?php echo ucfirst($notice['target_audience']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $priority_color; ?>">
                                                    <?php echo ucfirst($notice['priority']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div>
                                                    <?php echo htmlspecialchars($notice['posted_by_name']); ?>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?php echo date('M j, Y', strtotime($notice['created_at'])); ?>
                                                    </small>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($notice['expires_at']): ?>
                                                    <small class="<?php echo $is_expired ? 'text-danger' : 'text-muted'; ?>">
                                                        <?php echo date('M j, Y', strtotime($notice['expires_at'])); ?>
                                                        <?php if ($is_expired): ?>
                                                            <i class="fas fa-exclamation-triangle"></i>
                                                        <?php endif; ?>
                                                    </small>
                                                <?php else: ?>
                                                    <span class="text-muted">No expiry</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="?edit=<?php echo $notice['id']; ?>" class="btn btn-outline-primary">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="?delete=<?php echo $notice['id']; ?>" class="btn btn-outline-danger" 
                                                       onclick="return confirm('Are you sure you want to delete this notice?')">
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

    <!-- Notice Modal -->
    <div class="modal fade" id="noticeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <?php echo $edit_notice ? 'Edit Notice' : 'Post New Notice'; ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="notice_id" value="<?php echo $edit_notice['id'] ?? 0; ?>">
                        
                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="title" class="form-label">Notice Title *</label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo $edit_notice['title'] ?? ''; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="priority" class="form-label">Priority *</label>
                                    <select class="form-select" id="priority" name="priority" required>
                                        <option value="low" <?php echo (isset($edit_notice['priority']) && $edit_notice['priority'] == 'low') ? 'selected' : ''; ?>>Low</option>
                                        <option value="medium" <?php echo (isset($edit_notice['priority']) && $edit_notice['priority'] == 'medium') ? 'selected' : ''; ?>>Medium</option>
                                        <option value="high" <?php echo (isset($edit_notice['priority']) && $edit_notice['priority'] == 'high') ? 'selected' : ''; ?>>High</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="content" class="form-label">Notice Content *</label>
                            <textarea class="form-control" id="content" name="content" rows="6" required><?php echo $edit_notice['content'] ?? ''; ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="target_audience" class="form-label">Target Audience *</label>
                                    <select class="form-select" id="target_audience" name="target_audience" required>
                                        <option value="all" <?php echo (isset($edit_notice['target_audience']) && $edit_notice['target_audience'] == 'all') ? 'selected' : ''; ?>>All Users</option>
                                        <option value="students" <?php echo (isset($edit_notice['target_audience']) && $edit_notice['target_audience'] == 'students') ? 'selected' : ''; ?>>Students Only</option>
                                        <option value="teachers" <?php echo (isset($edit_notice['target_audience']) && $edit_notice['target_audience'] == 'teachers') ? 'selected' : ''; ?>>Teachers Only</option>
                                        <option value="parents" <?php echo (isset($edit_notice['target_audience']) && $edit_notice['target_audience'] == 'parents') ? 'selected' : ''; ?>>Parents Only</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="expires_at" class="form-label">Expiry Date (Optional)</label>
                                    <input type="date" class="form-control" id="expires_at" name="expires_at" 
                                           value="<?php echo $edit_notice['expires_at'] ?? ''; ?>" 
                                           min="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="attachment" class="form-label">Attachment (Optional)</label>
                            <input type="file" class="form-control" id="attachment" name="attachment" 
                                   accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif">
                            <small class="form-text">PDF, DOC, DOCX, JPG, PNG, GIF (Max 5MB)</small>
                            <?php if ($edit_notice && $edit_notice['attachment_path']): ?>
                                <div class="mt-2">
                                    <small class="text-muted">Current attachment:</small>
                                    <a href="../uploads/notices/<?php echo htmlspecialchars($edit_notice['attachment_path']); ?>" 
                                       target="_blank" class="btn btn-sm btn-outline-primary ms-2">
                                        <i class="fas fa-download me-1"></i>View
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_notice" class="btn btn-primary">
                            <?php echo $edit_notice ? 'Update Notice' : 'Post Notice'; ?>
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
        <?php if ($edit_notice): ?>
            document.addEventListener('DOMContentLoaded', function() {
                const modal = new bootstrap.Modal(document.getElementById('noticeModal'));
                modal.show();
            });
        <?php endif; ?>

        // Character counter for content
        const contentTextarea = document.getElementById('content');
        if (contentTextarea) {
            contentTextarea.addEventListener('input', function() {
                const charCount = this.value.length;
                const maxLength = 2000;
                
                if (charCount > maxLength) {
                    this.value = this.value.substring(0, maxLength);
                }
            });
        }
    </script>
</body>
</html>
