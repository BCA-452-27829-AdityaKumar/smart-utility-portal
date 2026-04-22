<?php
require_once '../config.php';
requireRole('parent');

// Get parent's children
$children = [];
try {
    $stmt = $pdo->prepare("
        SELECT s.id, s.name, s.roll_number, c.class_name, c.section 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        WHERE s.parent_id = ?
        ORDER BY s.name
    ");
    $stmt->execute([getUserId()]);
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Handle date filtering
$student_id = intval($_GET['student'] ?? 0);
$month = intval($_GET['month'] ?? date('n'));
$year = intval($_GET['year'] ?? date('Y'));

// Get attendance records
$attendance_records = [];
$attendance_stats = [];

if ($student_id > 0) {
    try {
        // Get attendance for the selected month
        $stmt = $pdo->prepare("
            SELECT a.*, s.name as student_name, s.roll_number, c.class_name, c.section 
            FROM attendance a 
            JOIN students s ON a.student_id = s.id 
            LEFT JOIN classes c ON a.class_id = c.id 
            WHERE a.student_id = ? AND YEAR(a.date) = ? AND MONTH(a.date) = ?
            ORDER BY a.date DESC
        ");
        $stmt->execute([$student_id, $year, $month]);
        $attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate attendance statistics
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_days,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count,
                SUM(CASE WHEN a.status = 'excused' THEN 1 ELSE 0 END) as excused_count
            FROM attendance a 
            WHERE a.student_id = ? AND YEAR(a.date) = ? AND MONTH(a.date) = ?
        ");
        $stmt->execute([$student_id, $year, $month]);
        $attendance_stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Calculate attendance percentage
        $total_attended = $attendance_stats['present_count'] + $attendance_stats['late_count'];
        $attendance_stats['percentage'] = $attendance_stats['total_days'] > 0 ? 
            round(($total_attended / $attendance_stats['total_days']) * 100, 2) : 0;
            
    } catch(PDOException $e) {
        // Handle error
    }
}

// Get selected student info
$selected_student = null;
if ($student_id > 0) {
    $selected_student = array_filter($children, function($child) use ($student_id) {
        return $child['id'] == $student_id;
    });
    $selected_student = reset($selected_student);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4 class="mb-0">Parent Panel</h4>
            <small><?php echo $_SESSION['user_name']; ?></small>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="sidebar-nav-link">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a href="attendance.php" class="sidebar-nav-link active">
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
                    <i class="fas fa-calendar-check me-2"></i>
                    Attendance Records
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
                    <h1 class="h3 mb-0">Attendance Records</h1>
                    <p class="text-muted">View your children's attendance history</p>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Filters</h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="student" class="form-label">Select Child</label>
                            <select class="form-select" id="student" name="student" required onchange="this.form.submit()">
                                <option value="">Choose a child</option>
                                <?php foreach ($children as $child): ?>
                                    <option value="<?php echo $child['id']; ?>" 
                                            <?php echo ($student_id == $child['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($child['name'] . ' (' . $child['class_name'] . ' ' . $child['section'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="month" class="form-label">Month</label>
                            <select class="form-select" id="month" name="month" onchange="this.form.submit()">
                                <?php for($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?php echo $m; ?>" <?php echo ($month == $m) ? 'selected' : ''; ?>>
                                        <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="year" class="form-label">Year</label>
                            <select class="form-select" id="year" name="year" onchange="this.form.submit()">
                                <?php for($y = date('Y') - 2; $y <= date('Y'); $y++): ?>
                                    <option value="<?php echo $y; ?>" <?php echo ($year == $y) ? 'selected' : ''; ?>>
                                        <?php echo $y; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($selected_student): ?>
                <!-- Attendance Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-success"><?php echo $attendance_stats['present_count'] ?? 0; ?></h3>
                                <p class="mb-0">Present</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-danger"><?php echo $attendance_stats['absent_count'] ?? 0; ?></h3>
                                <p class="mb-0">Absent</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-warning"><?php echo $attendance_stats['late_count'] ?? 0; ?></h3>
                                <p class="mb-0">Late</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-info"><?php echo $attendance_stats['percentage'] ?? 0; ?>%</h3>
                                <p class="mb-0">Attendance</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Attendance Records -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            Attendance for <?php echo htmlspecialchars($selected_student['name']); ?> - 
                            <?php echo date('F Y', mktime(0, 0, 0, $month, 1, $year)); ?>
                        </h5>
                        <span class="badge bg-info">
                            <?php echo count($attendance_records); ?> Records
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Day</th>
                                        <th>Status</th>
                                        <th>Remarks</th>
                                        <th>Marked By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($attendance_records)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No attendance records found for this period</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($attendance_records as $record): ?>
                                            <tr>
                                                <td>
                                                    <?php echo date('M j, Y', strtotime($record['date'])); ?>
                                                </td>
                                                <td>
                                                    <?php echo date('l', strtotime($record['date'])); ?>
                                                </td>
                                                <td>
                                                    <span class="badge badge-<?php 
                                                        echo $record['status'] === 'present' ? 'success' : 
                                                        ($record['status'] === 'absent' ? 'danger' : 
                                                        ($record['status'] === 'late' ? 'warning' : 'info')); 
                                                    ?>">
                                                        <?php echo ucfirst($record['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php echo htmlspecialchars($record['remarks'] ?? '-'); ?>
                                                </td>
                                                <td>
                                                    <small class="text-muted">
                                                        <?php echo date('g:i A', strtotime($record['created_at'])); ?>
                                                    </small>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Attendance Chart -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">Attendance Overview</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div style="height: 300px; display: flex; align-items: center; justify-content: center; background: #f8f9fa; border-radius: 4px;">
                                    <div class="text-center">
                                        <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Attendance chart would be displayed here</p>
                                        <small class="text-muted">Present: <?php echo $attendance_stats['present_count'] ?? 0; ?> | 
                                        Absent: <?php echo $attendance_stats['absent_count'] ?? 0; ?> | 
                                        Late: <?php echo $attendance_stats['late_count'] ?? 0; ?></small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <h6>Monthly Summary</h6>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span>Total Days:</span>
                                        <strong><?php echo $attendance_stats['total_days'] ?? 0; ?></strong>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span>Present:</span>
                                        <strong class="text-success"><?php echo $attendance_stats['present_count'] ?? 0; ?></strong>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span>Absent:</span>
                                        <strong class="text-danger"><?php echo $attendance_stats['absent_count'] ?? 0; ?></strong>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span>Late:</span>
                                        <strong class="text-warning"><?php echo $attendance_stats['late_count'] ?? 0; ?></strong>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span>Attendance %:</span>
                                        <strong class="text-info"><?php echo $attendance_stats['percentage'] ?? 0; ?>%</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- No Child Selected -->
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Please select a child to view their attendance records.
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
    </script>
</body>
</html>
