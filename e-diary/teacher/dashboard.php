<?php
require_once '../config.php';
requireRole('teacher');

// Get teacher information
$teacher_info = [];
try {
    $stmt = $pdo->prepare("SELECT t.*, u.name, u.email FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $teacher_info = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Get teacher's classes
$teacher_classes = [];
try {
    $stmt = $pdo->prepare("SELECT c.*, COUNT(s.id) as student_count FROM classes c LEFT JOIN students s ON c.id = s.class_id WHERE c.teacher_id = ? GROUP BY c.id");
    $stmt->execute([$_SESSION['user_id']]);
    $teacher_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Get today's attendance summary
$today_attendance = [];
if (!empty($teacher_classes)) {
    $class_ids = array_column($teacher_classes, 'id');
    $placeholders = str_repeat('?,', count($class_ids) - 1) . '?';
    
    try {
        $stmt = $pdo->prepare("
            SELECT c.class_name, c.section, 
                   COUNT(a.id) as total_marked,
                   SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present,
                   SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent
            FROM classes c 
            LEFT JOIN attendance a ON c.id = a.class_id AND a.date = CURDATE()
            WHERE c.id IN ($placeholders)
            GROUP BY c.id
        ");
        $stmt->execute($class_ids);
        $today_attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        // Handle error
    }
}

// Get recent homework assigned
$recent_homework = [];
try {
    $stmt = $pdo->prepare("SELECT h.*, c.class_name, c.section FROM homework h JOIN classes c ON h.class_id = c.id WHERE h.teacher_id = ? ORDER BY h.created_at DESC LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_homework = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Get recent activities
$recent_activities = [];
try {
    $stmt = $pdo->prepare("SELECT a.*, c.class_name, c.section FROM activities a JOIN classes c ON a.class_id = c.id WHERE a.uploaded_by = ? ORDER BY a.created_at DESC LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - <?php echo APP_NAME; ?></title>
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
            background: linear-gradient(135deg, var(--secondary-color), #0891b2);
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

        /* Teacher Info Card */
        .teacher-info-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .teacher-info-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--secondary-color), var(--info-color));
        }

        .teacher-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary-color), #0891b2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 1rem;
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
            background: linear-gradient(90deg, var(--secondary-color), var(--info-color));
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
            background: linear-gradient(135deg, var(--secondary-color), #0891b2);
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

        /* Class Cards */
        .class-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .class-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .class-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--secondary-color), var(--info-color));
        }

        .class-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .class-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .class-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .class-badge {
            background: linear-gradient(135deg, var(--secondary-color), #0891b2);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .class-stats {
            display: flex;
            justify-content: space-between;
            margin-top: 1rem;
        }

        .class-stat {
            text-align: center;
        }

        .class-stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--secondary-color);
        }

        .class-stat-label {
            font-size: 0.85rem;
            color: #6b7280;
        }

        /* Action Cards */
        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .action-card {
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

        .action-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--secondary-color), var(--info-color));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            color: var(--secondary-color);
        }

        .action-card:hover::before {
            transform: scaleX(1);
        }

        .action-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--secondary-color), var(--info-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .action-card strong {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }

        .action-card small {
            color: #6b7280;
            font-size: 0.85rem;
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
            background: linear-gradient(135deg, var(--secondary-color), #0891b2);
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

        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard-header {
                padding: 1.5rem 0;
                margin: -15px -15px 1.5rem -15px;
            }

            .dashboard-header h1 {
                font-size: 2rem;
            }

            .class-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .action-grid {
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
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4 class="mb-0">Teacher Panel</h4>
            <small><?php echo $_SESSION['user_name']; ?></small>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="sidebar-nav-link active">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a href="attendance.php" class="sidebar-nav-link">
                <i class="fas fa-calendar-check"></i>
                Mark Attendance
            </a>
            <a href="homework.php" class="sidebar-nav-link">
                <i class="fas fa-book"></i>
                Homework
            </a>
            <a href="notes.php" class="sidebar-nav-link">
                <i class="fas fa-sticky-note"></i>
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
                    <i class="fas fa-chalkboard-teacher me-2"></i>
                    Teacher Dashboard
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

        <!-- Dashboard Content -->
        <div class="container-fluid">
            <!-- Dashboard Header -->
            <div class="dashboard-header">
                <div class="container">
                    <h1><i class="fas fa-chalkboard-teacher me-3"></i>Teacher Dashboard</h1>
                    <p>Welcome back, <?php echo $_SESSION['user_name']; ?>! Manage your classes and students efficiently.</p>
                </div>
            </div>

            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <span class="text-muted">Your teaching dashboard and classroom management</span>
                </div>
                <div>
                    <span class="badge bg-primary">
                        <i class="fas fa-clock me-1"></i>
                        <?php echo date('l, F j, Y'); ?>
                    </span>
                </div>
            </div>

            <!-- Teacher Info Card -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h5 class="mb-1"><?php echo htmlspecialchars($teacher_info['name'] ?? ''); ?></h5>
                            <p class="text-muted mb-2">
                                <i class="fas fa-id-badge me-2"></i>
                                Employee ID: <?php echo htmlspecialchars($teacher_info['employee_id'] ?? ''); ?>
                            </p>
                            <div class="d-flex gap-3">
                                <span class="badge bg-info">
                                    <i class="fas fa-book me-1"></i>
                                    <?php echo htmlspecialchars($teacher_info['subject'] ?? 'Not Assigned'); ?>
                                </span>
                                <span class="badge bg-success">
                                    <i class="fas fa-graduation-cap me-1"></i>
                                    <?php echo htmlspecialchars($teacher_info['qualification'] ?? ''); ?>
                                </span>
                                <span class="badge bg-warning">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo $teacher_info['experience_years'] ?? 0; ?> Years Experience
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="text-muted small">
                                <i class="fas fa-envelope me-2"></i>
                                <?php echo htmlspecialchars($teacher_info['email'] ?? ''); ?>
                            </div>
                            <div class="text-muted small mt-1">
                                <i class="fas fa-calendar-alt me-2"></i>
                                Joined: <?php echo date('M j, Y', strtotime($teacher_info['joining_date'] ?? 'now')); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notices Widget -->
            <?php include_once '../includes/notices_widget.php'; ?>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-school"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count($teacher_classes); ?></h3>
                        <p>My Classes</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo array_sum(array_column($teacher_classes, 'student_count')); ?></h3>
                        <p>Total Students</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo array_sum(array_column($today_attendance, 'present')); ?></h3>
                        <p>Present Today</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count($recent_homework); ?></h3>
                        <p>Recent Homework</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <a href="attendance.php" class="btn btn-primary w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3">
                        <i class="fas fa-calendar-check fa-2x mb-2"></i>
                        Mark Attendance
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="homework.php?action=add" class="btn btn-success w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3">
                        <i class="fas fa-plus-circle fa-2x mb-2"></i>
                        Add Homework
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="notes.php?action=add" class="btn btn-info w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3">
                        <i class="fas fa-sticky-note fa-2x mb-2"></i>
                        Class Notes
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="activities.php?action=add" class="btn btn-warning w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3">
                        <i class="fas fa-camera fa-2x mb-2"></i>
                        Upload Activity
                    </a>
                </div>
            </div>

            <!-- My Classes -->
            <div class="row mb-4">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">My Classes</h5>
                            <a href="classes.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($teacher_classes)): ?>
                                <p class="text-muted text-center">No classes assigned yet</p>
                            <?php else: ?>
                                <?php foreach ($teacher_classes as $class): ?>
                                    <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($class['class_name'] . ' ' . $class['section']); ?></h6>
                                            <small class="text-muted"><?php echo $class['student_count']; ?> students</small>
                                        </div>
                                        <div class="btn-group btn-group-sm">
                                            <a href="attendance.php?class=<?php echo $class['id']; ?>" class="btn btn-outline-primary">
                                                <i class="fas fa-calendar-check"></i>
                                            </a>
                                            <a href="homework.php?class=<?php echo $class['id']; ?>" class="btn btn-outline-success">
                                                <i class="fas fa-book"></i>
                                            </a>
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
                            <h5 class="mb-0">Today's Attendance</h5>
                            <a href="attendance.php" class="btn btn-sm btn-outline-primary">Manage</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($today_attendance)): ?>
                                <p class="text-muted text-center">No attendance marked today</p>
                            <?php else: ?>
                                <?php foreach ($today_attendance as $attendance): ?>
                                    <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($attendance['class_name'] . ' ' . $attendance['section']); ?></h6>
                                            <small class="text-muted">
                                                <?php echo $attendance['present']; ?> present, <?php echo $attendance['absent']; ?> absent
                                            </small>
                                        </div>
                                        <div class="progress" style="width: 100px;">
                                            <?php 
                                            $percentage = $attendance['total_marked'] > 0 ? ($attendance['present'] / $attendance['total_marked']) * 100 : 0;
                                            ?>
                                            <div class="progress-bar bg-success" style="width: <?php echo $percentage; ?>%">
                                                <?php echo round($percentage); ?>%
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Homework and Activities -->
            <div class="row">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recent Homework</h5>
                            <a href="homework.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_homework)): ?>
                                <p class="text-muted text-center">No homework assigned yet</p>
                            <?php else: ?>
                                <?php foreach ($recent_homework as $homework): ?>
                                    <div class="border-bottom pb-3 mb-3">
                                        <h6 class="mb-2"><?php echo htmlspecialchars($homework['title']); ?></h6>
                                        <p class="text-muted small mb-2">
                                            <?php echo htmlspecialchars(substr($homework['description'], 0, 100)) . '...'; ?>
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge bg-primary">
                                                <?php echo htmlspecialchars($homework['class_name'] . ' ' . $homework['section']); ?>
                                            </span>
                                            <small class="text-muted">
                                                Due: <?php echo date('M j, Y', strtotime($homework['due_date'])); ?>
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

        // Auto-refresh dashboard stats every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
