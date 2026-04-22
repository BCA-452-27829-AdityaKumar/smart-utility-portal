<?php
require_once '../config.php';
requireRole('admin');

// Handle search and filters
$search = sanitize($_GET['search'] ?? '');
$role_filter = sanitize($_GET['role'] ?? '');
$status_filter = sanitize($_GET['status'] ?? '');

// Get all users with filters
$users_list = [];
try {
    $baseQuery = "
        SELECT u.*, 
               CASE 
                   WHEN u.role = 'teacher' THEN t.employee_id
                   WHEN u.role = 'parent' THEN CONCAT('Parent of ', GROUP_CONCAT(s.name SEPARATOR ', '))
                   ELSE NULL
               END as additional_info,
               CASE 
                   WHEN u.role = 'teacher' THEN t.subject
                   WHEN u.role = 'parent' ? GROUP_CONCAT(c.class_name, ' ', c.section SEPARATOR ', ')
                   ELSE NULL
               END as details
        FROM users u 
        LEFT JOIN teachers t ON u.id = t.user_id AND u.role = 'teacher'
        LEFT JOIN parents p ON u.id = p.user_id AND u.role = 'parent'
        LEFT JOIN students s ON p.user_id = s.parent_id AND u.role = 'parent'
        LEFT JOIN classes c ON s.class_id = c.id AND u.role = 'parent'
        WHERE 1=1
    ";
    
    $params = [];
    
    if (!empty($search)) {
        $baseQuery .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($role_filter)) {
        $baseQuery .= " AND u.role = ?";
        $params[] = $role_filter;
    }
    
    $baseQuery .= " GROUP BY u.id ORDER BY u.name";
    
    $stmt = $pdo->prepare($baseQuery);
    $stmt->execute($params);
    $users_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    // Handle error
}

// Handle user actions
$message = '';
$error = '';

