<?php
require_once '../config.php';
requireRole('teacher');

// Get teacher's assigned classes
$teacher_classes = [];
try {
    $stmt = $pdo->prepare("
        SELECT c.id, c.class_name, c.section 
        FROM classes c 
        JOIN users u ON c.teacher_id = u.id 
        WHERE u.id = ?
        ORDER BY c.class_name, c.section
    ");
    $stmt->execute([getUserId()]);
    $teacher_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Handle CRUD operations
$message = '';
$error = '';

// Add/Edit Note
if (isset($_POST['save_note'])) {
    $title = sanitize($_POST['title']);
    $content = sanitize($_POST['content']);
    $class_id = intval($_POST['class_id']);
    $subject = sanitize($_POST['subject']);
    $note_type = sanitize($_POST['note_type']);
    $note_id = isset($_POST['note_id']) ? intval($_POST['note_id']) : 0;
    
    // Handle file attachment
    $attachment_path = '';
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === 0) {
        $allowed_types = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png', 'ppt', 'pptx'];
        $file_extension = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed_types)) {
            $filename = 'note_' . time() . '.' . $file_extension;
            $upload_path = '../uploads/notes/' . $filename;
            
            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_path)) {
                $attachment_path = $filename;
            }
        }
    }
    
    // Validation
    if (empty($title) || empty($content) || empty($class_id)) {
        $error = 'Title, content, and class are required';
    } else {
        try {
            if ($note_id > 0) {
                // Update existing note
                $stmt = $pdo->prepare("
                    UPDATE class_notes 
                    SET title = ?, content = ?, class_id = ?, teacher_id = ?, subject = ?, note_type = ?, attachment_path = ? 
                    WHERE id = ? AND teacher_id = ?
                ");
                $stmt->execute([$title, $content, $class_id, getUserId(), $subject, $note_type, $attachment_path, $note_id, getUserId()]);
                $message = 'Note updated successfully';
                logActivity('note_updated', "Updated class note: $title");
            } else {
                // Add new note
                $stmt = $pdo->prepare("
                    INSERT INTO class_notes (title, content, class_id, teacher_id, subject, note_type, attachment_path) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$title, $content, $class_id, getUserId(), $subject, $note_type, $attachment_path]);
                $message = 'Note added successfully';
                logActivity('note_added', "Added class note: $title");
                
                // Send notifications to parents in the class
                $stmt = $pdo->prepare("SELECT parent_id FROM students WHERE class_id = ? AND parent_id IS NOT NULL");
                $stmt->execute([$class_id]);
                $parent_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                foreach ($parent_ids as $parent_id) {
                    sendNotification(
                        $parent_id,
                        'New Class Note Posted',
                        "$title - $note_type",
                        'info',
                        'parent/notes.php'
                    );
                }
            }
        } catch(PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Delete Note
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $note_id = intval($_GET['delete']);
    try {
        // Get note info for logging
        $stmt = $pdo->prepare("SELECT title FROM class_notes WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$note_id, getUserId()]);
        $note = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($note) {
            // Delete attachment file if exists
            $stmt = $pdo->prepare("SELECT attachment_path FROM class_notes WHERE id = ?");
            $stmt->execute([$note_id]);
            $note_data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($note_data && $note_data['attachment_path']) {
                $file_path = '../uploads/notes/' . $note_data['attachment_path'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            
            $stmt = $pdo->prepare("DELETE FROM class_notes WHERE id = ? AND teacher_id = ?");
            $stmt->execute([$note_id, getUserId()]);
            $message = 'Note deleted successfully';
            logActivity('note_deleted', "Deleted class note: " . ($note['title'] ?? 'Unknown'));
        }
    } catch(PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Get note data for editing
$edit_note = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $note_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM class_notes WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$note_id, getUserId()]);
    $edit_note = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all notes for this teacher
$notes_list = [];
$class_filter = intval($_GET['class'] ?? 0);
$note_type_filter = sanitize($_GET['note_type'] ?? '');

try {
    $baseQuery = "
        SELECT n.*, c.class_name, c.section 
        FROM class_notes n 
        JOIN classes c ON n.class_id = c.id 
        WHERE n.teacher_id = ?
    ";
    
    $params = [getUserId()];
    
    if ($class_filter > 0) {
        $baseQuery .= " AND n.class_id = ?";
        $params[] = $class_filter;
    }
    
    if (!empty($note_type_filter)) {
        $baseQuery .= " AND n.note_type = ?";
        $params[] = $note_type_filter;
    }
    
    $baseQuery .= " ORDER BY n.created_at DESC";
    
    $stmt = $pdo->prepare($baseQuery);
    $stmt->execute($params);
    $notes_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = 'Error fetching notes: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Notes - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4 class="mb-0">Teacher Panel</h4>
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
            <a href="notes.php" class="sidebar-nav-link active">
                <i class="fas fa-file-alt"></i>
                Class Notes
            </a>
            <a href="activities.php" class="sidebar-nav-link">
                <i class="fas fa-camera"></i>
                Activities
            </a>
            <a href="messages.php" class="sidebar-nav-link">
                <i class="fas fa-envelope"></i>
                Messages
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
                    <i class="fas fa-file-alt me-2"></i>
                    Class Notes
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
                    <h1 class="h3 mb-0">Class Notes</h1>
                    <p class="text-muted">Share study materials and notes with your classes</p>
                </div>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#noteModal">
                        <i class="fas fa-plus me-2"></i>
                        Add Note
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
                        <div class="col-md-4">
                            <label for="class" class="form-label">Class</label>
                            <select class="form-select" id="class" name="class">
                                <option value="">All Classes</option>
                                <?php foreach ($teacher_classes as $class): ?>
                                    <option value="<?php echo $class['id']; ?>" 
                                            <?php echo ($class_filter == $class['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['class_name'] . ' ' . $class['section']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="note_type" class="form-label">Note Type</label>
                            <select class="form-select" id="note_type" name="note_type">
                                <option value="">All Types</option>
                                <option value="Study Material" <?php echo ($note_type_filter == 'Study Material') ? 'selected' : ''; ?>>Study Material</option>
                                <option value="Assignment" <?php echo ($note_type_filter == 'Assignment') ? 'selected' : ''; ?>>Assignment</option>
                                <option value="Reference" <?php echo ($note_type_filter == 'Reference') ? 'selected' : ''; ?>>Reference</option>
                                <option value="Important Notice" <?php echo ($note_type_filter == 'Important Notice') ? 'selected' : ''; ?>>Important Notice</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter me-2"></i>
                                Apply Filters
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Notes List -->
            <div class="row">
                <?php if (empty($notes_list)): ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No class notes found. Create your first note to get started!
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($notes_list as $note): ?>
                        <div class="col-lg-6 col-md-12 mb-4">
                            <div class="card h-100">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0"><?php echo htmlspecialchars($note['title']); ?></h6>
                                    <div class="btn-group btn-group-sm">
                                        <a href="?edit=<?php echo $note['id']; ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?delete=<?php echo $note['id']; ?>" class="btn btn-outline-danger" 
                                           onclick="return confirm('Are you sure you want to delete this note?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <?php if ($note['attachment_path']): ?>
                                            <a href="../uploads/notes/<?php echo htmlspecialchars($note['attachment_path']); ?>" 
                                               target="_blank" class="btn btn-outline-info">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="mb-2">
                                        <span class="badge bg-primary">
                                            <?php echo htmlspecialchars($note['class_name'] . ' ' . $note['section']); ?>
                                        </span>
                                        <span class="badge bg-secondary ms-2">
                                            <?php echo htmlspecialchars($note['subject']); ?>
                                        </span>
                                        <span class="badge bg-info ms-2">
                                            <?php echo htmlspecialchars($note['note_type']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="note-content mb-3">
                                        <p class="text-muted">
                                            <?php echo htmlspecialchars(substr($note['content'], 0, 200)) . '...'; ?>
                                        </p>
                                    </div>
                                    
                                    <?php if ($note['attachment_path']): ?>
                                        <div class="mb-2">
                                            <small class="text-muted">
                                                <i class="fas fa-paperclip me-1"></i>
                                                Attachment: <?php echo htmlspecialchars($note['attachment_path']); ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="text-muted small">
                                        <i class="fas fa-calendar me-1"></i>
                                        Posted: <?php echo date('M j, Y g:i A', strtotime($note['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Note Modal -->
    <div class="modal fade" id="noteModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <?php echo $edit_note ? 'Edit Class Note' : 'Add New Class Note'; ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="note_id" value="<?php echo $edit_note['id'] ?? 0; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="title" class="form-label">Title *</label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo $edit_note['title'] ?? ''; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="subject" class="form-label">Subject</label>
                                    <input type="text" class="form-control" id="subject" name="subject" 
                                           value="<?php echo $edit_note['subject'] ?? ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="class_id" class="form-label">Class *</label>
                                    <select class="form-select" id="class_id" name="class_id" required>
                                        <option value="">Select Class</option>
                                        <?php foreach ($teacher_classes as $class): ?>
                                            <option value="<?php echo $class['id']; ?>" 
                                                    <?php echo (isset($edit_note['class_id']) && $edit_note['class_id'] == $class['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($class['class_name'] . ' ' . $class['section']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="note_type" class="form-label">Note Type</label>
                                    <select class="form-select" id="note_type" name="note_type">
                                        <option value="Study Material" <?php echo (isset($edit_note['note_type']) && $edit_note['note_type'] == 'Study Material') ? 'selected' : ''; ?>>Study Material</option>
                                        <option value="Assignment" <?php echo (isset($edit_note['note_type']) && $edit_note['note_type'] == 'Assignment') ? 'selected' : ''; ?>>Assignment</option>
                                        <option value="Reference" <?php echo (isset($edit_note['note_type']) && $edit_note['note_type'] == 'Reference') ? 'selected' : ''; ?>>Reference</option>
                                        <option value="Important Notice" <?php echo (isset($edit_note['note_type']) && $edit_note['note_type'] == 'Important Notice') ? 'selected' : ''; ?>>Important Notice</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="content" class="form-label">Content *</label>
                            <textarea class="form-control" id="content" name="content" rows="6" required><?php echo $edit_note['content'] ?? ''; ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="attachment" class="form-label">Attachment (Optional)</label>
                            <input type="file" class="form-control" id="attachment" name="attachment" 
                                   accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.ppt,.pptx">
                            <small class="form-text">PDF, DOC, DOCX, TXT, JPG, PNG, PPT, PPTX (Max 10MB)</small>
                            <?php if ($edit_note && $edit_note['attachment_path']): ?>
                                <div class="mt-2">
                                    <small class="text-muted">Current attachment:</small>
                                    <a href="../uploads/notes/<?php echo htmlspecialchars($edit_note['attachment_path']); ?>" 
                                       target="_blank" class="btn btn-sm btn-outline-primary ms-2">
                                        <i class="fas fa-download me-1"></i>View
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_note" class="btn btn-primary">
                            <?php echo $edit_note ? 'Update Note' : 'Add Note'; ?>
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
        <?php if ($edit_note): ?>
            document.addEventListener('DOMContentLoaded', function() {
                const modal = new bootstrap.Modal(document.getElementById('noteModal'));
                modal.show();
            });
        <?php endif; ?>
    </script>
</body>
</html>
