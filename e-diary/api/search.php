<?php
require_once '../config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

// Get search parameters
$query = sanitize($_GET['q'] ?? '');
$type = sanitize($_GET['type'] ?? 'general');
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;

if (empty($query) || strlen($query) < 2) {
    echo json_encode(['error' => 'Search query must be at least 2 characters']);
    exit();
}

$results = [];

try {
    switch ($type) {
        case 'students':
            $stmt = $pdo->prepare("
                SELECT s.id, s.name, s.roll_number, c.class_name, c.section 
                FROM students s 
                LEFT JOIN classes c ON s.class_id = c.id 
                WHERE s.name LIKE ? OR s.roll_number LIKE ? 
                ORDER BY s.name 
                LIMIT ?
            ");
            $searchTerm = "%$query%";
            $stmt->execute([$searchTerm, $searchTerm, $limit]);
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($students as $student) {
                $results[] = [
                    'id' => $student['id'],
                    'title' => $student['name'],
                    'description' => "Roll No: {$student['roll_number']} | Class: {$student['class_name']} {$student['section']}",
                    'url' => '../admin/students.php?edit=' . $student['id'],
                    'type' => 'student',
                    'icon' => 'fa-user-graduate'
                ];
            }
            break;
            
        case 'teachers':
            $stmt = $pdo->prepare("
                SELECT u.id, u.name, u.email, t.subject, t.employee_id 
                FROM users u 
                JOIN teachers t ON u.id = t.user_id 
                WHERE u.name LIKE ? OR u.email LIKE ? OR t.subject LIKE ? 
                ORDER BY u.name 
                LIMIT ?
            ");
            $searchTerm = "%$query%";
            $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $limit]);
            $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($teachers as $teacher) {
                $results[] = [
                    'id' => $teacher['id'],
                    'title' => $teacher['name'],
                    'description' => "Subject: {$teacher['subject']} | Email: {$teacher['email']}",
                    'url' => '../admin/teachers.php?edit=' . $teacher['id'],
                    'type' => 'teacher',
                    'icon' => 'fa-chalkboard-teacher'
                ];
            }
            break;
            
        case 'classes':
            $stmt = $pdo->prepare("
                SELECT c.id, c.class_name, c.section, u.name as teacher_name 
                FROM classes c 
                LEFT JOIN users u ON c.teacher_id = u.id 
                WHERE c.class_name LIKE ? OR c.section LIKE ? 
                ORDER BY c.class_name, c.section 
                LIMIT ?
            ");
            $searchTerm = "%$query%";
            $stmt->execute([$searchTerm, $searchTerm, $limit]);
            $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($classes as $class) {
                $results[] = [
                    'id' => $class['id'],
                    'title' => "{$class['class_name']} {$class['section']}",
                    'description' => "Teacher: " . ($class['teacher_name'] ?? 'Not Assigned'),
                    'url' => '../admin/classes.php?edit=' . $class['id'],
                    'type' => 'class',
                    'icon' => 'fa-school'
                ];
            }
            break;
            
        case 'homework':
            $user_role = getUserRole();
            $baseQuery = "
                SELECT h.id, h.title, h.description, h.due_date, c.class_name, c.section, u.name as teacher_name 
                FROM homework h 
                JOIN classes c ON h.class_id = c.id 
                JOIN users u ON h.teacher_id = u.id 
                WHERE h.title LIKE ? OR h.description LIKE ? 
            ";
            
            $params = ["%$query%", "%$query%"];
            
            if ($user_role === 'teacher') {
                $baseQuery .= " AND h.teacher_id = ? ";
                $params[] = getUserId();
            } elseif ($user_role === 'parent') {
                // Get parent's children classes
                $stmt = $pdo->prepare("
                    SELECT DISTINCT c.id 
                    FROM students s 
                    JOIN classes c ON s.class_id = c.id 
                    WHERE s.parent_id = ?
                ");
                $stmt->execute([getUserId()]);
                $child_classes = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                if (!empty($child_classes)) {
                    $placeholders = str_repeat('?,', count($child_classes) - 1) . '?';
                    $baseQuery .= " AND h.class_id IN ($placeholders) ";
                    $params = array_merge($params, $child_classes);
                }
            }
            
            $baseQuery .= " ORDER BY h.due_date DESC LIMIT ?";
            $params[] = $limit;
            
            $stmt = $pdo->prepare($baseQuery);
            $stmt->execute($params);
            $homework = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($homework as $hw) {
                $results[] = [
                    'id' => $hw['id'],
                    'title' => $hw['title'],
                    'description' => "Due: " . date('M j, Y', strtotime($hw['due_date'])) . " | Class: {$hw['class_name']} {$hw['section']}",
                    'url' => '../' . ($user_role === 'teacher' ? 'teacher' : 'parent') . '/homework.php',
                    'type' => 'homework',
                    'icon' => 'fa-book'
                ];
            }
            break;
            
        case 'notices':
            $user_role = getUserRole();
            $baseQuery = "
                SELECT n.id, n.title, n.content, n.priority, n.created_at, u.name as posted_by_name 
                FROM notices n 
                LEFT JOIN users u ON n.posted_by = u.id 
                WHERE (n.title LIKE ? OR n.content LIKE ?) 
                AND (n.target_audience = 'all' OR n.target_audience = ? OR n.target_audience = ?)
                ORDER BY n.created_at DESC 
                LIMIT ?
            ";
            
            $searchTerm = "%$query%";
            $stmt = $pdo->prepare($baseQuery);
            $stmt->execute([$searchTerm, $searchTerm, $user_role, 'all', $limit]);
            $notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($notices as $notice) {
                $results[] = [
                    'id' => $notice['id'],
                    'title' => $notice['title'],
                    'description' => substr($notice['content'], 0, 100) . '...',
                    'url' => '../' . ($user_role === 'admin' ? 'admin' : $user_role) . '/notices.php',
                    'type' => 'notice',
                    'icon' => 'fa-bullhorn',
                    'priority' => $notice['priority']
                ];
            }
            break;
            
        default:
            // General search across all entities
            $allResults = [];
            
            // Search students
            $stmt = $pdo->prepare("
                SELECT 'student' as type, s.id, s.name as title, CONCAT('Roll No: ', s.roll_number) as description 
                FROM students s WHERE s.name LIKE ? OR s.roll_number LIKE ? LIMIT 3
            ");
            $stmt->execute(["%$query%", "%$query%"]);
            $allResults = array_merge($allResults, $stmt->fetchAll(PDO::FETCH_ASSOC));
            
            // Search teachers
            $stmt = $pdo->prepare("
                SELECT 'teacher' as type, u.id, u.name as title, t.subject as description 
                FROM users u JOIN teachers t ON u.id = t.user_id 
                WHERE u.name LIKE ? OR t.subject LIKE ? LIMIT 3
            ");
            $stmt->execute(["%$query%", "%$query%"]);
            $allResults = array_merge($allResults, $stmt->fetchAll(PDO::FETCH_ASSOC));
            
            // Search classes
            $stmt = $pdo->prepare("
                SELECT 'class' as type, c.id, CONCAT(c.class_name, ' ', c.section) as title, u.name as description 
                FROM classes c LEFT JOIN users u ON c.teacher_id = u.id 
                WHERE c.class_name LIKE ? OR c.section LIKE ? LIMIT 3
            ");
            $stmt->execute(["%$query%", "%$query%"]);
            $allResults = array_merge($allResults, $stmt->fetchAll(PDO::FETCH_ASSOC));
            
            foreach ($allResults as $result) {
                $iconMap = [
                    'student' => 'fa-user-graduate',
                    'teacher' => 'fa-chalkboard-teacher',
                    'class' => 'fa-school'
                ];
                
                $urlMap = [
                    'student' => '../admin/students.php?edit=',
                    'teacher' => '../admin/teachers.php?edit=',
                    'class' => '../admin/classes.php?edit='
                ];
                
                $results[] = [
                    'id' => $result['id'],
                    'title' => $result['title'],
                    'description' => $result['description'],
                    'url' => $urlMap[$result['type']] . $result['id'],
                    'type' => $result['type'],
                    'icon' => $iconMap[$result['type']]
                ];
            }
            break;
    }
    
    echo json_encode(['success' => true, 'results' => $results]);
    
} catch(PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
