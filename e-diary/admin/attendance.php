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

// Handle attendance operations
$message = '';
$error = '';

// Get filter parameters
$class_id = intval($_GET['class'] ?? 0);
$date = sanitize($_GET['date'] ?? date('Y-m-d'));
$from_date = sanitize($_GET['from_date'] ?? date('Y-m-01'));
$to_date = sanitize($_GET['to_date'] ?? date('Y-m-t'));

// Handle bulk attendance upload
if (isset($_POST['bulk_attendance'])) {
    $attendance_data = json_decode($_POST['attendance_data'] ?? '[]', true);
    $attendance_date = sanitize($_POST['attendance_date'] ?? date('Y-m-d'));
    
    if (empty($attendance_data)) {
        $error = 'Attendance data is required';
    } else {
        try {
            $pdo->beginTransaction();
            
            foreach ($attendance_data as $record) {
                // Check if attendance already exists
                $stmt = $pdo->prepare("
                    SELECT id FROM attendance 
                    WHERE student_id = ? AND date = ?
                ");
                $stmt->execute([$record['student_id'], $attendance_date]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    // Update existing record
                    $stmt = $pdo->prepare("
                        UPDATE attendance 
                        SET status = ?, remarks = ?, marked_by = ? 
                        WHERE student_id = ? AND date = ?
                    ");
                    $stmt->execute([
                        $record['status'],
                        $record['remarks'] ?? '',
                        getUserId(),
                        $record['student_id'],
                        $attendance_date
                    ]);
                } else {
                    // Insert new record
                    $stmt = $pdo->prepare("
                        INSERT INTO attendance (student_id, class_id, date, status, remarks, marked_by) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $record['student_id'],
                        $record['class_id'],
                        $attendance_date,
                        $record['status'],
                        $record['remarks'] ?? '',
                        getUserId()
                    ]);
                }
            }
            
            $pdo->commit();
            $message = 'Attendance updated successfully';
            logActivity('bulk_attendance', "Updated attendance for " . count($attendance_data) . " students on $attendance_date");
            
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Get attendance records
$attendance_records = [];
if ($class_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT a.*, s.name as student_name, s.roll_number, c.class_name, c.section,
                   u.name as marked_by_name
            FROM attendance a
            JOIN students s ON a.student_id = s.id
            JOIN classes c ON a.class_id = c.id
            LEFT JOIN users u ON a.marked_by = u.id
            WHERE a.date BETWEEN ? AND ?
            ORDER BY a.date DESC, c.class_name, s.name
        ");
        $stmt->execute([$from_date, $to_date]);
        $attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $error = 'Error fetching attendance: ' . $e->getMessage();
    }
}

// Get attendance statistics
$attendance_stats = [];
if ($class_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_students,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count,
                SUM(CASE WHEN a.status = 'excused' THEN 1 ELSE 0 END) as excused_count
            FROM students s
            LEFT JOIN attendance a ON s.id = a.student_id AND a.date = ?
            WHERE s.class_id = ?
        ");
        $stmt->execute([$date, $class_id]);
        $attendance_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        // Handle error
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Management - <?php echo APP_NAME; ?></title>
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
                    <i class="fas fa-calendar-check me-2"></i>
                    Attendance Management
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
                    <h1 class="h3 mb-0">Attendance Management</h1>
                    <p class="text-muted">View and manage student attendance records</p>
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
                                            <?php echo ($class_id == $class['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['class_name'] . ' ' . $class['section']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="date" name="date" 
                                   value="<?php echo $date; ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="from_date" class="form-label">From Date</label>
                            <input type="date" class="form-control" id="from_date" name="from_date" 
                                   value="<?php echo $from_date; ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="to_date" class="form-label">To Date</label>
                            <input type="date" class="form-control" id="to_date" name="to_date" 
                                   value="<?php echo $to_date; ?>">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter me-2"></i>
                                Apply Filters
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Attendance Statistics -->
            <?php if (!empty($attendance_stats) && $attendance_stats['total_students'] > 0): ?>
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-success"><?php echo $attendance_stats['present_count']; ?></h3>
                                <p class="mb-0">Present</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-danger"><?php echo $attendance_stats['absent_count']; ?></h3>
                                <p class="mb-0">Absent</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-warning"><?php echo $attendance_stats['late_count']; ?></h3>
                                <p class="mb-0">Late</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-info"><?php echo $attendance_stats['excused_count']; ?></h3>
                                <p class="mb-0">Excused</p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Attendance Records -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Attendance Records</h5>
                    <div>
                        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#bulkAttendanceModal">
                            <i class="fas fa-upload me-2"></i>
                            Bulk Upload
                        </button>
                        <button class="btn btn-sm btn-primary" onclick="window.print()">
                            <i class="fas fa-print me-2"></i>
                            Print
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Student</th>
                                    <th>Roll No</th>
                                    <th>Class</th>
                                    <th>Status</th>
                                    <th>Remarks</th>
                                    <th>Marked By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($attendance_records)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">No attendance records found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($attendance_records as $record): ?>
                                        <tr>
                                            <td><?php echo date('M j, Y', strtotime($record['date'])); ?></td>
                                            <td><?php echo htmlspecialchars($record['student_name']); ?></td>
                                            <td><?php echo htmlspecialchars($record['roll_number']); ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($record['class_name'] . ' ' . $record['section']); ?>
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
                                            <td><?php echo htmlspecialchars($record['remarks'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($record['marked_by_name'] ?? 'System'); ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-primary btn-sm" 
                                                            onclick="editAttendance(<?php echo $record['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-outline-danger btn-sm" 
                                                            onclick="deleteAttendance(<?php echo $record['id']; ?>)">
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

    <!-- Bulk Attendance Modal -->
    <div class="modal fade" id="bulkAttendanceModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Bulk Attendance Upload</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="bulkAttendanceForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="attendance_date" class="form-label">Attendance Date</label>
                                    <input type="date" class="form-control" id="attendance_date" name="attendance_date" 
                                           value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="bulk_class" class="form-label">Select Class</label>
                                    <select class="form-select" id="bulk_class" name="bulk_class" required onchange="loadStudents(this.value)">
                                        <option value="">Choose a class</option>
                                        <?php foreach ($classes as $class): ?>
                                            <option value="<?php echo $class['id']; ?>">
                                                <?php echo htmlspecialchars($class['class_name'] . ' ' . $class['section']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div id="studentsContainer" class="mt-3">
                            <!-- Students will be loaded here via AJAX -->
                        </div>
                        
                        <input type="hidden" name="attendance_data" id="attendanceData">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="bulk_attendance" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>
                            Save Attendance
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

        // Load students for bulk attendance
        function loadStudents(classId) {
            if (!classId) {
                document.getElementById('studentsContainer').innerHTML = '<p class="text-muted">Please select a class</p>';
                return;
            }

            fetch(`../api/attendance.php?action=get_students&class_id=${classId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = '<div class="table-responsive"><table class="table"><thead><tr><th>Student</th><th>Roll No</th><th>Present</th><th>Absent</th><th>Late</th><th>Excused</th><th>Remarks</th></tr></thead><tbody>';
                        
                        data.students.forEach(student => {
                            html += `
                                <tr>
                                    <td>${student.name}</td>
                                    <td>${student.roll_number}</td>
                                    <td><input type="radio" name="attendance[${student.id}][status]" value="present" checked></td>
                                    <td><input type="radio" name="attendance[${student.id}][status]" value="absent"></td>
                                    <td><input type="radio" name="attendance[${student.id}][status]" value="late"></td>
                                    <td><input type="radio" name="attendance[${student.id}][status]" value="excused"></td>
                                    <td><input type="text" class="form-control form-control-sm" name="attendance[${student.id}][remarks]" placeholder="Remarks"></td>
                                </tr>
                            `;
                        });
                        
                        html += '</tbody></table></div>';
                        document.getElementById('studentsContainer').innerHTML = html;
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Handle bulk attendance form submission
        document.getElementById('bulkAttendanceForm').addEventListener('submit', function(e) {
            const formData = new FormData(this);
            const attendanceData = {};
            
            for (let [key, value] of formData.entries()) {
                if (key.startsWith('attendance[')) {
                    const matches = key.match(/attendance\[(\d+)\]\[(.+)\]/);
                    if (matches) {
                        const studentId = matches[1];
                        const field = matches[2];
                        
                        if (!attendanceData[studentId]) {
                            attendanceData[studentId] = {class_id: formData.get('bulk_class')};
                        }
                        attendanceData[studentId][field] = value;
                    }
                }
            }
            
            document.getElementById('attendanceData').value = JSON.stringify(Object.values(attendanceData));
        });

        // Edit and delete functions (placeholders)
        function editAttendance(id) {
            console.log('Edit attendance:', id);
        }

        function deleteAttendance(id) {
            if (confirm('Are you sure you want to delete this attendance record?')) {
                console.log('Delete attendance:', id);
            }
        }
    </script>
</body>
</html>