// Delete User
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $user_id = intval($_GET['delete']);
    try {
        // Get user info for logging
        $stmt = $pdo->prepare("SELECT name, role FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Delete related records based on role
            if ($user['role'] === 'teacher') {
                $stmt = $pdo->prepare("DELETE FROM teachers WHERE user_id = ?");
                $stmt->execute([$user_id]);
            } elseif ($user['role'] === 'parent') {
                $stmt = $pdo->prepare("DELETE FROM parents WHERE user_id = ?");
                $stmt->execute([$user_id]);
                // Update students to remove parent reference
                $stmt = $pdo->prepare("UPDATE students SET parent_id = NULL WHERE parent_id = ?");
                $stmt->execute([$user_id]);
            }
            
            // Delete user
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            
            $message = 'User deleted successfully';
            logActivity('user_deleted', "Deleted {$user['role']}: " . ($user['name'] ?? 'Unknown'));
        }
    } catch(PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Toggle User Status
if (isset($_GET['toggle_status']) && is_numeric($_GET['toggle_status'])) {
    $user_id = intval($_GET['toggle_status']);
    try {
        $stmt = $pdo->prepare("SELECT name, role FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && $user['role'] !== 'admin') {
            // Toggle status (you'll need to add a status column to users table)
            $stmt = $pdo->prepare("UPDATE users SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id = ?");
            $stmt->execute([$user_id]);
            
            $message = 'User status updated successfully';
            logActivity('user_status_toggled', "Toggled status for {$user['role']}: " . ($user['name'] ?? 'Unknown'));
        }
    } catch(PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management - <?php echo APP_NAME; ?></title>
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
            <a href="home.php" class="sidebar-nav-link">
                <i class="fas fa-home"></i>
                Home
            </a>
            <a href="dashboard.php" class="sidebar-nav-link">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a href="users.php" class="sidebar-nav-link active">
                <i class="fas fa-users"></i>
                Users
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
                    <i class="fas fa-users me-2"></i>
                    Users Management
                </div>
                <div class="d-flex align-items-center gap-3">
                    <a href="../index.php" class="btn btn-outline-primary">
                        <i class="fas fa-home me-2"></i>
                        Main Site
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
                    <h1 class="h3 mb-0">Users Management</h1>
                    <p class="text-muted">View and manage all teachers and parents</p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
                        <i class="fas fa-user-plus me-2"></i>
                        Add Teacher
                    </button>
                    <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#addParentModal">
                        <i class="fas fa-user-plus me-2"></i>
                        Add Parent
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
                            <label for="search" class="form-label">Search</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo $search; ?>" placeholder="Search by name, email, phone">
                        </div>
                        <div class="col-md-3">
                            <label for="role" class="form-label">Role</label>
                            <select class="form-select" id="role" name="role">
                                <option value="">All Roles</option>
                                <option value="teacher" <?php echo ($role_filter == 'teacher') ? 'selected' : ''; ?>>Teachers</option>
                                <option value="parent" <?php echo ($role_filter == 'parent') ? 'selected' : ''; ?>>Parents</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Status</option>
                                <option value="active" <?php echo ($status_filter == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($status_filter == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter me-2"></i>
                                Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Users Statistics -->
            <div class="stats-grid mb-4">
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count(array_filter($users_list, fn($u) => $u['role'] === 'teacher')); ?></h3>
                        <p>Total Teachers</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon info">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count(array_filter($users_list, fn($u) => $u['role'] === 'parent')); ?></h3>
                        <p>Total Parents</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count(array_filter($users_list, fn($u) => ($u['status'] ?? 'active') === 'active')); ?></h3>
                        <p>Active Users</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count($users_list); ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
            </div>

            <!-- Users List -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">All Users</h5>
                    <span class="badge bg-info">
                        <?php echo count($users_list); ?> Users
                    </span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Role</th>
                                    <th>Contact</th>
                                    <th>Additional Info</th>
                                    <th>Joined</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users_list)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No users found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users_list as $user): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if ($user['profile_image']): ?>
                                                        <img src="../uploads/profiles/<?php echo htmlspecialchars($user['profile_image']); ?>" 
                                                             alt="Profile" class="rounded-circle me-2" 
                                                             style="width: 40px; height: 40px; object-fit: cover;">
                                                    <?php else: ?>
                                                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-2" 
                                                             style="width: 40px; height: 40px;">
                                                            <i class="fas fa-user text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-<?php echo $user['role'] === 'teacher' ? 'success' : 'info'; ?>">
                                                    <i class="fas fa-<?php echo $user['role']; ?> me-1"></i>
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div>
                                                    <i class="fas fa-phone text-muted me-1"></i>
                                                    <?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?>
                                                </div>
                                                <?php if ($user['address']): ?>
                                                    <div class="text-muted small">
                                                        <i class="fas fa-map-marker-alt me-1"></i>
                                                        <?php echo htmlspecialchars(substr($user['address'], 0, 30)) . '...'; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($user['role'] === 'teacher'): ?>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($user['additional_info'] ?? ''); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($user['details'] ?? ''); ?></small>
                                                    </div>
                                                <?php elseif ($user['role'] === 'parent'): ?>
                                                    <div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($user['details'] ?? 'No children'); ?></small>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo ($user['status'] ?? 'active') === 'active' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($user['status'] ?? 'Active'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <?php if ($user['role'] === 'teacher'): ?>
                                                        <a href="teachers.php?edit=<?php echo $user['id']; ?>" class="btn btn-outline-primary">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <button class="btn btn-outline-warning" 
                                                            onclick="toggleStatus(<?php echo $user['id']; ?>)">
                                                        <i class="fas fa-toggle-on"></i>
                                                    </button>
                                                    <button class="btn btn-outline-danger" 
                                                            onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['name']); ?>')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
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

    <!-- Add Teacher Modal -->
    <div class="modal fade" id="addTeacherModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Teacher</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted">Use the Teachers page to add new teachers with complete information.</p>
                    <div class="text-center">
                        <a href="teachers.php?action=add" class="btn btn-primary">
                            <i class="fas fa-chalkboard-teacher me-2"></i>
                            Go to Teachers Page
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Parent Modal -->
    <div class="modal fade" id="addParentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Parent</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted">Parents are automatically created when students are registered.</p>
                    <div class="text-center">
                        <a href="students.php?action=add" class="btn btn-primary">
                            <i class="fas fa-user-graduate me-2"></i>
                            Add Student (Creates Parent)
                        </a>
                    </div>
                </div>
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

        // Toggle user status
        function toggleStatus(userId) {
            if (confirm('Are you sure you want to toggle this user\'s status?')) {
                window.location.href = '?toggle_status=' + userId;
            }
        }

        // Delete user
        function deleteUser(userId, userName) {
            if (confirm('Are you sure you want to delete user "' + userName + '"? This action cannot be undone.')) {
                window.location.href = '?delete=' + userId;
            }
        }
    </script>
</body>
</html>
