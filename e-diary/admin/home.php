<?php
require_once '../config.php';
requireRole('admin');

// Get system statistics
$stats = [];
try {
    // Total counts
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM students");
    $stats['students'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM teachers");
    $stats['teachers'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM classes");
    $stats['classes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'parent'");
    $stats['parents'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Today's attendance
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_attendance,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
        FROM attendance 
        WHERE DATE(date) = CURDATE()
    ");
    $attendance_today = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['attendance_today'] = $attendance_today;
    
    // Recent activities
    $stmt = $pdo->query("
        SELECT a.*, u.name as user_name 
        FROM activity_logs a 
        JOIN users u ON a.user_id = u.id 
        ORDER BY a.created_at DESC 
        LIMIT 10
    ");
    $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Upcoming homework due
    $stmt = $pdo->query("
        SELECT h.*, c.class_name, c.section, u.name as teacher_name 
        FROM homework h 
        JOIN classes c ON h.class_id = c.id 
        JOIN users u ON h.teacher_id = u.id 
        WHERE h.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        ORDER BY h.due_date ASC 
        LIMIT 5
    ");
    $upcoming_homework = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Recent notices
    $stmt = $pdo->query("
        SELECT n.*, u.name as posted_by 
        FROM notices n 
        JOIN users u ON n.posted_by = u.id 
        ORDER BY n.created_at DESC 
        LIMIT 5
    ");
    $recent_notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fee collection summary
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_fees,
            SUM(amount) as total_amount,
            SUM(paid_amount) as total_paid,
            SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_count,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count
        FROM fees
    ");
    $fee_summary = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    // Handle error
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Home - <?php echo APP_NAME; ?></title>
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
            <a href="home.php" class="sidebar-nav-link active">
                <i class="fas fa-home"></i>
                Home
            </a>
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
                    <i class="fas fa-home me-2"></i>
                    Admin Home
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
            <!-- Welcome Section -->
            <div class="welcome-section mb-4">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="h2 mb-2">Welcome to Admin Panel</h1>
                        <p class="text-muted">Manage your school's complete administrative operations from one central location.</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="text-muted small">
                            <i class="fas fa-calendar me-1"></i>
                            <?php echo date('l, F j, Y'); ?>
                        </div>
                        <div class="text-muted small">
                            <i class="fas fa-clock me-1"></i>
                            <?php echo date('g:i A'); ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid mb-4">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['students'] ?? 0; ?></h3>
                        <p>Total Students</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['teachers'] ?? 0; ?></h3>
                        <p>Total Teachers</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-school"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['classes'] ?? 0; ?></h3>
                        <p>Total Classes</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon info">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['parents'] ?? 0; ?></h3>
                        <p>Total Parents</p>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Today's Attendance -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Today's Attendance</h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="attendance-stat">
                                        <h4 class="text-success"><?php echo $stats['attendance_today']['present'] ?? 0; ?></h4>
                                        <small class="text-muted">Present</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="attendance-stat">
                                        <h4 class="text-danger"><?php echo $stats['attendance_today']['absent'] ?? 0; ?></h4>
                                        <small class="text-muted">Absent</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="attendance-stat">
                                        <h4 class="text-info"><?php echo $stats['attendance_today']['total_attendance'] ?? 0; ?></h4>
                                        <small class="text-muted">Total</small>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3">
                                <a href="attendance.php" class="btn btn-sm btn-outline-primary w-100">
                                    <i class="fas fa-chart-line me-2"></i>View Full Report
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Fee Collection -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Fee Collection</h5>
                        </div>
                        <div class="card-body">
                            <div class="fee-summary">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Total Fees:</span>
                                    <strong>₹<?php echo number_format($fee_summary['total_amount'] ?? 0); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Collected:</span>
                                    <strong class="text-success">₹<?php echo number_format($fee_summary['total_paid'] ?? 0); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Pending:</span>
                                    <strong class="text-warning">₹<?php echo number_format(($fee_summary['total_amount'] ?? 0) - ($fee_summary['total_paid'] ?? 0)); ?></strong>
                                </div>
                                <div class="progress mb-3">
                                    <?php 
                                    $collection_percentage = ($fee_summary['total_amount'] ?? 0) > 0 ? 
                                        (($fee_summary['total_paid'] ?? 0) / ($fee_summary['total_amount'] ?? 0)) * 100 : 0;
                                    ?>
                                    <div class="progress-bar" style="width: <?php echo $collection_percentage; ?>%"></div>
                                </div>
                                <small class="text-muted"><?php echo round($collection_percentage, 1); ?>% collected</small>
                            </div>
                            <div class="mt-3">
                                <a href="fees.php" class="btn btn-sm btn-outline-primary w-100">
                                    <i class="fas fa-money-bill-wave me-2"></i>Manage Fees
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="col-lg-4 col-md-12 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="quick-actions">
                                <a href="students.php?action=add" class="btn btn-sm btn-outline-primary mb-2 w-100">
                                    <i class="fas fa-user-plus me-2"></i>Add New Student
                                </a>
                                <a href="teachers.php?action=add" class="btn btn-sm btn-outline-success mb-2 w-100">
                                    <i class="fas fa-user-tie me-2"></i>Add New Teacher
                                </a>
                                <a href="notices.php?action=add" class="btn btn-sm btn-outline-info mb-2 w-100">
                                    <i class="fas fa-bullhorn me-2"></i>Post Notice
                                </a>
                                <a href="attendance.php?action=mark" class="btn btn-sm btn-outline-warning w-100">
                                    <i class="fas fa-calendar-check me-2"></i>Mark Attendance
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Recent Activities -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recent Activities</h5>
                            <a href="reports.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <div class="activity-list">
                                <?php if (empty($recent_activities)): ?>
                                    <p class="text-muted text-center">No recent activities</p>
                                <?php else: ?>
                                    <?php foreach ($recent_activities as $activity): ?>
                                        <div class="activity-item">
                                            <div class="d-flex">
                                                <div class="activity-icon">
                                                    <i class="fas fa-circle text-primary"></i>
                                                </div>
                                                <div class="activity-content flex-grow-1">
                                                    <div class="activity-text">
                                                        <strong><?php echo htmlspecialchars($activity['user_name']); ?></strong>
                                                        <?php echo htmlspecialchars($activity['action']); ?>
                                                    </div>
                                                    <div class="activity-details text-muted small">
                                                        <?php echo htmlspecialchars($activity['details'] ?? ''); ?>
                                                    </div>
                                                    <div class="activity-time text-muted small">
                                                        <?php echo timeAgo($activity['created_at']); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upcoming Homework -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Upcoming Homework</h5>
                            <a href="homework.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <div class="homework-list">
                                <?php if (empty($upcoming_homework)): ?>
                                    <p class="text-muted text-center">No upcoming homework</p>
                                <?php else: ?>
                                    <?php foreach ($upcoming_homework as $homework): ?>
                                        <div class="homework-item">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($homework['title']); ?></h6>
                                                    <small class="text-muted">
                                                        <?php echo htmlspecialchars($homework['class_name'] . ' ' . $homework['section']); ?>
                                                    </small>
                                                    <div class="text-muted small mt-1">
                                                        <i class="fas fa-user me-1"></i>
                                                        <?php echo htmlspecialchars($homework['teacher_name']); ?>
                                                    </div>
                                                </div>
                                                <div class="text-end">
                                                    <div class="text-muted small">Due</div>
                                                    <div class="text-primary">
                                                        <?php echo date('M j', strtotime($homework['due_date'])); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Notices -->
            <div class="row">
                <div class="col-12 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recent Notices</h5>
                            <a href="notices.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <div class="notices-list">
                                <?php if (empty($recent_notices)): ?>
                                    <p class="text-muted text-center">No recent notices</p>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($recent_notices as $notice): ?>
                                            <div class="col-lg-4 col-md-6 mb-3">
                                                <div class="notice-item">
                                                    <div class="notice-header">
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($notice['title']); ?></h6>
                                                        <small class="text-muted">
                                                            <?php echo date('M j, Y', strtotime($notice['created_at'])); ?>
                                                        </small>
                                                    </div>
                                                    <div class="notice-content">
                                                        <p class="text-muted small mb-2">
                                                            <?php echo htmlspecialchars(substr($notice['message'], 0, 100)) . '...'; ?>
                                                        </p>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <small class="text-muted">
                                                                <i class="fas fa-user me-1"></i>
                                                                <?php echo htmlspecialchars($notice['posted_by']); ?>
                                                            </small>
                                                            <span class="badge badge-<?php echo $notice['priority'] === 'high' ? 'danger' : ($notice['priority'] === 'medium' ? 'warning' : 'info'); ?>">
                                                                <?php echo ucfirst($notice['priority']); ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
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
