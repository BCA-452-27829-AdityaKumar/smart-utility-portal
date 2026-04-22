<?php
require_once '../config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'mark_attendance':
        markAttendance();
        break;
    case 'get_attendance':
        getAttendance();
        break;
    case 'get_attendance_report':
        getAttendanceReport();
        break;
    default:
        echo json_encode(['error' => 'Invalid action']);
}

function markAttendance() {
    global $pdo;
    
    $class_id = intval($_POST['class_id'] ?? 0);
    $date = sanitize($_POST['date'] ?? date('Y-m-d'));
    $attendance_data = json_decode($_POST['attendance_data'] ?? '[]', true);
    
    if (empty($class_id) || empty($attendance_data)) {
        echo json_encode(['error' => 'Class ID and attendance data are required']);
        return;
    }
    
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
                getUserId(),
                $student_data['remarks'] ?? ''
            ]);
            
            // Send notification to parent if student is absent
            if ($student_data['status'] === 'absent') {
                $parent_id = getParentId($student_data['student_id']);
                if ($parent_id) {
                    sendNotification(
                        $parent_id,
                        'Absent Notification',
                        "Your child was marked absent on $date",
                        'warning',
                        '../parent/attendance.php'
                    );
                }
            }
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Attendance marked successfully',
            'marked_count' => count($attendance_data)
        ]);
        
    } catch(PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getAttendance() {
    global $pdo;
    
    $class_id = intval($_GET['class_id'] ?? 0);
    $date = sanitize($_GET['date'] ?? date('Y-m-d'));
    $user_role = getUserRole();
    $user_id = getUserId();
    
    try {
        if ($user_role === 'parent') {
            // Get attendance for parent's children
            $stmt = $pdo->prepare("
                SELECT a.*, s.name as student_name, s.roll_number, c.class_name, c.section 
                FROM attendance a 
                JOIN students s ON a.student_id = s.id 
                JOIN classes c ON a.class_id = c.id 
                WHERE s.parent_id = ? 
                ORDER BY a.date DESC, s.name
            ");
            $stmt->execute([$user_id]);
        } else {
            // Get attendance for a specific class and date
            $stmt = $pdo->prepare("
                SELECT a.*, s.name as student_name, s.roll_number 
                FROM attendance a 
                JOIN students s ON a.student_id = s.id 
                WHERE a.class_id = ? AND a.date = ?
                ORDER BY s.name
            ");
            $stmt->execute([$class_id, $date]);
        }
        
        $attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'attendance' => $attendance]);
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getAttendanceReport() {
    global $pdo;
    
    $student_id = intval($_GET['student_id'] ?? 0);
    $from_date = sanitize($_GET['from_date'] ?? date('Y-m-01'));
    $to_date = sanitize($_GET['to_date'] ?? date('Y-m-t'));
    
    if (empty($student_id)) {
        echo json_encode(['error' => 'Student ID is required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_days,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
                SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused_days
            FROM attendance 
            WHERE student_id = ? AND date BETWEEN ? AND ?
        ");
        $stmt->execute([$student_id, $from_date, $to_date]);
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get detailed attendance
        $stmt = $pdo->prepare("
            SELECT a.*, c.class_name, c.section 
            FROM attendance a 
            JOIN classes c ON a.class_id = c.id 
            WHERE a.student_id = ? AND a.date BETWEEN ? AND ?
            ORDER BY a.date DESC
        ");
        $stmt->execute([$student_id, $from_date, $to_date]);
        $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'summary' => $summary,
            'details' => $details
        ]);
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getParentId($student_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT parent_id FROM students WHERE id = ?");
        $stmt->execute([$student_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['parent_id'] : null;
    } catch(PDOException $e) {
        return null;
    }
}
?>
