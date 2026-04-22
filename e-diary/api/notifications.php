<?php
require_once '../config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

// Handle different actions based on request method
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_notifications':
        getNotifications();
        break;
    case 'mark_read':
        markAsRead();
        break;
    case 'send_notification':
        sendNotification();
        break;
    default:
        echo json_encode(['error' => 'Invalid action']);
}

function getNotifications() {
    global $pdo;
    
    $user_id = getUserId();
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
    
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$user_id, $limit]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'notifications' => $notifications]);
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function markAsRead() {
    global $pdo;
    
    $user_id = getUserId();
    $notification_id = isset($_POST['notification_id']) ? intval($_POST['notification_id']) : null;
    
    try {
        if ($notification_id) {
            // Mark specific notification as read
            $stmt = $pdo->prepare("
                UPDATE notifications 
                SET is_read = TRUE 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$notification_id, $user_id]);
        } else {
            // Mark all notifications as read
            $stmt = $pdo->prepare("
                UPDATE notifications 
                SET is_read = TRUE 
                WHERE user_id = ? AND is_read = FALSE
            ");
            $stmt->execute([$user_id]);
        }
        
        echo json_encode(['success' => true]);
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function sendNotification() {
    global $pdo;
    
    // Only admin can send notifications
    if (getUserRole() !== 'admin') {
        echo json_encode(['error' => 'Unauthorized']);
        return;
    }
    
    $title = sanitize($_POST['title'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $target_role = sanitize($_POST['target_role'] ?? '');
    $type = sanitize($_POST['type'] ?? 'info');
    $action_url = sanitize($_POST['action_url'] ?? '');
    
    if (empty($title) || empty($message)) {
        echo json_encode(['error' => 'Title and message are required']);
        return;
    }
    
    try {
        // Get target users based on role
        $target_users = [];
        if ($target_role === 'all') {
            $stmt = $pdo->query("SELECT id FROM users WHERE role IN ('admin', 'teacher', 'parent')");
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE role = ?");
            $stmt->execute([$target_role]);
        }
        $target_users = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Insert notifications for all target users
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, action_url) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        foreach ($target_users as $user_id) {
            $stmt->execute([$user_id, $title, $message, $type, $action_url]);
        }
        
        $pdo->commit();
        
        echo json_encode(['success' => true, 'count' => count($target_users)]);
    } catch(PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}
?>
