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
    case 'add_homework':
        addHomework();
        break;
    case 'get_homework':
        getHomework();
        break;
    case 'update_homework':
        updateHomework();
        break;
    case 'delete_homework':
        deleteHomework();
        break;
    default:
        echo json_encode(['error' => 'Invalid action']);
}

function addHomework() {
    global $pdo;
    
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $class_id = intval($_POST['class_id'] ?? 0);
    $subject = sanitize($_POST['subject'] ?? '');
    $due_date = sanitize($_POST['due_date'] ?? '');
    
    if (empty($title) || empty($description) || empty($class_id) || empty($due_date)) {
        echo json_encode(['error' => 'Title, description, class, and due date are required']);
        return;
    }
    
    // Handle file attachment
    $attachment_path = '';
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === 0) {
        $allowed_types = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png'];
        $file_extension = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed_types)) {
            $filename = 'hw_' . time() . '.' . $file_extension;
            $upload_path = '../uploads/homework/' . $filename;
            
            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_path)) {
                $attachment_path = $filename;
            }
        }
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO homework (title, description, class_id, teacher_id, subject, due_date, attachment_path) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$title, $description, $class_id, getUserId(), $subject, $due_date, $attachment_path]);
        
        // Get class students to send notifications
        $stmt = $pdo->prepare("SELECT parent_id FROM students WHERE class_id = ? AND parent_id IS NOT NULL");
        $stmt->execute([$class_id]);
        $parent_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Send notifications to parents
        foreach ($parent_ids as $parent_id) {
            sendNotification(
                $parent_id,
                'New Homework Assigned',
                "$title - Due: $due_date",
                'info',
                '../parent/homework.php'
            );
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Homework assigned successfully',
            'homework_id' => $pdo->lastInsertId()
        ]);
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getHomework() {
    global $pdo;
    
    $class_id = intval($_GET['class_id'] ?? 0);
    $user_role = getUserRole();
    $user_id = getUserId();
    
    try {
        if ($user_role === 'teacher') {
            // Get homework assigned by this teacher
            $stmt = $pdo->prepare("
                SELECT h.*, c.class_name, c.section 
                FROM homework h 
                JOIN classes c ON h.class_id = c.id 
                WHERE h.teacher_id = ? 
                ORDER BY h.due_date DESC
            ");
            $stmt->execute([$user_id]);
        } elseif ($user_role === 'parent') {
            // Get homework for parent's children
            $stmt = $pdo->prepare("
                SELECT h.*, c.class_name, c.section, s.name as student_name 
                FROM homework h 
                JOIN classes c ON h.class_id = c.id 
                JOIN students s ON c.id = s.class_id 
                WHERE s.parent_id = ? 
                ORDER BY h.due_date DESC
            ");
            $stmt->execute([$user_id]);
        } else {
            // Get homework for specific class
            if ($class_id > 0) {
                $stmt = $pdo->prepare("
                    SELECT h.*, u.name as teacher_name 
                    FROM homework h 
                    JOIN users u ON h.teacher_id = u.id 
                    WHERE h.class_id = ? 
                    ORDER BY h.due_date DESC
                ");
                $stmt->execute([$class_id]);
            } else {
                echo json_encode(['error' => 'Class ID is required']);
                return;
            }
        }
        
        $homework = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format dates and check if overdue
        foreach ($homework as &$hw) {
            $hw['due_date_formatted'] = date('M j, Y', strtotime($hw['due_date']));
            $hw['is_overdue'] = strtotime($hw['due_date']) < time();
            $hw['created_at_formatted'] = date('M j, Y g:i A', strtotime($hw['created_at']));
        }
        
        echo json_encode(['success' => true, 'homework' => $homework]);
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function updateHomework() {
    global $pdo;
    
    $homework_id = intval($_POST['homework_id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $due_date = sanitize($_POST['due_date'] ?? '');
    
    if (empty($homework_id) || empty($title) || empty($description) || empty($due_date)) {
        echo json_encode(['error' => 'Required fields are missing']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            UPDATE homework 
            SET title = ?, description = ?, subject = ?, due_date = ? 
            WHERE id = ? AND teacher_id = ?
        ");
        $stmt->execute([$title, $description, $subject, $due_date, $homework_id, getUserId()]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Homework updated successfully']);
        } else {
            echo json_encode(['error' => 'Homework not found or you do not have permission to update it']);
        }
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function deleteHomework() {
    global $pdo;
    
    $homework_id = intval($_GET['homework_id'] ?? 0);
    
    if (empty($homework_id)) {
        echo json_encode(['error' => 'Homework ID is required']);
        return;
    }
    
    try {
        // Check if user owns this homework
        $stmt = $pdo->prepare("SELECT attachment_path FROM homework WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$homework_id, getUserId()]);
        $homework = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$homework) {
            echo json_encode(['error' => 'Homework not found or you do not have permission to delete it']);
            return;
        }
        
        // Delete attachment file if exists
        if ($homework['attachment_path']) {
            $file_path = '../uploads/homework/' . $homework['attachment_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        // Delete homework record
        $stmt = $pdo->prepare("DELETE FROM homework WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$homework_id, getUserId()]);
        
        echo json_encode(['success' => true, 'message' => 'Homework deleted successfully']);
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}
?>
