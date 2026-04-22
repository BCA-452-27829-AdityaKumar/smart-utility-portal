<?php
require_once '../config.php';
requireRole('parent');

// Get parent's children
$children = [];
try {
    $stmt = $pdo->prepare("
        SELECT s.*, c.class_name, c.section, t.name as teacher_name, t.subject as teacher_subject 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        LEFT JOIN users t ON c.teacher_id = t.id 
        WHERE s.parent_id = ?
        ORDER BY s.name
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Get recent notices for parents
$recent_notices = [];
try {
    $stmt = $pdo->query("SELECT * FROM notices WHERE target_audience = 'all' OR target_audience = 'parents' ORDER BY created_at DESC LIMIT 5");
    $recent_notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Get recent homework for parent's children
$recent_homework = [];
if (!empty($children)) {
    $child_class_ids = array_filter(array_column($children, 'class_id'));
    if (!empty($child_class_ids)) {
        $placeholders = str_repeat('?,', count($child_class_ids) - 1) . '?';
        try {
            $stmt = $pdo->prepare("
                SELECT h.*, c.class_name, c.section, u.name as teacher_name 
                FROM homework h 
                JOIN classes c ON h.class_id = c.id 
                JOIN users u ON h.teacher_id = u.id 
                WHERE h.class_id IN ($placeholders) 
                ORDER BY h.created_at DESC LIMIT 5
            ");
            $stmt->execute($child_class_ids);
            $recent_homework = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            // Handle error
        }
    }
}

// Get recent activities for parent's children
$recent_activities = [];
if (!empty($children)) {
    $child_ids = array_column($children, 'id');
    $placeholders = str_repeat('?,', count($child_ids) - 1) . '?';
    try {
        $stmt = $pdo->prepare("
            SELECT a.*, c.class_name, c.section, u.name as uploaded_by_name 
            FROM activities a 
            LEFT JOIN classes c ON a.class_id = c.id 
            LEFT JOIN users u ON a.uploaded_by = u.id 
            WHERE a.student_ids LIKE ? OR a.class_id IN (SELECT class_id FROM students WHERE id IN ($placeholders))
            ORDER BY a.created_at DESC LIMIT 5
        ");
        
        // Create search patterns for each child ID
        $searchPatterns = [];
        foreach ($child_ids as $id) {
            $searchPatterns[] = '%"' . $id . '"%';
        }
        
        $params = array_merge($searchPatterns, $child_class_ids);
        $stmt->execute($params);
        $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        // Handle error
    }
}

// Get attendance summary for each child
$attendance_summary = [];
foreach ($children as $child) {
    if ($child['class_id']) {
        try {
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total_days,
                    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days
                FROM attendance 
                WHERE student_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ");
            $stmt->execute([$child['id']]);
            $attendance_summary[$child['id']] = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            $attendance_summary[$child['id']] = ['total_days' => 0, 'present_days' => 0, 'absent_days' => 0, 'late_days' => 0];
        }
    }
}

// Get fee status for each child
$fee_status = [];
foreach ($children as $child) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as paid,
                SUM(CASE WHEN status = 'overdue' THEN amount ELSE 0 END) as overdue
            FROM fees WHERE student_id = ?
        ");
        $stmt->execute([$child['id']]);
        $fee_status[$child['id']] = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $fee_status[$child['id']] = ['pending' => 0, 'paid' => 0, 'overdue' => 0];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Dashboard - <?php echo APP_NAME; ?></title>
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
            background: linear-gradient(135deg, var(--success-color), #059669);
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

        /* Children Cards */
        .children-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .child-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .child-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--success-color), var(--primary-color));
        }

        .child-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .child-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--success-color), #059669);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .child-name {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .child-class {
            color: #6b7280;
            font-size: 1rem;
            margin-bottom: 1rem;
        }

        .child-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }

        .child-stat {
            text-align: center;
            padding: 0.5rem;
            background: var(--light-bg);
            border-radius: 8px;
        }

        .child-stat-value {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--success-color);
        }

        .child-stat-label {
            font-size: 0.75rem;
            color: #6b7280;
        }

        /* Quick Actions */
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
            background: linear-gradient(90deg, var(--success-color), var(--primary-color));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            color: var(--success-color);
        }

        .action-card:hover::before {
            transform: scaleX(1);
        }

        .action-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--success-color), var(--primary-color));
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
            background: linear-gradient(135deg, var(--success-color), #059669);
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

        /* Info Cards */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .info-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .info-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--success-color), var(--primary-color));
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .info-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--success-color), #059669);
            color: white;
        }

        .info-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .info-text {
            color: #6b7280;
            font-size: 0.95rem;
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

            .children-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .action-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                gap: 1rem;
            }

            .child-stats {
                grid-template-columns: 1fr;
                gap: 0.5rem;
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
            <h4 class="mb-0">Parent Portal</h4>
            <small><?php echo $_SESSION['user_name']; ?></small>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="sidebar-nav-link active">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a href="children.php" class="sidebar-nav-link">
                <i class="fas fa-child"></i>
                My Children
            </a>
            <a href="attendance.php" class="sidebar-nav-link">
                <i class="fas fa-calendar-check"></i>
                Attendance
            </a>
            <a href="homework.php" class="sidebar-nav-link">
                <i class="fas fa-book"></i>
                Homework
            </a>
            <a href="activities.php" class="sidebar-nav-link">
                <i class="fas fa-camera"></i>
                Activities
            </a>
            <a href="fees.php" class="sidebar-nav-link">
                <i class="fas fa-money-bill-wave"></i>
                Fees
            </a>
            <a href="notices.php" class="sidebar-nav-link">
                <i class="fas fa-bullhorn"></i>
                Notices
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
                    <i class="fas fa-users me-2"></i>
                    Parent Dashboard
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
                    <h1><i class="fas fa-users me-3"></i>Parent Dashboard</h1>
                    <p>Welcome, <?php echo $_SESSION['user_name']; ?>! Track your children's progress and stay updated.</p>
                </div>
            </div>

            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <span class="text-muted">Your parent portal for children's education journey</span>
                </div>
                <div>
                    <span class="badge bg-primary">
                        <i class="fas fa-clock me-1"></i>
                        <?php echo date('l, F j, Y'); ?>
                    </span>
                </div>
            </div>

            <!-- Notices Widget -->
            <?php include_once '../includes/notices_widget.php'; ?>

            <!-- Children Overview -->
            <?php if (empty($children)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    No children are currently linked to your account. Please contact the school administration.
                </div>
            <?php else: ?>
                <!-- Children Cards -->
                <div class="row mb-4">
                    <?php foreach ($children as $child): ?>
                        <div class="col-lg-6 mb-3">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="d-flex align-items-start">
                                        <div class="me-3">
                                            <?php if ($child['profile_image']): ?>
                                                <img src="../uploads/profiles/<?php echo htmlspecialchars($child['profile_image']); ?>" 
                                                     alt="<?php echo htmlspecialchars($child['name']); ?>" 
                                                     class="rounded-circle" style="width: 60px; height: 60px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                                    <i class="fas fa-child fa-2x"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="mb-1"><?php echo htmlspecialchars($child['name']); ?></h5>
                                            <p class="text-muted mb-2">
                                                Roll No: <?php echo htmlspecialchars($child['roll_number']); ?>
                                            </p>
                                            <div class="d-flex gap-2 mb-2">
                                                <?php if ($child['class_name']): ?>
                                                    <span class="badge bg-primary">
                                                        <?php echo htmlspecialchars($child['class_name'] . ' ' . $child['section']); ?>
                                                    </span>
                                                <?php endif; ?>
                                                <span class="badge bg-info">
                                                    <?php echo ucfirst($child['gender']); ?>
                                                </span>
                                            </div>
                                            <?php if ($child['teacher_name']): ?>
                                                <small class="text-muted">
                                                    Class Teacher: <?php echo htmlspecialchars($child['teacher_name']); ?> 
                                                    (<?php echo htmlspecialchars($child['teacher_subject']); ?>)
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Quick Stats -->
                                    <div class="row mt-3 text-center">
                                        <div class="col-4">
                                            <div class="text-success">
                                                <strong><?php echo $attendance_summary[$child['id']]['present_days'] ?? 0; ?></strong>
                                                <br>
                                                <small>Present</small>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="text-danger">
                                                <strong><?php echo $attendance_summary[$child['id']]['absent_days'] ?? 0; ?></strong>
                                                <br>
                                                <small>Absent</small>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="text-warning">
                                                <strong>₹<?php echo number_format($fee_status[$child['id']]['pending'] ?? 0); ?></strong>
                                                <br>
                                                <small>Pending Fees</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Statistics Overview -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon primary">
                            <i class="fas fa-child"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo count($children); ?></h3>
                            <p>My Children</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon success">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo array_sum(array_column($attendance_summary, 'present_days')); ?></h3>
                            <p>Total Present (30 days)</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon warning">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo count($recent_homework); ?></h3>
                            <p>Pending Homework</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon danger">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-content">
                            <h3>₹<?php echo number_format(array_sum(array_column($fee_status, 'pending'))); ?></h3>
                            <p>Total Pending Fees</p>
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
                                    <p class="text-muted text-center">No notices available</p>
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
                                    <p class="text-muted text-center">No recent activities</p>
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

                <!-- Quick Actions -->
                <div class="row mt-4">
                    <div class="col-md-3">
                        <a href="attendance.php" class="btn btn-primary w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3">
                            <i class="fas fa-calendar-check fa-2x mb-2"></i>
                            View Attendance
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="homework.php" class="btn btn-success w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3">
                            <i class="fas fa-book fa-2x mb-2"></i>
                            Check Homework
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="activities.php" class="btn btn-info w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3">
                            <i class="fas fa-camera fa-2x mb-2"></i>
                            View Activities
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="fees.php" class="btn btn-warning w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3">
                            <i class="fas fa-money-bill-wave fa-2x mb-2"></i>
                            Fee Status
                        </a>
                    </div>
                </div>
            <?php endif; ?>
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
