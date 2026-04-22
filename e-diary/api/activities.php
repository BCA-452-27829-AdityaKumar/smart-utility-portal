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
    case 'upload_activity':
        uploadActivity();
        break;
    case 'get_activities':
        getActivities();
        break;
    case 'delete_activity':
        deleteActivity();
        break;
    default:
        echo json_encode(['error' => 'Invalid action']);
}

function uploadActivity() {
    global $pdo;
    
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $class_id = intval($_POST['class_id'] ?? 0);
    $student_ids = json_decode($_POST['student_ids'] ?? '[]', true);
    $media_type = sanitize($_POST['media_type'] ?? 'photo');
    $activity_date = sanitize($_POST['activity_date'] ?? date('Y-m-d'));
    
    if (empty($title) || empty($description)) {
        echo json_encode(['error' => 'Title and description are required']);
        return;
    }
    
    // Handle file upload
    $media_path = '';
    if (isset($_FILES['media_file']) && $_FILES['media_file']['error'] === 0) {
        $allowed_types = [
            'photo' => ['jpg', 'jpeg', 'png', 'gif'],
            'video' => ['mp4', 'avi', 'mov', 'wmv'],
            'document' => ['pdf', 'doc', 'docx']
        ];
        
        $file_extension = strtolower(pathinfo($_FILES['media_file']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed_types[$media_type])) {
            $filename = 'activity_' . time() . '.' . $file_extension;
            $upload_path = '../uploads/activities/' . $filename;
            
            if (move_uploaded_file($_FILES['media_file']['tmp_name'], $upload_path)) {
                $media_path = $filename;
            } else {
                echo json_encode(['error' => 'Failed to upload file']);
                return;
            }
        } else {
            echo json_encode(['error' => 'Invalid file type for selected media type']);
            return;
        }
    } else {
        echo json_encode(['error' => 'Media file is required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activities (title, description, class_id, student_ids, media_type, media_path, uploaded_by, activity_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $title,
            $description,
            $class_id,
            json_encode($student_ids),
            $media_type,
            $media_path,
            getUserId(),
            $activity_date
        ]);
        
        // Send notifications to parents of tagged students
        foreach ($student_ids as $student_id) {
            $parent_id = getParentId($student_id);
            if ($parent_id) {
                sendNotification(
                    $parent_id,
                    'New Activity Posted',
                    "$title - A new activity has been posted for your child",
                    'success',
                    '../parent/activities.php'
                );
            }
        }
        
        // If activity is for entire class, notify all parents in that class
        if (empty($student_ids) && $class_id > 0) {
            $stmt = $pdo->prepare("SELECT parent_id FROM students WHERE class_id = ? AND parent_id IS NOT NULL");
            $stmt->execute([$class_id]);
            $parent_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($parent_ids as $parent_id) {
                sendNotification(
                    $parent_id,
                    'New Class Activity',
                    "$title - A new activity has been posted for the class",
                    'success',
                    '../parent/activities.php'
                );
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Activity uploaded successfully',
            'activity_id' => $pdo->lastInsertId()
        ]);
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getActivities() {
    global $pdo;
    
    $class_id = intval($_GET['class_id'] ?? 0);
    $limit = intval($_GET['limit'] ?? 20);
    $user_role = getUserRole();
    $user_id = getUserId();
    
    try {
        if ($user_role === 'parent') {
            // Get activities for parent's children
            $stmt = $pdo->prepare("
                SELECT a.*, c.class_name, c.section, u.name as uploaded_by_name 
                FROM activities a 
                LEFT JOIN classes c ON a.class_id = c.id 
                LEFT JOIN users u ON a.uploaded_by = u.id 
                WHERE a.student_ids LIKE ? OR a.class_id IN (
                    SELECT DISTINCT class_id FROM students WHERE parent_id = ?
                )
                ORDER BY a.activity_date DESC, a.created_at DESC 
                LIMIT ?
            ");
            
            // Create search pattern for parent's children
            $stmt_children = $pdo->prepare("SELECT id FROM students WHERE parent_id = ?");
            $stmt_children->execute([$user_id]);
            $children_ids = $stmt_children->fetchAll(PDO::FETCH_COLUMN);
            
            $searchPatterns = [];
            foreach ($children_ids as $id) {
                $searchPatterns[] = '%"' . $id . '"%';
            }
            
            // Use first child ID for search (simplified for this example)
            $search_pattern = !empty($children_ids) ? '%"' . $children_ids[0] . '"%' : '%';
            $stmt->execute([$search_pattern, $user_id, $limit]);
            
        } elseif ($user_role === 'teacher') {
            // Get activities uploaded by this teacher or for their classes
            $stmt = $pdo->prepare("
                SELECT a.*, c.class_name, c.section 
                FROM activities a 
                LEFT JOIN classes c ON a.class_id = c.id 
                WHERE a.uploaded_by = ? OR c.teacher_id = ?
                ORDER BY a.activity_date DESC, a.created_at DESC 
                LIMIT ?
            ");
            $stmt->execute([$user_id, $user_id, $limit]);
            
        } else {
            // Admin - get all activities or filter by class
            $baseQuery = "
                SELECT a.*, c.class_name, c.section, u.name as uploaded_by_name 
                FROM activities a 
                LEFT JOIN classes c ON a.class_id = c.id 
                LEFT JOIN users u ON a.uploaded_by = u.id 
            ";
            
            $params = [];
            if ($class_id > 0) {
                $baseQuery .= " WHERE a.class_id = ? ";
                $params[] = $class_id;
            }
            
            $baseQuery .= " ORDER BY a.activity_date DESC, a.created_at DESC LIMIT ?";
            $params[] = $limit;
            
            $stmt = $pdo->prepare($baseQuery);
            $stmt->execute($params);
        }
        
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format activities
        foreach ($activities as &$activity) {
            $activity['activity_date_formatted'] = date('M j, Y', strtotime($activity['activity_date']));
            $activity['created_at_formatted'] = date('M j, Y g:i A', strtotime($activity['created_at']));
            $activity['media_url'] = '../uploads/activities/' . $activity['media_path'];
            
            // Parse student IDs if needed
            if ($activity['student_ids']) {
                $activity['student_ids_array'] = json_decode($activity['student_ids'], true);
            } else {
                $activity['student_ids_array'] = [];
            }
        }
        
        echo json_encode(['success' => true, 'activities' => $activities]);
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function deleteActivity() {
    global $pdo;
    
    $activity_id = intval($_GET['activity_id'] ?? 0);
    
    if (empty($activity_id)) {
        echo json_encode(['error' => 'Activity ID is required']);
        return;
    }
    
    try {
        // Check if user owns this activity or is admin
        $user_role = getUserRole();
        $baseQuery = "SELECT media_path FROM activities WHERE id = ?";
        $params = [$activity_id];
        
        if ($user_role !== 'admin') {
            $baseQuery .= " AND uploaded_by = ?";
            $params[] = getUserId();
        }
        
        $stmt = $pdo->prepare($baseQuery);
        $stmt->execute($params);
        $activity = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$activity) {
            echo json_encode(['error' => 'Activity not found or you do not have permission to delete it']);
            return;
        }
        
        // Delete media file if exists
        if ($activity['media_path']) {
            $file_path = '../uploads/activities/' . $activity['media_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        // Delete activity record
        $stmt = $pdo->prepare("DELETE FROM activities WHERE id = ?");
        $stmt->execute([$activity_id]);
        
        echo json_encode(['success' => true, 'message' => 'Activity deleted successfully']);
        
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
