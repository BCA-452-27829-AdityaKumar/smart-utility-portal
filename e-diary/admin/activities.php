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
        SELECT u.id, u.name 
        FROM users u 
        WHERE u.role IN ('admin', 'teacher') 
        ORDER BY u.name
    ");
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Handle CRUD operations
$message = '';
$error = '';

// Upload Activity
if (isset($_POST['upload_activity'])) {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $class_id = intval($_POST['class_id']);
    $student_ids = json_decode($_POST['student_ids'] ?? '[]', true);
    $media_type = sanitize($_POST['media_type']);
    $activity_date = sanitize($_POST['activity_date'] ?? date('Y-m-d'));
    
    if (empty($title) || empty($description)) {
        $error = 'Title and description are required';
    } else {
        // Handle file upload
        $media_path = '';
        if (isset($_FILES['media_file']) && $_FILES['media_file']['error'] === 0) {
            $allowed_types = [
                'photo' => ['jpg', 'jpeg', 'png', 'gif'],
                'video' => ['mp4', 'avi', 'mov', 'wmv'],
                'document' => ['pdf', 'doc', 'docx']
            ];
            
            $file_extension = strtolower(pathinfo($_FILES['media_file']['name'], PATHINFO_EXTENSION));
            
            if (in_array($file_extension, $allowed_types[$media_type])) {
                $filename = 'activity_' . time() . '.' . $file_extension;
                $upload_path = '../uploads/activities/' . $filename;
                
                if (move_uploaded_file($_FILES['media_file']['tmp_name'], $upload_path)) {
                    $media_path = $filename;
                } else {
                    $error = 'Failed to upload file';
                }
            } else {
                $error = 'Invalid file type for selected media type';
            }
        } else {
            $error = 'Media file is required';
        }
    }
    
    if (empty($error)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO activities (title, description, class_id, student_ids, media_type, media_path, uploaded_by, activity_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $title,
                $description,
                $class_id,
                json_encode($student_ids),
                $media_type,
                $media_path,
                getUserId(),
                $activity_date
            ]);
            
            $message = 'Activity uploaded successfully';
            logActivity('activity_uploaded', "Uploaded activity: $title");
            
            // Send notifications to parents of tagged students
            foreach ($student_ids as $student_id) {
                $stmt = $pdo->prepare("SELECT parent_id FROM students WHERE id = ?");
                $stmt->execute([$student_id]);
                $parent = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($parent && $parent['parent_id']) {
                    sendNotification(
                        $parent['parent_id'],
                        'New Activity Posted',
                        "$title - A new activity has been posted for your child",
                        'success',
                        'parent/activities.php'
                    );
                }
            }
            
            // If activity is for entire class, notify all parents in that class
            if (empty($student_ids) && $class_id > 0) {
                $stmt = $pdo->prepare("SELECT parent_id FROM students WHERE class_id = ? AND parent_id IS NOT NULL");
                $stmt->execute([$class_id]);
                $parent_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                foreach ($parent_ids as $parent_id) {
                    sendNotification(
                        $parent_id,
                        'New Class Activity',
                        "$title - A new activity has been posted for class",
                        'success',
                        'parent/activities.php'
                    );
                }
            }
            
        } catch(PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Delete Activity
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $activity_id = intval($_GET['delete']);
    try {
        // Get activity info for logging
        $stmt = $pdo->prepare("SELECT title FROM activities WHERE id = ?");
        $stmt->execute([$activity_id]);
        $activity = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Delete media file if exists
        $stmt = $pdo->prepare("SELECT media_path FROM activities WHERE id = ?");
        $stmt->execute([$activity_id]);
        $act = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($act && $act['media_path']) {
            $file_path = '../uploads/activities/' . $act['media_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        $stmt = $pdo->prepare("DELETE FROM activities WHERE id = ?");
        $stmt->execute([$activity_id]);
        $message = 'Activity deleted successfully';
        logActivity('activity_deleted', "Deleted activity: " . ($activity['title'] ?? 'Unknown'));
    } catch(PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Get all activities with filters
$activities_list = [];
$class_filter = intval($_GET['class'] ?? 0);
$teacher_filter = intval($_GET['teacher'] ?? 0);
$media_type_filter = sanitize($_GET['media_type'] ?? '');

try {
    $baseQuery = "
        SELECT a.*, c.class_name, c.section, u.name as uploaded_by_name 
        FROM activities a 
        LEFT JOIN classes c ON a.class_id = c.id 
        LEFT JOIN users u ON a.uploaded_by = u.id 
        WHERE 1=1
    ";
    
    $params = [];
    
    if ($class_filter > 0) {
        $baseQuery .= " AND a.class_id = ?";
        $params[] = $class_filter;
    }
    
    if ($teacher_filter > 0) {
        $baseQuery .= " AND a.uploaded_by = ?";
        $params[] = $teacher_filter;
    }
    
    if (!empty($media_type_filter)) {
        $baseQuery .= " AND a.media_type = ?";
        $params[] = $media_type_filter;
    }
    
    $baseQuery .= " ORDER BY a.activity_date DESC, a.created_at DESC";
    
    $stmt = $pdo->prepare($baseQuery);
    $stmt->execute($params);
    $activities_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = 'Error fetching activities: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activities Management - <?php echo APP_NAME; ?></title>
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
            <a href="notices.php" class="sidebar-nav-link">
                <i class="fas fa-bullhorn"></i>
                Notices
            </a>
            <a href="activities.php" class="sidebar-nav-link active">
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
                    <i class="fas fa-camera me-2"></i>
                    Activities Management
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
                    <h1 class="h3 mb-0">Activities Management</h1>
                    <p class="text-muted">Upload and manage student activities and events</p>
                </div>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#activityModal">
                        <i class="fas fa-plus me-2"></i>
                        Upload Activity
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
                            <label for="teacher" class="form-label">Uploaded By</label>
                            <select class="form-select" id="teacher" name="teacher">
                                <option value="">All Users</option>
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?php echo $teacher['id']; ?>" 
                                            <?php echo ($teacher_filter == $teacher['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($teacher['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="media_type" class="form-label">Media Type</label>
                            <select class="form-select" id="media_type" name="media_type">
                                <option value="">All Types</option>
                                <option value="photo" <?php echo ($media_type_filter == 'photo') ? 'selected' : ''; ?>>Photos</option>
                                <option value="video" <?php echo ($media_type_filter == 'video') ? 'selected' : ''; ?>>Videos</option>
                                <option value="document" <?php echo ($media_type_filter == 'document') ? 'selected' : ''; ?>>Documents</option>
                            </select>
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

            <!-- Activities Grid -->
            <div class="row">
                <?php if (empty($activities_list)): ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No activities found. Upload your first activity to get started!
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($activities_list as $activity): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <?php if ($activity['media_path']): ?>
                                        <div class="text-center mb-3">
                                            <?php if ($activity['media_type'] === 'video'): ?>
                                                <video controls style="width: 100%; max-height: 200px;" class="rounded">
                                                    <source src="../uploads/activities/<?php echo htmlspecialchars($activity['media_path']); ?>" type="video/mp4">
                                                    Your browser does not support the video tag.
                                                </video>
                                            <?php elseif ($activity['media_type'] === 'document'): ?>
                                                <div class="border rounded p-3 bg-light">
                                                    <i class="fas fa-file-alt fa-3x text-muted"></i>
                                                    <p class="mb-0 mt-2"><?php echo htmlspecialchars($activity['media_path']); ?></p>
                                                </div>
                                            <?php else: ?>
                                                <img src="../uploads/activities/<?php echo htmlspecialchars($activity['media_path']); ?>" 
                                                     alt="<?php echo htmlspecialchars($activity['title']); ?>" 
                                                     class="img-fluid rounded" style="max-height: 200px; object-fit: cover;">
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <h6 class="mb-2"><?php echo htmlspecialchars($activity['title']); ?></h6>
                                    <p class="text-muted small mb-2">
                                        <?php echo htmlspecialchars(substr($activity['description'], 0, 100)) . '...'; ?>
                                    </p>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div>
                                            <span class="badge badge-<?php echo $activity['media_type'] === 'photo' ? 'info' : ($activity['media_type'] === 'video' ? 'danger' : 'warning'); ?>">
                                                <i class="fas fa-<?php echo $activity['media_type']; ?> me-1"></i>
                                                <?php echo ucfirst($activity['media_type']); ?>
                                            </span>
                                            <?php if ($activity['class_name']): ?>
                                                <span class="badge bg-primary ms-2">
                                                    <?php echo htmlspecialchars($activity['class_name'] . ' ' . $activity['section']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary btn-sm" onclick="viewActivity(<?php echo $activity['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-outline-danger btn-sm" 
                                                    onclick="deleteActivity(<?php echo $activity['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="text-muted small">
                                        <div class="d-flex justify-content-between">
                                            <span>
                                                <i class="fas fa-user me-1"></i>
                                                <?php echo htmlspecialchars($activity['uploaded_by_name']); ?>
                                            </span>
                                            <span>
                                                <i class="fas fa-calendar me-1"></i>
                                                <?php echo date('M j, Y', strtotime($activity['activity_date'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Activity Upload Modal -->
    <div class="modal fade" id="activityModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Upload New Activity</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data" id="activityForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="title" class="form-label">Activity Title *</label>
                                    <input type="text" class="form-control" id="title" name="title" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="media_type" class="form-label">Media Type *</label>
                                    <select class="form-select" id="media_type" name="media_type" required onchange="updateFileInput()">
                                        <option value="photo">Photo</option>
                                        <option value="video">Video</option>
                                        <option value="document">Document</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="4" required></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="class_id" class="form-label">Class (Optional)</label>
                                    <select class="form-select" id="class_id" name="class_id">
                                        <option value="">Select Class (Optional)</option>
                                        <?php foreach ($classes as $class): ?>
                                            <option value="<?php echo $class['id']; ?>">
                                                <?php echo htmlspecialchars($class['class_name'] . ' ' . $class['section']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-text">Leave empty to upload for all students</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="activity_date" class="form-label">Activity Date</label>
                                    <input type="date" class="form-control" id="activity_date" name="activity_date" 
                                           value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="media_file" class="form-label">Media File *</label>
                            <input type="file" class="form-control" id="media_file" name="media_file" 
                                   accept="" required>
                            <small class="form-text" id="fileHelp">Select media file to upload</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="upload_activity" class="btn btn-primary">
                            <i class="fas fa-upload me-2"></i>
                            Upload Activity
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

        // Update file input based on media type
        function updateFileInput() {
            const mediaType = document.getElementById('media_type').value;
            const fileInput = document.getElementById('media_file');
            const fileHelp = document.getElementById('fileHelp');
            
            let accept = '';
            let helpText = '';
            
            switch(mediaType) {
                case 'photo':
                    accept = '.jpg,.jpeg,.png,.gif';
                    helpText = 'JPG, PNG, GIF (Max 5MB)';
                    break;
                case 'video':
                    accept = '.mp4,.avi,.mov,.wmv';
                    helpText = 'MP4, AVI, MOV, WMV (Max 20MB)';
                    break;
                case 'document':
                    accept = '.pdf,.doc,.docx';
                    helpText = 'PDF, DOC, DOCX (Max 10MB)';
                    break;
            }
            
            fileInput.accept = accept;
            fileHelp.textContent = helpText;
        }

        // View activity details
        function viewActivity(id) {
            // Implement view functionality
            console.log('View activity:', id);
        }

        // Delete activity
        function deleteActivity(id) {
            if (confirm('Are you sure you want to delete this activity?')) {
                window.location.href = '?delete=' + id;
            }
        }

        // Initialize file input
        updateFileInput();
    </script>
</body>
</html>
