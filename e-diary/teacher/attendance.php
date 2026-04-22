<?php
require_once '../config.php';
requireRole('teacher');

// Get teacher's classes
$teacher_classes = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE teacher_id = ? ORDER BY class_name, section");
    $stmt->execute([$_SESSION['user_id']]);
    $teacher_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Handle attendance submission
$message = '';
$error = '';

if (isset($_POST['mark_attendance'])) {
    $class_id = intval($_POST['class_id']);
    $date = sanitize($_POST['date'] ?? date('Y-m-d'));
    $attendance_data = json_decode($_POST['attendance_data'] ?? '[]', true);
    
    if (empty($class_id) || empty($attendance_data)) {
        $error = 'Class and attendance data are required';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Delete existing attendance for this class and date
            $stmt = $pdo->prepare("DELETE FROM attendance WHERE class_id = ? AND date = ?");
            $stmt->execute([$class_id, $date]);
            
            // Insert new attendance records
            $stmt = $pdo->prepare("
                INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            foreach ($attendance_data as $student_data) {
                $stmt->execute([
                    $student_data['student_id'],
                    $class_id,
                    $date,
                    $student_data['status'],
                    $_SESSION['user_id'],
                    $student_data['remarks'] ?? ''
                ]);
            }
            
            $pdo->commit();
            $message = 'Attendance marked successfully';
            logActivity('attendance_marked', "Marked attendance for class ID: $class_id on $date");
            
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Get students for selected class
$students = [];
$class_id = intval($_GET['class'] ?? 0);
$date = sanitize($_GET['date'] ?? date('Y-m-d'));

if ($class_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT s.*, a.status, a.remarks 
            FROM students s 
            LEFT JOIN attendance a ON s.id = a.student_id AND a.date = ? 
            WHERE s.class_id = ? 
            ORDER BY s.name
        ");
        $stmt->execute([$date, $class_id]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $error = 'Error fetching students: ' . $e->getMessage();
    }
}

// Get existing attendance for the date
$existing_attendance = [];
if ($class_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT student_id, status, remarks 
            FROM attendance 
            WHERE class_id = ? AND date = ?
        ");
        $stmt->execute([$class_id, $date]);
        $attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($attendance_records as $record) {
            $existing_attendance[$record['student_id']] = $record;
        }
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
    <title>Mark Attendance - <?php echo APP_NAME; ?></title>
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
            <a href="attendance.php" class="sidebar-nav-link active">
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
                    <i class="fas fa-calendar-check me-2"></i>
                    Mark Attendance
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
                    <h1 class="h3 mb-0">Mark Attendance</h1>
                    <p class="text-muted">Record daily attendance for your classes</p>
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

            <!-- Attendance Form -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Select Class and Date</h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="class" class="form-label">Select Class</label>
                            <select class="form-select" id="class" name="class" onchange="this.form.submit()">
                                <option value="">Choose a class</option>
                                <?php foreach ($teacher_classes as $class): ?>
                                    <option value="<?php echo $class['id']; ?>" 
                                            <?php echo ($class_id == $class['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['class_name'] . ' ' . $class['section']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="date" name="date" 
                                   value="<?php echo $date; ?>" onchange="this.form.submit()">
                        </div>
                    </form>
                </div>
            </div>

            <!-- Students List -->
            <?php if (!empty($students)): ?>
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            Mark Attendance for <?php echo htmlspecialchars($students[0]['class_name'] ?? 'Class'); ?>
                        </h5>
                        <span class="badge bg-info">
                            <?php echo count($students); ?> Students
                        </span>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="attendanceForm">
                            <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                            <input type="hidden" name="date" value="<?php echo $date; ?>">
                            <input type="hidden" name="attendance_data" id="attendanceData">
                            
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Roll No</th>
                                            <th>Student Name</th>
                                            <th>Present</th>
                                            <th>Absent</th>
                                            <th>Late</th>
                                            <th>Excused</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $student): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
                                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                                <td>
                                                    <input type="radio" name="attendance[<?php echo $student['id']; ?>][status]" 
                                                           value="present" 
                                                           <?php echo (isset($existing_attendance[$student['id']]) && $existing_attendance[$student['id']]['status'] == 'present') ? 'checked' : ''; ?>>
                                                </td>
                                                <td>
                                                    <input type="radio" name="attendance[<?php echo $student['id']; ?>][status]" 
                                                           value="absent" 
                                                           <?php echo (isset($existing_attendance[$student['id']]) && $existing_attendance[$student['id']]['status'] == 'absent') ? 'checked' : ''; ?>>
                                                </td>
                                                <td>
                                                    <input type="radio" name="attendance[<?php echo $student['id']; ?>][status]" 
                                                           value="late" 
                                                           <?php echo (isset($existing_attendance[$student['id']]) && $existing_attendance[$student['id']]['status'] == 'late') ? 'checked' : ''; ?>>
                                                </td>
                                                <td>
                                                    <input type="radio" name="attendance[<?php echo $student['id']; ?>][status]" 
                                                           value="excused" 
                                                           <?php echo (isset($existing_attendance[$student['id']]) && $existing_attendance[$student['id']]['status'] == 'excused') ? 'checked' : ''; ?>>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control form-control-sm" 
                                                           name="attendance[<?php echo $student['id']; ?>][remarks]" 
                                                           value="<?php echo htmlspecialchars($existing_attendance[$student['id']]['remarks'] ?? ''); ?>"
                                                           placeholder="Optional remarks">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="d-flex justify-content-end mt-4">
                                <button type="submit" name="mark_attendance" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>
                                    Save Attendance
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php elseif ($class_id > 0): ?>
                <div class="alert alert-info mt-4">
                    <i class="fas fa-info-circle me-2"></i>
                    No students found in this class.
                </div>
            <?php else: ?>
                <div class="alert alert-warning mt-4">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Please select a class to mark attendance.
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

        // Form submission
        document.getElementById('attendanceForm').addEventListener('submit', function(e) {
            // Convert form data to JSON
            const formData = new FormData(this);
            const attendanceData = {};
            
            // Extract attendance data
            for (let [key, value] of formData.entries()) {
                if (key.startsWith('attendance[')) {
                    const matches = key.match(/attendance\[(\d+)\]\[(.+)\]/);
                    if (matches) {
                        const studentId = matches[1];
                        const field = matches[2];
                        
                        if (!attendanceData[studentId]) {
                            attendanceData[studentId] = {};
                        }
                        attendanceData[studentId][field] = value;
                    }
                }
            }
            
            // Set JSON data to hidden field
            document.getElementById('attendanceData').value = JSON.stringify(attendanceData);
        });

        // Auto-check present for all students by default (if no existing attendance)
        document.addEventListener('DOMContentLoaded', function() {
            const radioButtons = document.querySelectorAll('input[type="radio"][value="present"]');
            radioButtons.forEach(radio => {
                if (!radio.checked) {
                    const name = radio.name;
                    const otherRadios = document.querySelectorAll(`input[name="${name}"]`);
                    let hasChecked = false;
                    otherRadios.forEach(r => {
                        if (r.checked) hasChecked = true;
                    });
                    if (!hasChecked) {
                        radio.checked = true;
                    }
                }
            });
        });
    </script>
</body>
</html>
