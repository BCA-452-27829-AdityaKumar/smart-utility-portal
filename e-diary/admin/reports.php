<?php
require_once '../config.php';
requireRole('admin');

// Get report data
$report_type = sanitize($_GET['type'] ?? 'overview');
$date_from = sanitize($_GET['date_from'] ?? date('Y-m-01'));
$date_to = sanitize($_GET['date_to'] ?? date('Y-m-d'));
$class_filter = sanitize($_GET['class'] ?? '');

// Get statistics for overview
$stats = [];
try {
    // Student statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM students");
    $stats['total_students'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM teachers");
    $stats['total_teachers'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM classes");
    $stats['total_classes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Fee statistics
    $stmt = $pdo->query("SELECT SUM(amount) as total FROM fees WHERE status = 'paid'");
    $stats['total_fees_collected'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT SUM(amount) as total FROM fees WHERE status = 'pending'");
    $stats['pending_fees'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    // Attendance statistics
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM attendance WHERE date BETWEEN ? AND ?");
    $stmt->execute([$date_from, $date_to]);
    $stats['total_attendance'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM attendance WHERE status = 'present' AND date BETWEEN ? AND ?");
    $stmt->execute([$date_from, $date_to]);
    $stats['present_attendance'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
} catch(PDOException $e) {
    // Handle error
}

// Get class-wise data
$class_data = [];
try {
    $stmt = $pdo->query("
        SELECT c.class_name, c.section, COUNT(s.id) as student_count 
        FROM classes c 
        LEFT JOIN students s ON c.id = s.class_id 
        GROUP BY c.id 
        ORDER BY c.class_name, c.section
    ");
    $class_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Get monthly fee collection data
$fee_data = [];
try {
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(payment_date, '%Y-%m') as month, SUM(paid_amount) as total 
        FROM fees 
        WHERE payment_date IS NOT NULL 
        AND payment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(payment_date, '%Y-%m')
        ORDER BY month
    ");
    $fee_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo APP_NAME; ?></title>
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
        .reports-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 2rem 0;
            margin: -20px -20px 2rem -20px;
            border-radius: 0 0 20px 20px;
            box-shadow: var(--shadow-lg);
        }

        .reports-header h1 {
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-size: 2.5rem;
        }

        .reports-header p {
            opacity: 0.9;
            font-size: 1.1rem;
            margin-bottom: 0;
        }

        /* Professional Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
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

        .stat-change {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-weight: 600;
        }

        .stat-change.positive {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }

        .stat-change.negative {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }

        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
        }

        .filter-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .filter-header h3 {
            font-weight: 600;
            color: var(--dark-color);
            margin: 0;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .form-control, .form-select {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 0.75rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
            outline: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border: none;
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-outline-secondary {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        /* Report Cards */
        .report-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
        }

        .report-card h3 {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .report-card h3 i {
            color: var(--primary-color);
        }

        /* Data Tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .data-table th {
            background: var(--light-bg);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark-color);
            border-bottom: 2px solid var(--border-color);
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            color: #4b5563;
        }

        .data-table tr:hover {
            background: var(--light-bg);
        }

        /* Progress Bars */
        .progress-container {
            margin: 1rem 0;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: var(--light-bg);
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        /* Chart Container */
        .chart-container {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin: 1rem 0;
            border: 1px solid var(--border-color);
        }

        .chart-placeholder {
            height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--light-bg);
            border-radius: 8px;
            color: #6b7280;
            font-style: italic;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .reports-header {
                padding: 1.5rem 0;
                margin: -15px -15px 1.5rem -15px;
            }

            .reports-header h1 {
                font-size: 2rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .data-table {
                font-size: 0.9rem;
            }

            .data-table th,
            .data-table td {
                padding: 0.75rem 0.5rem;
            }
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

        /* Tooltips */
        .tooltip-custom {
            position: relative;
            cursor: help;
        }

        .tooltip-custom::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: var(--dark-color);
            color: white;
            padding: 0.5rem;
            border-radius: 6px;
            font-size: 0.8rem;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }

        .tooltip-custom:hover::after {
            opacity: 1;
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
            <a href="home.php" class="sidebar-nav-link">
                <i class="fas fa-home"></i>
                Home
            </a>
            <a href="dashboard.php" class="sidebar-nav-link">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a href="users.php" class="sidebar-nav-link">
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
            <a href="reports.php" class="sidebar-nav-link active">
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
                    <i class="fas fa-chart-bar me-2"></i>
                    Reports & Analytics
                </div>
                <div class="d-flex align-items-center gap-3">
                    <a href="../index.php" class="btn btn-outline-primary">
                        <i class="fas fa-home me-2"></i>
                        Main Site
                    </a>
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
            <!-- Reports Header -->
            <div class="reports-header">
                <div class="container">
                    <h1><i class="fas fa-chart-line me-3"></i>Reports & Analytics</h1>
                    <p>Comprehensive insights and analytics for school management</p>
                </div>
            </div>

            <!-- Statistics Overview -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['total_students'] ?? 0); ?></div>
                    <div class="stat-label">Total Students</div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up me-1"></i>12%
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, var(--success-color), #059669);">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['total_teachers'] ?? 0); ?></div>
                    <div class="stat-label">Total Teachers</div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up me-1"></i>8%
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, var(--warning-color), #d97706);">
                        <i class="fas fa-school"></i>
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['total_classes'] ?? 0); ?></div>
                    <div class="stat-label">Total Classes</div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up me-1"></i>5%
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, var(--info-color), #2563eb);">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-value">Rs <?php echo number_format($stats['total_fees_collected'] ?? 0); ?></div>
                    <div class="stat-label">Fees Collected</div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up me-1"></i>18%
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <div class="filter-header">
                    <h3><i class="fas fa-filter me-2"></i>Filter Reports</h3>
                    <div>
                        <button class="btn btn-outline-secondary btn-sm me-2">
                            <i class="fas fa-download me-2"></i>Export
                        </button>
                        <button class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-print me-2"></i>Print
                        </button>
                    </div>
                </div>
                
                <form method="GET" class="filter-form">
                    <div class="form-group">
                        <label for="date_from">From Date</label>
                        <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo $date_from; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="date_to">To Date</label>
                        <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo $date_to; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="class">Class</label>
                        <select class="form-select" id="class" name="class">
                            <option value="">All Classes</option>
                            <?php foreach ($class_data as $class): ?>
                                <option value="<?php echo $class['class_name'] . ' ' . $class['section']; ?>">
                                    <?php echo $class['class_name'] . ' ' . $class['section']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="type">Report Type</label>
                        <select class="form-select" id="type" name="type">
                            <option value="overview" <?php echo $report_type === 'overview' ? 'selected' : ''; ?>>Overview</option>
                            <option value="attendance" <?php echo $report_type === 'attendance' ? 'selected' : ''; ?>>Attendance</option>
                            <option value="fees" <?php echo $report_type === 'fees' ? 'selected' : ''; ?>>Fees</option>
                            <option value="academic" <?php echo $report_type === 'academic' ? 'selected' : ''; ?>>Academic</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-2"></i>Generate Report
                        </button>
                    </div>
                </form>
            </div>

            <!-- Class Distribution Report -->
            <div class="report-card">
                <h3><i class="fas fa-chart-pie me-2"></i>Class Distribution</h3>
                
                <div class="row">
                    <div class="col-md-6">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Class</th>
                                    <th>Section</th>
                                    <th>Students</th>
                                    <th>Progress</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($class_data as $class): ?>
                                    <tr>
                                        <td><strong><?php echo $class['class_name']; ?></strong></td>
                                        <td><?php echo $class['section']; ?></td>
                                        <td><?php echo $class['student_count']; ?></td>
                                        <td>
                                            <?php 
                                            $max_students = max(array_column($class_data, 'student_count'));
                                            $percentage = $max_students > 0 ? ($class['student_count'] / $max_students) * 100 : 0;
                                            ?>
                                            <div class="progress-container">
                                                <div class="progress-label">
                                                    <span>Progress</span>
                                                    <span><?php echo round($percentage); ?>%</span>
                                                </div>
                                                <div class="progress-bar">
                                                    <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="chart-container">
                            <div class="chart-placeholder">
                                <i class="fas fa-chart-pie fa-3x mb-3"></i>
                                <div>Class Distribution Chart</div>
                                <small>Visual representation of student distribution</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attendance Report -->
            <div class="report-card">
                <h3><i class="fas fa-calendar-check me-2"></i>Attendance Overview</h3>
                
                <div class="row">
                    <div class="col-md-4">
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-icon" style="background: linear-gradient(135deg, var(--success-color), #059669);">
                                    <i class="fas fa-user-check"></i>
                                </div>
                                <div class="stat-value"><?php echo number_format($stats['present_attendance'] ?? 0); ?></div>
                                <div class="stat-label">Present</div>
                            </div>
                            
                            <div class="stat-card">
                                <div class="stat-icon" style="background: linear-gradient(135deg, var(--danger-color), #dc2626);">
                                    <i class="fas fa-user-times"></i>
                                </div>
                                <div class="stat-value"><?php echo number_format(($stats['total_attendance'] ?? 0) - ($stats['present_attendance'] ?? 0)); ?></div>
                                <div class="stat-label">Absent</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-8">
                        <div class="chart-container">
                            <div class="chart-placeholder">
                                <i class="fas fa-chart-line fa-3x mb-3"></i>
                                <div>Attendance Trend Chart</div>
                                <small>Daily attendance trends over time</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fee Collection Report -->
            <div class="report-card">
                <h3><i class="fas fa-money-bill-wave me-2"></i>Fee Collection Analysis</h3>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-icon" style="background: linear-gradient(135deg, var(--success-color), #059669);">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="stat-value">Rs <?php echo number_format($stats['total_fees_collected'] ?? 0); ?></div>
                                <div class="stat-label">Collected</div>
                            </div>
                            
                            <div class="stat-card">
                                <div class="stat-icon" style="background: linear-gradient(135deg, var(--warning-color), #d97706);">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div class="stat-value">Rs <?php echo number_format($stats['pending_fees'] ?? 0); ?></div>
                                <div class="stat-label">Pending</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="chart-container">
                            <div class="chart-placeholder">
                                <i class="fas fa-chart-bar fa-3x mb-3"></i>
                                <div>Monthly Fee Collection</div>
                                <small>Revenue trends over the past year</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Export Options -->
            <div class="report-card">
                <h3><i class="fas fa-download me-2"></i>Export Options</h3>
                
                <div class="row">
                    <div class="col-md-3">
                        <button class="btn btn-primary w-100 mb-2">
                            <i class="fas fa-file-pdf me-2"></i>Export as PDF
                        </button>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-success w-100 mb-2">
                            <i class="fas fa-file-excel me-2"></i>Export to Excel
                        </button>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-info w-100 mb-2">
                            <i class="fas fa-print me-2"></i>Print Report
                        </button>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-secondary w-100 mb-2">
                            <i class="fas fa-envelope me-2"></i>Email Report
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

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

        // Animate stats on page load
        window.addEventListener('load', function() {
            const statValues = document.querySelectorAll('.stat-value');
            statValues.forEach(stat => {
                const finalValue = stat.innerText;
                const numericValue = parseInt(finalValue.replace(/[^0-9]/g, ''));
                let currentValue = 0;
                const increment = numericValue / 50;
                
                const timer = setInterval(() => {
                    currentValue += increment;
                    if (currentValue >= numericValue) {
                        currentValue = numericValue;
                        clearInterval(timer);
                    }
                    
                    if (finalValue.includes('Rs')) {
                        stat.innerText = 'Rs ' + Math.floor(currentValue).toLocaleString();
                    } else {
                        stat.innerText = Math.floor(currentValue).toLocaleString();
                    }
                }, 20);
            });
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>
