<?php
require_once '../config.php';
requireRole('admin');

// Get dashboard statistics
try {
    // Total students
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM students");
    $total_students = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total teachers
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM teachers");
    $total_teachers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total classes
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM classes");
    $total_classes = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Today's attendance
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM attendance WHERE date = CURDATE()");
    $stmt->execute();
    $today_attendance = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Recent notices
    $stmt = $pdo->query("SELECT * FROM notices ORDER BY created_at DESC LIMIT 5");
    $recent_notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Recent activities
    $stmt = $pdo->query("SELECT a.*, u.name as uploaded_by_name FROM activities a LEFT JOIN users u ON a.uploaded_by = u.id ORDER BY a.created_at DESC LIMIT 5");
    $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fee statistics
    $stmt = $pdo->query("SELECT SUM(amount) as total_pending FROM fees WHERE status = 'pending'");
    $total_pending_fees = $stmt->fetch(PDO::FETCH_ASSOC)['total_pending'] ?? 0;
    
    $stmt = $pdo->query("SELECT SUM(amount) as total_paid FROM fees WHERE status = 'paid'");
    $total_paid_fees = $stmt->fetch(PDO::FETCH_ASSOC)['total_paid'] ?? 0;
    
} catch(PDOException $e) {
    // Handle error
    $total_students = $total_teachers = $total_classes = $today_attendance = 0;
    $recent_notices = $recent_activities = [];
    $total_pending_fees = $total_paid_fees = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
    
    <style>
        :root {
            --primary-color: #4f46e5;
            --primary-dark: #4338ca;
            --secondary-color: #06b6d4;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #3b82f6;
            --dark-color: #1f2937;
            --light-bg: #f8fafc;
            --border-color: #e5e7eb;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        .main-content {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            min-height: 100vh;
        }

        /* Enhanced Header */
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 2rem 0;
            margin: -20px -20px 2rem -20px;
            border-radius: 0 0 20px 20px;
            box-shadow: var(--shadow-lg);
        }

        .dashboard-header h1 {
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-size: 2.5rem;
        }

        .dashboard-header p {
            opacity: 0.9;
            font-size: 1.1rem;
            margin-bottom: 0;
        }

        /* Quick Access Cards */
        .quick-access-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .quick-access-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            position: relative;
            overflow: hidden;
        }

        .quick-access-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .quick-access-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            color: var(--primary-color);
        }

        .quick-access-card:hover::before {
            transform: scaleX(1);
        }

        .quick-access-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .quick-access-card strong {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }

        .quick-access-card small {
            color: #6b7280;
            font-size: 0.85rem;
        }

        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
        }

        .stat-icon.success {
            background: linear-gradient(135deg, var(--success-color), #059669);
        }

        .stat-icon.warning {
            background: linear-gradient(135deg, var(--warning-color), #d97706);
        }

        .stat-icon.info {
            background: linear-gradient(135deg, var(--info-color), #2563eb);
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.95rem;
            font-weight: 500;
        }

        /* Notices Widget */
        .notices-widget {
            background: white;
            border-radius: 16px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .notices-widget .card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            padding: 1rem 1.5rem;
        }

        .notices-widget .card-header h5 {
            font-weight: 600;
            margin: 0;
        }

        .notice-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .notice-item:hover {
            background: var(--light-bg);
        }

        .notice-item:last-child {
            border-bottom: none;
        }

        .notice-title {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.25rem;
        }

        .notice-meta {
            font-size: 0.85rem;
            color: #6b7280;
        }

        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.75rem;
        }

        /* Back Button */
        .btn-back {
            background: linear-gradient(135deg, var(--secondary-color), #0891b2);
            border: none;
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard-header {
                padding: 1.5rem 0;
                margin: -15px -15px 1.5rem -15px;
            }

            .dashboard-header h1 {
                font-size: 2rem;
            }

            .quick-access-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                gap: 1rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in {
            animation: fadeInUp 0.6s ease-out;
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4 class="mb-0">Admin Panel</h4>
            <small><?php echo $_SESSION['user_name']; ?></small>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="sidebar-nav-link active">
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
                    <i class="fas fa-tachometer-alt me-2"></i>
                    Admin Dashboard
                </div>
                <div class="d-flex align-items-center gap-3">
                    <!-- Notifications -->
                    <div class="position-relative">
                        <button class="btn btn-outline-secondary" id="notificationBtn">
                            <i class="fas fa-bell"></i>
                            <span class="badge bg-danger position-absolute top-0 start-100 translate-middle" id="notificationBadge">
                                <?php echo getUnreadNotificationsCount(); ?>
                            </span>
                        </button>
                    </div>
                    
                    <!-- User Menu -->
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

        <!-- Dashboard Content -->
        <div class="container-fluid">
            <!-- Dashboard Header -->
            <div class="dashboard-header">
                <div class="container">
                    <h1><i class="fas fa-tachometer-alt me-3"></i>Admin Dashboard</h1>
                    <p>Welcome back, <?php echo $_SESSION['user_name']; ?>! Complete control over your school management system.</p>
                </div>
            </div>

            <!-- Page Header with Back Button -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <span class="text-muted">Quick access to all administrative functions</span>
                </div>
                <div>
                    <a href="home.php" class="btn btn-back">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Home
                    </a>
                </div>
            </div>

            <!-- Quick Access Section -->
            <div class="mb-4">
                <div class="text-center mb-3">
                    <h3 class="text-primary">
                        <i class="fas fa-rocket me-2"></i>
                        Quick Access
                    </h3>
                    <p class="text-muted">Jump to any administrative section</p>
                </div>
                
                <div class="quick-access-grid">
                    <!-- Student Management -->
                    <a href="students.php" class="quick-access-card animate-fade-in">
                        <i class="fas fa-user-graduate"></i>
                        <strong>Students</strong>
                        <small>Manage student records</small>
                    </a>
                    
                    <!-- Teacher Management -->
                    <a href="teachers.php" class="quick-access-card animate-fade-in">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <strong>Teachers</strong>
                        <small>Manage teaching staff</small>
                    </a>
                    
                    <!-- Parent Management -->
                    <a href="users.php?role=parent" class="quick-access-card animate-fade-in">
                        <i class="fas fa-users"></i>
                        <strong>Parents</strong>
                        <small>View parent accounts</small>
                    </a>
                    
                    <!-- Attendance -->
                    <a href="attendance.php" class="quick-access-card animate-fade-in">
                        <i class="fas fa-calendar-check"></i>
                        <strong>Attendance</strong>
                        <small>Mark & view attendance</small>
                    </a>
                    
                    <!-- Classes -->
                    <a href="classes.php" class="quick-access-card animate-fade-in">
                        <i class="fas fa-school"></i>
                        <strong>Classes</strong>
                        <small>Manage classes & sections</small>
                    </a>
                    
                    <!-- Homework -->
                    <a href="homework.php" class="quick-access-card animate-fade-in">
                        <i class="fas fa-book"></i>
                        <strong>Homework</strong>
                        <small>Assign & track homework</small>
                    </a>
                    
                    <!-- Fees -->
                    <a href="fees.php" class="quick-access-card animate-fade-in">
                        <i class="fas fa-money-bill-wave"></i>
                        <strong>Fees</strong>
                        <small>Manage fee payments</small>
                    </a>
                    
                    <!-- Notices -->
                    <a href="notices.php" class="quick-access-card animate-fade-in">
                        <i class="fas fa-bullhorn"></i>
                        <strong>Notices</strong>
                        <small>Post announcements</small>
                    </a>
                    
                    <!-- Activities -->
                    <a href="activities.php" class="quick-access-card animate-fade-in">
                        <i class="fas fa-camera"></i>
                        <strong>Activities</strong>
                        <small>Upload photos & videos</small>
                    </a>
                    
                    <!-- Messages -->
                    <a href="messages.php" class="quick-access-card animate-fade-in">
                        <i class="fas fa-envelope"></i>
                        <strong>Messages</strong>
                        <small>Internal communication</small>
                    </a>
                    
                    <!-- Reports -->
                    <a href="reports.php" class="quick-access-card animate-fade-in">
                        <i class="fas fa-chart-bar"></i>
                        <strong>Reports</strong>
                        <small>View reports & analytics</small>
                    </a>
                    
                    <!-- All Users -->
                    <a href="users.php" class="quick-access-card animate-fade-in">
                        <i class="fas fa-users"></i>
                        <strong>All Users</strong>
                        <small>Teachers & Parents</small>
                    </a>
                    
                    <!-- Profile -->
                    <a href="profile.php" class="quick-access-card animate-fade-in">
                        <i class="fas fa-user"></i>
                        <strong>My Profile</strong>
                        <small>Account settings</small>
                    </a>
                </div>
            </div>

            <!-- Notices Widget -->
            <?php include_once '../includes/notices_widget.php'; ?>

            <!-- Statistics Overview -->
            <div class="mb-4">
                <div class="text-center mb-3">
                    <h3 class="text-primary">
                        <i class="fas fa-chart-line me-2"></i>
                        System Overview
                    </h3>
                    <p class="text-muted">Real-time statistics and performance metrics</p>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card animate-fade-in">
                        <div class="stat-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($total_students); ?></div>
                        <div class="stat-label">Total Students</div>
                    </div>
                    
                    <div class="stat-card animate-fade-in">
                        <div class="stat-icon success">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($total_teachers); ?></div>
                        <div class="stat-label">Total Teachers</div>
                    </div>
                    
                    <div class="stat-card animate-fade-in">
                        <div class="stat-icon warning">
                            <i class="fas fa-school"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($total_classes); ?></div>
                        <div class="stat-label">Total Classes</div>
                    </div>
                    
                    <div class="stat-card animate-fade-in">
                        <div class="stat-icon info">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($today_attendance); ?></div>
                        <div class="stat-label">Today's Attendance</div>
                    </div>
                </div>
            </div>

            <!-- Fee Overview -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Fee Overview</h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-6">
                                    <h4 class="text-success">₹<?php echo number_format($total_paid_fees, 2); ?></h4>
                                    <p class="text-muted mb-0">Total Paid</p>
                                </div>
                                <div class="col-6">
                                    <h4 class="text-warning">₹<?php echo number_format($total_pending_fees, 2); ?></h4>
                                    <p class="text-muted mb-0">Total Pending</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="students.php?action=add" class="btn btn-primary">
                                    <i class="fas fa-user-plus me-2"></i>Add Student
                                </a>
                                <a href="teachers.php?action=add" class="btn btn-success">
                                    <i class="fas fa-user-plus me-2"></i>Add Teacher
                                </a>
                                <a href="notices.php?action=add" class="btn btn-info">
                                    <i class="fas fa-bullhorn me-2"></i>Post Notice
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Notices and Activities -->
            <div class="row">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recent Notices</h5>
                            <a href="notices.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_notices)): ?>
                                <p class="text-muted text-center">No notices posted yet</p>
                            <?php else: ?>
                                <?php foreach ($recent_notices as $notice): ?>
                                    <div class="border-bottom pb-3 mb-3">
                                        <h6 class="mb-2"><?php echo htmlspecialchars($notice['title']); ?></h6>
                                        <p class="text-muted small mb-2">
                                            <?php echo htmlspecialchars(substr($notice['content'], 0, 100)) . '...'; ?>
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge badge-<?php echo $notice['priority']; ?>">
                                                <?php echo ucfirst($notice['priority']); ?>
                                            </span>
                                            <small class="text-muted">
                                                <?php echo date('M j, Y', strtotime($notice['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recent Activities</h5>
                            <a href="activities.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_activities)): ?>
                                <p class="text-muted text-center">No activities uploaded yet</p>
                            <?php else: ?>
                                <?php foreach ($recent_activities as $activity): ?>
                                    <div class="border-bottom pb-3 mb-3">
                                        <h6 class="mb-2"><?php echo htmlspecialchars($activity['title']); ?></h6>
                                        <p class="text-muted small mb-2">
                                            <?php echo htmlspecialchars(substr($activity['description'], 0, 100)) . '...'; ?>
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge badge-info">
                                                <i class="fas fa-<?php echo $activity['media_type']; ?> me-1"></i>
                                                <?php echo ucfirst($activity['media_type']); ?>
                                            </span>
                                            <small class="text-muted">
                                                by <?php echo htmlspecialchars($activity['uploaded_by_name'] ?? 'Unknown'); ?> • 
                                                <?php echo date('M j, Y', strtotime($activity['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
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

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !mobileMenuToggle.contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            }
        });

        // Notification dropdown
        const notificationBtn = document.getElementById('notificationBtn');
        if (notificationBtn) {
            notificationBtn.addEventListener('click', function() {
                // Load notifications via AJAX
                fetch('../api/get_notifications.php')
                    .then(response => response.json())
                    .then(data => {
                        // Display notifications (implementation needed)
                        console.log('Notifications:', data);
                    });
            });
        }

        // Auto-refresh dashboard stats every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
