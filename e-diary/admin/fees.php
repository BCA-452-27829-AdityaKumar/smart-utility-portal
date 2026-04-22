<?php
require_once '../config.php';
requireRole('admin');

// Get all students for fee management
$students = [];
try {
    $stmt = $pdo->query("
        SELECT s.id, s.name, s.roll_number, c.class_name, c.section, u.name as parent_name 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        LEFT JOIN users u ON s.parent_id = u.id 
        ORDER BY s.name
    ");
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Handle CRUD operations
$message = '';
$error = '';

// Add/Edit Fee
if (isset($_POST['save_fee'])) {
    $student_id = intval($_POST['student_id']);
    $fee_type = sanitize($_POST['fee_type']);
    $amount = floatval($_POST['amount']);
    $due_date = $_POST['due_date'];
    $fee_id = isset($_POST['fee_id']) ? intval($_POST['fee_id']) : 0;
    
    // Validation
    if (empty($student_id) || empty($fee_type) || empty($amount) || empty($due_date)) {
        $error = 'All required fields must be filled';
    } else {
        try {
            if ($fee_id > 0) {
                // Update existing fee
                $stmt = $pdo->prepare("
                    UPDATE fees 
                    SET student_id = ?, fee_type = ?, amount = ?, due_date = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$student_id, $fee_type, $amount, $due_date, $fee_id]);
                $message = 'Fee updated successfully';
                logActivity('fee_updated', "Updated fee: $fee_type for student ID: $student_id");
            } else {
                // Add new fee
                $stmt = $pdo->prepare("
                    INSERT INTO fees (student_id, fee_type, amount, due_date) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$student_id, $fee_type, $amount, $due_date]);
                $message = 'Fee added successfully';
                logActivity('fee_added', "Added fee: $fee_type for student ID: $student_id");
                
                // Send notification to parent
                $stmt = $pdo->prepare("SELECT parent_id FROM students WHERE id = ?");
                $stmt->execute([$student_id]);
                $parent = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($parent && $parent['parent_id']) {
                    sendNotification(
                        $parent['parent_id'],
                        'New Fee Assigned',
                        "$fee_type - Amount: ₹$amount - Due: $due_date",
                        'warning',
                        'parent/fees.php'
                    );
                }
            }
        } catch(PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Update Payment
if (isset($_POST['update_payment'])) {
    $fee_id = intval($_POST['fee_id']);
    $paid_amount = floatval($_POST['paid_amount']);
    $payment_date = $_POST['payment_date'];
    $payment_method = sanitize($_POST['payment_method']);
    $remarks = sanitize($_POST['remarks']);
    
    if (empty($fee_id) || empty($paid_amount) || empty($payment_date)) {
        $error = 'Payment details are required';
    } else {
        try {
            // Get fee details
            $stmt = $pdo->prepare("SELECT * FROM fees WHERE id = ?");
            $stmt->execute([$fee_id]);
            $fee = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($fee) {
                $total_amount = $fee['amount'];
                $new_paid_amount = $fee['paid_amount'] + $paid_amount;
                $new_status = $new_paid_amount >= $total_amount ? 'paid' : 'partial';
                
                $stmt = $pdo->prepare("
                    UPDATE fees 
                    SET paid_amount = ?, payment_date = ?, payment_method = ?, remarks = ?, status = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$new_paid_amount, $payment_date, $payment_method, $remarks, $new_status, $fee_id]);
                
                $message = 'Payment updated successfully';
                logActivity('payment_updated', "Updated payment for fee ID: $fee_id");
                
                // Send notification to parent
                $stmt = $pdo->prepare("
                    SELECT u.id as parent_id 
                    FROM fees f 
                    JOIN students s ON f.student_id = s.id 
                    JOIN users u ON s.parent_id = u.id 
                    WHERE f.id = ?
                ");
                $stmt->execute([$fee_id]);
                $parent = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($parent && $parent['parent_id']) {
                    sendNotification(
                        $parent['parent_id'],
                        'Payment Received',
                        "Payment of ₹$paid_amount received for $fee[fee_type]",
                        'success',
                        'parent/fees.php'
                    );
                }
            }
        } catch(PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Delete Fee
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $fee_id = intval($_GET['delete']);
    try {
        // Get fee info for logging
        $stmt = $pdo->prepare("SELECT fee_type FROM fees WHERE id = ?");
        $stmt->execute([$fee_id]);
        $fee = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("DELETE FROM fees WHERE id = ?");
        $stmt->execute([$fee_id]);
        $message = 'Fee deleted successfully';
        logActivity('fee_deleted', "Deleted fee: " . ($fee['fee_type'] ?? 'Unknown'));
    } catch(PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Get fee data for editing
$edit_fee = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $fee_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM fees WHERE id = ?");
    $stmt->execute([$fee_id]);
    $edit_fee = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all fees with filters
$fees_list = [];
$student_filter = intval($_GET['student'] ?? 0);
$status_filter = sanitize($_GET['status'] ?? '');

try {
    $baseQuery = "
        SELECT f.*, s.name as student_name, s.roll_number, c.class_name, c.section, u.name as parent_name 
        FROM fees f 
        JOIN students s ON f.student_id = s.id 
        LEFT JOIN classes c ON s.class_id = c.id 
        LEFT JOIN users u ON s.parent_id = u.id 
        WHERE 1=1
    ";
    
    $params = [];
    
    if ($student_filter > 0) {
        $baseQuery .= " AND f.student_id = ?";
        $params[] = $student_filter;
    }
    
    if (!empty($status_filter)) {
        $baseQuery .= " AND f.status = ?";
        $params[] = $status_filter;
    }
    
    $baseQuery .= " ORDER BY f.due_date DESC, f.created_at DESC";
    
    $stmt = $pdo->prepare($baseQuery);
    $stmt->execute($params);
    $fees_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = 'Error fetching fees: ' . $e->getMessage();
}

// Get fee statistics
$fee_stats = [];
try {
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_fees,
            SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_pending,
            SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_paid,
            SUM(CASE WHEN status = 'overdue' THEN amount ELSE 0 END) as total_overdue,
            SUM(CASE WHEN status = 'partial' THEN amount ELSE 0 END) as total_partial
        FROM fees
    ");
    $fee_stats = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Management - <?php echo APP_NAME; ?></title>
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
            <a href="attendance.php" class="sidebar-nav-link">
                <i class="fas fa-calendar-check"></i>
                Attendance
            </a>
            <a href="homework.php" class="sidebar-nav-link">
                <i class="fas fa-book"></i>
                Homework
            </a>
            <a href="fees.php" class="sidebar-nav-link active">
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
                    <i class="fas fa-money-bill-wave me-2"></i>
                    Fee Management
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
                    <h1 class="h3 mb-0">Fee Management</h1>
                    <p class="text-muted">Manage student fees and payments</p>
                </div>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#feeModal">
                        <i class="fas fa-plus me-2"></i>
                        Add Fee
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

            <!-- Fee Statistics -->
            <div class="stats-grid mb-4">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-content">
                        <h3>₹<?php echo number_format($fee_stats['total_pending'] ?? 0); ?></h3>
                        <p>Total Pending</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3>₹<?php echo number_format($fee_stats['total_paid'] ?? 0); ?></h3>
                        <p>Total Paid</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-content">
                        <h3>₹<?php echo number_format($fee_stats['total_overdue'] ?? 0); ?></h3>
                        <p>Total Overdue</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon info">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $fee_stats['total_fees'] ?? 0; ?></h3>
                        <p>Total Fees</p>
                    </div>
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
                            <label for="student" class="form-label">Student</label>
                            <select class="form-select" id="student" name="student">
                                <option value="">All Students</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>" 
                                            <?php echo ($student_filter == $student['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($student['name'] . ' (' . $student['roll_number'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo ($status_filter == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="paid" <?php echo ($status_filter == 'paid') ? 'selected' : ''; ?>>Paid</option>
                                <option value="overdue" <?php echo ($status_filter == 'overdue') ? 'selected' : ''; ?>>Overdue</option>
                                <option value="partial" <?php echo ($status_filter == 'partial') ? 'selected' : ''; ?>>Partial</option>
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

            <!-- Fees List -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">All Fee Records</h5>
                    <span class="badge bg-info">
                        <?php echo count($fees_list); ?> Records
                    </span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Class</th>
                                    <th>Parent</th>
                                    <th>Fee Type</th>
                                    <th>Amount</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                    <th>Paid Amount</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($fees_list)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">No fee records found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($fees_list as $fee): ?>
                                        <?php 
                                        $is_overdue = strtotime($fee['due_date']) < time() && $fee['status'] == 'pending';
                                        $status_color = $fee['status'] == 'paid' ? 'success' : 
                                                        ($fee['status'] == 'overdue' ? 'danger' : 
                                                        ($fee['status'] == 'partial' ? 'warning' : 'info');
                                        ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($fee['student_name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($fee['roll_number']); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary">
                                                    <?php echo htmlspecialchars($fee['class_name'] . ' ' . $fee['section']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($fee['parent_name']); ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($fee['fee_type']); ?></td>
                                            <td>
                                                <strong>₹<?php echo number_format($fee['amount']); ?></strong>
                                            </td>
                                            <td>
                                                <div>
                                                    <?php echo date('M j, Y', strtotime($fee['due_date'])); ?>
                                                    <br>
                                                    <small class="<?php echo $is_overdue ? 'text-danger' : 'text-muted'; ?>">
                                                        <?php 
                                                        $days_overdue = ceil((time() - strtotime($fee['due_date'])) / (60 * 60 * 24));
                                                        echo $is_overdue ? ($days_overdue . ' days overdue') : '';
                                                        ?>
                                                    </small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $status_color; ?>">
                                                    <?php echo ucfirst($fee['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                ₹<?php echo number_format($fee['paid_amount']); ?>
                                                <?php if ($fee['paid_amount'] > 0): ?>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?php echo date('M j, Y', strtotime($fee['payment_date'])); ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="?edit=<?php echo $fee['id']; ?>" class="btn btn-outline-primary">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button class="btn btn-outline-success" 
                                                            onclick="showPaymentModal(<?php echo $fee['id']; ?>, '<?php echo htmlspecialchars($fee['fee_type']); ?>', <?php echo $fee['amount'] - $fee['paid_amount']; ?>)">
                                                        <i class="fas fa-credit-card"></i>
                                                    </button>
                                                    <a href="?delete=<?php echo $fee['id']; ?>" class="btn btn-outline-danger" 
                                                       onclick="return confirm('Are you sure you want to delete this fee record?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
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

    <!-- Fee Modal -->
    <div class="modal fade" id="feeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <?php echo $edit_fee ? 'Edit Fee' : 'Add New Fee'; ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="fee_id" value="<?php echo $edit_fee['id'] ?? 0; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="student_id" class="form-label">Student *</label>
                                    <select class="form-select" id="student_id" name="student_id" required>
                                        <option value="">Select Student</option>
                                        <?php foreach ($students as $student): ?>
                                            <option value="<?php echo $student['id']; ?>" 
                                                    <?php echo (isset($edit_fee['student_id']) && $edit_fee['student_id'] == $student['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($student['name'] . ' (' . $student['roll_number'] . ') - ' . ($student['class_name'] . ' ' . $student['section'] . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="fee_type" class="form-label">Fee Type *</label>
                                    <input type="text" class="form-control" id="fee_type" name="fee_type" 
                                           value="<?php echo $edit_fee['fee_type'] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="amount" class="form-label">Amount (₹) *</label>
                                    <input type="number" class="form-control" id="amount" name="amount" 
                                           value="<?php echo $edit_fee['amount'] ?? ''; ?>" step="0.01" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="due_date" class="form-label">Due Date *</label>
                                    <input type="date" class="form-control" id="due_date" name="due_date" 
                                           value="<?php echo $edit_fee['due_date'] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_fee" class="btn btn-primary">
                            <?php echo $edit_fee ? 'Update Fee' : 'Add Fee'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="fee_id" id="payment_fee_id">
                        <input type="hidden" name="update_payment" value="1">
                        
                        <div class="form-group">
                            <label class="form-label">Fee Type</label>
                            <input type="text" class="form-control" id="payment_fee_type" readonly>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="paid_amount" class="form-label">Paid Amount (₹) *</label>
                                    <input type="number" class="form-control" id="paid_amount" name="paid_amount" 
                                           step="0.01" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="payment_date" class="form-label">Payment Date *</label>
                                    <input type="date" class="form-control" id="payment_date" name="payment_date" 
                                           value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="payment_method" class="form-label">Payment Method</label>
                                    <select class="form-select" id="payment_method" name="payment_method">
                                        <option value="Cash">Cash</option>
                                        <option value="Bank Transfer">Bank Transfer</option>
                                        <option value="Check">Check</option>
                                        <option value="Online">Online Payment</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="remarks" class="form-label">Remarks</label>
                                    <textarea class="form-control" id="remarks" name="remarks" rows="2"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save me-2"></i>
                            Update Payment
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

        // Show payment modal
        function showPaymentModal(feeId, feeType, remainingAmount) {
            document.getElementById('payment_fee_id').value = feeId;
            document.getElementById('payment_fee_type').value = feeType;
            document.getElementById('paid_amount').value = remainingAmount;
            
            const modal = new bootstrap.Modal(document.getElementById('paymentModal'));
            modal.show();
        }

        // Auto-open modal for editing
        <?php if ($edit_fee): ?>
            document.addEventListener('DOMContentLoaded', function() {
                const modal = new bootstrap.Modal(document.getElementById('feeModal'));
                modal.show();
            });
        <?php endif; ?>
    </script>
</body>
</html>
